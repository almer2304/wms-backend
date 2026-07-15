<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Webhook\WebhookService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    use ApiResponse;

    protected $webhookService;

    public function __construct(WebhookService $webhookService)
    {
        $this->webhookService = $webhookService;
    }

    public function handleKasirSync(Request $request)
    {
        $validated = $request->validate([
            'order_id' => 'required|string',
            'items' => 'required|array',
            'items.*.sku' => 'required|string',
            'items.*.qty' => 'required|integer|min:1',
        ]);

        // Idempotency Check: Cegah proses ulang bila Kasir mengirimkan Event yang sama berturut-turut karena network timeout
        // Cache akan terkunci selama 7 hari berdasarkan ID Order dari kasir.
        $isFirstTime = \Illuminate\Support\Facades\Cache::add('webhook_kasir_' . $validated['order_id'], true, now()->addDays(7));
        
        if (!$isFirstTime) {
            return $this->successResponse(null, 'Webhook pesanan ini sudah pernah diproses sebelumnya (Idempotent Skip).');
        }

        try {
            $this->webhookService->prosesPenjualanKasir($validated);
            return $this->successResponse(null, 'Webhook processed successfully');
        } catch (\Exception $e) {
            // Hapus cache lock jika ternyata transaksi gagal sehingga kasir bisa melakukan retry
            \Illuminate\Support\Facades\Cache::forget('webhook_kasir_' . $validated['order_id']);
            return $this->errorResponse($e->getMessage(), 500);
        }
    }
}
