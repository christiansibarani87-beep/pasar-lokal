<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Email transaksional pesanan (di-queue). Jalur kedua di samping WhatsApp. */
class OrderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @param string $event new_order|new_order_seller|status|cancelled|paid|payment_failed|shipped|delivered */
    public function __construct(public int $orderId, public string $event, public ?string $note = null, public string $audience = 'buyer')
    {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $order = Order::with('product')->find($this->orderId);
        $produk = $order?->produk_label ?? 'pesananmu';
        $rp = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');
        $no = '#'.$this->orderId;

        $mail = (new MailMessage)->greeting('Halo, '.$notifiable->name.'!');

        switch ($this->event) {
            case 'new_order':
                $mail->subject("Pesanan $no berhasil dibuat")
                    ->line("Pesananmu $no ($produk × {$order->jumlah}) sudah kami terima.")
                    ->line('Total: '.$rp($order->grand_total).($order->ongkir > 0 ? ' (termasuk ongkir '.$rp($order->ongkir).')' : ''))
                    ->line('Status: '.$order->status_label);
                break;
            case 'new_order_seller':
                $mail->subject("Pesanan baru $no")
                    ->line("Ada pesanan baru: $produk × {$order->jumlah} dari {$order->nama_pembeli}.")
                    ->line('Segera konfirmasi di dashboard penjual.');
                break;
            case 'paid':
                $mail->subject("Pembayaran pesanan $no diterima")
                    ->line($this->audience === 'seller'
                        ? "Pembeli telah membayar pesanan $no ($produk). Pesanan siap diproses."
                        : "Terima kasih! Pembayaran pesanan $no ($produk) sebesar ".$rp($order->grand_total).' sudah kami terima.');
                break;
            case 'payment_failed':
                $mail->subject("Pembayaran pesanan $no belum berhasil")
                    ->line("Pembayaran pesanan $no ($produk) gagal atau kedaluwarsa.")
                    ->line($this->note ?: 'Silakan coba bayar lagi dari halaman pesanan.');
                break;
            case 'shipped':
                $mail->subject("Pesanan $no sedang dikirim")
                    ->line("Pesanan $no ($produk) sudah dikirim".($order->kurir_label ? ' via '.$order->kurir_label : '').'.')
                    ->line($order->resi ? 'Nomor resi: '.$order->resi : 'Nomor resi akan diperbarui segera.');
                break;
            case 'delivered':
                $mail->subject("Pesanan $no telah sampai")
                    ->line("Pesanan $no ($produk) dinyatakan sudah diterima. Jangan lupa beri ulasan ya!");
                break;
            case 'cancelled':
                $mail->subject("Pesanan $no dibatalkan")
                    ->line("Pesanan $no ($produk) dibatalkan".($order?->dibatalkan_oleh ? ' oleh '.$order->dibatalkan_oleh : '').'.')
                    ->line('Alasan: '.($order?->alasan_batal ?: '-'))
                    ->when($order?->payment_status === 'refund_pending', fn ($m) => $m->line('Pembayaranmu sudah diterima; pengembalian dana sedang diproses.'));
                break;
            default:
                $mail->subject("Status pesanan $no diperbarui")
                    ->line("Status pesanan $no ($produk) sekarang: {$order->status_label}.");
        }

        return $mail->action('Lihat pesanan', route('orders.index'))->salutation('Salam, Tim PasarLokal');
    }
}
