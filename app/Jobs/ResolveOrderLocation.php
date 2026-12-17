<?php

namespace App\Jobs;

use App\Models\Order;
use App\Services\GeoService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Melengkapi koordinat tujuan & jarak pesanan (best-effort; gagal tidak mengganggu pesanan). */
class ResolveOrderLocation implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public function __construct(public int $orderId)
    {
        $this->afterCommit();
    }

    public function handle(GeoService $geo): void
    {
        $order = Order::with('product.seller')->find($this->orderId);
        if (!$order || !$geo->configured()) {
            return;
        }

        $attrs = [];
        if ($order->latitude === null) {
            if ($point = $geo->geocode(trim($order->alamat.' '.$order->kode_pos))) {
                $attrs = ['latitude' => $point['lat'], 'longitude' => $point['lng']];
            }
        }

        $lat = $attrs['latitude'] ?? $order->latitude;
        $lng = $attrs['longitude'] ?? $order->longitude;
        $seller = $order->product?->seller;

        if ($lat !== null && $seller?->latitude !== null && $order->jarak_km === null) {
            $attrs['jarak_km'] = $geo->distance((float) $seller->latitude, (float) $seller->longitude, (float) $lat, (float) $lng)['km'];
        }

        if ($attrs) {
            $order->update($attrs);
        }
    }
}
