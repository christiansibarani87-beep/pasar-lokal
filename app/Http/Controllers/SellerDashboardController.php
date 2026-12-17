<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;

class SellerDashboardController extends Controller
{
    public const LOW_STOCK = 3;

    public function index()
    {
        $sellerId = auth()->id();
        $productQuery = Product::where('seller_id', $sellerId);
        $orderQuery = Order::whereHas('product', fn ($q) => $q->where('seller_id', $sellerId));
        $productIds = Product::where('seller_id', $sellerId)->select('id');

        $stats = [
            'produk' => (clone $productQuery)->count(),
            'produk_aktif' => (clone $productQuery)->where('is_active', true)->count(),
            'baru' => (clone $orderQuery)->where('status', 'Menunggu')->count(),
            'aktif' => (clone $orderQuery)->whereIn('status', ['Diproses', 'Dikirim'])->count(),
            'selesai' => (clone $orderQuery)->where('status', 'Selesai')->count(),
            'pendapatan' => (float) (clone $orderQuery)->where('status', 'Selesai')->sum('total_harga'),
            'rating' => Review::whereIn('product_id', $productIds)->avg('rating'),
            'ulasan' => Review::whereIn('product_id', $productIds)->count(),
        ];

        // Produk tanpa varian: stok produk. Produk bervarian: stok masing-masing varian.
        $stokMenipis = (clone $productQuery)->where('is_active', true)->whereDoesntHave('variants')
            ->where('stok', '<=', self::LOW_STOCK)->get()
            ->map(fn (Product $p) => ['product' => $p, 'label' => null, 'stok' => $p->stok])
            ->concat(
                ProductVariant::with('product')
                    ->whereHas('product', fn ($q) => $q->where('seller_id', $sellerId)->where('is_active', true))
                    ->where('stok', '<=', self::LOW_STOCK)->get()
                    ->map(fn (ProductVariant $v) => ['product' => $v->product, 'label' => $v->label, 'stok' => $v->stok])
            )
            ->sortBy('stok')->values();

        $daftarProduk = (clone $productQuery)->withCount(['orders', 'variants'])->withStats()->latest()->take(15)->get();

        // Pesanan yang butuh tindakan penjual (baru & sedang berjalan).
        $perluTindakan = (clone $orderQuery)->with(['product', 'variant'])
            ->whereIn('status', ['Menunggu', 'Diproses', 'Dikirim'])
            ->orderByRaw("case status when 'Menunggu' then 0 when 'Diproses' then 1 else 2 end")
            ->latest()->take(8)->get();

        return view('dashboard.seller', compact('stats', 'stokMenipis', 'daftarProduk', 'perluTindakan'));
    }
}
