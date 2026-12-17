<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReviewRequest;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ReviewController extends Controller
{
    /** Hanya pembeli yang pesanannya sudah "Selesai" yang boleh memberi/ubah ulasan. */
    public function store(StoreReviewRequest $request, int $id)
    {
        $product = Product::findOrFail($id);
        $user = $request->user();

        $purchased = Order::where('buyer_id', $user->id)
            ->where('product_id', $product->id)
            ->where('status', 'Selesai')
            ->exists();

        if (!$purchased) {
            return back()->with('error', 'Kamu hanya dapat mengulas produk yang pesanannya sudah selesai.');
        }

        $review = Review::updateOrCreate(
            ['product_id' => $product->id, 'user_id' => $user->id],
            $request->validated()
        );

        return redirect()->to(route('products.show', $product->id).'#ulasan')
            ->with('success', $review->wasRecentlyCreated ? 'Terima kasih, ulasanmu sudah terkirim!' : 'Ulasanmu berhasil diperbarui.');
    }

    public function destroy(Request $request, Review $review)
    {
        Gate::authorize('delete', $review);
        $productId = $review->product_id;
        $review->delete();

        return redirect()->to(route('products.show', $productId).'#ulasan')->with('success', 'Ulasan dihapus.');
    }
}
