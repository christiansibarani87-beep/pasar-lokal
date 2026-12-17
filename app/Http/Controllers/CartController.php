<?php

namespace App\Http\Controllers;

use App\Exceptions\OrderException;
use App\Exceptions\ExternalServiceException;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CartController extends Controller
{
    private function cart(): array
    {
        return session()->get('cart', []);
    }

    public function index()
    {
        $cart = $this->cart();
        $items = collect($cart)->map(function ($item, $key) {
            $product = Product::with(['seller', 'variants', 'images'])->find($item['product_id']);
            if (!$product || !$product->is_active) return null;

            $variant = !empty($item['variant_id'])
                ? $product->variants->firstWhere('id', (int) $item['variant_id'])
                : null;

            $price = $variant ? (float) $variant->harga : (float) $product->harga;
            $stock = $variant ? (int) $variant->stok : (int) $product->stok;

            return [
                'key' => $key, 'product' => $product, 'variant' => $variant,
                'quantity' => (int) $item['quantity'], 'price' => $price,
                'stock' => $stock, 'subtotal' => $price * (int) $item['quantity'],
            ];
        })->filter()->values();

        $total = $items->sum('subtotal');
        return view('cart.index', compact('items', 'total'));
    }

    public function add(Request $request, int $product)
    {
        $data = $request->validate([
            'variant_id' => ['nullable', 'integer'],
            'quantity' => ['required', 'integer', 'min:1', 'max:10000'],
        ]);

        $item = Product::with('variants')->where('is_active', true)->findOrFail($product);
        abort_if($item->seller_id === $request->user()?->id, 403, 'Tidak dapat memasukkan produk sendiri.');

        $variant = null;
        if ($item->variants->isNotEmpty()) {
            $variant = $item->variants->firstWhere('id', (int) ($data['variant_id'] ?? 0));
            if (!$variant) return back()->with('error', 'Pilih jenis/ukuran produk terlebih dahulu.');
        }

        $stock = $variant ? (int) $variant->stok : (int) $item->stok;
        if ($stock < 1) return back()->with('error', 'Stok produk sedang habis.');

        $key = $item->id . ':' . ($variant?->id ?? '0');
        $cart = $this->cart();
        $newQuantity = (int) ($cart[$key]['quantity'] ?? 0) + (int) $data['quantity'];

        if ($newQuantity > $stock) {
            return back()->with('error', 'Jumlah melebihi stok tersedia. Stok saat ini: '.$stock.'.');
        }

        $cart[$key] = [
            'product_id' => $item->id,
            'variant_id' => $variant?->id,
            'quantity' => $newQuantity,
        ];
        session()->put('cart', $cart);

        return redirect()->route('cart.index')->with('success', 'Produk berhasil ditambahkan ke keranjang.');
    }

    public function update(Request $request, string $key)
    {
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:10000']]);
        $cart = $this->cart();
        abort_unless(isset($cart[$key]), 404);

        $item = Product::with('variants')->find($cart[$key]['product_id']);
        if (!$item || !$item->is_active) {
            unset($cart[$key]);
            session()->put('cart', $cart);
            return back()->with('error', 'Produk tidak tersedia dan telah dihapus dari keranjang.');
        }

        $variant = !empty($cart[$key]['variant_id'])
            ? $item->variants->firstWhere('id', (int) $cart[$key]['variant_id'])
            : null;
        $stock = $variant ? (int) $variant->stok : (int) $item->stok;

        if (($cart[$key]['variant_id'] ?? null) && !$variant) {
            return back()->with('error', 'Varian produk sudah tidak tersedia.');
        }
        if ((int) $data['quantity'] > $stock) {
            return back()->with('error', 'Jumlah melebihi stok tersedia ('.$stock.').');
        }

        $cart[$key]['quantity'] = (int) $data['quantity'];
        session()->put('cart', $cart);
        return back()->with('success', 'Jumlah produk diperbarui.');
    }

    public function remove(string $key)
    {
        $cart = $this->cart();
        unset($cart[$key]);
        session()->put('cart', $cart);
        return back()->with('success', 'Produk dihapus dari keranjang.');
    }

    public function checkout(Request $request, OrderService $orders)
    {
        $request->validate([
            'nomor_hp' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{8,20}$/'],
            'alamat' => ['required', 'string', 'min:10', 'max:2000'],
            'kota_tujuan' => ['required', 'string', 'min:2', 'max:120'],
            'payment_method' => ['required', 'in:cod,ewallet,bank_transfer'],
        ]);

        if ($request->input('payment_method') !== 'cod' && !app(\App\Services\PaymentService::class)->enabled()) {
            return redirect()->route('cart.index')->with('error', 'Pembayaran e-wallet/transfer belum aktif. Pilih COD atau konfigurasi Midtrans terlebih dahulu.');
        }

        $cart = $this->cart();
        if (!$cart) return redirect()->route('cart.index')->with('error', 'Keranjang masih kosong.');

        // Ongkir online dipilih per produk pada halaman checkout produk yang sudah tersedia.
        if (app(\App\Services\RajaOngkirRateService::class)->configured()) {
            return redirect()->route('cart.index')->with('error', 'Pengiriman online aktif. Untuk menghitung ongkir yang tepat, checkout setiap produk melalui tombol "Beli sekarang" pada halaman produk.');
        }

        $created = 0;
        foreach ($cart as $key => $item) {
            $product = Product::with('variants')->where('is_active', true)->find($item['product_id']);
            if (!$product || $product->seller_id === $request->user()->id) {
                return redirect()->route('cart.index')->with('error', 'Ada produk yang tidak tersedia atau milik toko Anda. Periksa keranjang.');
            }
            $variant = !empty($item['variant_id'])
                ? $product->variants->firstWhere('id', (int) $item['variant_id'])
                : null;
            if (!empty($item['variant_id']) && !$variant) {
                return redirect()->route('cart.index')->with('error', 'Varian '.$product->nama_produk.' sudah tidak tersedia.');
            }
            $stock = $variant ? (int) $variant->stok : (int) $product->stok;
            if ($stock < (int) $item['quantity']) {
                return redirect()->route('cart.index')->with('error', 'Stok '.$product->nama_produk.' tidak mencukupi. Perbarui jumlah keranjang.');
            }
        }

        foreach ($cart as $key => $item) {
            try {
                $orders->place($request->user(), (int) $item['product_id'], [
                    'variant_id' => $item['variant_id'] ?? null,
                    'jumlah' => (int) $item['quantity'],
                    'nomor_hp' => $request->input('nomor_hp'),
                    'alamat' => $request->input('alamat'),
                    'kota_tujuan' => $request->input('kota_tujuan'),
                    'payment_method' => $request->input('payment_method'),
                    'whatsapp_opt_in' => false,
                ]);
            } catch (OrderException|ExternalServiceException $e) {
                return redirect()->route('cart.index')->with('error', $created
                    ? $created.' pesanan berhasil dibuat. Produk berikutnya gagal diproses: '.$e->getMessage()
                    : $e->getMessage());
            }
            $created++;
            unset($cart[$key]);
            session()->put('cart', $cart); // hindari pesanan ganda bila item berikutnya gagal
        }

        session()->forget('cart');
        return redirect()->route('orders.index')->with('success', $created.' pesanan berhasil dibuat dari keranjang. Setiap produk tercatat sebagai pesanan tersendiri.');
    }
}
