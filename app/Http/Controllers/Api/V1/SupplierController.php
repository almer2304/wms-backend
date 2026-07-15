<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use App\Http\Requests\Supplier\StoreSupplierRequest;
use App\Traits\ApiResponse;

class SupplierController extends Controller
{
    use ApiResponse;

    public function index(\Illuminate\Http\Request $request)
    {
        $supplier = Supplier::query()
            ->when($request->search, fn($q) => $q->where(function($q2) use ($request) {
                $q2->where('nama', 'like', "%{$request->search}%")
                   ->orWhere('kode', 'like', "%{$request->search}%");
            }))
            ->paginate($request->get('per_page', 15));
        return $this->successResponse($supplier);
    }

    public function store(StoreSupplierRequest $request)
    {
        $supplier = Supplier::create($request->validated());
        return $this->successResponse($supplier, 'Supplier perusahaan berhasil ditambahkan', 201);
    }

    public function show($id)
    {
        $supplier = Supplier::findOrFail($id);
        return $this->successResponse($supplier);
    }

    public function update(StoreSupplierRequest $request, $id)
    {
        $supplier = Supplier::findOrFail($id);
        $supplier->update($request->validated());
        return $this->successResponse($supplier, 'Identitas Supplier berhasil diperbarui');
    }

    public function destroy($id)
    {
        $supplier = Supplier::findOrFail($id);
        $supplier->delete();
        return $this->successResponse(null, 'Supplier di-nonaktifkan');
    }
}
