<?php

namespace App\Services\BarangKeluar;

use App\Models\BarangKeluar;
use App\Models\DetailBarangKeluar;
use App\Services\Inventory\StockService;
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

    public function create($data, $userId)
    {
        return DB::transaction(function () use ($data, $userId) {

            // VALIDASI STOK
            foreach ($data['items'] as $item) {
                $this->stockService->cekStok($item['barang_id'], $item['jumlah']);
            }

            $barangKeluar = BarangKeluar::create([
                'user_id' => $userId,
                'tujuan' => $data['tujuan'],
                'tanggal_keluar' => $data['tanggal_keluar'],
            ]);

            foreach ($data['items'] as $item) {

                DetailBarangKeluar::create([
                    'barang_keluar_id' => $barangKeluar->id,
                    'barang_id' => $item['barang_id'],
                    'jumlah' => $item['jumlah'],
                ]);

                $this->stockService->kurangiStok(
                    $item['barang_id'],
                    $item['jumlah'],
                    $barangKeluar
                );
            }

            $this->logService->log($userId, "Barang keluar ID {$barangKeluar->id}");

            return $barangKeluar;
        });
    }
}