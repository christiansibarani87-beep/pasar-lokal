<?php

namespace App\Services;

use App\Exceptions\OrderException;
use App\Exceptions\ExternalServiceException;
use App\Jobs\CancelMidtransTransaction;
use App\Jobs\ResolveOrderLocation;
use App\Models\CustomRequest;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherRedemption;
use Illuminate\Support\Facades\DB;

/** Seluruh aturan transaksi pesanan berada di sini agar konsisten untuk pembeli & penjual. */
class OrderService
{
    public function __construct(
        private OrderNotifier $notifier,
        private RajaOngkirRateService $shippingRates,
        private WilayahService $wilayah,
    ) {
    }

    /** Membuat pesanan. Stok dikunci (lockForUpdate) sehingga tidak bisa minus saat checkout bersamaan. */
    public function place(User $buyer, int $productId, array $data): Order
    {
        // Pesanan khusus: jumlah & tanpa varian ditentukan penawaran yang sudah disetujui (divalidasi ulang di dalam transaksi).
        if (filled($data['permintaan_id'] ?? null)) {
            $pre = $this->customRequestFor($buyer, $productId, (int) $data['permintaan_id']);
            $data['jumlah'] = $pre->jumlah;
            $data['variant_id'] = null;
            unset($data['voucher_kode']);
        }

        $region = $this->wilayah->resolve($data);
        $data = array_merge($data, $region);
        $data['kota_tujuan'] = $region['full_location'];
        // Ongkir dihitung ulang di server SEBELUM transaksi (tidak menahan lock saat memanggil API eksternal).
        $shipping = $this->quoteShipping($productId, $data);

        $order = DB::transaction(function () use ($buyer, $productId, $data, $shipping) {
            $product = Product::whereKey($productId)->lockForUpdate()->first();

            if (!$product || !$product->is_active) {
                throw new OrderException('Produk tidak tersedia atau sudah tidak dijual.');
            }
            if ($product->seller_id === $buyer->id) {
                throw new OrderException('Kamu tidak dapat membeli produk milik sendiri.');
            }

            $custom = null;
            if (filled($data['permintaan_id'] ?? null)) {
                $custom = CustomRequest::whereKey((int) $data['permintaan_id'])->lockForUpdate()->first();
                if (!$custom || $custom->buyer_id !== $buyer->id || $custom->product_id !== $product->id || !$custom->isReadyForCheckout()) {
                    throw new OrderException('Penawaran pesanan khusus tidak valid atau sudah kedaluwarsa.', 'permintaan_id');
                }
            }

            $variant = null;
            $price = $custom ? (float) $custom->harga_satuan : $product->harga;
            $stock = $custom ? PHP_INT_MAX : $product->stok;

            if (!$custom && $product->variants()->exists()) {
                if (empty($data['variant_id'])) {
                    throw new OrderException('Pilih jenis/ukuran produk terlebih dahulu.', 'variant_id');
                }
                $variant = ProductVariant::where('product_id', $product->id)->lockForUpdate()->find($data['variant_id']);
                if (!$variant) {
                    throw new OrderException('Varian yang dipilih tidak ditemukan.', 'variant_id');
                }
                $price = $variant->harga;
                $stock = $variant->stok;
            }

            if ($stock < 1) {
                throw new OrderException('Stok produk habis.');
            }
            if ($data['jumlah'] > $stock) {
                throw new OrderException('Jumlah melebihi stok tersedia (tersisa '.$stock.').');
            }

            // Voucher toko (ditanggung penjual): total_harga & ongkir yang tersimpan sudah NET setelah potongan.
            $goods = (float) $price * (int) $data['jumlah'];
            $shippingCost = (float) ($shipping['ongkir'] ?? 0);
            $voucher = null;
            $diskon = 0;
            $diskonOngkir = 0;
            if (!$custom && filled($data['voucher_kode'] ?? null)) {
                $voucher = Voucher::where('kode', Voucher::normalizeCode((string) $data['voucher_kode']))->lockForUpdate()->first();
                if (!$voucher) {
                    throw new OrderException('Kode voucher tidak ditemukan.', 'voucher_kode');
                }
                if ($problem = $voucher->problemFor($buyer, $goods, (int) $product->seller_id)) {
                    throw new OrderException($problem, 'voucher_kode');
                }
                ['diskon' => $diskon, 'diskon_ongkir' => $diskonOngkir] = $voucher->compute($goods, $shippingCost);
                if ($diskon + $diskonOngkir <= 0) {
                    throw new OrderException($voucher->tipe === 'ongkir' ? 'Voucher subsidi ongkir hanya berlaku bila pengiriman online dipilih.' : 'Voucher ini tidak memberi potongan untuk pesanan ini.', 'voucher_kode');
                }
            }

            $order = Order::create([
                'buyer_id' => $buyer->id,
                'product_id' => $product->id,
                'variant_id' => $variant?->id,
                'varian' => $variant?->label,
                'nama_pembeli' => $buyer->name,
                'nomor_hp' => $data['nomor_hp'],
                'whatsapp_opt_in' => (bool) ($data['whatsapp_opt_in'] ?? false),
                'jumlah' => $data['jumlah'],
                'total_harga' => $goods - $diskon,
                'diskon' => $diskon,
                'diskon_ongkir' => $diskonOngkir,
                'voucher_kode' => $voucher?->kode,
                'custom_request_id' => $custom?->id,
                'alamat' => $data['alamat'],
                'kota_tujuan' => $data['kota_tujuan'] ?? null,
                'province_code' => $data['province_code'],
                'regency_code' => $data['regency_code'],
                'district_code' => $data['district_code'],
                'village_code' => $data['village_code'],
                'province_name' => $data['province_name'],
                'regency_name' => $data['regency_name'],
                'district_name' => $data['district_name'],
                'village_name' => $data['village_name'],
                'preorder_days' => $custom ? $custom->hari_pengerjaan : $product->preorder_days,
                'payment_method' => $data['payment_method'] ?? 'ewallet',
                'kode_pos' => $data['kode_pos'] ?? null,
                'status' => 'Menunggu',
            ] + ($shipping ?? []));

            if ($diskonOngkir > 0) {
                $order->update(['ongkir' => max(0, $shippingCost - $diskonOngkir)]);
            }
            if ($voucher) {
                VoucherRedemption::create(['voucher_id' => $voucher->id, 'user_id' => $buyer->id, 'order_id' => $order->id]);
                $voucher->increment('dipakai');
            }

            if ($custom) {
                $custom->update(['status' => 'Dipesan', 'order_id' => $order->id]);
            } elseif ($variant) {
                $variant->decrement('stok', $data['jumlah']);
                $product->syncFromVariants();
            } else {
                $product->decrement('stok', $data['jumlah']);
            }

            return $order;
        });

        $this->notifier->newOrder($order); // di luar transaksi: gagal kirim tidak membatalkan pesanan
        ResolveOrderLocation::dispatch($order->id); // koordinat tujuan + jarak (di-queue, best-effort)

        return $order;
    }

