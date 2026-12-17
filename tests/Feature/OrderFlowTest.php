<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use Tests\TestHelpers;

class OrderFlowTest extends TestCase
{
    use RefreshDatabase, TestHelpers;

    private function seller(array $o = []): User
    {
        return User::factory()->create(array_merge(['role' => 'seller', 'name' => 'Penjual'], $o));
    }

    private function buyer(array $o = []): User
    {
        return User::factory()->create(array_merge(['role' => 'buyer', 'name' => 'Pembeli'], $o));
    }

    private function product(User $seller, array $o = []): Product
    {
        return Product::create(array_merge([
            'seller_id' => $seller->id, 'category_id' => Category::firstOrCreate(['nama_kategori' => 'Makanan'])->id,
            'nama_produk' => 'Kopi', 'deskripsi' => 'Kopi arabika pilihan dari dataran tinggi.', 'harga' => 50000, 'stok' => 10,
            'nama_penjual' => $seller->name, 'asal_daerah' => 'Dairi', 'is_active' => true,
        ], $o));
    }

    private function order(User $buyer, Product $p, array $o = []): Order
    {
        return Order::create(array_merge([
            'buyer_id' => $buyer->id, 'product_id' => $p->id, 'nama_pembeli' => $buyer->name, 'nomor_hp' => '0812345678',
            'jumlah' => 1, 'total_harga' => $p->harga, 'alamat' => 'Jl. Merdeka No. 1', 'status' => 'Menunggu',
        ], $o));
    }

    private function place(User $buyer, Product $p, array $o = [])
    {
        return $this->actingAs($buyer)->post("/orders/{$p->id}", array_merge(
            ['nomor_hp' => '0812345678', 'jumlah' => 1, 'alamat' => 'Jl. Merdeka No. 1 Balige', 'kota_tujuan' => 'Medan', 'payment_method' => 'cod'], $o));
    }

    public function test_cannot_order_inactive_product_or_more_than_stock(): void
    {
        $s = $this->seller();
        $b = $this->buyer();
        $inactive = $this->product($s, ['is_active' => false]);
        $this->place($b, $inactive)->assertSessionHasErrors('jumlah');
        $this->assertSame(0, Order::count());

        $p = $this->product($s, ['stok' => 2]);
        $this->place($b, $p, ['jumlah' => 3])->assertSessionHasErrors('jumlah');
        $this->assertSame(2, $p->fresh()->stok);
        $this->place($b, $p, ['jumlah' => 2])->assertRedirect('/orders');
        $this->assertSame(0, $p->fresh()->stok);
        $this->place($b, $p)->assertSessionHasErrors('jumlah');   // habis
        $this->assertSame(0, $p->fresh()->stok);                  // tidak pernah minus
        $this->assertSame(1, Order::count());
    }

    public function test_seller_cannot_buy_own_product(): void
    {
        $s = $this->seller();
        $p = $this->product($s);
        $this->actingAs($s)->post("/orders/{$p->id}", ['nomor_hp' => '0812345678', 'jumlah' => 1, 'alamat' => 'Jl. Merdeka No. 1', 'kota_tujuan' => 'Medan', 'payment_method' => 'cod'])->assertForbidden();
    }

    public function test_seller_must_follow_status_stages(): void
    {
        $s = $this->seller();
        $b = $this->buyer();
        $p = $this->product($s);
        $o = $this->order($b, $p);

        // tidak boleh melompat
        $this->actingAs($s)->patch("/orders/{$o->id}/status", ['status' => 'Selesai'])->assertSessionHas('error');
        $this->actingAs($s)->patch("/orders/{$o->id}/status", ['status' => 'Dikirim'])->assertSessionHas('error');
        $this->assertSame('Menunggu', $o->fresh()->status);

        foreach (['Diproses' => 'diproses_pada', 'Dikirim' => 'dikirim_pada', 'Selesai' => 'selesai_pada'] as $status => $col) {
            $this->actingAs($s)->patch("/orders/{$o->id}/status", ['status' => $status])->assertSessionHas('success');
            $this->assertSame($status, $o->fresh()->status);
            $this->assertNotNull($o->fresh()->{$col});
        }

        // final: tidak dapat dibatalkan/diubah
        $this->actingAs($s)->patch("/orders/{$o->id}/status", ['status' => 'Dibatalkan', 'alasan_batal' => 'terlambat'])->assertSessionHas('error');
        $this->assertSame('Selesai', $o->fresh()->status);
    }

