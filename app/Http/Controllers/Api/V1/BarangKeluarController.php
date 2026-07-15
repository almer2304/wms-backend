<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\BarangKeluar;
use App\Services\Inventory\BarangKeluarService;
use App\Http\Requests\BarangKeluar\StoreBarangKeluarRequest;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class BarangKeluarController extends Controller
{
    use ApiResponse;

    protected $barangKeluarService;

    public function __construct(BarangKeluarService $barangKeluarService)
    {
        $this->barangKeluarService = $barangKeluarService;
    }

    public function index(Request $request)
    {
        $query = BarangKeluar::with('user');
        if ($request->has('status')) $query->where('status', $request->status);
        if ($request->search) {
            $query->where('nomor_referensi', 'like', "%{$request->search}%");
        }
        return $this->successResponse($query->paginate(15));
    }

    public function show($id)
    {
        $barangKeluar = BarangKeluar::with(['user', 'detail.barang'])->findOrFail($id);
        return $this->successResponse($barangKeluar);
    }

    public function store(StoreBarangKeluarRequest $request)
    {
        $data = $request->only(['nomor_referensi', 'jenis', 'tanggal_keluar', 'keterangan']);
        $details = $request->input('details');
        
        $barangKeluar = $this->barangKeluarService->create($data, $details, $request->user()->id);

        return $this->successResponse($barangKeluar, 'Draft Barang Keluar berhasil dibuat', 201);
    }

    public function commit($id, Request $request)
    {
        $barangKeluar = BarangKeluar::with('detail.barang')->findOrFail($id);
        $committedBK = $this->barangKeluarService->commit($barangKeluar, $request->user()->id);
        return $this->successResponse($committedBK, 'Barang Keluar diselesaikan dan stok dikurangi');
    }
}
