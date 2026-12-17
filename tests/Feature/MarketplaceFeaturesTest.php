<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MarketplaceFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private function seller(array $o = []): User
    {
        return User::factory()->create(array_merge(['role' => 'seller', 'name' => 'Penjual Satu'], $o));
    }

    private function buyer(array $o = []): User
    {
        return User::factory()->create(array_merge(['role' => 'buyer', 'name' => 'Pembeli Satu'], $o));
    }

    private function product(User $seller, array $o = []): Product
    {
        $cat = Category::firstOrCreate(['nama_kategori' => 'Makanan']);

        return Product::create(array_merge([
            'seller_id' => $seller->id, 'category_id' => $cat->id, 'nama_produk' => 'Kopi Sidikalang',
            'deskripsi' => 'Kopi arabika pilihan dari dataran tinggi Dairi.', 'harga' => 50000, 'stok' => 10,
            'nama_penjual' => $seller->name, 'asal_daerah' => 'Dairi', 'is_active' => true,
        ], $o));
    }

    private function productPayload(array $o = []): array
    {
        return array_merge([
            'nama_produk' => 'Tenun Ulos', 'category_id' => Category::firstOrCreate(['nama_kategori' => 'Kerajinan'])->id,
            'asal_daerah' => 'Balige', 'deskripsi' => 'Kain tenun ulos asli buatan tangan pengrajin Balige.',
            'harga' => 100000, 'stok' => 5,
        ], $o);
    }

    public function test_all_public_pages_render_in_both_roles(): void
    {
        $seller = $this->seller(['nama_toko' => 'Toko Kopi', 'bio' => 'Bio toko', 'lokasi' => 'Balige']);
        $buyer = $this->buyer();
        $p = $this->product($seller);
        $p->variants()->createMany([
            ['jenis' => 'Original', 'ukuran' => '250 gr', 'harga' => 50000, 'stok' => 5],
            ['jenis' => 'Pedas', 'ukuran' => '500 gr', 'harga' => 90000, 'stok' => 3],
        ]);
        $p->syncFromVariants();
        $p->images()->createMany([['path' => 'https://x.test/a.jpg', 'urutan' => 0], ['path' => 'https://x.test/b.jpg', 'urutan' => 1]]);
        $p->syncCover();

        $this->get('/')->assertOk()->assertSee('Kopi Sidikalang')->assertSee('id="filterPanel"', false)->assertSee('Mulai');
        $this->get('/?q=kopi&min_rating=3&sort=rating&in_stock=1')->assertOk();
        $this->get("/products/{$p->id}")->assertOk()->assertSee('carousel-item', false)->assertSee('Deskripsi')->assertSee('Toko Kopi');
        $this->get("/penjual/{$seller->id}")->assertOk()->assertSee('Toko Kopi')->assertSee('Bio toko')->assertSee('Kopi Sidikalang');
        $this->get("/penjual/{$buyer->id}")->assertNotFound();
        $this->get('/login')->assertOk()->assertSee('data-theme-toggle', false);
        $this->get('/register')->assertOk();
        $this->get('/forgot-password')->assertOk();

        $this->actingAs($buyer)->get("/products/{$p->id}")->assertOk();
        $this->actingAs($buyer)->get('/buyer/dashboard')->assertOk();
        $this->actingAs($buyer)->get('/orders')->assertOk();
        $this->actingAs($buyer)->get('/profile')->assertOk();
        $this->actingAs($buyer)->get("/orders/create/{$p->id}?varian={$p->variants->first()->id}")->assertOk()->assertSee('Ringkasan pesanan');

        $this->actingAs($seller)->get('/seller/dashboard')->assertOk();
        $this->actingAs($seller)->get('/products/create')->assertOk()->assertSee('variantTpl', false);
        $this->actingAs($seller)->get("/products/{$p->id}/edit")->assertOk()->assertSee('Original');
        $this->actingAs($seller)->get('/profile')->assertOk()->assertSee('Nama toko');
        $this->actingAs($seller)->get('/orders')->assertOk();
    }

    public function test_seller_creates_product_with_multiple_photos_and_variants(): void
    {
        Storage::fake('public');
        $seller = $this->seller();

        $res = $this->actingAs($seller)->post('/products', $this->productPayload([
            'harga' => null, 'stok' => null,
            'gambar_files' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.png'), UploadedFile::fake()->image('c.webp')],
            'variants' => [
                ['jenis' => 'Merah', 'ukuran' => 'M', 'harga' => 120000, 'stok' => 4],
                ['jenis' => 'Merah', 'ukuran' => 'L', 'harga' => 130000, 'stok' => 2],
                ['jenis' => '', 'ukuran' => '', 'harga' => '', 'stok' => ''], // baris kosong diabaikan
            ],
        ]));

        $res->assertRedirect(route('seller.dashboard'));
        $p = Product::with(['images', 'variants'])->firstOrFail();
        $this->assertCount(3, $p->images);
        $this->assertCount(2, $p->variants);
        $this->assertEquals(120000, (float) $p->harga);   // termurah
        $this->assertEquals(6, $p->stok);                  // total stok
        $this->assertSame($p->images->first()->path, $p->gambar);
        Storage::disk('public')->assertExists($p->images->first()->path);
        $this->assertCount(3, $p->gambar_urls);
    }

    public function test_product_validation_description_and_duplicate_variants(): void
    {
        $seller = $this->seller();
        $this->actingAs($seller)->post('/products', $this->productPayload(['deskripsi' => 'pendek']))->assertSessionHasErrors('deskripsi');
        $this->actingAs($seller)->post('/products', $this->productPayload([
            'variants' => [['jenis' => 'A', 'ukuran' => 'S', 'harga' => 1, 'stok' => 1], ['jenis' => 'a', 'ukuran' => 's', 'harga' => 2, 'stok' => 1]],
        ]))->assertSessionHasErrors('variants');
        $this->actingAs($seller)->post('/products', $this->productPayload([
            'variants' => [['jenis' => '', 'ukuran' => '', 'harga' => 5000, 'stok' => 1]],
        ]))->assertSessionHasErrors();
        $this->assertSame(0, Product::count());
    }

    public function test_max_images_enforced(): void
    {
        Storage::fake('public');
        $files = array_map(fn ($i) => UploadedFile::fake()->image("$i.jpg"), range(1, 9));
        $this->actingAs($this->seller())->post('/products', $this->productPayload(['gambar_files' => $files]))->assertSessionHasErrors();
        $this->assertSame(0, Product::count());
    }

    public function test_update_removes_photo_sets_cover_and_syncs_variants(): void
    {
        Storage::fake('public');
        $seller = $this->seller();
        $p = $this->product($seller);
        $p->images()->createMany([['path' => 'produk/a.jpg', 'urutan' => 0], ['path' => 'produk/b.jpg', 'urutan' => 1], ['path' => 'produk/c.jpg', 'urutan' => 2]]);
        $p->syncCover();
        Storage::disk('public')->put('produk/a.jpg', 'x');
        $v = $p->variants()->create(['jenis' => 'Lama', 'ukuran' => null, 'harga' => 1000, 'stok' => 1]);
        $p->variants()->create(['jenis' => 'Hapus', 'ukuran' => null, 'harga' => 2000, 'stok' => 1]);
        [$a, $b, $c] = $p->images->all();

        $this->actingAs($seller)->put("/products/{$p->id}", $this->productPayload([
            'hapus_gambar' => [$a->id], 'sampul_id' => $c->id,
            'gambar_files' => [UploadedFile::fake()->image('new.jpg')],
            'variants' => [['id' => $v->id, 'jenis' => 'Baru', 'ukuran' => '1 L', 'harga' => 7000, 'stok' => 9]],
        ]))->assertRedirect(route('seller.dashboard'));

        $p->refresh()->load(['images', 'variants']);
        $this->assertCount(3, $p->images);                    // 3 - 1 + 1
        $this->assertSame('produk/c.jpg', $p->gambar);        // sampul pilihan
        $this->assertFalse($p->images->contains('id', $a->id));
        Storage::disk('public')->assertMissing('produk/a.jpg');
        $this->assertCount(1, $p->variants);
        $this->assertSame('Baru', $p->variants->first()->jenis);
        $this->assertEquals(7000, (float) $p->harga);
        $this->assertEquals(9, $p->stok);
    }

    public function test_legacy_product_with_single_gambar_gets_gallery_row_on_edit(): void
    {
        $seller = $this->seller();
        $p = $this->product($seller, ['gambar' => 'https://x.test/old.jpg']);
        $this->actingAs($seller)->get("/products/{$p->id}/edit")->assertOk();
        $this->assertSame(1, $p->images()->count());
        $this->get("/products/{$p->id}")->assertOk()->assertSee('https://x.test/old.jpg', false);
    }

    public function test_order_with_variant_then_buyer_cancel_restocks(): void
    {
        $seller = $this->seller();
        $buyer = $this->buyer();
        $p = $this->product($seller);
        $v = $p->variants()->create(['jenis' => 'Pedas', 'ukuran' => '250 gr', 'harga' => 20000, 'stok' => 5]);
        $p->syncFromVariants();

        // varian wajib dipilih
        $this->actingAs($buyer)->post("/orders/{$p->id}", ['nomor_hp' => '081234567890', 'jumlah' => 1, 'alamat' => 'Jl. Merdeka No. 1', 'kota_tujuan' => 'Medan', 'payment_method' => 'cod'])->assertSessionHasErrors('variant_id');

        $this->actingAs($buyer)->post("/orders/{$p->id}", ['variant_id' => $v->id, 'nomor_hp' => '081234567890', 'jumlah' => 2, 'alamat' => 'Jl. Merdeka No. 1', 'kota_tujuan' => 'Medan', 'payment_method' => 'cod'])->assertRedirect('/orders');
        $order = Order::firstOrFail();
        $this->assertEquals(40000, (float) $order->total_harga);
        $this->assertSame('Pedas · 250 gr', $order->varian);
        $this->assertSame(3, $v->fresh()->stok);
        $this->assertSame(3, $p->fresh()->stok);

        // penjual lain tidak boleh membatalkan, pembeli lain juga tidak
        $this->actingAs($seller)->patch("/orders/{$order->id}/cancel", ['alasan_batal' => 'x'])->assertForbidden();
        $this->actingAs($this->buyer(['email' => 'lain@example.com']))->patch("/orders/{$order->id}/cancel", ['alasan_batal' => 'xxx'])->assertForbidden();

        $this->actingAs($buyer)->patch("/orders/{$order->id}/cancel", ['alasan_batal' => 'Salah pilih'])->assertSessionHas('success');
        $order->refresh();
        $this->assertSame('Dibatalkan', $order->status);
        $this->assertSame('Salah pilih', $order->alasan_batal);
        $this->assertNotNull($order->dibatalkan_pada);
        $this->assertSame(5, $v->fresh()->stok);
        $this->assertSame(5, $p->fresh()->stok);

        // tidak bisa dibatalkan dua kali (stok tidak bertambah lagi)
        $this->actingAs($buyer)->patch("/orders/{$order->id}/cancel", ['alasan_batal' => 'Lagi'])->assertSessionHas('error');
        $this->assertSame(5, $p->fresh()->stok);
    }

    public function test_cannot_cancel_after_seller_processes(): void
    {
        $seller = $this->seller();
        $buyer = $this->buyer();
        $p = $this->product($seller);
        $this->actingAs($buyer)->post("/orders/{$p->id}", ['nomor_hp' => '081234567890', 'jumlah' => 3, 'alamat' => 'Jl. Merdeka No. 1', 'kota_tujuan' => 'Medan', 'payment_method' => 'cod']);
        $order = Order::firstOrFail();
        $this->assertSame(7, $p->fresh()->stok);

        $this->actingAs($seller)->patch("/orders/{$order->id}/status", ['status' => 'Diproses'])->assertSessionHas('success');
        $this->actingAs($buyer)->patch("/orders/{$order->id}/cancel", ['alasan_batal' => 'Batal ah'])->assertSessionHas('error');
        $this->assertSame('Diproses', $order->fresh()->status);
        $this->assertSame(7, $p->fresh()->stok);

        // penjual membatalkan -> stok kembali; status final tidak bisa diubah lagi
        $this->actingAs($seller)->patch("/orders/{$order->id}/status", ['status' => 'Dibatalkan'])->assertSessionHasErrors('alasan_batal');
        $this->assertSame(7, $p->fresh()->stok);
        $this->actingAs($seller)->patch("/orders/{$order->id}/status", ['status' => 'Dibatalkan', 'alasan_batal' => 'Stok rusak']);
        $this->assertSame(10, $p->fresh()->stok);
        $this->assertSame('penjual', $order->fresh()->dibatalkan_oleh);
        $this->actingAs($seller)->patch("/orders/{$order->id}/status", ['status' => 'Menunggu'])->assertSessionHas('error');
        $this->assertSame('Dibatalkan', $order->fresh()->status);
        $this->assertSame(10, $p->fresh()->stok);
    }

    public function test_reviews_only_after_completed_order_and_rating_aggregates(): void
    {
        $seller = $this->seller();
        $buyer = $this->buyer();
        $p = $this->product($seller);

        $this->actingAs($buyer)->post("/products/{$p->id}/reviews", ['rating' => 5, 'komentar' => 'Enak'])->assertSessionHas('error');
        $this->assertSame(0, Review::count());

        $this->actingAs($buyer)->post("/orders/{$p->id}", ['nomor_hp' => '081234567890', 'jumlah' => 1, 'alamat' => 'Jl. Merdeka No. 1', 'kota_tujuan' => 'Medan', 'payment_method' => 'cod']);
        $order = Order::firstOrFail();
        $this->actingAs($buyer)->post("/products/{$p->id}/reviews", ['rating' => 5])->assertSessionHas('error'); // belum selesai
        $order->update(['status' => 'Selesai']);

        $this->actingAs($buyer)->post("/products/{$p->id}/reviews", ['rating' => 6])->assertSessionHasErrors('rating');
        $this->actingAs($buyer)->post("/products/{$p->id}/reviews", ['rating' => 4, 'komentar' => 'Mantap'])->assertSessionHas('success');
        $this->actingAs($buyer)->post("/products/{$p->id}/reviews", ['rating' => 5, 'komentar' => 'Sangat mantap'])->assertSessionHas('success');
        $this->assertSame(1, Review::count());                       // diperbarui, bukan dobel
        $this->assertSame(5, Review::first()->rating);

        // penjual tidak bisa mengulas
        $this->actingAs($seller)->post("/products/{$p->id}/reviews", ['rating' => 5])->assertForbidden();

        $this->get("/products/{$p->id}")->assertOk()->assertSee('Sangat mantap')->assertSee('Pembeli terverifikasi');
        $this->get('/')->assertSee('(1)', false);
        $this->get("/penjual/{$seller->id}")->assertOk()->assertSee('Sangat mantap');

        // hanya pemilik yang boleh menghapus
        $this->actingAs($this->buyer(['email' => 'x@example.com']))->delete('/reviews/'.Review::first()->id)->assertForbidden();
        $this->actingAs($buyer)->delete('/reviews/'.Review::first()->id)->assertRedirect();
        $this->assertSame(0, Review::count());
    }

    public function test_search_and_filters(): void
    {
        $s1 = $this->seller(); $s2 = $this->seller(['email' => 's2@example.com', 'nama_toko' => 'Toko Ulos']);
        $kopi = $this->product($s1, ['nama_produk' => 'Kopi Gayo', 'harga' => 40000, 'asal_daerah' => 'Aceh']);
        $ulos = $this->product($s2, ['nama_produk' => 'Ulos Batak', 'harga' => 300000, 'asal_daerah' => 'Balige', 'stok' => 0]);
        $buyer = $this->buyer();
        Order::create(['buyer_id' => $buyer->id, 'product_id' => $kopi->id, 'nama_pembeli' => 'x', 'nomor_hp' => '1', 'jumlah' => 1, 'total_harga' => 1, 'alamat' => 'a', 'status' => 'Selesai']);
        Review::create(['product_id' => $kopi->id, 'user_id' => $buyer->id, 'rating' => 5]);

        $this->get('/?q=ulos')->assertSee('Ulos Batak')->assertDontSee('Kopi Gayo');
        $this->get('/?q=Toko Ulos')->assertSee('Ulos Batak');                       // cari lewat nama toko
        $this->get('/?daerah=Aceh')->assertSee('Kopi Gayo')->assertDontSee('Ulos Batak');
        $this->get('/?min_price=100000')->assertSee('Ulos Batak')->assertDontSee('Kopi Gayo');
        $this->get('/?max_price=100000')->assertSee('Kopi Gayo')->assertDontSee('Ulos Batak');
        $this->get('/?in_stock=1')->assertSee('Kopi Gayo')->assertDontSee('Ulos Batak');
        $this->get('/?min_rating=4')->assertSee('Kopi Gayo')->assertDontSee('Ulos Batak');
        $this->get('/?sort=price_desc')->assertOk();
        $this->get('/?sort=best_seller')->assertOk();
        $this->get('/?sort=rating')->assertOk();
        $this->get("/penjual/{$s1->id}?q=zzz")->assertSee('Belum ada produk');
    }

    public function test_seller_profile_update_renames_products(): void
    {
        $seller = $this->seller();
        $p = $this->product($seller);
        $this->actingAs($seller)->patch('/profile', [
            'name' => 'Penjual Satu', 'email' => $seller->email, 'nama_toko' => 'Kopi Nusantara', 'lokasi' => 'Balige', 'bio' => 'Halo',
        ])->assertRedirect('/profile');
        $this->assertSame('Kopi Nusantara', $seller->fresh()->nama_tampil);
        $this->assertSame('Kopi Nusantara', $p->fresh()->nama_penjual);
    }

    public function test_variant_migration_copies_existing_cover_image(): void
    {
        // Produk lama (kolom gambar) tetap tampil memakai fallback galeri.
        $p = $this->product($this->seller(), ['gambar' => 'produk/lama.jpg']);
        $this->assertSame([asset('storage/produk/lama.jpg')], $p->fresh()->gambar_urls);
    }
}
