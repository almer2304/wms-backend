<?php

namespace App\Services\Supplier;

use App\Models\Supplier;
use Illuminate\Support\Facades\DB;

class SupplierService
{
    public function getAll()
    {
        return Supplier::latest()->get();
    }

    public function find($id)
    {
        return Supplier::findOrFail($id);
    }

    public function create($data)
    {
        return Supplier::create($data);
    }

    public function update($id, $data)
    {
        return DB::transaction(function () use ($id, $data) {

            $supplier = Supplier::findOrFail($id);

            $supplier->update($data);

            return $supplier;
        });
    }

    public function delete($id)
    {
        return DB::transaction(function () use ($id) {

            $supplier = Supplier::findOrFail($id);

            $supplier->delete();

            return true;
        });
    }
}