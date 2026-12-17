<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    public function index(Request $request)
    {
        $products = Product::with(['category', 'seller'])->withStats()
            ->whereIn('id', $request->user()->wishlists()->select('product_id'))
            ->where('is_active', true)
            ->latest()->paginate(12);

        return view('wishlist.index', compact('products'));
    }

    /** Tambah/hapus produk dari daftar favorit. */
    public function toggle(Request $request, Product $product)
    {
        abort_unless($product->is_active, 404);
        $wish = $request->user()->wishlists()->where('product_id', $product->id)->first();

        if ($wish) {
            $wish->delete();
            $msg = 'Dihapus dari favorit.';
        } else {
            $request->user()->wishlists()->create(['product_id' => $product->id]);
            $msg = 'Ditambahkan ke favorit.';
        }

        return back()->with('success', $msg);
    }
}
