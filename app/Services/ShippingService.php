<?php

namespace App\Services;

use App\Exceptions\ExternalServiceException;
use App\Models\Order;
use App\Models\WebhookEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** Integrasi Biteship: tarif, pemesanan kurir, pelacakan, dan webhook status. */
class ShippingService
{
    public function configured(): bool
    {
        return filled(config('services.biteship.api_key'));
    }

    private function http()
    {
        return Http::withToken((string) config('services.biteship.api_key'))->acceptJson()->asJson()->timeout(20);
    }

    private function base(): string
    {
        return rtrim((string) config('services.biteship.base_url'), '/');
    }

    /**
     * Opsi kurir & ongkir.
     * @param array{postal_code?:?string,lat?:?float,lng?:?float} $origin
     * @param array{postal_code?:?string,lat?:?float,lng?:?float} $destination
     * @return list<array{courier_code:string,courier_name:string,service_code:string,service_name:string,label:string,price:int,estimate:string}>
     */
    public function rates(array $origin, array $destination, int $weightGram, int $itemValue): array
    {
        if (!$this->configured()) {
            throw new ExternalServiceException('Perhitungan ongkir belum diaktifkan.', 503);
        }

        $payload = ['couriers' => (string) config('services.biteship.couriers'), 'items' => [[
            'name' => 'Pesanan PasarLokal',
            'value' => max(0, $itemValue),
            'weight' => max(1, $weightGram), // gram
            'quantity' => 1,
        ]]];

        if (filled($origin['postal_code'] ?? null) && filled($destination['postal_code'] ?? null)) {
            $payload += ['origin_postal_code' => (int) $origin['postal_code'], 'destination_postal_code' => (int) $destination['postal_code']];
        } elseif (isset($origin['lat'], $origin['lng'], $destination['lat'], $destination['lng'])) {
            $payload += [
                'origin_latitude' => (float) $origin['lat'], 'origin_longitude' => (float) $origin['lng'],
                'destination_latitude' => (float) $destination['lat'], 'destination_longitude' => (float) $destination['lng'],
            ];
        } else {
            throw new ExternalServiceException('Kode pos asal (penjual) atau tujuan belum lengkap.', 422);
        }

        $key = 'ship:rates:'.md5(json_encode($payload));

        return Cache::remember($key, now()->addMinutes(10), function () use ($payload) {
            try {
                $res = $this->http()->post($this->base().'/rates/couriers', $payload);
            } catch (\Throwable $e) {
                Log::error('Biteship tidak dapat dihubungi.', ['error' => $e->getMessage()]);
                throw new ExternalServiceException('Layanan ongkir sedang tidak dapat dihubungi. Coba lagi nanti.', 503);
            }

            if (!$res->successful()) {
                $status = $res->status();
                $reason = trim((string) ($res->json('error') ?? $res->json('message') ?? ''));
                Log::error('Biteship menolak permintaan tarif.', ['status' => $status, 'body' => $res->json() ?? $res->body()]);

                throw new ExternalServiceException(
                    $this->rejectionMessage($status, $reason),
                    match (true) { $status === 400 => 422, $status === 429 => 429, default => 502 },
                );
            }

            return collect($res->json('pricing', []))
                ->filter(fn ($p) => is_numeric($p['price'] ?? null))
                ->map(function ($p) {
                    $service = (string) ($p['courier_service_code'] ?? $p['type'] ?? '');
                    $estimate = (string) ($p['duration'] ?? trim(($p['shipment_duration_range'] ?? '').' '.($p['shipment_duration_unit'] ?? '')));

                    return [
                        'courier_code' => (string) ($p['courier_code'] ?? ''),
                        'courier_name' => (string) ($p['courier_name'] ?? ''),
                        'service_code' => $service,
                        'service_name' => (string) ($p['courier_service_name'] ?? $service),
                        'label' => trim(($p['courier_name'] ?? '').' - '.($p['courier_service_name'] ?? $service)),
                        'price' => (int) round((float) $p['price']),
                        'estimate' => $estimate,
                    ];
                })
                ->filter(fn ($o) => $o['courier_code'] !== '' && $o['service_code'] !== '')
                ->sortBy('price')->values()->all();
        });
    }

