<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WelcomeNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct()
    {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $seller = $notifiable->role === 'seller';

        return (new MailMessage)
            ->subject('Selamat datang di PasarLokal!')
            ->greeting('Halo, '.$notifiable->name.'!')
            ->line($seller
                ? 'Akun penjualmu sudah aktif. Lengkapi profil toko dan tambahkan produk pertamamu.'
                : 'Akun pembelimu sudah aktif. Yuk jelajahi produk lokal pilihan dari seluruh Nusantara.')
            ->action($seller ? 'Buka dashboard' : 'Mulai belanja', $seller ? route('seller.dashboard') : route('products.index'))
            ->salutation('Salam, Tim PasarLokal');
    }
}
