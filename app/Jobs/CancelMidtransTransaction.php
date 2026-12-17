<?php

namespace App\Jobs;

use App\Services\MidtransService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Menutup tautan bayar yang masih terbuka setelah pesanan dibatalkan (best-effort, di-queue). */
class CancelMidtransTransaction implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public string $reference)
    {
        $this->afterCommit();
    }

    public function handle(MidtransService $midtrans): void
    {
        $midtrans->cancel($this->reference);
    }
}
