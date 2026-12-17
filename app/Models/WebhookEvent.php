<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;

class WebhookEvent extends Model
{
    protected $fillable = ['provider', 'event_key', 'payload'];

    protected function casts(): array
    {
        return ['payload' => 'array'];
    }

    /**
     * Mencatat event. Mengembalikan false bila event yang sama sudah pernah diterima
     * (dijamin atomik oleh unique index, aman untuk pengiriman ganda/paralel).
     */
    public static function remember(string $provider, string $key, array $payload = []): bool
    {
        try {
            static::create(['provider' => $provider, 'event_key' => $key, 'payload' => $payload]);

            return true;
        } catch (UniqueConstraintViolationException) {
            return false;
        }
    }

    /** Membatalkan pencatatan agar pengiriman ulang dari penyedia dapat diproses lagi (saat pemrosesan gagal). */
    public static function forget(string $provider, string $key): void
    {
        static::where('provider', $provider)->where('event_key', $key)->delete();
    }
}
