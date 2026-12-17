<?php

namespace App\Services;

use App\Jobs\SendWhatsAppMessage;
use App\Models\Order;
use App\Models\OrderComplaint;
use App\Models\User;
use App\Notifications\ComplaintNotification;
use App\Notifications\OrderNotification;
use Illuminate\Support\Facades\Log;

/**
 * Notifikasi pesanan lewat dua jalur, keduanya di-queue:
 *  1. WhatsApp Cloud API (hanya yang opt-in)
 *  2. Email (Laravel Notifications) sebagai jalur kedua/cadangan
 * Semua dibungkus try/catch: kegagalan notifikasi tidak boleh menggagalkan transaksi utama.
 */
class OrderNotifier
{
    private function rp(float $n): string
    {
        return 'Rp '.number_format($n, 0, ',', '.');
    }

    /** Komplain baru: kabari penjual (WhatsApp + email) dan semua admin (email). */
    public function complaintFiled(OrderComplaint $c): void
    {
        $c->loadMissing('order.product.seller');
        $order = $c->order;
        $seller = $order?->product?->seller;

        if ($seller && $seller->whatsapp_phone && $seller->whatsapp_opt_in) {
            $this->whatsapp($seller->whatsapp_phone, "Halo {$seller->name}, pembeli mengajukan komplain ({$c->jenis_label}) untuk pesanan #{$order->id}. Tim PasarLokal akan meninjaunya.");
        }
        $this->mailComplaint($seller, $c, 'filed', 'seller');
        User::where('role', 'admin')->get()->each(fn (User $admin) => $this->mailComplaint($admin, $c, 'filed', 'admin'));
    }

    /** Komplain diputuskan/diproses admin: kabari pembeli dan penjual. */
    public function complaintResolved(OrderComplaint $c): void
    {
        $c->loadMissing('order.product.seller', 'user');
        $order = $c->order;
        $text = "Komplain pesanan #{$order->id} berstatus: {$c->status}.".(filled($c->catatan_admin) ? "\nCatatan admin: {$c->catatan_admin}" : '');

        if ($order->whatsapp_opt_in && filled($order->nomor_hp)) {
            $this->whatsapp($order->nomor_hp, "Halo {$order->nama_pembeli}, ".$text);
        }
        $this->mailComplaint($c->user, $c, 'resolved', 'buyer');

        $seller = $order->product?->seller;
        if ($seller && $seller->whatsapp_phone && $seller->whatsapp_opt_in) {
            $this->whatsapp($seller->whatsapp_phone, "Halo {$seller->name}, ".$text);
        }
        $this->mailComplaint($seller, $c, 'resolved', 'seller');
    }

    private function mailComplaint(?object $user, OrderComplaint $c, string $event, string $audience): void
    {
        if (!$user || !config('pasarlokal.notifications.email') || blank($user->email ?? null)) {
            return;
        }

        try {
            $user->notify(new ComplaintNotification($c->id, $event, $audience));
        } catch (\Throwable $e) {
            Log::error('Gagal mengantrekan email komplain.', ['error' => $e->getMessage()]);
        }
    }

    /** Pesanan baru: konfirmasi ke pembeli + pemberitahuan ke penjual. */
    public function newOrder(Order $order): void
    {
        $order->loadMissing('product.seller', 'buyer');
        $total = $this->rp($order->grand_total);
        $templates = config('services.whatsapp.templates');

        if ($order->whatsapp_opt_in) {
            $this->whatsapp(
                $order->nomor_hp,
                "Halo {$order->nama_pembeli}, pesananmu #{$order->id} di Pasar Lokal berhasil dibuat.\n{$order->produk_label} × {$order->jumlah}\nTotal: {$total}\nStatus: {$order->status_label}",
                $templates['order_buyer'] ?? null,
                [$order->nama_pembeli, (string) $order->id, $order->produk_label, (string) $order->jumlah, $total]
            );
        }
        $this->mail($order->buyer, $order, 'new_order');

        $seller = $order->product?->seller;
        if ($seller && $seller->whatsapp_phone && $seller->whatsapp_opt_in) {
            $this->whatsapp(
                $seller->whatsapp_phone,
                "Halo {$seller->name}, ada pesanan baru #{$order->id}.\n{$order->produk_label} × {$order->jumlah} dari {$order->nama_pembeli}\nTotal: {$total}\nSegera konfirmasi di dashboard Pasar Lokal.",
                $templates['order_seller'] ?? null,
                [$seller->name, (string) $order->id, $order->produk_label, $order->nama_pembeli, (string) $order->jumlah]
            );
        }
        $this->mail($seller, $order, 'new_order_seller', audience: 'seller');
    }

