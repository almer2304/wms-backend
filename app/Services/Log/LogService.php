<?php

namespace App\Services\Log;

use App\Models\LogAktivitas;
use Illuminate\Support\Facades\Log;

class LogService
{
    public function log(int $userId, string $modul, string $aksi, string $keterangan, array $dataLama = [], array $dataBaru = [])
    {
        try {
            LogAktivitas::create([
                'user_id' => $userId,
                'modul' => $modul,
                'aksi' => $aksi,
                'keterangan' => $keterangan,
                'data_lama' => empty($dataLama) ? null : $dataLama,
                'data_baru' => empty($dataBaru) ? null : $dataBaru,
                'ip_address' => request()->ip()
            ]);
        } catch (\Exception $e) {
            Log::error("Gagal mencatat log aktivitas: " . $e->getMessage());
        }
    }
}