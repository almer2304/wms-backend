<?php

namespace App\Services\Inventory;

use App\Models\BarangKeluar;
use App\Services\Log\LogService;
use Illuminate\Support\Facades\DB;
use Exception;

class BarangKeluarService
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
            $barangKeluar = BarangKeluar::create(array_merge($data, [
                'user_id' => $userId,
                'status' => 'draft',
            ]));

            $totalNilai = 0;
            $totalItem = 0;

            foreach ($details as $detail) {
                $hargaSatuan = $detail['harga_satuan'] ?? 0;
                $barangKeluar->detail()->create([
                    'barang_id' => $detail['barang_id'],
                    'jumlah' => $detail['jumlah'],
                    'harga_satuan' => $hargaSatuan, // In penjualan it might be selling price
                ]);

                $totalItem += $detail['jumlah'];
                $totalNilai += ($detail['jumlah'] * $hargaSatuan);
            }
            
            $barangKeluar->update([
                'total_nilai' => $totalNilai
            ]);
            
            $this->logService->log($userId, 'Barang Keluar', 'Create Draft', "Membuat draft BK {$barangKeluar->nomor_referensi}");

            return $barangKeluar->load('detail');
        });
    }

    public function commit(BarangKeluar $barangKeluar, int $userId)
    {
        if ($barangKeluar->status !== 'draft' && $barangKeluar->status !== 'proses') {
            throw new Exception("Hanya status draft/proses yang bisa diselesaikan.");
        }

        return DB::transaction(function () use ($barangKeluar, $userId) {
            // Sort detail by barang_id to prevent MySQL Mutex Deadlock when locking multiple rows
            $sortedDetails = $barangKeluar->detail->sortBy('barang_id');
            
            foreach ($sortedDetails as $detail) {
                $this->stockService->kurangiStok(
                    $detail->barang, 
                    $detail->jumlah, 
                    $barangKeluar, 
                    "Pengeluaran barang BK: {$barangKeluar->nomor_referensi}"
                );
            }

            $barangKeluar->update(['status' => 'selesai']);
            
            $this->logService->log($userId, 'Barang Keluar', 'Commit', "Menyelesaikan BK {$barangKeluar->nomor_referensi}");

            return $barangKeluar;
        });
    }
}
