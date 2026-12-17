<?php

namespace App\Services;

use App\Exceptions\ExternalServiceException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** Klien tipis Midtrans Snap. Kunci hanya dibaca dari config/services.php (.env). */
class MidtransService
{
    public function configured(): bool
    {
        return filled(config('services.midtrans.server_key'));
    }

    private function production(): bool
    {
        return (bool) config('services.midtrans.is_production');
    }

    private function snapUrl(): string
    {
        return $this->production()
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }

    private function apiUrl(): string
    {
        return $this->production() ? 'https://api.midtrans.com/v2' : 'https://api.sandbox.midtrans.com/v2';
    }

    private function http()
    {
        // Basic auth: server key sebagai username, password kosong.
        return Http::withBasicAuth((string) config('services.midtrans.server_key'), '')->acceptJson()->asJson()->timeout(20);
    }

    /** @return array{token:string, redirect_url:string} */
    public function createSnapTransaction(array $payload): array
    {
        if (!$this->configured()) {
            throw new ExternalServiceException('Pembayaran online belum diaktifkan.', 503);
        }

        try {
            $response = $this->http()->post($this->snapUrl(), $payload);
        } catch (\Throwable $e) {
            Log::error('Midtrans tidak dapat dihubungi.', ['error' => $e->getMessage()]);
            throw new ExternalServiceException('Layanan pembayaran sedang tidak dapat dihubungi. Coba lagi nanti.', 503);
        }

        if (!$response->successful() || !$response->json('redirect_url')) {
            Log::error('Midtrans menolak pembuatan transaksi.', ['status' => $response->status(), 'body' => $response->json()]);
            throw new ExternalServiceException('Pembayaran tidak dapat dibuat saat ini. Coba lagi nanti.', 502);
        }

        return ['token' => (string) $response->json('token'), 'redirect_url' => (string) $response->json('redirect_url')];
    }

    /** Signature = SHA512(order_id + status_code + gross_amount + server_key), dibandingkan timing-safe. */
    public function verifySignature(array $n): bool
    {
        $key = (string) config('services.midtrans.server_key');
        $given = (string) ($n['signature_key'] ?? '');
        if ($key === '' || $given === '' || !isset($n['order_id'], $n['status_code'], $n['gross_amount'])) {
            return false;
        }

        $expected = hash('sha512', $n['order_id'].$n['status_code'].$n['gross_amount'].$key);

        return hash_equals($expected, $given);
    }

    /** Membatalkan transaksi yang belum dibayar (best-effort). */
    public function cancel(string $reference): bool
    {
        if (!$this->configured()) {
            return false;
        }
        try {
            return $this->http()->post($this->apiUrl().'/'.rawurlencode($reference).'/cancel')->successful();
        } catch (\Throwable $e) {
            Log::warning('Pembatalan transaksi Midtrans gagal.', ['reference' => $reference, 'error' => $e->getMessage()]);

            return false;
        }
    }
}
