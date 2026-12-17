<?php

namespace App\Notifications;

use App\Models\OrderComplaint;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Email komplain: diajukan (ke penjual & admin) dan diputuskan (ke pembeli & penjual). */
class ComplaintNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @param string $event filed|resolved  @param string $audience buyer|seller|admin */
    public function __construct(public int $complaintId, public string $event, public string $audience = 'buyer')
    {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $c = OrderComplaint::with('order.product')->find($this->complaintId);
        $produk = $c?->order?->produk_label ?? 'pesanan';
        $no = '#'.($c?->order_id ?? '');
        $mail = (new MailMessage)->greeting('Halo, '.$notifiable->name.'!');

        if (!$c) {
            return $mail->subject('Pembaruan komplain')->line('Ada pembaruan komplain pada pesananmu.');
        }

        if ($this->event === 'filed') {
            $mail->subject("Komplain baru untuk pesanan $no")
                ->line("Pembeli mengajukan komplain ({$c->jenis_label}) untuk pesanan $no ($produk).")
                ->line('Keluhan: '.\Illuminate\Support\Str::limit($c->deskripsi, 300))
                ->line($this->audience === 'admin' ? 'Silakan tinjau dan putuskan di panel admin.' : 'Tim PasarLokal akan meninjau komplain ini. Mohon siapkan tanggapan bila diminta.');

            return $mail->action($this->audience === 'admin' ? 'Buka panel admin' : 'Lihat pesanan', $this->audience === 'admin' ? route('admin.complaints') : route('orders.index'))
                ->salutation('Salam, Tim PasarLokal');
        }

        $mail->subject("Komplain pesanan $no: {$c->status}")
            ->line("Komplain ({$c->jenis_label}) untuk pesanan $no ($produk) kini berstatus: {$c->status}.");
        if (filled($c->catatan_admin)) {
            $mail->line('Catatan admin: '.$c->catatan_admin);
        }

        return $mail->action('Lihat pesanan', route('orders.index'))->salutation('Salam, Tim PasarLokal');
    }
}
