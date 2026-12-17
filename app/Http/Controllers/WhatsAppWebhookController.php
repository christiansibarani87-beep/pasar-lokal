<?php

namespace App\Http\Controllers;

use App\Services\WhatsAppCloudService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WhatsAppWebhookController extends Controller
{
    /** Verifikasi dari Meta. Token wajib terkonfigurasi; token kosong tidak pernah diterima. */
    public function verify(Request $request)
    {
        $expected = (string) config('services.whatsapp.verify_token');

        // PHP mengubah "hub.mode" menjadi "hub_mode" pada query string; dukung keduanya.
        $mode = $request->query('hub_mode', $request->query('hub.mode'));
        $token = (string) $request->query('hub_verify_token', $request->query('hub.verify_token', ''));
        $challenge = (string) $request->query('hub_challenge', $request->query('hub.challenge', ''));

        if ($expected === '') {
            Log::error('WhatsApp webhook: WHATSAPP_VERIFY_TOKEN belum dikonfigurasi.');
            return response('Webhook belum dikonfigurasi', 503);
        }

        if ($mode === 'subscribe' && $token !== '' && hash_equals($expected, $token)) {
            return response($challenge, 200)->header('Content-Type', 'text/plain');
        }

        return response('Verifikasi webhook gagal', 403);
    }

    /** Pesan masuk. Wajib bertanda tangan valid (X-Hub-Signature-256) memakai APP_SECRET dari config. */
    public function receive(Request $request, WhatsAppCloudService $whatsapp)
    {
        $appSecret = (string) config('services.whatsapp.app_secret');
        if ($appSecret === '') {
            Log::error('WhatsApp webhook: WHATSAPP_APP_SECRET belum dikonfigurasi, permintaan ditolak.');
            return response()->json(['error' => 'Webhook belum dikonfigurasi'], 503);
        }

        $signature = (string) $request->header('X-Hub-Signature-256');
        $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $appSecret);
        if ($signature === '' || !hash_equals($expected, $signature)) {
            Log::warning('WhatsApp webhook: signature tidak valid.');
            return response()->json(['error' => 'Invalid signature'], 401);
        }

        foreach ((array) data_get($request->all(), 'entry', []) as $entry) {
            foreach ((array) data_get($entry, 'changes', []) as $change) {
                foreach ((array) data_get($change, 'value.messages', []) as $message) {
                    if (($message['type'] ?? '') !== 'text') {
                        continue;
                    }
                    $from = $message['from'] ?? null;
                    $text = trim((string) data_get($message, 'text.body', ''));
                    if (!$from || $text === '') {
                        continue;
                    }
                    $whatsapp->sendText($from, $this->replyFor($text));
                }
            }
        }

        return response()->json(['received' => true]);
    }

    private function replyFor(string $message): string
    {
        $text = mb_strtolower($message);
        if (preg_match('/\b(halo|hai|hello|hi|pagi|siang|sore|malam)\b/u', $text)) {
            return "Halo! Selamat datang di Pasar Lokal 👋\nAda yang bisa kami bantu?\n\nKetik:\n1. Produk\n2. Cara pesan\n3. Pembayaran\n4. Pengiriman\n5. Admin";
        }
        if (str_contains($text, 'produk') || preg_match('/^1$/', $text)) {
            return 'Kamu bisa melihat produk lokal dan kategori di website Pasar Lokal: '.rtrim(config('app.url'), '/')."\nPilih produk untuk melihat detail dan menghubungi penjual.";
        }
        if (str_contains($text, 'pesan') || preg_match('/^2$/', $text)) {
            return "Cara memesan:\n1. Buka website Pasar Lokal.\n2. Pilih produk.\n3. Tekan Beli Sekarang.\n4. Isi nomor HP, jumlah, dan alamat.\n5. Tekan Buat Pesanan.";
        }
        if (str_contains($text, 'bayar') || preg_match('/^3$/', $text)) {
            return 'Informasi pembayaran mengikuti kesepakatan dengan penjual. Hubungi penjual melalui tombol WhatsApp pada halaman produk.';
        }
        if (str_contains($text, 'kirim') || str_contains($text, 'antar') || preg_match('/^4$/', $text)) {
            return 'Informasi pengiriman dapat dikonfirmasi langsung kepada penjual. Buka detail produk di '.rtrim(config('app.url'), '/');
        }
        if (str_contains($text, 'admin') || preg_match('/^5$/', $text)) {
            $admin = config('services.whatsapp.admin_number');
            return $admin ? 'Silakan hubungi admin Pasar Lokal: https://wa.me/'.$admin : 'Silakan sampaikan pertanyaan atau kendala kamu di chat ini. Admin akan menindaklanjuti saat tersedia.';
        }
        return "Terima kasih sudah menghubungi Pasar Lokal. 😊\nKetik PRODUK, PESAN, PEMBAYARAN, PENGIRIMAN, atau ADMIN untuk bantuan.";
    }
}
