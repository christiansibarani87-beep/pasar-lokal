<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

/** Halaman index CRUD produk milik penjual yang login: pencarian + pagination. */
class SellerProductController extends Controller
{
    public const PER_PAGE = 10;

    public function index(Request $request)
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:aktif,nonaktif'],
        ]);

        $q = trim((string) ($data['q'] ?? ''));
        $status = $data['status'] ?? null;

        $products = Product::where('seller_id', $request->user()->id)
            ->with('category')
            ->withCount(['orders', 'variants'])
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.$q.'%';
                $query->where(function ($w) use ($like) {
                    $w->where('nama_produk', 'like', $like)
                        ->orWhere('asal_daerah', 'like', $like)
                        ->orWhereHas('category', fn ($c) => $c->where('nama_kategori', 'like', $like));
                });
            })
            ->when($status, fn ($query) => $query->where('is_active', $status === 'aktif'))
            ->latest()
            ->paginate(self::PER_PAGE)
            ->withQueryString(); // q & status tetap terbawa saat pindah halaman

        return view('seller.products.index', compact('products', 'q', 'status'));
    }
}
