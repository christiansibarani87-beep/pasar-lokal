<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductFilterRequest;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;

/** Profil publik penjual beserta katalog produknya. */
class SellerController extends Controller
{
    public function show(ProductFilterRequest $request, int $id)
    {
        $seller = User::where('role', 'seller')->findOrFail($id);

        $products = Product::with('category')
            ->withStats()
            ->where('seller_id', $seller->id)
            ->where('is_active', true)
            ->filter($request->filters())
            ->paginate(12)
            ->withQueryString();

        $productIds = Product::where('seller_id', $seller->id)->select('id');
        $stats = [
            'produk' => Product::where('seller_id', $seller->id)->where('is_active', true)->count(),
            'terjual' => (int) Order::whereIn('product_id', $productIds)->where('status', 'Selesai')->sum('jumlah'),
            'rating' => Review::whereIn('product_id', $productIds)->avg('rating'),
            'ulasan' => Review::whereIn('product_id', $productIds)->count(),
        ];

        $categories = Category::whereHas('products', fn ($q) => $q->where('seller_id', $seller->id)->where('is_active', true))
            ->orderBy('nama_kategori')->get();

        $latestReviews = Review::with(['user', 'product'])
            ->whereIn('product_id', $productIds)->latest()->take(4)->get();

        return view('sellers.show', compact('seller', 'products', 'stats', 'categories', 'latestReviews'));
    }
}
