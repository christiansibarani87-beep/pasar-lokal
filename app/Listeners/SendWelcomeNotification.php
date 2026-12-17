<?php

namespace App\Listeners;

use App\Notifications\WelcomeNotification;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Log;

class SendWelcomeNotification
{
    public function handle(Registered $event): void
    {
        if (!config('pasarlokal.notifications.email')) {
            return;
        }

        try {
            $event->user->notify(new WelcomeNotification());
        } catch (\Throwable $e) {
            Log::error('Email selamat datang gagal diantrekan.', ['error' => $e->getMessage()]);
        }
    }
}
