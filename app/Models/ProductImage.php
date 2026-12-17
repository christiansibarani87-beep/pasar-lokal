<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductImage extends Model
{
    protected $fillable = ['product_id', 'path', 'urutan'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function getUrlAttribute(): string
    {
        return Product::resolveImageUrl($this->path);
    }

    public function isRemote(): bool
    {
        return (bool) filter_var($this->path, FILTER_VALIDATE_URL);
    }
}
