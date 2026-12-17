<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\Review;

class BuyerDashboardController extends Controller
{
    public function index()
    {
        $buyerId = auth()->id();
        $orderQuery = Order::where('buyer_id', $buyerId);

        $stats = [
            'total' => (clone $orderQuery)->count(),
            'menunggu' => (clone $orderQuery)->where('status', 'Menunggu')->count(),
            'berjalan' => (clone $orderQuery)->whereIn('status', ['Diproses', 'Dikirim'])->count(),
            'selesai' => (clone $orderQuery)->where('status', 'Selesai')->count(),
        ];

        $riwayatPesanan = (clone $orderQuery)->with(['product.seller', 'variant'])->latest()->take(5)->get();
        $reviewed = Review::where('user_id', $buyerId)->pluck('product_id')->all();
        $produkTerbaru = Product::with('category')->withStats()->where('is_active', true)->where('stok', '>', 0)->latest()->take(4)->get();

        return view('dashboard.buyer', compact('stats', 'riwayatPesanan', 'reviewed', 'produkTerbaru'));
    }
}
