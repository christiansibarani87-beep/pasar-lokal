<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class MakeAdmin extends Command
{
    protected $signature = 'pasarlokal:make-admin {email : Email akun yang sudah terdaftar} {--revoke : Cabut hak admin (kembali jadi pembeli)}';

    protected $description = 'Menjadikan sebuah akun sebagai admin PasarLokal (atau mencabutnya).';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();
        if (!$user) {
            $this->error('Akun dengan email itu tidak ditemukan. Daftar dulu lewat halaman register.');

            return self::FAILURE;
        }

        $user->forceFill(['role' => $this->option('revoke') ? 'buyer' : 'admin'])->save();
        $this->info($user->email.' sekarang berperan sebagai '.$user->role.'.');

        return self::SUCCESS;
    }
}
