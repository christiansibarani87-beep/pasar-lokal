<?php

namespace App\Support;

use App\Models\User;
use Closure;

/** Normalisasi & pencarian nomor HP Indonesia (08xx / 628xx / +628xx dianggap nomor yang sama). */
class PhoneNumber
{
    /** Bentuk baku lokal "08xxxxxxxxxx"; mengembalikan null bila tidak ada angka. */
    public static function local(?string $value): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $value) ?? '';
        if ($digits === '') {
            return null;
        }
        if (str_starts_with($digits, '62')) {
            return '0'.substr($digits, 2);
        }
        if (str_starts_with($digits, '8')) {
            return '0'.$digits;
        }

        return $digits;
    }

    /** Semua penulisan yang mungkin tersimpan di database untuk nomor yang sama. */
    public static function variants(?string $value): array
    {
        $local = self::local($value);
        if ($local === null || !str_starts_with($local, '0')) {
            return $local === null ? [] : [$local];
        }
        $national = substr($local, 1);

        return [$local, '62'.$national, '+62'.$national];
    }

    /** Pengguna dengan nomor ini; null bila tidak ada atau lebih dari satu (ambigu → tidak boleh login). */
    public static function findUser(?string $value): ?User
    {
        $variants = self::variants($value);
        if ($variants === []) {
            return null;
        }
        $users = User::whereIn('whatsapp_phone', $variants)->limit(2)->get();

        return $users->count() === 1 ? $users->first() : null;
    }

    /** Aturan validasi: nomor belum dipakai akun lain. */
    public static function uniqueRule(?int $ignoreUserId = null): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($ignoreUserId) {
            $variants = self::variants(is_string($value) ? $value : null);
            if ($variants === []) {
                return;
            }
            $taken = User::whereIn('whatsapp_phone', $variants)
                ->when($ignoreUserId, fn ($q) => $q->where('id', '!=', $ignoreUserId))
                ->exists();
            if ($taken) {
                $fail('Nomor HP ini sudah terdaftar pada akun lain.');
            }
        };
    }
}
