<?php

namespace App\Services\Webhook;

use App\Models\WebhookLog;
use App\Models\Barang;
use App\Services\Inventory\StockService;
use App\Models\BarangKeluar;
use Illuminate\Support\Facades\DB;
use Exception;

class WebhookService
{
    protected $stockService;

    public function __construct(StockService $stockService)
    {
        $this->stockService = $stockService;
    }

    public function prosesPenjualanKasir(array $payload)
    {
        $webhookLog = WebhookLog::create([
            'event' => 'kasir_penjualan',
            'payload' => $payload,
        ]);

        try {
            DB::transaction(function () use ($payload) {
                $barangKeluar = BarangKeluar::create([
                    'user_id' => 1, // User Sistem
                    'nomor_referensi' => 'KASIR-' . $payload['order_id'],
                    'jenis' => 'penjualan',
                    'tanggal_keluar' => date('Y-m-d'),
                    'status' => 'selesai',
                    'keterangan' => 'Penjualan Otomatis dari Kasir'
                ]);

                foreach ($payload['items'] as $item) {
                    $barang = Barang::where('kode', $item['sku'])->firstOrFail();
                    
                    $barangKeluar->detail()->create([
                        'barang_id' => $barang->id,
                        'jumlah' => $item['qty'],
                        'harga_satuan' => 0, 
                    ]);

                    $this->stockService->kurangiStok(
                        $barang, 
                        $item['qty'], 
                        $barangKeluar, 
                        "Sync Kasir: {$payload['order_id']}"
                    );
                }
            });

            $webhookLog->update(['status_kode' => 200, 'response' => 'Sukses']);
            return true;

        } catch (Exception $e) {
            $webhookLog->update(['status_kode' => 500, 'response' => $e->getMessage()]);
            throw $e;
        }
    }
}
