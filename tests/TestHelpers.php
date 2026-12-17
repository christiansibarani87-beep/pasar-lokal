<?php

namespace Tests;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;

/** Pembantu pembuatan data untuk tes. */
trait TestHelpers
{
    /**
     * Http::fake() berulang dalam satu tes TIDAK menimpa stub sebelumnya (yang pertama menang).
     * Helper ini mereset klien HTTP lebih dulu sehingga setiap skenario benar-benar terisolasi.
     */
    protected function fakeHttp(array|callable|null $stubs = null): void
    {
        \Illuminate\Support\Facades\Http::swap(new \Illuminate\Http\Client\Factory());
        \Illuminate\Support\Facades\Http::fake($stubs);
    }

    protected function makeSeller(array $o = []): User
    {
        return User::factory()->create(array_merge(['role' => 'seller', 'name' => 'Penjual'], $o));
    }

    protected function makeBuyer(array $o = []): User
    {
        return User::factory()->create(array_merge(['role' => 'buyer', 'name' => 'Pembeli'], $o));
    }

    protected function makeProduct(User $seller, array $o = []): Product
    {
        return Product::create(array_merge([
            'seller_id' => $seller->id, 'category_id' => Category::firstOrCreate(['nama_kategori' => 'Makanan'])->id,
            'nama_produk' => 'Kopi', 'deskripsi' => 'Kopi arabika pilihan dari dataran tinggi.', 'harga' => 50000, 'stok' => 10,
            'nama_penjual' => $seller->name, 'asal_daerah' => 'Dairi', 'is_active' => true, 'berat_gram' => 400,
        ], $o));
    }

    protected function makeOrder(User $buyer, Product $p, array $o = []): Order
    {
        return Order::create(array_merge([
            'buyer_id' => $buyer->id, 'product_id' => $p->id, 'nama_pembeli' => $buyer->name, 'nomor_hp' => '0812345678',
            'jumlah' => 1, 'total_harga' => $p->harga, 'alamat' => 'Jl. Merdeka No. 1', 'status' => 'Menunggu',
        ], $o));
    }
}
