<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Http\Requests\Barang\StoreBarangRequest;
use App\Traits\ApiResponse;

class BarangController extends Controller
{
    use ApiResponse;

    public function index(\Illuminate\Http\Request $request)
    {
        $barang = Barang::withTrashed()
            ->when($request->search, fn($q) => $q->where(function($q2) use ($request) {
                $q2->where('nama', 'like', "%{$request->search}%")
                   ->orWhere('kode', 'like', "%{$request->search}%");
            }))
            ->when($request->kategori, fn($q) => $q->where('kategori', $request->kategori))
            ->paginate($request->get('per_page', 15));
        return $this->successResponse($barang);
    }

    public function store(StoreBarangRequest $request)
    {
        $barang = Barang::create($request->validated());
        return $this->successResponse($barang, 'Barang baru berhasil ditambahkan', 201);
    }

    public function show($id)
    {
        $barang = Barang::findOrFail($id);
        return $this->successResponse($barang);
    }

    public function update(StoreBarangRequest $request, $id) // Reusing store request for simplicity in code limit, could be UpdateRequest
    {
        $barang = Barang::findOrFail($id);
        $barang->update($request->validated());
        return $this->successResponse($barang, 'Barang berhasil diperbarui');
    }

    public function destroy($id)
    {
        $barang = Barang::findOrFail($id);
        $barang->delete(); // automatically softDelete
        return $this->successResponse(null, 'Barang berhasil dihapus (Soft Delete)');
    }
}
