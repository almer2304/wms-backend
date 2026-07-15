<?php

namespace App\Services\Notifikasi;

use App\Models\Notifikasi;
use App\Models\User;
use App\Models\Barang;

class NotifikasiService
{
    public function kirimPeringatanStok(Barang $barang)
    {
        $admins = User::where('peran', 'admin')->where('status_aktif', true)->get();
        
        $pesan = "Stok barang {$barang->nama} ({$barang->kode}) saat ini mencapai batas minimum. " .
                 "Sisa stok: {$barang->stok_saat_ini}. Mohon lakukan restock.";
                  
        foreach ($admins as $admin) {
            Notifikasi::create([
                'user_id' => $admin->id,
                'judul' => 'Peringatan Stok Kritis',
                'pesan' => $pesan,
                'sudah_dibaca' => false,
            ]);
        }
    }
}