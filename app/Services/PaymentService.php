<?php

namespace App\Services;

use App\Exceptions\ExternalServiceException;
use App\Exceptions\OrderException;
use App\Models\Order;
use App\Models\WebhookEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PaymentService
{
    /** Urutan "kemajuan" status; status tidak boleh mundur (notifikasi Midtrans bisa datang tidak berurutan). */
    private const RANK = ['unpaid' => 0, 'pending' => 1, 'failed' => 2, 'expired' => 2, 'paid' => 3, 'refund_pending' => 4, 'refunded' => 4];

    public function __construct(
        private MidtransService $midtrans,
        private OrderService $orders,
        private OrderNotifier $notifier,
    ) {
    }

    public function enabled(): bool
    {
        return $this->midtrans->configured();
    }

    /**
     * Membuat transaksi Snap (atau memakai ulang yang masih berlaku) untuk satu pesanan.
     * @return array{redirect_url:string, reference:string, reused:bool}
     */
    public function initiate(Order $order): array
    {
        return DB::transaction(function () use ($order) {
            // Kunci baris pesanan agar klik ganda tidak membuat dua transaksi.
            $locked = Order::with(['product', 'buyer'])->lockForUpdate()->findOrFail($order->id);

            if ($locked->isPaid()) {
                throw new OrderException('Pesanan ini sudah dibayar.');
            }
            if (!$locked->isPayable()) {
                throw new OrderException('Pesanan berstatus "'.$locked->status_label.'" tidak dapat dibayar.');
            }

            if ($locked->payment_status === 'pending' && $locked->payment_url && $locked->payment_expires_at?->isFuture()) {
                return ['redirect_url' => $locked->payment_url, 'reference' => $locked->payment_reference, 'reused' => true];
            }

            // Setiap percobaan memakai order_id unik (Midtrans menolak order_id yang pernah dipakai).
            $reference = 'PL-'.$locked->id.'-'.Str::upper(Str::random(8));
            $goods = (int) round((float) $locked->total_harga);
            $shipping = (int) round((float) $locked->ongkir);

            $items = [['id' => 'ORD-'.$locked->id, 'price' => $goods, 'quantity' => 1, 'name' => Str::limit($locked->produk_label.' × '.$locked->jumlah, 50, '')]];
            if ($shipping > 0) {
                $items[] = ['id' => 'SHIP-'.$locked->id, 'price' => $shipping, 'quantity' => 1, 'name' => Str::limit('Ongkir '.($locked->kurir_label ?: ''), 50, '')];
            }

            $minutes = max(5, (int) config('services.midtrans.expiry_minutes'));
            $snap = $this->midtrans->createSnapTransaction([
                'transaction_details' => ['order_id' => $reference, 'gross_amount' => $goods + $shipping],
                'item_details' => $items,
                'customer_details' => array_filter([
                    'first_name' => Str::limit($locked->nama_pembeli, 50, ''),
                    'email' => $locked->buyer?->email,
                    'phone' => $locked->nomor_hp,
                ]),
                'expiry' => ['unit' => 'minutes', 'duration' => $minutes],
                'enabled_payments' => match ($locked->payment_method) {
                    'bank_transfer' => ['bca_va', 'bni_va', 'bri_va', 'permata_va', 'other_va', 'echannel'],
                    default => ['gopay', 'shopeepay', 'qris'],
                },
                'callbacks' => ['finish' => route('orders.index')],
            ]);

            $locked->update([
                'payment_reference' => $reference,
                'payment_url' => $snap['redirect_url'],
                'payment_status' => 'pending',
                'payment_expires_at' => now()->addMinutes($minutes),
            ]);

            return ['redirect_url' => $snap['redirect_url'], 'reference' => $reference, 'reused' => false];
        });
    }

    /**
     * Memproses notifikasi Midtrans (signature SUDAH diverifikasi pemanggil).
     * Idempoten: event yang sama tidak pernah diproses dua kali.
     * @return string updated|duplicate|ignored
     */
    public function handleNotification(array $n): string
    {
        $reference = (string) ($n['order_id'] ?? '');
        $order = $this->findOrder($reference);
        if (!$order) {
            Log::info('Notifikasi Midtrans untuk order tidak dikenal diabaikan.', ['order_id' => $reference]);

            return 'ignored';
        }

        $key = implode('|', [$reference, $n['transaction_id'] ?? '-', $n['transaction_status'] ?? '-', $n['status_code'] ?? '-', $n['fraud_status'] ?? '-']);
        if (!WebhookEvent::remember('midtrans', $key, $n)) {
            return 'duplicate';
        }

        try {
            return $this->apply($order, $reference, $n);
        } catch (\Throwable $e) {
            WebhookEvent::forget('midtrans', $key); // izinkan Midtrans mengirim ulang
            throw $e;
        }
    }

    private function findOrder(string $reference): ?Order
    {
        if ($reference === '') {
            return null;
        }

        // Referensi terbaru, atau percobaan lama (mis. pembeli sempat membayar lewat tautan sebelumnya).
        return Order::where('payment_reference', $reference)->first()
            ?? (preg_match('/^PL-(\d+)-/', $reference, $m) ? Order::find((int) $m[1]) : null);
    }

    private function mapStatus(array $n): ?string
    {
        $tx = $n['transaction_status'] ?? '';
        $fraud = $n['fraud_status'] ?? 'accept';

        return match (true) {
            $tx === 'settlement' => 'paid',
            $tx === 'capture' => $fraud === 'accept' ? 'paid' : 'pending', // challenge: tunggu review
            $tx === 'pending' => 'pending',
            $tx === 'expire' => 'expired',
            in_array($tx, ['deny', 'cancel', 'failure'], true) => 'failed',
            in_array($tx, ['refund', 'partial_refund', 'chargeback', 'partial_chargeback'], true) => 'refunded',
            default => null,
        };
    }

    private function apply(Order $order, string $reference, array $n): string
    {
        $new = $this->mapStatus($n);
        if ($new === null) {
            return 'ignored';
        }

        $cancelled = false;
        $changed = false;

        DB::transaction(function () use ($order, $reference, $n, $new, &$cancelled, &$changed) {
            $locked = Order::with('product')->lockForUpdate()->findOrFail($order->id);

            // Nominal harus sama dengan tagihan; selain itu abaikan (bukan transaksi kita / dimanipulasi).
            $gross = (int) round((float) ($n['gross_amount'] ?? 0));
            $expected = (int) round((float) $locked->total_harga) + (int) round((float) $locked->ongkir);
            if ($gross !== $expected) {
                Log::error('Nominal notifikasi Midtrans tidak cocok.', ['order' => $locked->id, 'gross' => $gross, 'expected' => $expected]);

                return;
            }

            $isCurrent = $locked->payment_reference === $reference;
            // Kegagalan/kedaluwarsa dari percobaan lama tidak boleh menimpa percobaan terbaru.
            if (!$isCurrent && $new !== 'paid') {
                return;
            }
            // Status tidak boleh mundur, dan event ulang dengan status sama diabaikan.
            $current = $locked->payment_status;
            if ($current === $new || (self::RANK[$current] ?? 0) > (self::RANK[$new] ?? 0)) {
                return;
            }

            $attrs = ['payment_status' => $new, 'payment_method' => $n['payment_type'] ?? $locked->payment_method];

            if ($new === 'paid') {
                $attrs += ['paid_at' => now(), 'payment_expires_at' => null, 'payment_reference' => $reference];
                // Dibayar setelah pesanan terlanjur dibatalkan -> dana harus dikembalikan.
                if ($locked->status === 'Dibatalkan') {
                    $attrs['payment_status'] = 'refund_pending';
                }
            }

            $locked->update($attrs);
            $changed = true;

            // Kedaluwarsa & belum diproses penjual: lepaskan stok.
            if ($new === 'expired' && $locked->status === 'Menunggu') {
                $cancelled = (bool) $this->orders->cancelBySystem($locked, 'Pembayaran kedaluwarsa');
            }
        });

        if (!$changed) {
            return 'ignored';
        }

        $fresh = Order::find($order->id);
        if ($fresh->payment_status === 'paid' || in_array($fresh->payment_status, ['failed', 'expired'], true)) {
            $this->notifier->paymentChanged($fresh);
        }
        if ($cancelled) {
            $this->notifier->statusChanged($fresh);
        }

        return 'updated';
    }
}