    public function test_only_owner_seller_or_buyer_can_change_order(): void
    {
        $s = $this->seller();
        $otherSeller = $this->seller(['email' => 'o@example.com']);
        $b = $this->buyer();
        $otherBuyer = $this->buyer(['email' => 'ob@example.com']);
        $o = $this->order($b, $this->product($s));

        $this->actingAs($otherSeller)->patch("/orders/{$o->id}/status", ['status' => 'Diproses'])->assertForbidden();
        $this->actingAs($b)->patch("/orders/{$o->id}/status", ['status' => 'Diproses'])->assertForbidden();   // pembeli bukan penjual
        $this->actingAs($otherBuyer)->patch("/orders/{$o->id}/cancel", ['alasan_batal' => 'iseng'])->assertForbidden();
        $this->assertSame('Menunggu', $o->fresh()->status);
    }

    public function test_seller_reject_requires_reason_and_restocks_variant(): void
    {
        $s = $this->seller();
        $b = $this->buyer();
        $p = $this->product($s);
        $v = $p->variants()->create(['jenis' => 'A', 'ukuran' => 'M', 'harga' => 1000, 'stok' => 5]);
        $p->syncFromVariants();
        $this->place($b, $p, ['variant_id' => $v->id, 'jumlah' => 4]);
        $o = Order::firstOrFail();
        $this->assertSame(1, $v->fresh()->stok);
        $this->assertSame(1, $p->fresh()->stok);

        $this->actingAs($s)->patch("/orders/{$o->id}/status", ['status' => 'Dibatalkan'])->assertSessionHasErrors('alasan_batal');
        $this->assertSame('Menunggu', $o->fresh()->status);

        $this->actingAs($s)->patch("/orders/{$o->id}/status", ['status' => 'Dibatalkan', 'alasan_batal' => 'Stok rusak'])->assertSessionHas('success');
        $this->assertSame(5, $v->fresh()->stok);
        $this->assertSame(5, $p->fresh()->stok);
        $o->refresh();
        $this->assertSame('Stok rusak', $o->alasan_batal);
        $this->assertSame('penjual', $o->dibatalkan_oleh);
    }

    public function test_cancel_after_variant_deleted_does_not_break(): void
    {
        $s = $this->seller();
        $b = $this->buyer();
        $p = $this->product($s);
        $v = $p->variants()->create(['jenis' => 'A', 'ukuran' => null, 'harga' => 1000, 'stok' => 5]);
        $p->variants()->create(['jenis' => 'B', 'ukuran' => null, 'harga' => 1000, 'stok' => 5]);
        $p->syncFromVariants();
        $this->place($b, $p, ['variant_id' => $v->id, 'jumlah' => 2]);
        $v->delete();
        $p->syncFromVariants();

        $this->actingAs($b)->patch('/orders/'.Order::first()->id.'/cancel', ['alasan_batal' => 'batal saja'])->assertSessionHas('success');
        $this->assertSame('Dibatalkan', Order::first()->status);
        $this->assertSame(5, $p->fresh()->stok); // varian B saja
    }

