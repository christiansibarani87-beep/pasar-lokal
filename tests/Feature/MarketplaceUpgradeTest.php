<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderComplaint;
use App\Models\Product;
use App\Models\User;
use App\Services\ProductService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MarketplaceUpgradeTest extends TestCase
{
    use RefreshDatabase;

    private function seller(array $o = []): User
    {
        return User::factory()->create($o + ['role' => 'seller', 'name' => 'Ibu Tenun', 'nama_toko' => 'Tenun Toba']);
    }

    private function buyer(): User
    {
        return User::factory()->create(['role' => 'buyer', 'name' => 'Pembeli']);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'name' => 'Admin']);
    }

    private function product(User $seller, array $o = []): Product
    {
        $p = Product::create($o + [
            'seller_id' => $seller->id, 'category_id' => Category::firstOrCreate(['nama_kategori' => 'Kriya'])->id,
            'nama_produk' => 'Ulos Batak', 'deskripsi' => 'Kain ulos tenun tangan khas Batak yang dibuat turun-temurun.',
            'harga' => 250000, 'stok' => 5, 'nama_penjual' => $seller->name, 'asal_daerah' => 'Kabupaten Toba', 'is_active' => true,
        ]);

        return $p;
    }

    private function order(User $buyer, Product $p, string $status = 'Selesai'): Order
    {
        $o = Order::create([
            'buyer_id' => $buyer->id, 'product_id' => $p->id, 'nama_pembeli' => $buyer->name, 'nomor_hp' => '0812345678',
            'jumlah' => 1, 'total_harga' => 250000, 'alamat' => 'Jl. Merdeka 1', 'status' => $status,
        ]);
        $o->forceFill(['selesai_pada' => $status === 'Selesai' ? now() : null])->save();

        return $o;
    }

    // ---------- Admin ----------
    public function test_admin_panel_is_restricted_to_admin(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->actingAs($this->buyer())->get('/admin')->assertForbidden();
        $this->actingAs($this->seller())->get('/admin/penjual')->assertForbidden();
        $this->actingAs($this->admin())->get('/admin')->assertOk()->assertSee('Komplain terbuka');
        $this->actingAs($this->admin())->get('/dashboard')->assertRedirect('/admin');
    }

    public function test_make_admin_command_promotes_and_revokes(): void
    {
        $u = $this->buyer();
        $this->artisan('pasarlokal:make-admin', ['email' => $u->email])->assertSuccessful();
        $this->assertSame('admin', $u->fresh()->role);
        $this->artisan('pasarlokal:make-admin', ['email' => $u->email, '--revoke' => true])->assertSuccessful();
        $this->assertSame('buyer', $u->fresh()->role);
        $this->artisan('pasarlokal:make-admin', ['email' => 'tidak@ada.com'])->assertFailed();
    }

    public function test_admin_verifies_seller_and_badge_appears(): void
    {
        $seller = $this->seller();
        $p = $this->product($seller);
        $this->get('/products/'.$p->id)->assertOk()->assertDontSee('Terverifikasi');

        $this->actingAs($this->admin())->patch("/admin/penjual/{$seller->id}/verifikasi")->assertSessionHas('success');
        $this->assertNotNull($seller->fresh()->verified_at);
        $this->get('/products/'.$p->id)->assertOk()->assertSee('Terverifikasi');
        $this->get('/penjual/'.$seller->id)->assertOk()->assertSee('Terverifikasi');

        $this->actingAs($this->admin())->patch("/admin/penjual/{$seller->id}/verifikasi");
        $this->assertNull($seller->fresh()->verified_at);
    }

    public function test_seller_cannot_self_verify_or_self_feature_via_profile_or_product_forms(): void
    {
        $seller = $this->seller();
        $p = $this->product($seller);
        $this->actingAs($seller)->patch('/profile', ['name' => 'X', 'email' => $seller->email, 'verified_at' => now()->toDateTimeString(), 'role' => 'admin']);
        $fresh = $seller->fresh();
        $this->assertNull($fresh->verified_at);
        $this->assertSame('seller', $fresh->role);
        $this->actingAs($seller)->put('/products/'.$p->id, ['category_id' => $p->category_id, 'nama_produk' => 'Ulos', 'deskripsi' => str_repeat('a', 30), 'harga' => 1000, 'stok' => 1, 'asal_daerah' => 'Toba', 'is_featured' => 1]);
        $this->assertFalse($p->fresh()->is_featured);
    }

    public function test_featured_products_show_on_home_only_when_curated(): void
    {
        $seller = $this->seller();
        $p = $this->product($seller);
        $this->get('/')->assertOk()->assertDontSee('Pilihan Kurasi');

        $this->actingAs($this->admin())->patch("/admin/produk/{$p->id}/kurasi")->assertSessionHas('success');
        $this->assertTrue($p->fresh()->is_featured);
        auth()->logout();
        $this->get('/')->assertOk()->assertSee('Pilihan Kurasi')->assertSee('Ulos Batak');

        // menurunkan produk otomatis melepas kurasi
        $this->actingAs($this->admin())->patch("/admin/produk/{$p->id}/tayang");
        $this->assertFalse($p->fresh()->is_featured);
        $this->assertFalse($p->fresh()->is_active);
        $this->actingAs($this->admin())->patch("/admin/produk/{$p->id}/kurasi")->assertSessionHas('error');
    }

    // ---------- Daerah ----------
    public function test_region_pages_group_by_slug_and_404_for_unknown(): void
    {
        $seller = $this->seller();
        $this->product($seller, ['asal_daerah' => 'Kabupaten Toba']);
        $this->product($seller, ['asal_daerah' => 'kabupaten toba', 'nama_produk' => 'Kopi Toba']);
        $this->product($seller, ['asal_daerah' => 'Dairi', 'nama_produk' => 'Kopi Dairi']);

        $this->get('/daerah')->assertOk()->assertSee('Kabupaten Toba')->assertSee('Dairi');
        $this->get('/daerah/kabupaten-toba')->assertOk()->assertSee('Ulos Batak')->assertSee('Kopi Toba')->assertDontSee('Kopi Dairi');
        $this->get('/daerah/tidak-ada')->assertNotFound();
        $this->get('/')->assertOk()->assertSee('Jelajah per Daerah');
    }

    // ---------- Cerita, pre-order ----------
    public function test_story_material_certification_and_preorder_are_saved_and_shown(): void
    {
        $seller = $this->seller(['cerita_pengrajin' => 'Menenun sejak usia 12 tahun.']);
        $cat = Category::create(['nama_kategori' => 'Kriya']);

        $this->actingAs($seller)->post('/products', [
            'category_id' => $cat->id, 'nama_produk' => 'Ulos Ragidup', 'deskripsi' => 'Ulos ragidup tenun tangan berusia panjang dan penuh makna.',
            'harga' => 500000, 'stok' => 3, 'asal_daerah' => 'Samosir', 'berat_gram' => 600,
            'cerita' => 'Motif ini dipakai pada upacara adat pernikahan.', 'bahan' => 'Benang katun, pewarna alami',
            'sertifikasi' => 'Indikasi Geografis Ulos', 'preorder_days' => 14,
        ])->assertRedirect();

        $p = Product::where('nama_produk', 'Ulos Ragidup')->firstOrFail();
        $this->assertSame(14, $p->preorder_days);
        auth()->logout();
        $this->get('/products/'.$p->id)->assertOk()
            ->assertSee('Cerita di balik karya')->assertSee('upacara adat pernikahan')
            ->assertSee('Benang katun')->assertSee('Indikasi Geografis Ulos')
            ->assertSee('Pre-order')->assertSee('Menenun sejak usia 12 tahun.');
        $this->get('/')->assertOk()->assertSee('Pre-order');
    }

    public function test_preorder_days_validation(): void
    {
        $seller = $this->seller();
        $cat = Category::create(['nama_kategori' => 'Kriya']);
        $base = ['category_id' => $cat->id, 'nama_produk' => 'A', 'deskripsi' => str_repeat('x', 30), 'harga' => 1000, 'stok' => 1, 'asal_daerah' => 'Toba'];
        $this->actingAs($seller)->post('/products', $base + ['preorder_days' => 365])->assertSessionHasErrors('preorder_days');
        $this->actingAs($seller)->post('/products', $base + ['preorder_days' => 0])->assertSessionHasErrors('preorder_days');
    }

    public function test_seller_profile_saves_story_and_legal_info(): void
    {
        $seller = $this->seller();
        // API wilayah di-fake agar tes tidak butuh internet.
        $url = rtrim(config('services.wilayah.url'), '/');
        Http::fake([
            "$url/provinces.json" => Http::response(['data' => [['code' => '12', 'name' => 'Sumatera Utara']]]),
            "$url/regencies/12.json" => Http::response(['data' => [['code' => '12.12', 'name' => 'Toba']]]),
            "$url/districts/12.12.json" => Http::response(['data' => [['code' => '12.12.01', 'name' => 'Silaen']]]),
            "$url/villages/12.12.01.json" => Http::response(['data' => [['code' => '12.12.01.2001', 'name' => 'Silaen']]]),
            '*' => Http::response([], 500),
        ]);
        $wilayah = ['lokasi' => 'Jl. Sisingamangaraja 1', 'store_province_code' => '12', 'store_regency_code' => '12.12', 'store_district_code' => '12.12.01', 'store_village_code' => '12.12.01.2001'];
        $this->actingAs($seller)->patch('/profile', $wilayah + ['name' => $seller->name, 'email' => $seller->email, 'cerita_pengrajin' => 'Warisan keluarga.', 'legalitas_usaha' => 'NIB 123'])->assertSessionDoesntHaveErrors();
        $this->assertSame('Warisan keluarga.', $seller->fresh()->cerita_pengrajin);
        $this->assertSame('NIB 123', $seller->fresh()->legalitas_usaha);
        $this->get('/penjual/'.$seller->id)->assertOk()->assertSee('Warisan keluarga.')->assertSee('NIB 123');
    }

    // ---------- Wishlist ----------
    public function test_wishlist_toggle_list_and_access(): void
    {
        $seller = $this->seller();
        $p = $this->product($seller);
        $buyer = $this->buyer();

        $this->post("/favorit/{$p->id}")->assertRedirect('/login');
        $this->actingAs($seller)->post("/favorit/{$p->id}")->assertForbidden();

        $this->actingAs($buyer)->post("/favorit/{$p->id}")->assertSessionHas('success');
        $this->assertDatabaseHas('wishlists', ['user_id' => $buyer->id, 'product_id' => $p->id]);
        $this->actingAs($buyer)->get('/favorit')->assertOk()->assertSee('Ulos Batak');
        $this->actingAs($buyer)->get('/products/'.$p->id)->assertOk()->assertSee('bi-heart-fill');

        $this->actingAs($buyer)->post("/favorit/{$p->id}");
        $this->assertDatabaseMissing('wishlists', ['user_id' => $buyer->id, 'product_id' => $p->id]);
        $this->actingAs($buyer)->get('/favorit')->assertOk()->assertSee('Belum ada favorit');
    }

    // ---------- Komplain ----------
    public function test_buyer_files_complaint_and_admin_resolves_it(): void
    {
        $seller = $this->seller();
        $buyer = $this->buyer();
        $order = $this->order($buyer, $this->product($seller));

        $this->actingAs($buyer)->get("/orders/{$order->id}/komplain")->assertOk();
        $this->actingAs($buyer)->post("/orders/{$order->id}/komplain", ['jenis' => 'barang_rusak', 'deskripsi' => 'pendek'])->assertSessionHasErrors('deskripsi');
        $this->actingAs($buyer)->post("/orders/{$order->id}/komplain", ['jenis' => 'barang_rusak', 'deskripsi' => 'Kain robek di bagian ujung saat paket dibuka.'])->assertRedirect('/orders');
        $c = OrderComplaint::firstOrFail();
        $this->assertSame('Diajukan', $c->status);

        // satu komplain terbuka per pesanan
        $this->actingAs($buyer)->get("/orders/{$order->id}/komplain")->assertRedirect('/orders');
        $this->actingAs($buyer)->get('/orders')->assertOk()->assertSee('Komplain #'.$c->id);
        $this->actingAs($seller)->get('/orders')->assertOk()->assertSee('Komplain #'.$c->id);

        $admin = $this->admin();
        $this->actingAs($admin)->get('/admin/komplain')->assertOk()->assertSee('Kain robek');
        $this->actingAs($admin)->patch("/admin/komplain/{$c->id}", ['status' => 'Disetujui', 'catatan_admin' => ''])->assertSessionHasErrors('catatan_admin');
        $this->actingAs($admin)->patch("/admin/komplain/{$c->id}", ['status' => 'Disetujui', 'catatan_admin' => 'Foto bukti valid, penjual diminta mengganti barang.'])->assertSessionHas('success');
        $c->refresh();
        $this->assertSame('Disetujui', $c->status);
        $this->assertSame($admin->id, $c->handled_by);
        $this->assertNotNull($c->resolved_at);

        // setelah selesai diputuskan, pembeli boleh mengajukan lagi (masalah baru)
        $this->actingAs($buyer)->get("/orders/{$order->id}/komplain")->assertOk();
    }

    public function test_complaint_rules_status_window_and_ownership(): void
    {
        $seller = $this->seller();
        $buyer = $this->buyer();
        $p = $this->product($seller);

        $waiting = $this->order($buyer, $p, 'Menunggu');
        $this->actingAs($buyer)->get("/orders/{$waiting->id}/komplain")->assertRedirect('/orders');

        $old = $this->order($buyer, $p, 'Selesai');
        $old->forceFill(['selesai_pada' => now()->subDays(OrderComplaint::WINDOW_DAYS + 1)])->save();
        $this->actingAs($buyer)->post("/orders/{$old->id}/komplain", ['jenis' => 'retur', 'deskripsi' => str_repeat('alasan ', 5)])->assertRedirect('/orders');
        $this->assertSame(0, OrderComplaint::count());

        $mine = $this->order($buyer, $p, 'Selesai');
        $other = $this->buyer();
        $this->actingAs($other)->get("/orders/{$mine->id}/komplain")->assertForbidden();
        $this->actingAs($seller)->get("/orders/{$mine->id}/komplain")->assertForbidden();
    }

    // ---------- SEO ----------
    public function test_seo_meta_jsonld_and_sitemap(): void
    {
        $seller = $this->seller();
        $p = $this->product($seller);
        $res = $this->get('/products/'.$p->id)->assertOk();
        $res->assertSee('<meta name="description"', false)->assertSee('property="og:title"', false)
            ->assertSee('rel="canonical"', false)->assertSee('application/ld+json', false)
            ->assertSee('"@type":"Product"', false)->assertSee('"priceCurrency":"IDR"', false)->assertSee('InStock', false);
        $this->get('/')->assertOk()->assertSee('<meta name="description"', false);

        $xml = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->getContent();
        $this->assertStringContainsString(route('products.show', $p->id), $xml);
        $this->assertStringContainsString(route('sellers.show', $seller->id), $xml);
        $this->assertStringContainsString(route('regions.show', 'kabupaten-toba'), $xml);
        $p->forceFill(['is_active' => false])->save();
        $this->assertStringNotContainsString(route('products.show', $p->id), $this->get('/sitemap.xml')->getContent());
    }

    // ---------- Optimasi gambar ----------
    public function test_large_uploaded_photo_is_resized_and_converted_to_webp(): void
    {
        Storage::fake('public');
        $path = app(ProductService::class)->storeOptimized(UploadedFile::fake()->image('besar.jpg', 3200, 2400));
        $this->assertStringEndsWith('.webp', $path);
        Storage::disk('public')->assertExists($path);
        [$w, $h] = getimagesizefromstring(Storage::disk('public')->get($path));
        $this->assertSame(1600, max($w, $h));
        $this->assertSame(1200, min($w, $h));
    }

    public function test_corrupt_or_gif_upload_falls_back_to_original(): void
    {
        Storage::fake('public');
        $svc = app(ProductService::class);
        $gif = $svc->storeOptimized(UploadedFile::fake()->image('anim.gif', 50, 50));
        $this->assertStringEndsWith('.gif', $gif);
        $bad = $svc->storeOptimized(UploadedFile::fake()->createWithContent('rusak.jpg', 'bukan gambar'));
        Storage::disk('public')->assertExists($bad);
    }

    public function test_product_with_symbol_only_region_does_not_break_listing(): void
    {
        $this->product($this->seller(), ['asal_daerah' => '???', 'nama_produk' => 'Produk Aneh']);
        $this->get('/')->assertOk()->assertSee('Produk Aneh');
    }
}
