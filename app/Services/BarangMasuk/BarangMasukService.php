<?php

namespace App\Services\BarangMasuk;

use App\Models\BarangMasuk;
use App\Models\DetailBarangMasuk;
use App\Services\Inventory\StockService;
use App\Services\Log\LogService;
use Illuminate\Support\Facades\DB;

class BarangMasukService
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

            $barangMasuk = BarangMasuk::create([
                'supplier_id' => $data['supplier_id'],
                'user_id' => $userId,
                'tanggal_masuk' => $data['tanggal_masuk'],
            ]);

            foreach ($data['items'] as $item) {

                DetailBarangMasuk::create([
                    'barang_masuk_id' => $barangMasuk->id,
                    'barang_id' => $item['barang_id'],
                    'jumlah' => $item['jumlah'],
                ]);

                $this->stockService->tambahStok(
                    $item['barang_id'],
                    $item['jumlah'],
                    $barangMasuk
                );
            }

            $this->logService->log($userId, "Barang masuk ID {$barangMasuk->id}");

            return $barangMasuk;
        });
    }
}