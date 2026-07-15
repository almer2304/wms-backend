<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\BarangMasuk\StoreBarangMasukRequest;
use App\Models\BarangMasuk;
use App\Services\Inventory\BarangMasukService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class BarangMasukController extends Controller
{
    use ApiResponse;

    protected $barangMasukService;

    public function __construct(BarangMasukService $barangMasukService)
    {
        $this->barangMasukService = $barangMasukService;
    }

    public function index(Request $request)
    {
        $query = BarangMasuk::with(['supplier', 'user']);

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }
        if ($request->search) {
            $query->where('nomor_referensi', 'like', "%{$request->search}%");
        }
        if ($request->has('tanggal_awal') && $request->has('tanggal_akhir')) {
            $query->whereBetween('tanggal_masuk', [$request->tanggal_awal, $request->tanggal_akhir]);
        }

        return $this->successResponse($query->paginate(15));
    }

    public function show($id)
    {
        $barangMasuk = BarangMasuk::with(['supplier', 'user', 'detail.barang'])->findOrFail($id);
        return $this->successResponse($barangMasuk);
    }

    public function store(StoreBarangMasukRequest $request)
    {
        $data = $request->only(['supplier_id', 'nomor_referensi', 'tanggal_masuk', 'keterangan']);
        $details = $request->input('details');
        
        $barangMasuk = $this->barangMasukService->create($data, $details, $request->user()->id);

        return $this->successResponse($barangMasuk, 'Draft Barang Masuk berhasil dibuat', 201);
    }

    public function commit($id, Request $request)
    {
        $barangMasuk = BarangMasuk::with('detail.barang')->findOrFail($id);
        
        $committedBM = $this->barangMasukService->commit($barangMasuk, $request->user()->id);

        return $this->successResponse($committedBM, 'Barang Masuk diselesaikan dan stok diperbarui');
    }
}
