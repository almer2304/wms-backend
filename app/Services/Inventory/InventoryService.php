<?php

namespace App\Services\Inventory;

use App\Services\BarangMasuk\BarangMasukService;
use App\Services\BarangKeluar\BarangKeluarService;

class InventoryService
{
    protected $barangMasukService;
    protected $barangKeluarService;

    public function __construct(
        BarangMasukService $barangMasukService,
        BarangKeluarService $barangKeluarService
    ) {
        $this->barangMasukService = $barangMasukService;
        $this->barangKeluarService = $barangKeluarService;
    }

    public function barangMasuk($data, $userId)
    {
        return $this->barangMasukService->create($data, $userId);
    }

    public function barangKeluar($data, $userId)
    {
        return $this->barangKeluarService->create($data, $userId);
    }
}