    /** Pesan yang sesuai penyebab. Detail asli Biteship hanya ditampilkan saat APP_DEBUG=true (tidak bocor di produksi). */
    private function rejectionMessage(int $status, string $reason): string
    {
        $message = match (true) {
            in_array($status, [401, 403], true) => 'Layanan ongkir belum dapat dipakai (kunci Biteship tidak valid atau tidak punya izin). Hubungi penjual atau admin.',
            in_array($status, [400, 422], true) => 'Ongkir tidak dapat dihitung untuk kode pos ini. Periksa kembali kode pos tujuan.',
            $status === 429 => 'Terlalu banyak permintaan ongkir. Coba lagi sebentar lagi.',
            $status >= 500 => 'Layanan ongkir Biteship sedang gangguan. Coba lagi nanti.',
            default => 'Ongkir tidak dapat dihitung untuk alamat ini.',
        };

        if (config('app.debug')) {
            $message .= ' [Biteship '.$status.($reason !== '' ? ': '.$reason : '').']';
        }

        return $message;
    }

    /** Mencari satu opsi pada hasil tarif (dipakai server untuk menghitung ulang ongkir, bukan percaya klien). */
    public function pick(array $rates, string $courier, string $service): ?array
    {
        return collect($rates)->first(fn ($r) => strcasecmp($r['courier_code'], $courier) === 0 && strcasecmp($r['service_code'], $service) === 0);
    }

    /** Memesan kurir di Biteship untuk pesanan ini. Mengembalikan data yang disimpan. */
    public function book(Order $order): array
    {
        $order->loadMissing('product.seller', 'buyer');
        $seller = $order->product?->seller;

        if (!$this->configured()) {
            throw new ExternalServiceException('Biteship belum dikonfigurasi.', 503);
        }
        if (!$order->kurir || !$order->layanan) {
            throw new ExternalServiceException('Pesanan ini tidak memiliki pilihan kurir.', 422);
        }
        if (!$seller?->kode_pos || !$order->kode_pos) {
            throw new ExternalServiceException('Kode pos asal atau tujuan belum lengkap.', 422);
        }

        $payload = [
            'shipper_contact_name' => $seller->nama_tampil,
            'shipper_contact_phone' => $seller->whatsapp_phone ?: $order->nomor_hp,
            'shipper_organization' => $seller->nama_tampil,
            'origin_contact_name' => $seller->nama_tampil,
            'origin_contact_phone' => $seller->whatsapp_phone ?: $order->nomor_hp,
            'origin_address' => $seller->lokasi ?: $seller->nama_tampil,
            'origin_postal_code' => (int) $seller->kode_pos,
            'destination_contact_name' => $order->nama_pembeli,
            'destination_contact_phone' => $order->nomor_hp,
            'destination_address' => $order->alamat,
            'destination_postal_code' => (int) $order->kode_pos,
            'courier_company' => $order->kurir,
            'courier_type' => $order->layanan,
            'delivery_type' => 'now',
            'order_note' => 'Pesanan PasarLokal #'.$order->id,
            'metadata' => ['pasarlokal_order_id' => $order->id],
            'items' => [[
                'name' => $order->product?->nama_produk ?? 'Produk',
                'value' => (int) round((float) $order->total_harga),
                'weight' => max(1, (int) ($order->product?->berat_gram ?? config('pasarlokal.shipping.default_weight_gram')) * $order->jumlah),
                'quantity' => 1,
            ]],
        ];

        try {
            $res = $this->http()->post($this->base().'/orders', $payload);
        } catch (\Throwable $e) {
            throw new ExternalServiceException('Biteship tidak dapat dihubungi: '.$e->getMessage(), 503);
        }
        if (!$res->successful() || !$res->json('id')) {
            Log::error('Biteship menolak pemesanan kurir.', ['order' => $order->id, 'status' => $res->status(), 'body' => $res->json()]);
            throw new ExternalServiceException('Pemesanan kurir ditolak Biteship.', 502);
        }

        return [
            'shipping_ref' => (string) $res->json('id'),
            'resi' => $res->json('courier.waybill_id') ?: null,
            'shipping_status' => (string) ($res->json('status') ?: 'confirmed'),
        ];
    }

