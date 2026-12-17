<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderComplaint extends Model
{
    public const JENIS = [
        'retur' => 'Ingin mengembalikan barang',
        'barang_rusak' => 'Barang rusak / cacat',
        'tidak_sesuai' => 'Barang tidak sesuai deskripsi',
        'tidak_diterima' => 'Barang tidak diterima',
        'lainnya' => 'Lainnya',
    ];
    public const STATUSES = ['Diajukan', 'Diproses', 'Disetujui', 'Ditolak'];
    /** Pembeli dapat mengajukan komplain maksimal sekian hari setelah pesanan selesai. */
    public const WINDOW_DAYS = 7;

    public const MAX_PHOTOS = 3;

    protected $fillable = ['order_id', 'user_id', 'jenis', 'deskripsi', 'status', 'catatan_admin', 'handled_by', 'resolved_at', 'foto'];

    protected function casts(): array
    {
        return ['resolved_at' => 'datetime', 'foto' => 'array'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function getJenisLabelAttribute(): string
    {
        return self::JENIS[$this->jenis] ?? $this->jenis;
    }

    /** URL foto bukti. */
    public function getFotoUrlsAttribute(): array
    {
        return collect($this->foto ?? [])->map(fn ($p) => Product::resolveImageUrl($p))->all();
    }

    public function isOpen(): bool
    {
        return in_array($this->status, ['Diajukan', 'Diproses'], true);
    }
}