    /** Perubahan status: kabari pembeli; bila dibatalkan pembeli, kabari penjual. */
    public function statusChanged(Order $order): void
    {
        $order->loadMissing('product.seller', 'buyer');
        $note = $order->status === 'Dibatalkan' && $order->alasan_batal ? $order->alasan_batal : '-';
        $event = match ($order->status) {
            'Dibatalkan' => 'cancelled',
            'Dikirim' => 'shipped',
            'Selesai' => 'delivered',
            default => 'status',
        };

        if ($order->whatsapp_opt_in) {
            $text = "Halo {$order->nama_pembeli}, status pesanan #{$order->id} diperbarui.\n{$order->produk_label}\nStatus: {$order->status_label}";
            if ($order->status === 'Dikirim' && $order->resi) {
                $text .= "\nResi: {$order->resi}".($order->kurir_label ? " ({$order->kurir_label})" : '');
            }
            if ($order->status === 'Dibatalkan') {
                $text .= "\nDibatalkan oleh: {$order->dibatalkan_oleh}\nAlasan: {$note}";
                if ($order->payment_status === 'refund_pending') {
                    $text .= "\nPembayaranmu akan dikembalikan.";
                }
            }
            $this->whatsapp($order->nomor_hp, $text, config('services.whatsapp.templates.status_update'), [
                $order->nama_pembeli, (string) $order->id, $order->produk_label, $order->status_label, $note,
            ]);
        }
        $this->mail($order->buyer, $order, $event, $note);

        $seller = $order->product?->seller;
        if ($order->status === 'Dibatalkan' && $order->dibatalkan_oleh === 'pembeli' && $seller) {
            if ($seller->whatsapp_phone && $seller->whatsapp_opt_in) {
                $this->whatsapp(
                    $seller->whatsapp_phone,
                    "Pesanan #{$order->id} ({$order->produk_label}) dibatalkan oleh pembeli {$order->nama_pembeli}.\nAlasan: {$note}\nStok sudah dikembalikan.",
                    config('services.whatsapp.templates.status_update'),
                    [$seller->name, (string) $order->id, $order->produk_label, $order->status_label, $note]
                );
            }
            $this->mail($seller, $order, 'cancelled', $note, 'seller');
        }
    }

    /** Pembayaran berubah (lunas / gagal / kedaluwarsa). */
    public function paymentChanged(Order $order): void
    {
        $order->loadMissing('product.seller', 'buyer');
        $paid = $order->payment_status === 'paid';

        if ($order->whatsapp_opt_in) {
            $this->whatsapp(
                $order->nomor_hp,
                $paid
                    ? "Pembayaran pesanan #{$order->id} sebesar {$this->rp($order->grand_total)} sudah kami terima. Terima kasih!"
                    : "Pembayaran pesanan #{$order->id} {$order->payment_label}. Silakan coba lagi dari halaman pesanan.",
            );
        }
        $this->mail($order->buyer, $order, $paid ? 'paid' : 'payment_failed');

        if ($paid && ($seller = $order->product?->seller)) {
            if ($seller->whatsapp_phone && $seller->whatsapp_opt_in) {
                $this->whatsapp($seller->whatsapp_phone, "Pesanan #{$order->id} ({$order->produk_label}) sudah dibayar pembeli. Siap diproses.");
            }
            $this->mail($seller, $order, 'paid', audience: 'seller');
        }
    }

    private function whatsapp(string $to, string $text, ?string $template = null, array $params = []): void
    {
        try {
            SendWhatsAppMessage::dispatch($to, $text, $template, $params);
        } catch (\Throwable $e) {
            Log::error('Gagal mengantrekan WhatsApp.', ['error' => $e->getMessage()]);
        }
    }

    private function mail(?object $user, Order $order, string $event, ?string $note = null, string $audience = 'buyer'): void
    {
        if (!$user || !config('pasarlokal.notifications.email') || blank($user->email ?? null)) {
            return;
        }

        try {
            $user->notify(new OrderNotification($order->id, $event, $note, $audience));
        } catch (\Throwable $e) {
            Log::error('Gagal mengantrekan email pesanan.', ['error' => $e->getMessage()]);
        }
    }
}
