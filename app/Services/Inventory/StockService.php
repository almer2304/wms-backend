<?php

namespace App\Services\Inventory;

use App\Models\Barang;
use Illuminate\Database\Eloquent\Model;
use App\Services\Notifikasi\NotifikasiService;
use Exception;

class StockService
{
    protected $notifikasiService;

    public function __construct(NotifikasiService $notifikasiService)
    {
        $this->notifikasiService = $notifikasiService;
    }
    
    protected function mutateStok(int $barang_id, int $jumlah_perubahan, string $jenis, Model $referensi, string $keterangan = null)
    {
        $barang = Barang::lockForUpdate()->findOrFail($barang_id);
        
        $stokAwal = $barang->stok_saat_ini;
        $stokAkhir = $stokAwal + $jumlah_perubahan;
    
        if ($stokAkhir < 0) {
            throw new Exception("Stok tidak mencukupi untuk barang {$barang->nama}");
        }
    
        $barang->update(['stok_saat_ini' => $stokAkhir]);
    
        $transaksi = $barang->transaksi_stok()->create([
            'referensi_type' => get_class($referensi),
            'referensi_id' => $referensi->id,
            'jenis_transaksi' => $jenis,
            'jumlah' => $jumlah_perubahan,
            'stok_awal' => $stokAwal,
            'stok_akhir' => $stokAkhir,
            'keterangan' => $keterangan,
        ]);
    
        if ($stokAkhir <= $barang->stok_minimum) {
            $this->notifikasiService->kirimPeringatanStok($barang);
        }
    
        return $transaksi;
    }
    public function tambahStok(Barang $barang, int $jumlah, Model $referensi, string $keterangan = null)
    {
        return $this->mutateStok($barang->id, $jumlah, 'masuk', $referensi, $keterangan);
    }

    public function kurangiStok(Barang $barang, int $jumlah, Model $referensi, string $keterangan = null)
    {
        return $this->mutateStok($barang->id, -$jumlah, 'keluar', $referensi, $keterangan);
    }
    
    public function sesuaikanStok(Barang $barang, int $jumlah_fisik, Model $referensi, string $keterangan = null)
    {
         $barangTerlock = Barang::lockForUpdate()->findOrFail($barang->id);
         $selisih = $jumlah_fisik - $barangTerlock->stok_saat_ini;
         
         if ($selisih != 0) {
             $jenis = $selisih > 0 ? 'penyesuaian' : 'penyesuaian'; // both mapped as penyesuaian
             return $this->mutateStok($barangTerlock->id, $selisih, 'penyesuaian', $referensi, $keterangan);
         }
         return null;
    }

}