    public function test_whatsapp_sent_on_new_order_and_status_change_and_failure_does_not_break_transaction(): void
    {
        config(['services.whatsapp.token' => 't', 'services.whatsapp.phone_number_id' => '123']);
        $this->fakeHttp(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'x']]], 200)]);
        $s = $this->seller(['whatsapp_phone' => '081111111111', 'whatsapp_opt_in' => true]);
        $b = $this->buyer();
        $p = $this->product($s);

        $this->place($b, $p, ['whatsapp_opt_in' => 1])->assertRedirect('/orders');
        $o = Order::firstOrFail();
        // pembeli + penjual
        Http::assertSentCount(2);
        Http::assertSent(fn ($r) => str_contains($r['text']['body'] ?? '', "#{$o->id}") && str_contains($r['text']['body'], 'Kopi') && str_contains($r['text']['body'], 'Menunggu Konfirmasi'));

        $this->actingAs($s)->patch("/orders/{$o->id}/status", ['status' => 'Diproses']);
        Http::assertSent(fn ($r) => str_contains($r['text']['body'] ?? '', 'Status: Diproses'));

        $this->actingAs($b)->patch("/orders/{$o->id}/cancel", ['alasan_batal' => 'Salah alamat'])->assertSessionHas('error'); // sudah Diproses
        $o2 = $this->order($b, $p, ['whatsapp_opt_in' => true]);
        $this->actingAs($b)->patch("/orders/{$o2->id}/cancel", ['alasan_batal' => 'Salah alamat']);
        Http::assertSent(fn ($r) => str_contains($r['text']['body'] ?? '', 'Alasan: Salah alamat') && str_contains($r['text']['body'], 'Dibatalkan'));

        // API WhatsApp error/exception: pesanan tetap berhasil dibuat
        $this->fakeHttp(fn () => throw new \RuntimeException('network down'));
        $this->place($b, $p, ['whatsapp_opt_in' => 1])->assertRedirect('/orders')->assertSessionHas('success');
        $this->assertSame(3, Order::count());
    }

    public function test_no_whatsapp_when_not_opted_in(): void
    {
        config(['services.whatsapp.token' => 't', 'services.whatsapp.phone_number_id' => '123']);
        $this->fakeHttp();
        $s = $this->seller(['whatsapp_phone' => '081111111111', 'whatsapp_opt_in' => false]);
        $this->place($this->buyer(), $this->product($s));
        Http::assertNothingSent();
    }

    public function test_buyer_pages_show_stepper_cancel_reason_and_review_button_rules(): void
    {
        $s = $this->seller();
        $b = $this->buyer();
        $p = $this->product($s);
        $waiting = $this->order($b, $p);
        $cancelled = $this->order($b, $p, ['status' => 'Dibatalkan', 'alasan_batal' => 'Salah pilih warna', 'dibatalkan_oleh' => 'pembeli', 'dibatalkan_pada' => now()]);
        $done = $this->order($b, $p, ['status' => 'Selesai', 'selesai_pada' => now(), 'diproses_pada' => now(), 'dikirim_pada' => now()]);

        $res = $this->actingAs($b)->get('/orders')->assertOk()
            ->assertSee('Menunggu Konfirmasi')->assertSee('Salah pilih warna')->assertSee('Dibatalkan oleh pembeli')
            ->assertSee('class="stepper"', false)->assertSee('Batalkan pesanan')->assertSee('Beri ulasan');
        $this->actingAs($b)->get('/buyer/dashboard')->assertOk()->assertSee('stepper', false);

        Review::create(['product_id' => $p->id, 'user_id' => $b->id, 'rating' => 5]);
        $this->actingAs($b)->get('/orders?status=Selesai')->assertOk()->assertDontSee('Beri ulasan')->assertSee('Lihat ulasanmu');
        $this->actingAs($b)->get('/orders?status=Menunggu')->assertOk()->assertDontSee('Beri ulasan');
    }

    public function test_seller_dashboard_shows_operational_cards(): void
    {
        $s = $this->seller();
        $b = $this->buyer();
        $low = $this->product($s, ['nama_produk' => 'Stok Tipis', 'stok' => 2]);
        $out = $this->product($s, ['nama_produk' => 'Stok Kosong', 'stok' => 0]);
        $ok = $this->product($s, ['nama_produk' => 'Stok Aman', 'stok' => 50]);
        $var = $this->product($s, ['nama_produk' => 'Bervarian']);
        $var->variants()->create(['jenis' => 'Merah', 'ukuran' => 'L', 'harga' => 1000, 'stok' => 1]);
        $var->variants()->create(['jenis' => 'Biru', 'ukuran' => 'L', 'harga' => 1000, 'stok' => 20]);
        $var->syncFromVariants();
        $this->order($b, $ok);                                                                          // baru
        $this->order($b, $ok, ['status' => 'Diproses']);                                                // aktif
        $this->order($b, $ok, ['status' => 'Dikirim']);                                                 // aktif
        $this->order($b, $ok, ['status' => 'Selesai', 'total_harga' => 250000]);                        // pendapatan
        $this->order($b, $ok, ['status' => 'Dibatalkan', 'total_harga' => 999999]);                     // bukan pendapatan
        Review::create(['product_id' => $ok->id, 'user_id' => $b->id, 'rating' => 4]);

        $res = $this->actingAs($s)->get('/seller/dashboard')->assertOk();
        $res->assertSee('Pesanan baru')->assertSee('Rp 250.000')->assertSee('4.0 / 5')
            ->assertSee('Stok Tipis')->assertSee('Stok Kosong')->assertSee('Bervarian')->assertSee('Merah · L')
            ->assertDontSee('Biru · L');   // stok varian aman tidak masuk daftar menipis
        $this->assertSame(1, $res->viewData('stats')['baru']);
        $this->assertSame(2, $res->viewData('stats')['aktif']);
        $this->assertEquals(250000, $res->viewData('stats')['pendapatan']);
        $this->assertCount(3, $res->viewData('stokMenipis'));
    }

    public function test_seller_can_quick_toggle_product_active(): void
    {
        $s = $this->seller();
        $p = $this->product($s);
        $this->actingAs($s)->post("/products/{$p->id}/archive")->assertRedirect();
        $this->assertFalse($p->fresh()->is_active);
        $this->actingAs($this->seller(['email' => 'z@example.com']))->post("/products/{$p->id}/archive")->assertForbidden();
        $this->actingAs($s)->post("/products/{$p->id}/archive");
        $this->assertTrue($p->fresh()->is_active);
        $this->get("/products/{$p->id}")->assertOk();
    }

    public function test_catalog_combined_filters_and_pagination_query_string(): void
    {
        $s = $this->seller(['nama_toko' => 'Toko Mantap']);
        for ($i = 1; $i <= 14; $i++) {
            $this->product($s, ['nama_produk' => "Kopi $i", 'harga' => $i * 10000]);
        }
        $this->product($s, ['nama_produk' => 'Teh Murah', 'harga' => 5000, 'category_id' => Category::create(['nama_kategori' => 'Minuman'])->id]);

        $res = $this->get('/?q=Mantap&min_price=20000&max_price=140000&in_stock=1&sort=price_asc&category_id='.Category::where('nama_kategori', 'Makanan')->first()->id)->assertOk();
        $this->assertCount(12, $res->viewData('products')->items());
        $this->assertSame(20000.0, (float) $res->viewData('products')->items()[0]->harga);
        $res->assertSee('page=2', false)->assertSee('min_price=20000', false)->assertDontSee('Teh Murah');
        $this->get('/?q=Mantap&min_price=20000&max_price=140000&sort=price_asc&page=2')->assertOk()->assertSee('Kopi 14');
        // nilai ngawur diabaikan, bukan error
        $this->get('/?min_price=abc&sort=hack&category_id=-5&min_rating=99')->assertOk();
        // rentang terbalik dibetulkan
        $this->get('/?min_price=130000&max_price=20000')->assertOk()->assertSee('Kopi 5');
    }

    public function test_whatsapp_webhook_strict_verification(): void
    {
        config(['services.whatsapp.verify_token' => '', 'services.whatsapp.app_secret' => '']);
        // token belum dikonfigurasi: tidak boleh lolos walau token kosong dikirim
        $this->get('/api/whatsapp/webhook?hub.mode=subscribe&hub.verify_token=&hub.challenge=123')->assertStatus(503);

        config(['services.whatsapp.verify_token' => 'rahasia']);
        $this->get('/api/whatsapp/webhook?hub.mode=subscribe&hub.verify_token=salah&hub.challenge=123')->assertForbidden();
        $this->get('/api/whatsapp/webhook?hub.mode=subscribe&hub.verify_token=&hub.challenge=123')->assertForbidden();
        $this->get('/api/whatsapp/webhook?hub.mode=unsubscribe&hub.verify_token=rahasia&hub.challenge=123')->assertForbidden();
        $this->get('/api/whatsapp/webhook?hub.mode=subscribe&hub.verify_token=rahasia&hub.challenge=987654')->assertOk()->assertSee('987654');
    }

    public function test_whatsapp_webhook_requires_valid_signature(): void
    {
        $this->fakeHttp();
        config(['services.whatsapp.token' => 't', 'services.whatsapp.phone_number_id' => '1', 'services.whatsapp.app_secret' => '']);
        $payload = ['entry' => [['changes' => [['value' => ['messages' => [['type' => 'text', 'from' => '62811', 'text' => ['body' => 'halo']]]]]]]]];
        $body = json_encode($payload);

        // tanpa app secret terkonfigurasi: ditolak
        $this->call('POST', '/api/whatsapp/webhook', [], [], [], ['CONTENT_TYPE' => 'application/json'], $body)->assertStatus(503);

        config(['services.whatsapp.app_secret' => 'sekret']);
        $this->call('POST', '/api/whatsapp/webhook', [], [], [], ['CONTENT_TYPE' => 'application/json'], $body)->assertStatus(401);
        $this->call('POST', '/api/whatsapp/webhook', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => 'sha256=palsu'], $body)->assertStatus(401);
        Http::assertNothingSent();

        $sig = 'sha256='.hash_hmac('sha256', $body, 'sekret');
        $this->call('POST', '/api/whatsapp/webhook', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => $sig], $body)->assertOk();
        Http::assertSentCount(1);
    }

    public function test_legacy_borrowing_code_is_gone(): void
    {
        foreach (['Models/Alat', 'Models/Peminjaman', 'Models/DetailPeminjaman', 'Http/Controllers/AlatController', 'Http/Controllers/PeminjamanController', 'Http/Controllers/Api/AlatApiController'] as $f) {
            $this->assertFileDoesNotExist(app_path($f.'.php'));
        }
        $this->assertDirectoryDoesNotExist(resource_path('views/peminjaman'));
        $this->assertFileDoesNotExist(resource_path('views/index.blade.php'));
    }
}
