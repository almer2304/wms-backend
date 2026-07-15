<?php

namespace App\Services\Inventory;

use App\Models\PenyesuaianStok;
use App\Services\Log\LogService;
use Illuminate\Support\Facades\DB;
use Exception;

class AdjustmentService
{
    protected $stockService;
    protected $logService;

    public function __construct(StockService $stockService, LogService $logService)
    {
        $this->stockService = $stockService;
        $this->logService = $logService;
    }

    public function create(array $data, array $details, int $userId)
    {
        return DB::transaction(function () use ($data, $details, $userId) {
            $penyesuaian = PenyesuaianStok::create(array_merge($data, [
                'user_id' => $userId,
                'status' => 'draft',
            ]));

            foreach ($details as $detail) {
                $selisih = $detail['stok_fisik'] - $detail['stok_sistem'];
                $penyesuaian->detail()->create([
                    'barang_id' => $detail['barang_id'],
                    'stok_sistem' => $detail['stok_sistem'],
                    'stok_fisik' => $detail['stok_fisik'],
                    'selisih' => $selisih,
                    'keterangan' => $detail['keterangan'] ?? null,
                ]);
            }
            
            $this->logService->log($userId, 'Penyesuaian Stok', 'Create Draft', "Membuat draft Penyesuaian {$penyesuaian->nomor_referensi}");

            return $penyesuaian->load('detail');
        });
    }

    public function commit(PenyesuaianStok $penyesuaian, int $userId)
    {
        if ($penyesuaian->status !== 'draft' && $penyesuaian->status !== 'proses') {
            throw new Exception("Hanya status draft/proses yang bisa diselesaikan.");
        }

        return DB::transaction(function () use ($penyesuaian, $userId) {
            foreach ($penyesuaian->detail as $detail) {
                if ($detail->selisih != 0) {
                    $this->stockService->sesuaikanStok(
                        $detail->barang, 
                        $detail->stok_fisik, 
                        $penyesuaian, 
                        "Penyesuaian stok Opname: {$penyesuaian->nomor_referensi}"
                    );
                }
            }

            $penyesuaian->update(['status' => 'selesai']);
            
            $this->logService->log($userId, 'Penyesuaian Stok', 'Commit', "Menyelesaikan Penyesuaian {$penyesuaian->nomor_referensi}");

            return $penyesuaian;
        });
    }
}