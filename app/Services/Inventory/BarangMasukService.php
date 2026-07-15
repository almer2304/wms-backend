<?php

namespace App\Services\Inventory;

use App\Models\BarangMasuk;
use App\Services\Log\LogService;
use Illuminate\Support\Facades\DB;
use Exception;

class BarangMasukService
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
            $barangMasuk = BarangMasuk::create(array_merge($data, [
                'user_id' => $userId,
                'status' => 'draft',
            ]));

            $totalNilai = 0;
            $totalItem = 0;

            foreach ($details as $detail) {
                // MySQL Triggers will auto-calculate subtotal but not aggregate to total
                $barangMasuk->detail()->create([
                    'barang_id' => $detail['barang_id'],
                    'jumlah' => $detail['jumlah'],
                    'harga_satuan' => $detail['harga_satuan'],
                ]);

                $totalItem += $detail['jumlah'];
                $totalNilai += ($detail['jumlah'] * $detail['harga_satuan']);
            }
            
            $barangMasuk->update([
                'total_nilai' => $totalNilai
            ]);
            
            $this->logService->log($userId, 'Barang Masuk', 'Create Draft', "Membuat draft BM {$barangMasuk->nomor_referensi}");

            return $barangMasuk->load('detail');
        });
    }

    public function commit(BarangMasuk $barangMasuk, int $userId)
    {
        if ($barangMasuk->status !== 'draft' && $barangMasuk->status !== 'proses') {
            throw new Exception("Hanya status draft/proses yang bisa diselesaikan.");
        }

        return DB::transaction(function () use ($barangMasuk, $userId) {
            // Sort detail by barang_id to prevent MySQL Mutex Deadlock when locking multiple rows
            $sortedDetails = $barangMasuk->detail->sortBy('barang_id');

            foreach ($sortedDetails as $detail) {
                $this->stockService->tambahStok(
                    $detail->barang, 
                    $detail->jumlah, 
                    $barangMasuk, 
                    "Penerimaan barang BM: {$barangMasuk->nomor_referensi}"
                );
            }

            $barangMasuk->update(['status' => 'selesai']);
            
            $this->logService->log($userId, 'Barang Masuk', 'Commit', "Menyelesaikan BM {$barangMasuk->nomor_referensi}");

            return $barangMasuk;
        });
    }
}