    /** Penawaran pesanan khusus yang sah untuk pembeli & produk ini, atau OrderException. */
    private function customRequestFor(User $buyer, int $productId, int $requestId): CustomRequest
    {
        $custom = CustomRequest::find($requestId);
        if (!$custom || $custom->buyer_id !== $buyer->id || $custom->product_id !== $productId || !$custom->isReadyForCheckout()) {
            throw new OrderException('Penawaran pesanan khusus tidak valid atau sudah kedaluwarsa.', 'permintaan_id');
        }

        return $custom;
    }

    /** @return array{ongkir:int,kurir:string,layanan:string,kurir_label:string,estimasi:string}|null */
    private function quoteShipping(int $productId, array $data): ?array
    {
        $courier = $data['kurir'] ?? null;
        $service = $data['layanan'] ?? null;

        if (blank($courier) || blank($service)) {
            if ($this->shippingRates->configured()) {
                throw new OrderException('Pilih kurir dan layanan pengiriman terlebih dahulu.', 'kurir');
            }

            return null; // pengiriman online belum diaktifkan: alur lama tetap jalan
        }
        if (!$this->shippingRates->configured()) {
            throw new OrderException('Pengiriman online belum diaktifkan.', 'kurir');
        }

        $product = Product::with(['seller', 'variants'])->where('is_active', true)->find($productId);
        if (!$product || !$product->seller?->store_district_code) {
            throw new OrderException('Penjual belum melengkapi wilayah toko, ongkir tidak dapat dihitung.', 'kurir');
        }

        $variant = $product->variants->firstWhere('id', (int) ($data['variant_id'] ?? 0));
        $unit = $variant ? (float) $variant->harga : (float) $product->harga;

        try {
            $rates = $this->shippingRates->rates(
                ['postal_code' => $product->seller->kode_pos, 'search' => $product->seller->store_district, 'location' => implode(', ', array_filter([
                    $product->seller->lokasi, $product->seller->store_village, $product->seller->store_district,
                    $product->seller->store_regency, $product->seller->store_province,
                ])), 'village' => $product->seller->store_village, 'district' => $product->seller->store_district],
                ['postal_code' => $data['kode_pos'] ?? null, 'search' => $data['district_name'], 'location' => $data['full_location'], 'village' => $data['village_name'] ?? null, 'district' => $data['district_name']],
                (int) $product->berat_gram * (int) $data['jumlah'],
                (int) round($unit * (int) $data['jumlah']),
            );
        } catch (ExternalServiceException $e) {
            throw new OrderException($e->getMessage(), 'kurir');
        }

        $pick = $this->shippingRates->pick($rates, $courier, $service);
        if (!$pick) {
            throw new OrderException('Opsi pengiriman yang dipilih tidak tersedia. Hitung ulang ongkir.', 'kurir');
        }

        return [
            'ongkir' => $pick['price'],
            'kurir' => $pick['courier_code'],
            'layanan' => $pick['service_code'],
            'kurir_label' => $pick['label'],
            'estimasi' => $pick['estimate'],
        ];
    }

