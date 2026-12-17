<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Peminjaman extends Model
{
    protected $table = 'peminjaman';

    protected $fillable = [
        'nama_peminjam',
        'nim',
        'tanggal_pinjam',
        'tanggal_kembali',
        'status'
    ];

    public function detail()
    {
        return $this->hasMany(
            DetailPeminjaman::class,
            'peminjaman_id'
        );
    }
}