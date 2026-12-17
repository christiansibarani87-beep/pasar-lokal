<?php

namespace App\Http\Controllers;

use App\Http\Responses\ApiResponse;
use App\Services\ShippingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ShippingWebhookController extends Controller
{
    /** Webhook Biteship (order.status, order.waybill_id, order.price). Dilindungi header rahasia. */
    public function biteship(Request $request, ShippingService $shipping)
    {
        if (blank(config('services.biteship.webhook_secret'))) {
            Log::error('Webhook Biteship: BITESHIP_WEBHOOK_SECRET belum dikonfigurasi.');

            return ApiResponse::error('Webhook belum dikonfigurasi.', 503);
        }

        if (!$shipping->verifyWebhook($request)) {
            Log::warning('Webhook Biteship: header rahasia tidak valid.', ['ip' => $request->ip()]);

            return ApiResponse::error('Tidak berwenang.', 401);
        }

        try {
            $result = $shipping->handleWebhook($request->json()->all() ?: $request->all());
        } catch (\Throwable $e) {
            Log::error('Webhook Biteship gagal diproses.', ['error' => $e->getMessage()]);

            return ApiResponse::error('Gagal memproses webhook.', 500);
        }

        return ApiResponse::success(['result' => $result], 'Webhook diterima.');
    }
}
