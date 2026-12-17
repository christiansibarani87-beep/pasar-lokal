<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Alat extends Model
{
    protected $table = 'alat';

    protected $fillable = [
        'nama_alat',
        'kategori',
        'stok',
        'kondisi'
    ];

    public function detailPeminjaman()
    {
        return $this->hasMany(
            DetailPeminjaman::class,
            'alat_id'
        );
    }
}