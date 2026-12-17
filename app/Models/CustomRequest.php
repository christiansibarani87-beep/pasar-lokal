<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Permintaan pesanan khusus (custom): pembeli minta, penjual menawar harga & waktu, pembeli setuju lalu checkout. */
class CustomRequest extends Model
{
    public const STATUSES = ['Diminta', 'Ditawar', 'Disetujui', 'Ditolak', 'Dibatalkan', 'Dipesan'];
    /** Penawaran berlaku sekian hari sejak dikirim penjual. */
    public const QUOTE_DAYS = 7;

    protected $fillable = ['buyer_id', 'seller_id', 'product_id', 'deskripsi', 'jumlah', 'budget', 'status', 'harga_satuan', 'hari_pengerjaan', 'catatan_penjual', 'expires_at', 'order_id'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'harga_satuan' => 'decimal:2', 'budget' => 'decimal:2'];
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /** Penawaran sedang menunggu jawaban pembeli. */
    public function isQuoted(): bool
    {
        return $this->status === 'Ditawar' && !$this->isExpired();
    }

    /** Sudah disetujui pembeli dan boleh dipakai untuk checkout. */
    public function isReadyForCheckout(): bool
    {
        return $this->status === 'Disetujui' && $this->order_id === null && !$this->isExpired();
    }

    public function getTotalAttribute(): float
    {
        return (float) $this->harga_satuan * (int) $this->jumlah;
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'Diminta' => 'warning', 'Ditawar' => 'info', 'Disetujui' => 'primary', 'Dipesan' => 'success',
            default => 'secondary',
        };
    }
}