    /**
     * Riwayat pelacakan. Memakai data kurir bila resi ada; selalu menyertakan status lokal.
     * @return array{status:?string, resi:?string, courier:?string, history:array}
     */
    public function track(Order $order): array
    {
        $result = ['status' => $order->shipping_status, 'resi' => $order->resi, 'courier' => $order->kurir_label, 'history' => []];

        if (!$this->configured() || !$order->resi || !$order->kurir || $order->hasInternalResi()) {
            return $result;
        }

        $key = 'ship:track:'.$order->id.':'.$order->resi;

        return Cache::remember($key, now()->addMinutes(5), function () use ($order, $result) {
            try {
                $res = $this->http()->get($this->base().'/trackings/'.rawurlencode($order->resi).'/couriers/'.rawurlencode($order->kurir));
            } catch (\Throwable $e) {
                Log::warning('Tracking Biteship gagal.', ['error' => $e->getMessage()]);

                return $result;
            }
            if (!$res->successful()) {
                return $result;
            }

            $result['status'] = $res->json('status') ?: $result['status'];
            $result['history'] = collect($res->json('history', []))->map(fn ($h) => [
                'status' => $h['status'] ?? null,
                'note' => $h['note'] ?? null,
                'time' => $h['updated_at'] ?? null,
            ])->values()->all();

            return $result;
        });
    }

    /** Header rahasia wajib cocok (diatur di dashboard Biteship: Headers Signature Key & Secret). */
    public function verifyWebhook(Request $request): bool
    {
        $header = (string) config('services.biteship.webhook_header');
        $secret = (string) config('services.biteship.webhook_secret');
        $given = (string) $request->header($header, '');

        return $header !== '' && $secret !== '' && $given !== '' && hash_equals($secret, $given);
    }

    /** @return string updated|duplicate|ignored */
    public function handleWebhook(array $p): string
    {
        $event = (string) ($p['event'] ?? '');
        $biteshipId = (string) ($p['order_id'] ?? '');
        if (!in_array($event, ['order.status', 'order.waybill_id', 'order.price'], true) || $biteshipId === '') {
            return 'ignored';
        }

        $order = Order::where('shipping_ref', $biteshipId)->first();
        if (!$order) {
            Log::info('Webhook Biteship untuk order tidak dikenal diabaikan.', ['order_id' => $biteshipId]);

            return 'ignored';
        }

        $key = implode('|', [$event, $biteshipId, $p['status'] ?? '-', $p['courier_waybill_id'] ?? '-', $p['price'] ?? '-']);
        if (!WebhookEvent::remember('biteship', $key, $p)) {
            return 'duplicate';
        }

        try {
            return $this->apply($order, $event, $p);
        } catch (\Throwable $e) {
            WebhookEvent::forget('biteship', $key);
            throw $e;
        }
    }

    private function apply(Order $order, string $event, array $p): string
    {
        $resiChanged = false;
        $status = $p['status'] ?? null;

        DB::transaction(function () use ($order, $event, $p, $status, &$resiChanged) {
            $locked = Order::lockForUpdate()->findOrFail($order->id);
            $attrs = [];

            if (filled($p['courier_waybill_id'] ?? null) && $locked->resi !== $p['courier_waybill_id']) {
                $attrs['resi'] = (string) $p['courier_waybill_id'];
                $resiChanged = true;
            }
            if ($event !== 'order.price' && filled($status)) {
                $attrs['shipping_status'] = (string) $status;
            }
            if ($attrs) {
                $locked->update($attrs);
            }
        });

        $fresh = Order::find($order->id);

        if ($status === 'delivered') {
            app(OrderService::class)->completeBySystem($fresh); // Dikirim -> Selesai + notifikasi
        } elseif ($resiChanged && $fresh->status === 'Dikirim') {
            app(OrderNotifier::class)->statusChanged($fresh); // kabari pembeli: resi tersedia
        }

        return 'updated';
    }
}