    /** Pembatalan oleh pembeli (hanya "Menunggu") atau penjual (sebelum dikirim). Alasan wajib. */
    public function cancel(Order $order, User $actor, string $reason): Order
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new OrderException('Alasan pembatalan wajib diisi.');
        }

        $order = DB::transaction(function () use ($order, $actor, $reason) {
            $locked = Order::with('product')->lockForUpdate()->findOrFail($order->id);

            $isBuyer = $locked->buyer_id === $actor->id;
            $isSeller = $locked->product && $locked->product->seller_id === $actor->id;

            if (!$isBuyer && !$isSeller) {
                throw new OrderException('Kamu tidak berhak membatalkan pesanan ini.');
            }
            if ($isBuyer && !$locked->canBeCancelledByBuyer()) {
                throw new OrderException('Pesanan tidak dapat dibatalkan karena sudah berstatus "'.$locked->status_label.'".');
            }
            if (!$isBuyer && !$locked->canBeCancelledBySeller()) {
                throw new OrderException('Pesanan berstatus "'.$locked->status_label.'" tidak dapat dibatalkan lagi.');
            }

            return $this->applyCancellation($locked, $reason, $isBuyer ? 'pembeli' : 'penjual');
        });

        $this->afterCancel($order);

        return $order;
    }

    /**
     * Pembatalan otomatis oleh sistem (mis. pembayaran kedaluwarsa). Hanya untuk pesanan "Menunggu".
     * Mengembalikan null bila pesanan sudah tidak dapat dibatalkan.
     */
    public function cancelBySystem(Order $order, string $reason): ?Order
    {
        return DB::transaction(function () use ($order, $reason) {
            $locked = Order::with('product')->lockForUpdate()->find($order->id);
            if (!$locked || $locked->status !== 'Menunggu') {
                return null;
            }

            return $this->applyCancellation($locked, $reason, 'sistem');
        });
    }

    /** Harus dipanggil di dalam transaksi dengan pesanan yang sudah di-lock. */
    private function applyCancellation(Order $locked, string $reason, string $by): Order
    {
        $attrs = [
            'status' => 'Dibatalkan',
            'alasan_batal' => $reason,
            'dibatalkan_pada' => now(),
            'dibatalkan_oleh' => $by,
        ];
        // Sudah dibayar: dana harus dikembalikan (diproses manual/di dashboard Midtrans).
        if ($locked->payment_status === 'paid') {
            $attrs['payment_status'] = 'refund_pending';
        }

        $locked->update($attrs);
        $locked->restock();

        return $locked;
    }

    /** Efek samping setelah commit: tutup tautan bayar yang masih terbuka + kabari para pihak. */
    private function afterCancel(Order $order): void
    {
        if ($order->payment_status === 'pending' && $order->payment_reference) {
            CancelMidtransTransaction::dispatch($order->payment_reference);
        }
        $this->notifier->statusChanged($order);
    }

    /** Penjual memajukan status: Menunggu → Diproses → Dikirim → Selesai. Resi opsional saat "Dikirim". */
    public function advance(Order $order, User $seller, string $status, ?string $resi = null): Order
    {
        $order = DB::transaction(function () use ($order, $seller, $status, $resi) {
            $locked = Order::with('product')->lockForUpdate()->findOrFail($order->id);

            if (!$locked->product || $locked->product->seller_id !== $seller->id) {
                throw new OrderException('Kamu tidak berhak mengubah pesanan ini.');
            }
            if ($status === 'Dibatalkan') {
                throw new OrderException('Pembatalan harus disertai alasan.');
            }
            if ($status === 'Diproses' && $locked->payment_method !== 'cod' && config('pasarlokal.payment.required_before_processing') && !$locked->isPaid()) {
                throw new OrderException('Pesanan belum dibayar. Tunggu pembeli menyelesaikan pembayaran sebelum memproses.');
            }
            if (!$locked->canTransitionTo($status)) {
                throw new OrderException('Status tidak dapat diubah dari "'.$locked->status_label.'" ke "'.$status.'".');
            }

            $column = ['Diproses' => 'diproses_pada', 'Dikirim' => 'dikirim_pada', 'Selesai' => 'selesai_pada'][$status];
            $attrs = ['status' => $status, $column => now()];
            if ($status === 'Selesai' && $locked->payment_method === 'cod' && !$locked->isPaid()) {
                $attrs['payment_status'] = 'paid';
                $attrs['paid_at'] = now();
            }
            if ($status === 'Dikirim' && filled($resi)) {
                $attrs['resi'] = trim($resi);
            }
            $locked->update($attrs);

            return $locked;
        });

        // RajaOngkir pada proyek ini dipakai untuk tarif. Penjual mengisi resi secara manual;
        // jangan otomatis memesan lewat Biteship karena tarif dan layanan yang dipilih berasal dari API berbeda.

        $this->notifier->statusChanged($order);

        return $order;
    }

    /**
     * Membuat nomor resi internal PasarLokal (format PL-YYMMDD-000123-AB12).
     * Hanya untuk pesanan "Diproses"/"Dikirim" yang belum punya resi. Bukan waybill resmi ekspedisi:
     * penjual tetap bisa menggantinya dengan resi ekspedisi lewat "Ubah resi" saat status "Dikirim".
     */
    public function generateResi(Order $order, User $seller): Order
    {
        $locked = null;
        $order = DB::transaction(function () use ($order, $seller, &$locked) {
            $locked = Order::with('product')->lockForUpdate()->findOrFail($order->id);

            if (!$locked->product || $locked->product->seller_id !== $seller->id) {
                throw new OrderException('Kamu tidak berhak mengubah pesanan ini.');
            }
            if (filled($locked->resi)) {
                throw new OrderException('Pesanan ini sudah memiliki nomor resi.');
            }
            if (!$locked->canGenerateResi()) {
                throw new OrderException('Resi hanya dapat dibuat untuk pesanan berstatus "Diproses" atau "Dikirim".');
            }

            do {
                $resi = Order::INTERNAL_RESI_PREFIX.now()->format('ymd').'-'
                    .str_pad((string) $locked->id, 6, '0', STR_PAD_LEFT).'-'
                    .strtoupper(\Illuminate\Support\Str::random(4));
            } while (Order::where('resi', $resi)->exists());

            $locked->update(['resi' => $resi]);

            return $locked;
        });

        // Pembeli baru perlu dikabari saat paket sudah berstatus "Dikirim".
        if ($order->status === 'Dikirim') {
            $this->notifier->statusChanged($order);
        }

        return $order;
    }

    /** Penjual mengisi/memperbarui nomor resi saat pesanan sudah "Dikirim". */
    public function updateResi(Order $order, User $seller, string $resi): Order
    {
        $order = DB::transaction(function () use ($order, $seller, $resi) {
            $locked = Order::with('product')->lockForUpdate()->findOrFail($order->id);

            if (!$locked->product || $locked->product->seller_id !== $seller->id) {
                throw new OrderException('Kamu tidak berhak mengubah pesanan ini.');
            }
            if ($locked->status !== 'Dikirim') {
                throw new OrderException('Nomor resi hanya dapat diisi saat pesanan berstatus "Dikirim".');
            }

            $locked->update(['resi' => trim($resi)]);

            return $locked;
        });

        $this->notifier->statusChanged($order);

        return $order;
    }

    /** Kurir menyatakan paket terkirim (webhook): Dikirim → Selesai. Idempoten. */
    public function completeBySystem(Order $order): bool
    {
        $done = DB::transaction(function () use ($order) {
            $locked = Order::lockForUpdate()->find($order->id);
            if (!$locked || $locked->status !== 'Dikirim') {
                return null;
            }
            $attrs = ['status' => 'Selesai', 'selesai_pada' => now()];
            if ($locked->payment_method === 'cod' && !$locked->isPaid()) { $attrs['payment_status'] = 'paid'; $attrs['paid_at'] = now(); }
            $locked->update($attrs);

            return $locked;
        });

        if ($done) {
            $this->notifier->statusChanged($done);
        }

        return (bool) $done;
    }
}
