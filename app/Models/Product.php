<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    public const PLACEHOLDER = 'https://placehold.co/900x700/F4E8E5/B91C35?text=Produk+Lokal';
    public const MAX_IMAGES = 8;

    protected $fillable = [
        'seller_id',
        'category_id',
        'nama_produk',
        'deskripsi',
        'harga',
        'stok',
        'nama_penjual',
        'asal_daerah',
        'gambar',
        'berat_gram',
        'is_active',
        'cerita',
        'bahan',
        'sertifikasi',
        'preorder_days',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'preorder_days' => 'integer',
        ];
    }

    /** Mengubah path/URL tersimpan menjadi URL siap tampil. */
    public static function resolveImageUrl(?string $path): string
    {
        $path = trim((string) $path);

        if ($path === '') {
            return self::PLACEHOLDER;
        }

        if (filter_var($path, FILTER_VALIDATE_URL)) {
            return $path;
        }

        // Menangani path lama yang tersimpan dengan awalan public/ atau storage/.
        $path = preg_replace('#^(public/|storage/)#', '', ltrim($path, '/'));

        return asset('storage/' . $path);
    }

    /** URL foto sampul (selalu tersinkron dengan foto pertama). */
    public function getGambarUrlAttribute(): string
    {
        return self::resolveImageUrl($this->gambar);
    }

    /** Semua URL foto produk, urut sesuai galeri. Minimal berisi satu URL. */
    public function getGambarUrlsAttribute(): array
    {
        $urls = $this->images->map(fn (ProductImage $image) => $image->url)->all();

        if (!$urls && trim((string) $this->gambar) !== '') {
            $urls = [$this->gambar_url];
        }

        return $urls ?: [self::PLACEHOLDER];
    }

    public function hasVariants(): bool
    {
        return $this->variants->isNotEmpty();
    }

    /** Rentang harga untuk tampilan "Mulai dari ...". */
    public function getHargaMaksAttribute(): float
    {
        return $this->hasVariants() ? (float) $this->variants->max('harga') : (float) $this->harga;
    }

    /** Dengan varian, harga = termurah dan stok = total seluruh varian. */
    public function syncFromVariants(): void
    {
        $variants = $this->variants()->get();

        if ($variants->isEmpty()) {
            return;
        }

        $this->forceFill([
            'harga' => $variants->min('harga'),
            'stok' => $variants->sum('stok'),
        ])->save();
    }

    /** Menjaga kolom `gambar` (sampul) tetap sama dengan foto pertama galeri. */
    public function syncCover(): void
    {
        $first = $this->images()->orderBy('urutan')->orderBy('id')->first();
        $this->forceFill(['gambar' => $first?->path])->save();
    }

    /** Produk lama dengan satu foto di kolom `gambar` tapi tanpa baris galeri. */
    public function ensureGalleryRow(): void
    {
        if (filled($this->gambar) && !$this->images()->exists()) {
            $this->images()->create(['path' => $this->gambar, 'urutan' => 0]);
            $this->unsetRelation('images');
        }
    }

    /**
     * Filter katalog gabungan (semua berjalan bersamaan).
     * Kunci: q, category_id, daerah, min_price, max_price, min_rating, in_stock, sort.
     */
    public function scopeFilter(Builder $query, array $f): Builder
    {
        if (!empty($f['q'])) {
            $like = '%'.$f['q'].'%';
            $query->where(function (Builder $b) use ($like) {
                $b->where('nama_produk', 'like', $like)
                    ->orWhere('deskripsi', 'like', $like)
                    ->orWhere('nama_penjual', 'like', $like)
                    ->orWhereHas('seller', fn ($q) => $q->where('nama_toko', 'like', $like)->orWhere('name', 'like', $like));
            });
        }
        if (!empty($f['category_id'])) {
            $query->where('category_id', (int) $f['category_id']);
        }
        if (!empty($f['daerah'])) {
            $query->where('asal_daerah', 'like', '%'.$f['daerah'].'%');
        }
        if (isset($f['min_price'])) {
            $query->where('harga', '>=', (float) $f['min_price']);
        }
        if (isset($f['max_price'])) {
            $query->where('harga', '<=', (float) $f['max_price']);
        }
        if (!empty($f['in_stock'])) {
            $query->where('stok', '>', 0);
        }
        if (!empty($f['min_rating'])) {
            $query->whereIn('id', Review::select('product_id')->groupBy('product_id')->havingRaw('AVG(rating) >= ?', [(int) $f['min_rating']]));
        }

        return match ($f['sort'] ?? 'newest') {
            'price_asc' => $query->orderBy('harga'),
            'price_desc' => $query->orderByDesc('harga'),
            'name' => $query->orderBy('nama_produk'),
            'rating' => $query->orderByDesc('rating_avg')->orderByDesc('reviews_count'),
            'best_seller' => $query->orderByDesc('terjual'),
            default => $query->latest(),
        };
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function isPreorder(): bool
    {
        return (int) $this->preorder_days > 0;
    }

    /** Slug halaman daerah, mis. "Kabupaten Toba" => "kabupaten-toba". */
    public static function regionSlug(string $daerah): string
    {
        return \Illuminate\Support\Str::slug($daerah);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** Menambahkan rata-rata rating, jumlah ulasan, dan jumlah terjual. */
    public function scopeWithStats(Builder $query): Builder
    {
        return $query
            ->withAvg('reviews as rating_avg', 'rating')
            ->withCount(['reviews', 'variants', 'images'])
            ->withSum(['orders as terjual' => fn ($q) => $q->where('status', 'Selesai')], 'jumlah');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('urutan')->orderBy('id');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class)->latest();
    }
}
