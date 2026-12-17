<?php

namespace App\Jobs;

use App\Models\Order;
use App\Services\OrderNotifier;
use App\Services\ShippingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Memesan kurir di Biteship setelah pesanan ditandai "Dikirim" tanpa resi manual. */
class BookBiteshipShipment implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public int $orderId)
    {
        $this->afterCommit();
    }

    /** @return array<int,int> */
    public function backoff(): array
    {
        return [60, 300];
    }

    public function handle(ShippingService $shipping, OrderNotifier $notifier): void
    {
        $order = Order::find($this->orderId);
        if (!$order || $order->status !== 'Dikirim' || $order->shipping_ref) {
            return; // sudah dipesan / bukan lagi tahap dikirim: idempoten
        }

        $order->update($shipping->book($order));

        if ($order->resi) {
            $notifier->statusChanged($order->fresh());
        }
    }

    public function failed(Throwable $e): void
    {
        Log::error('Pemesanan kurir Biteship gagal permanen. Isi resi manual.', ['order' => $this->orderId, 'error' => $e->getMessage()]);
    }
}
