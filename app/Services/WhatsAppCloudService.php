<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppCloudService
{
    private function endpoint(): string
    {
        return 'https://graph.facebook.com/'.config('services.whatsapp.version', 'v25.0').'/'.config('services.whatsapp.phone_number_id').'/messages';
    }

    public function configured(): bool
    {
        return filled(config('services.whatsapp.token')) && filled(config('services.whatsapp.phone_number_id'));
    }

    public function sendText(string $to, string $message): bool
    {
        if (!$this->configured() || !config('services.whatsapp.allow_freeform', true)) {
            Log::info('WhatsApp text tidak dikirim: konfigurasi belum lengkap atau free-form dinonaktifkan.', ['to' => $to]);
            return false;
        }

        return $this->request([
            'messaging_product' => 'whatsapp', 'recipient_type' => 'individual',
            'to' => $this->normalizeNumber($to), 'type' => 'text',
            'text' => ['preview_url' => false, 'body' => $message],
        ]);
    }

    /** Kirim template utility yang sudah disetujui Meta (diperlukan untuk pesan bisnis di luar 24 jam). */
    public function sendTemplate(string $to, string $templateName, array $parameters = [], string $language = 'id'): bool
    {
        if (!$this->configured() || blank($templateName)) {
            Log::info('WhatsApp template belum dikirim; konfigurasi/template belum tersedia.', ['to' => $to, 'template' => $templateName]);
            return false;
        }

        $components = [];
        if ($parameters) {
            $components[] = ['type' => 'body', 'parameters' => array_map(fn ($value) => [
                'type' => 'text', 'text' => (string) $value,
            ], $parameters)];
        }

        return $this->request([
            'messaging_product' => 'whatsapp', 'to' => $this->normalizeNumber($to),
            'type' => 'template', 'template' => [
                'name' => $templateName,
                'language' => ['code' => $language],
                'components' => $components,
            ],
        ]);
    }

    public function sendOrderTemplate(string $to, string $templateName, array $parameters): bool
    {
        return $this->sendTemplate($to, $templateName, $parameters, config('services.whatsapp.template_language', 'id'));
    }

    private function request(array $payload): bool
    {
        try {
            $response = Http::withToken(config('services.whatsapp.token'))
                ->acceptJson()->asJson()->timeout(20)->post($this->endpoint(), $payload);
            if (!$response->successful()) {
                Log::error('WhatsApp Cloud API gagal mengirim pesan.', ['status' => $response->status(), 'response' => $response->json()]);
                return false;
            }
            Log::info('WhatsApp Cloud API message accepted.', ['message_id' => data_get($response->json(), 'messages.0.id')]);
            return true;
        } catch (\Throwable $exception) {
            Log::error('WhatsApp Cloud API exception.', ['message' => $exception->getMessage()]);
            return false;
        }
    }

    public function normalizeNumber(string $number): string
    {
        $number = preg_replace('/[^0-9]/', '', $number);
        if (str_starts_with($number, '0')) return '62'.substr($number, 1);
        if (str_starts_with($number, '8')) return '62'.$number;
        return $number;
    }
}
