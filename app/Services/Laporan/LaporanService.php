<?php

namespace App\Services\Laporan;

use App\Models\Barang;
use App\Models\BarangMasuk;
use App\Models\BarangKeluar;
use App\Models\TransaksiStok;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class LaporanService
{
    public function getDashboardSummary()
    {
        $today = Carbon::today();
        
        $totalBarang = Barang::count();
        $nilaiStok = Barang::select(DB::raw('SUM(stok_saat_ini * harga_beli) as total_nilai'))->value('total_nilai');
        $stokKritis = Barang::whereColumn('stok_saat_ini', '<=', 'stok_minimum')->count();
        $masukHariIni = BarangMasuk::whereDate('tanggal_masuk', $today)->where('status', 'selesai')->count();
        $keluarHariIni = BarangKeluar::whereDate('tanggal_keluar', $today)->where('status', 'selesai')->count();

        return [
            'total_barang' => $totalBarang,
            'nilai_stok' => (float) $nilaiStok,
            'stok_kritis' => $stokKritis,
            'transaksi_hari_ini' => [
                'masuk' => $masukHariIni,
                'keluar' => $keluarHariIni
            ]
        ];
    }

    public function laporanBarangMasuk($startDate, $endDate)
    {
        // Fitur Optimasi Laporan dengan Eager Loading
        return BarangMasuk::with(['supplier', 'detail.barang'])
            ->whereBetween('tanggal_masuk', [$startDate, $endDate])
            ->where('status', 'selesai')
            ->orderBy('tanggal_masuk', 'desc')
            ->get();
    }

    public function laporanBarangKeluar($startDate, $endDate)
    {
        return BarangKeluar::with(['detail.barang'])
            ->whereBetween('tanggal_keluar', [$startDate, $endDate])
            ->where('status', 'selesai')
            ->orderBy('tanggal_keluar', 'desc')
            ->get();
    }

    public function laporanStokSaatIni()
    {
        return Barang::select('kode', 'nama', 'kategori', 'stok_saat_ini', 'stok_minimum')
            ->orderBy('stok_saat_ini', 'asc')
            ->get()->map(function($item) {
                $item->status = $item->stok_saat_ini <= $item->stok_minimum ? 'Kritis' : 'Aman';
                return $item;
            });
    }

    public function laporanMutasiStok($barangId, $startDate, $endDate)
    {
        return TransaksiStok::with('referensi')
            ->where('barang_id', $barangId)
            ->whereBetween('created_at', [
                Carbon::parse($startDate)->startOfDay(), 
                Carbon::parse($endDate)->endOfDay()
            ])
            ->orderBy('created_at', 'asc')
            ->get();
    }

    public function getGrafikPergerakan12Bulan()
    {
        $months = collect(range(0, 11))->map(function($i) {
            return Carbon::now()->subMonths($i)->format('Y-m');
        })->reverse()->values();

        $pergerakan = [];

        foreach ($months as $month) {
            $masuk = TransaksiStok::where('jenis_transaksi', 'masuk')
                ->whereRaw("DATE_FORMAT(created_at, '%Y-%m') = ?", [$month])
                ->sum('jumlah');

            $keluar = TransaksiStok::where('jenis_transaksi', 'keluar')
                ->whereRaw("DATE_FORMAT(created_at, '%Y-%m') = ?", [$month])
                ->sum('jumlah');

            $pergerakan[] = [
                'bulan' => $month,
                'masuk' => (int) $masuk,
                'keluar' => (int) abs($keluar),
            ];
        }

        return $pergerakan;
    }
}