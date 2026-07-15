<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\PenyesuaianStok;
use App\Services\Inventory\AdjustmentService;
use App\Http\Requests\Adjustment\StorePenyesuaianRequest;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class AdjustmentController extends Controller
{
    use ApiResponse;

    protected $adjustmentService;

    public function __construct(AdjustmentService $adjustmentService)
    {
        $this->adjustmentService = $adjustmentService;
    }

    public function index(Request $request)
    {
        $query = PenyesuaianStok::with('user');
        if ($request->has('status')) $query->where('status', $request->status);
        if ($request->search) {
            $query->where('nomor_referensi', 'like', "%{$request->search}%");
        }
        return $this->successResponse($query->paginate(15));
    }

    public function show($id)
    {
        $penyesuaian = PenyesuaianStok::with(['user', 'detail.barang'])->findOrFail($id);
        return $this->successResponse($penyesuaian);
    }

    public function store(StorePenyesuaianRequest $request)
    {
        $data = $request->only(['nomor_referensi', 'tanggal_penyesuaian', 'keterangan']);
        $details = $request->input('details');
        
        $penyesuaian = $this->adjustmentService->create($data, $details, $request->user()->id);

        return $this->successResponse($penyesuaian, 'Draft Penyesuaian Stok berhasil dibuat', 201);
    }

    public function commit($id, Request $request)
    {
        $penyesuaian = PenyesuaianStok::with('detail.barang')->findOrFail($id);
        $committedAdj = $this->adjustmentService->commit($penyesuaian, $request->user()->id);
        return $this->successResponse($committedAdj, 'Penyesuaian Stok diselesaikan');
    }
}
