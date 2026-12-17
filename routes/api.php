<?php

use App\Http\Controllers\Api\AuthTokenController;
use App\Http\Controllers\Api\OrderApiController;
use App\Http\Controllers\Api\ProductApiController;
use App\Http\Controllers\GeoController;
use App\Http\Controllers\PaymentWebhookController;
use App\Http\Controllers\ShippingController;
use App\Http\Controllers\ShippingWebhookController;
use App\Http\Controllers\WhatsAppWebhookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API (prefix /api). Semua respons: { success, message, data, errors }.
|--------------------------------------------------------------------------
*/

Route::middleware('throttle:api')->group(function () {
    // Publik (hanya produk aktif).
    Route::get('/products', [ProductApiController::class, 'index']);
    Route::get('/products/{id}', [ProductApiController::class, 'show'])->whereNumber('id');
    Route::get('/sellers/{id}', [GeoController::class, 'seller'])->whereNumber('id');

    // Penerbitan token: batas ketat per email+IP.
    Route::post('/auth/token', [AuthTokenController::class, 'store'])->middleware('throttle:api-auth');

    Route::middleware('auth:sanctum')->group(function () {
        Route::delete('/auth/token', [AuthTokenController::class, 'destroy']);

        // Penjual
        Route::post('/products', [ProductApiController::class, 'store'])->middleware('can:access-seller');
        Route::match(['put', 'patch'], '/products/{id}', [ProductApiController::class, 'update'])->whereNumber('id')->middleware('can:access-seller');
        Route::delete('/products/{id}', [ProductApiController::class, 'destroy'])->whereNumber('id')->middleware('can:access-seller');

        // Pesanan (pembeli & penjual; kepemilikan diperiksa OrderPolicy)
        Route::get('/orders', [OrderApiController::class, 'index']);
        Route::get('/orders/{order}', [OrderApiController::class, 'show'])->whereNumber('order');
        Route::post('/orders/{order}/cancel', [OrderApiController::class, 'cancel'])->whereNumber('order');
        Route::patch('/orders/{order}/status', [OrderApiController::class, 'status'])->whereNumber('order')->middleware('can:access-seller');
        Route::patch('/orders/{order}/resi', [OrderApiController::class, 'resi'])->whereNumber('order')->middleware('can:access-seller');
        Route::get('/orders/{order}/tracking', [ShippingController::class, 'tracking'])->whereNumber('order');

        // Endpoint yang memanggil API berkuota/berbayar: rate limit lebih ketat.
        Route::middleware('throttle:external-api')->group(function () {
            Route::post('/orders/{order}/pay', [OrderApiController::class, 'pay'])->whereNumber('order')->middleware('can:access-buyer');
            Route::post('/shipping/rates', [ShippingController::class, 'rates'])->middleware('can:access-buyer');
            Route::get('/geo/geocode', [GeoController::class, 'geocode']);
            Route::get('/geo/distance', [GeoController::class, 'distance']);
        });
    });
});

/*
| Webhook penyedia eksternal: tanpa sesi/CSRF; keamanan lewat signature/secret + rate limit.
*/
Route::middleware('throttle:webhook')->prefix('webhooks')->group(function () {
    Route::post('/midtrans', [PaymentWebhookController::class, 'midtrans']);   // SHA512 signature_key
    Route::post('/biteship', [ShippingWebhookController::class, 'biteship']);  // header rahasia
});

// Meta WhatsApp Cloud API (GET verifikasi + POST pesan masuk, X-Hub-Signature-256).
Route::middleware('throttle:webhook')->group(function () {
    Route::get('/whatsapp/webhook', [WhatsAppWebhookController::class, 'verify']);
    Route::post('/whatsapp/webhook', [WhatsAppWebhookController::class, 'receive']);
});
