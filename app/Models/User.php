<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'whatsapp_phone',
        'whatsapp_opt_in',
        'password',
        'role',
        'nama_toko',
        'lokasi',
        'bio',
        'latitude',
        'longitude',
        'kode_pos',
        'store_province_code', 'store_regency_code', 'store_district_code', 'store_village_code',
        'store_province', 'store_regency', 'store_district', 'store_village',
        'cerita_pengrajin', 'legalitas_usaha',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'whatsapp_opt_in' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /** Penjual yang sudah diverifikasi admin (badge "Terverifikasi"). */
    public function isVerifiedSeller(): bool
    {
        return $this->role === 'seller' && $this->verified_at !== null;
    }

    private ?array $wishlistIds = null;

    /** ID produk favorit (dimuat sekali per request agar kartu produk tidak N+1). */
    public function wishlistedProductIds(): array
    {
        return $this->wishlistIds ??= $this->wishlists()->pluck('product_id')->all();
    }

    /** Jumlah pesan chat yang belum dibaca. */
    public function unreadMessagesCount(): int
    {
        return Message::whereNull('read_at')->where('sender_id', '!=', $this->id)
            ->whereHas('conversation', fn ($q) => $q->where('buyer_id', $this->id)->orWhere('seller_id', $this->id))
            ->count();
    }

    public function wishlists()
    {
        return $this->hasMany(Wishlist::class);
    }

    public function products()
    {
        return $this->hasMany(Product::class, 'seller_id');
    }

    /** Nama yang tampil untuk penjual: nama toko jika ada, selain itu nama akun. */
    public function getNamaTampilAttribute(): string
    {
        return $this->nama_toko ?: $this->name;
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'buyer_id');
    }
}
