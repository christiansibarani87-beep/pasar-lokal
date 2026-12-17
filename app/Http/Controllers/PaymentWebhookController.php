<?php

namespace App\Http\Controllers;

use App\Http\Responses\ApiResponse;
use App\Services\MidtransService;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaymentWebhookController extends Controller
{
    /** Notifikasi HTTP Midtrans. Wajib bersignature valid; pemrosesan idempoten. */
    public function midtrans(Request $request, MidtransService $midtrans, PaymentService $payments)
    {
        if (!$midtrans->configured()) {
            Log::error('Webhook Midtrans: MIDTRANS_SERVER_KEY belum dikonfigurasi.');

            return ApiResponse::error('Webhook belum dikonfigurasi.', 503);
        }

        $payload = $request->json()->all() ?: $request->all();

        if (!$midtrans->verifySignature($payload)) {
            Log::warning('Webhook Midtrans: signature tidak valid.', ['ip' => $request->ip()]);

            return ApiResponse::error('Signature tidak valid.', 403);
        }

        try {
            $result = $payments->handleNotification($payload);
        } catch (\Throwable $e) {
            Log::error('Webhook Midtrans gagal diproses.', ['error' => $e->getMessage()]);

            return ApiResponse::error('Gagal memproses notifikasi.', 500); // Midtrans akan mengirim ulang
        }

        return ApiResponse::success(['result' => $result], 'Notifikasi diterima.');
    }
}
