<?php

namespace App\Jobs;

use App\Services\WhatsAppCloudService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Mengirim satu pesan WhatsApp di luar siklus request. Dicoba sebagai pesan biasa
 * (jendela 24 jam); bila gagal dan template tersedia, memakai template Meta.
 * Gagal sementara (API down/limit) di-retry dengan backoff.
 */
class SendWhatsAppMessage implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    public function __construct(
        public string $to,
        public string $text,
        public ?string $template = null,
        public array $params = [],
    ) {
        $this->afterCommit();
    }

    /** @return array<int, int> detik */
    public function backoff(): array
    {
        return [30, 120, 600];
    }

    public function handle(WhatsAppCloudService $whatsapp): void
    {
        if (!$whatsapp->configured()) {
            Log::info('WhatsApp dilewati: kredensial belum dikonfigurasi.', ['to' => $this->mask($this->to)]);

            return; // bukan kegagalan sementara; tidak perlu retry
        }

        $sent = $whatsapp->sendText($this->to, $this->text);

        if (!$sent && filled($this->template)) {
            $sent = $whatsapp->sendOrderTemplate($this->to, $this->template, $this->params);
        }

        if (!$sent) {
            throw new RuntimeException('Pengiriman WhatsApp gagal, akan dicoba ulang.');
        }
    }

    public function failed(Throwable $e): void
    {
        Log::error('Pengiriman WhatsApp gagal permanen.', ['to' => $this->mask($this->to), 'error' => $e->getMessage()]);
    }

    private function mask(string $number): string
    {
        return substr($number, 0, 4).str_repeat('*', max(strlen($number) - 6, 0)).substr($number, -2);
    }
}
