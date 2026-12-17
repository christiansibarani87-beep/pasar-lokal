<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductVariant extends Model
{
    protected $fillable = ['product_id', 'jenis', 'ukuran', 'harga', 'stok'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** Contoh: "Pedas · 250 gr". */
    public function getLabelAttribute(): string
    {
        return collect([$this->jenis, $this->ukuran])->filter()->implode(' · ');
    }
}
