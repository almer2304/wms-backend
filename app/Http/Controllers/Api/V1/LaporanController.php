<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Laporan\LaporanService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class LaporanController extends Controller
{
    use ApiResponse;

    protected $laporanService;

    public function __construct(LaporanService $laporanService)
    {
        $this->laporanService = $laporanService;
    }

    public function dashboard()
    {
        return $this->successResponse($this->laporanService->getDashboardSummary(), 'Data Dashboard Berhasil Diambil');
    }

    public function barangMasuk(Request $request)
    {
        $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date'
        ]);

        return $this->successResponse(
            $this->laporanService->laporanBarangMasuk($request->start_date, $request->end_date),
            'Laporan Barang Masuk'
        );
    }

    public function barangKeluar(Request $request)
    {
        $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date'
        ]);

        return $this->successResponse(
            $this->laporanService->laporanBarangKeluar($request->start_date, $request->end_date),
            'Laporan Barang Keluar'
        );
    }

    public function stokSaatIni()
    {
        return $this->successResponse($this->laporanService->laporanStokSaatIni(), 'Laporan Stok Saat Ini');
    }

    public function mutasiStok(Request $request, $barangId)
    {
        $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date'
        ]);

        return $this->successResponse(
            $this->laporanService->laporanMutasiStok($barangId, $request->start_date, $request->end_date),
            'Laporan Mutasi Stok'
        );
    }

    public function grafik()
    {
        return $this->successResponse($this->laporanService->getGrafikPergerakan12Bulan(), 'Data Grafik Pergerakan 12 Bulan');
    }
}
