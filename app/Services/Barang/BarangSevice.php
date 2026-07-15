<?php

namespace App\Services\Barang;

use App\Models\Barang;
use Illuminate\Support\Facades\DB;

class BarangService
{
    public function getAll()
    {
        return Barang::latest()->get();
    }

    public function find($id)
    {
        return Barang::findOrFail($id);
    }

    public function create($data)
    {
        return Barang::create($data);
    }

    public function update($id, $data)
    {
        return DB::transaction(function () use ($id, $data) {

            $barang = Barang::findOrFail($id);

            $barang->update($data);

            return $barang;
        });
    }

    public function delete($id)
    {
        return DB::transaction(function () use ($id) {

            $barang = Barang::findOrFail($id);

            $barang->delete();

            return true;
        });
    }

    /**
     * 🔔 Barang stok minimum
     */
    public function getStokMinimum()
    {
        return Barang::whereColumn('stok_saat_ini', '<', 'stok_minimum')->get();
    }
}