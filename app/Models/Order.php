<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Order extends Model
{
    public const STATUSES = ['Menunggu', 'Diproses', 'Dikirim', 'Selesai', 'Dibatalkan'];

    /** Tahapan yang boleh dilalui penjual. Selesai & Dibatalkan bersifat final. */
    public const TRANSITIONS = [
        'Menunggu' => ['Diproses', 'Dibatalkan'],
        'Diproses' => ['Dikirim', 'Dibatalkan'],
        'Dikirim' => ['Selesai'],
        'Selesai' => [],
        'Dibatalkan' => [],
    ];

    /** Tahap linimasa normal (tanpa Dibatalkan). */
    public const FLOW = ['Menunggu', 'Diproses', 'Dikirim', 'Selesai'];

    protected function casts(): array
    {
        return [
            'whatsapp_opt_in' => 'boolean',
            'dibatalkan_pada' => 'datetime',
            'diproses_pada' => 'datetime',
            'dikirim_pada' => 'datetime',
            'selesai_pada' => 'datetime',
            'paid_at' => 'datetime',
            'payment_expires_at' => 'datetime',
            'ongkir' => 'decimal:2',
            'diskon' => 'decimal:2',
            'diskon_ongkir' => 'decimal:2',
        ];
    }

    protected $fillable = [
        'buyer_id', 'product_id', 'variant_id', 'varian', 'nama_pembeli', 'nomor_hp',
        'whatsapp_opt_in', 'jumlah', 'total_harga', 'alamat', 'kota_tujuan', 'status',
        'province_code', 'regency_code', 'district_code', 'village_code',
        'province_name', 'regency_name', 'district_name', 'village_name',
        'alasan_batal', 'dibatalkan_pada', 'dibatalkan_oleh',
        'diproses_pada', 'dikirim_pada', 'selesai_pada',
        'kode_pos', 'latitude', 'longitude', 'jarak_km',
        'ongkir', 'kurir', 'layanan', 'kurir_label', 'estimasi',
        'payment_status', 'payment_method', 'payment_reference', 'payment_url', 'payment_expires_at', 'paid_at',
        'resi', 'shipping_ref', 'shipping_status',
        'preorder_days', 'voucher_kode', 'diskon', 'diskon_ongkir', 'custom_request_id',
    ];

    /** Total yang dibayar pembeli: harga barang + ongkir. (total_harga tetap = nilai barang.) */
    public function getGrandTotalAttribute(): float
    {
        return (float) $this->total_harga + (float) $this->ongkir;
    }

    public const INTERNAL_RESI_PREFIX = 'PL-';

    /** Pesanan batal: kuota voucher kembali, dan permintaan khusus ditandai Dibatalkan. */
    public function releasePromotions(): void
    {
        if (filled($this->voucher_kode)) {
            $redemption = VoucherRedemption::where('order_id', $this->id)->first();
            if ($redemption) {
                Voucher::whereKey($redemption->voucher_id)->where('dipakai', '>', 0)->decrement('dipakai');
                $redemption->delete();
            }
        }
        if ($this->custom_request_id) {
            CustomRequest::whereKey($this->custom_request_id)->update(['status' => 'Dibatalkan']);
        }
    }

    public function complaints()
    {
        return $this->hasMany(OrderComplaint::class);
    }

    /** Pembeli boleh mengajukan komplain: barang sedang dikirim/sudah selesai (maks. 7 hari), dan belum ada komplain terbuka. */
    public function canBeComplainedByBuyer(): bool
    {
        if (!in_array($this->status, ['Dikirim', 'Selesai'], true)) {
            return false;
        }
        if ($this->status === 'Selesai' && $this->selesai_pada && $this->selesai_pada->lt(now()->subDays(OrderComplaint::WINDOW_DAYS))) {
            return false;
        }

        return !$this->complaints()->whereIn('status', ['Diajukan', 'Diproses'])->exists();
    }

    /** Resi buatan PasarLokal (bukan nomor waybill resmi ekspedisi). */
    public function hasInternalResi(): bool
    {
        return filled($this->resi) && str_starts_with((string) $this->resi, self::INTERNAL_RESI_PREFIX);
    }

    /** Resi dapat dibuat saat pesanan sudah diproses/dikirim dan belum punya resi. */
    public function canGenerateResi(): bool
    {
        return blank($this->resi) && in_array($this->status, ['Diproses', 'Dikirim'], true);
    }

    public function isPaid(): bool
    {
        return $this->payment_status === 'paid';
    }

    /** Pesanan masih dapat dibayar: belum lunas, belum batal, dan produk berbayar online diaktifkan. */
    public function isPayable(): bool
    {
        return $this->payment_method !== 'cod' && in_array($this->payment_status, ['unpaid', 'pending', 'failed', 'expired'], true)
            && in_array($this->status, ['Menunggu', 'Diproses'], true);
    }

    public function getPaymentLabelAttribute(): string
    {
        return match ($this->payment_status) {
            'paid' => 'Lunas',
            'unpaid' => $this->payment_method === 'cod' ? 'Bayar saat barang tiba (COD)' : 'Belum dibayar',
            'pending' => $this->payment_method === 'cod' ? 'Bayar saat barang tiba (COD)' : 'Menunggu pembayaran',
            'failed' => 'Pembayaran gagal',
            'expired' => 'Pembayaran kedaluwarsa',
            'refund_pending' => 'Menunggu pengembalian dana',
            default => 'Belum dibayar',
        };
    }

    public function getPaymentColorAttribute(): string
    {
        return match ($this->payment_status) {
            'paid' => 'success',
            'pending' => 'warning',
            'failed', 'expired' => 'danger',
            'refund_pending' => 'info',
            default => 'secondary',
        };
    }

    /** Pembeli hanya dapat membatalkan selama penjual belum memproses pesanan. */
    public function canBeCancelledByBuyer(): bool
    {
        return $this->status === 'Menunggu';
    }

    /** Penjual dapat menolak/membatalkan sebelum barang dikirim. */
    public function canBeCancelledBySeller(): bool
    {
        return in_array($this->status, ['Menunggu', 'Diproses'], true);
    }

    /** Alias lama agar kode/tampilan sebelumnya tetap berjalan. */
    public function canBeCancelled(): bool
    {
        return $this->canBeCancelledByBuyer();
    }

    /** Status berikutnya (selain pembatalan) untuk tombol aksi cepat penjual. */
    public function nextStatus(): ?string
    {
        return collect(self::TRANSITIONS[$this->status] ?? [])->first(fn ($s) => $s !== 'Dibatalkan');
    }

    public function canTransitionTo(string $status): bool
    {
        return in_array($status, self::TRANSITIONS[$this->status] ?? [], true);
    }

    public function getStatusLabelAttribute(): string
    {
        return $this->status === 'Menunggu' ? 'Menunggu Konfirmasi' : $this->status;
    }

    /** Warna badge Bootstrap untuk tiap status. */
    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'Menunggu' => 'warning',
            'Diproses' => 'info',
            'Dikirim' => 'primary',
            'Selesai' => 'success',
            'Dibatalkan' => 'danger',
            default => 'secondary',
        };
    }

    /** Teks produk beserta varian untuk pesan/notifikasi. */
    public function getProdukLabelAttribute(): string
    {
        return ($this->product?->nama_produk ?? 'Produk').($this->varian ? ' ('.$this->varian.')' : '');
    }

    /**
     * Mengembalikan stok saat pesanan batal. Urutan lock selalu produk -> varian
     * (sama dengan saat checkout) supaya tidak terjadi deadlock.
     * Harus dipanggil di dalam DB::transaction().
     */
    public function restock(): void
    {
        $this->releasePromotions();

        // Pesanan khusus dibuat sesuai pesanan: tidak memakai stok produk, jadi tidak ada yang dikembalikan.
        if ($this->custom_request_id) {
            return;
        }

        $product = Product::lockForUpdate()->find($this->product_id);
        if (!$product) {
            return;
        }

        if ($this->varian !== null) {
            $variant = $this->variant_id ? ProductVariant::lockForUpdate()->find($this->variant_id) : null;
            if ($variant) {
                $variant->increment('stok', $this->jumlah);
                $product->syncFromVariants(); // stok produk = total stok varian
            }
            // varian sudah dihapus penjual: tidak ada tempat mengembalikan stok.
            return;
        }

        $product->increment('stok', $this->jumlah);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }
}
