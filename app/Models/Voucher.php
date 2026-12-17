<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Voucher milik toko (ditanggung penjual): potongan persen, nominal, atau subsidi ongkir. */
class Voucher extends Model
{
    public const TIPE = ['persen' => 'Diskon persen', 'nominal' => 'Potongan nominal', 'ongkir' => 'Subsidi ongkir'];
    /** Setelah diskon, harga barang minimal tetap sekian rupiah (Midtrans menolak total Rp 0). */
    public const MIN_PAYABLE = 1000;

    protected $fillable = ['seller_id', 'kode', 'tipe', 'nilai', 'min_belanja', 'maks_potongan', 'kuota', 'dipakai', 'mulai_at', 'berakhir_at', 'aktif'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean', 'mulai_at' => 'datetime', 'berakhir_at' => 'datetime', 'nilai' => 'float', 'min_belanja' => 'float', 'maks_potongan' => 'float'];
    }

    public static function normalizeCode(string $kode): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', $kode) ?? '');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    /** Alasan voucher tidak bisa dipakai, atau null bila boleh. */
    public function problemFor(User $buyer, float $goods, int $productSellerId): ?string
    {
        if (!$this->aktif) {
            return 'Voucher tidak aktif.';
        }
        if ($this->seller_id !== $productSellerId) {
            return 'Voucher ini hanya berlaku untuk produk dari toko penerbitnya.';
        }
        if ($this->mulai_at && $this->mulai_at->isFuture()) {
            return 'Voucher belum berlaku.';
        }
        if ($this->berakhir_at && $this->berakhir_at->isPast()) {
            return 'Voucher sudah berakhir.';
        }
        if ($this->kuota !== null && $this->dipakai >= $this->kuota) {
            return 'Kuota voucher sudah habis.';
        }
        if ($goods < $this->min_belanja) {
            return 'Minimal belanja Rp '.number_format($this->min_belanja, 0, ',', '.').' untuk memakai voucher ini.';
        }
        if (VoucherRedemption::where('voucher_id', $this->id)->where('user_id', $buyer->id)->exists()) {
            return 'Kamu sudah pernah memakai voucher ini.';
        }

        return null;
    }

    /** @return array{diskon:int,diskon_ongkir:int} potongan dalam rupiah bulat. */
    public function compute(float $goods, float $shipping): array
    {
        $diskon = 0;
        $diskonOngkir = 0;

        if ($this->tipe === 'persen') {
            $diskon = $goods * $this->nilai / 100;
            if ($this->maks_potongan) {
                $diskon = min($diskon, $this->maks_potongan);
            }
        } elseif ($this->tipe === 'nominal') {
            $diskon = $this->nilai;
        } elseif ($this->tipe === 'ongkir') {
            $diskonOngkir = min($this->nilai, $shipping);
        }

        $diskon = (int) floor(min($diskon, max(0, $goods - self::MIN_PAYABLE)));

        return ['diskon' => $diskon, 'diskon_ongkir' => (int) floor(max(0, $diskonOngkir))];
    }

    public function getLabelAttribute(): string
    {
        return match ($this->tipe) {
            'persen' => rtrim(rtrim(number_format($this->nilai, 2, ',', ''), '0'), ',').'%'.($this->maks_potongan ? ' (maks. Rp '.number_format($this->maks_potongan, 0, ',', '.').')' : ''),
            'nominal' => 'Rp '.number_format($this->nilai, 0, ',', '.'),
            default => 'Subsidi ongkir s.d. Rp '.number_format($this->nilai, 0, ',', '.'),
        };
    }
}
