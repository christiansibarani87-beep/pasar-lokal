<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\CustomRequest;
use App\Models\Order;
use App\Models\OrderComplaint;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherRedemption;
use App\Notifications\ComplaintNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use Tests\TestHelpers;

class CommerceExtrasTest extends TestCase
{
    use RefreshDatabase, TestHelpers;

    /** Payload checkout lengkap; API wilayah di-fake agar tidak butuh internet. */
    private function checkout(array $extra = []): array
    {
        $url = rtrim(config('services.wilayah.url'), '/');
        $this->fakeHttp([
            "$url/provinces.json" => \Illuminate\Support\Facades\Http::response(['data' => [['code' => '12', 'name' => 'Sumatera Utara']]]),
            "$url/regencies/12.json" => \Illuminate\Support\Facades\Http::response(['data' => [['code' => '12.12', 'name' => 'Toba']]]),
            "$url/districts/12.12.json" => \Illuminate\Support\Facades\Http::response(['data' => [['code' => '12.12.01', 'name' => 'Silaen']]]),
            "$url/villages/12.12.01.json" => \Illuminate\Support\Facades\Http::response(['data' => [['code' => '12.12.01.2001', 'name' => 'Silaen']]]),
            '*' => \Illuminate\Support\Facades\Http::response([], 500),
        ]);
        config(['services.rajaongkir.api_key' => null]);

        return $extra + [
            'nomor_hp' => '081234567890', 'jumlah' => 2, 'alamat' => 'Jl. Merdeka No. 10, Silaen', 'kota_tujuan' => 'Silaen, Toba',
            'province_code' => '12', 'regency_code' => '12.12', 'district_code' => '12.12.01', 'village_code' => '12.12.01.2001',
            'payment_method' => 'cod',
        ];
    }

    private function voucher(User $seller, array $o = []): Voucher
    {
        return Voucher::create($o + ['seller_id' => $seller->id, 'kode' => 'TOBA10', 'tipe' => 'persen', 'nilai' => 10, 'min_belanja' => 0, 'aktif' => true]);
    }

    // ---------- Pre-order ----------
    public function test_preorder_days_are_snapshotted_on_order_and_shown(): void
    {
        $seller = $this->makeSeller();
        $buyer = $this->makeBuyer();
        $p = $this->makeProduct($seller, ['preorder_days' => 9]);

        $this->actingAs($buyer)->get('/orders/create/'.$p->id)->assertOk()->assertSee('siap dalam ±9 hari');
        $this->actingAs($buyer)->post('/orders/'.$p->id, $this->checkout())->assertRedirect();
        $order = Order::firstOrFail();
        $this->assertSame(9, $order->preorder_days);
        $p->update(['preorder_days' => 3]); // perubahan setelahnya tidak memengaruhi pesanan lama
        $this->actingAs($buyer)->get('/orders')->assertOk()->assertSee('±9 hari');
        $this->actingAs($seller)->get('/orders')->assertOk()->assertSee('Pre-order ±9 hari');
    }

    // ---------- Chat ----------
    public function test_chat_flow_between_buyer_and_seller(): void
    {
        $seller = $this->makeSeller();
        $buyer = $this->makeBuyer();
        $p = $this->makeProduct($seller);

        $this->actingAs($seller)->get("/chat/mulai/{$p->id}")->assertForbidden(); // hanya pembeli yang memulai
        $res = $this->actingAs($buyer)->get("/chat/mulai/{$p->id}");
        $c = Conversation::firstOrFail();
        $res->assertRedirect(route('chat.show', ['conversation' => $c->id, 'produk' => $p->id]));
        $this->actingAs($buyer)->get("/chat/mulai/{$p->id}"); // tidak membuat percakapan ganda
        $this->assertSame(1, Conversation::count());

        $this->actingAs($buyer)->get("/chat/{$c->id}?produk={$p->id}")->assertOk()->assertSee('Apakah masih tersedia?');
        $this->actingAs($buyer)->postJson("/chat/{$c->id}", ['body' => 'Halo, apakah bisa kirim ke Medan?', 'product_id' => $p->id])
            ->assertOk()->assertJsonPath('mine', true)->assertJsonPath('product.name', 'Kopi');

        $this->assertSame(1, $seller->unreadMessagesCount());
        $this->actingAs($seller)->get('/chat')->assertOk()->assertSee('Halo, apakah bisa kirim ke Medan?');
        $this->actingAs($seller)->get("/chat/{$c->id}")->assertOk()->assertSee('bisa kirim ke Medan');
        $this->assertSame(0, $seller->unreadMessagesCount());

        $this->actingAs($seller)->postJson("/chat/{$c->id}", ['body' => 'Bisa, ongkir via JNE.'])->assertOk();
        $first = $c->messages()->first()->id;
        $this->actingAs($buyer)->getJson("/chat/{$c->id}/pesan?after={$first}")->assertOk()
            ->assertJsonCount(1, 'messages')->assertJsonPath('messages.0.body', 'Bisa, ongkir via JNE.')->assertJsonPath('messages.0.mine', false);
    }

    public function test_chat_is_private_and_validated(): void
    {
        $seller = $this->makeSeller();
        $buyer = $this->makeBuyer();
        $c = Conversation::between($buyer->id, $seller->id);
        $stranger = $this->makeBuyer(['name' => 'Orang Lain']);

        $this->actingAs($stranger)->get("/chat/{$c->id}")->assertForbidden();
        $this->actingAs($stranger)->post("/chat/{$c->id}", ['body' => 'hai'])->assertForbidden();
        $this->actingAs($stranger)->getJson("/chat/{$c->id}/pesan")->assertForbidden();
        $this->actingAs($buyer)->postJson("/chat/{$c->id}", ['body' => ''])->assertStatus(422);
        $this->actingAs($buyer)->postJson("/chat/{$c->id}", ['body' => str_repeat('a', 1001)])->assertStatus(422);
        $this->actingAs($buyer)->postJson("/chat/{$c->id}", ['body' => '<script>alert(1)</script>'])->assertOk();
        $this->actingAs($seller)->get("/chat/{$c->id}")->assertOk()->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false);
        $this->actingAs($this->makeBuyer(['name' => 'X']))->get('/chat')->assertOk()->assertDontSee('alert');
        auth()->logout();
        $this->get('/chat')->assertRedirect('/login');
    }

    // ---------- Pesanan khusus ----------
    private function quotedRequest(User $buyer, User $seller, $p): CustomRequest
    {
        $this->actingAs($buyer)->post("/produk/{$p->id}/permintaan-khusus", ['deskripsi' => 'Ulos ukuran 180x70 warna merah hitam untuk pernikahan.', 'jumlah' => 2, 'budget' => 300000])->assertRedirect('/permintaan-khusus');
        $cr = CustomRequest::firstOrFail();
        $this->actingAs($seller)->patch("/permintaan-khusus/{$cr->id}/tawar", ['harga_satuan' => 400000, 'hari_pengerjaan' => 21, 'catatan_penjual' => 'DP tidak diperlukan.'])->assertSessionHas('success');

        return $cr->fresh();
    }

    public function test_custom_order_full_flow_with_custom_price_and_no_stock_use(): void
    {
        $seller = $this->makeSeller();
        $buyer = $this->makeBuyer();
        $p = $this->makeProduct($seller, ['harga' => 250000, 'stok' => 1]);

        $cr = $this->quotedRequest($buyer, $seller, $p);
        $this->assertSame('Ditawar', $cr->status);
        $this->assertNotNull($cr->expires_at);
        $this->assertSame(2, Conversation::firstOrFail()->messages()->count()); // permintaan + penawaran tercatat di chat
        $this->actingAs($buyer)->get('/permintaan-khusus')->assertOk()->assertSee('Rp 800.000')->assertSee('Setujui');
        $this->actingAs($seller)->get('/permintaan-khusus')->assertOk()->assertSee('Revisi');

        $this->actingAs($buyer)->patch("/permintaan-khusus/{$cr->id}/setuju")->assertRedirect(route('orders.create', ['id' => $p->id, 'permintaan' => $cr->id]));
        $this->actingAs($buyer)->get("/orders/create/{$p->id}?permintaan={$cr->id}")->assertOk()->assertSee('Pesanan khusus #'.$cr->id)->assertSee('±21 hari');

        // harga & jumlah dipaksa mengikuti penawaran walau browser mengirim nilai lain; stok produk (1) tidak jadi hambatan.
        $this->actingAs($buyer)->post('/orders/'.$p->id, $this->checkout(['permintaan_id' => $cr->id, 'jumlah' => 1]))->assertRedirect();
        $order = Order::firstOrFail();
        $this->assertSame(2, $order->jumlah);
        $this->assertEquals(800000, $order->total_harga);
        $this->assertSame(21, $order->preorder_days);
        $this->assertSame($cr->id, $order->custom_request_id);
        $this->assertSame(1, $p->fresh()->stok);
        $this->assertSame('Dipesan', $cr->fresh()->status);
        $this->assertSame($order->id, $cr->fresh()->order_id);

        // tidak bisa dipakai dua kali
        $this->actingAs($buyer)->post('/orders/'.$p->id, $this->checkout(['permintaan_id' => $cr->id]))->assertSessionHasErrors();
        $this->assertSame(1, Order::count());

        // batal: stok tidak bertambah, permintaan ditandai Dibatalkan
        $this->actingAs($buyer)->patch("/orders/{$order->id}/cancel", ['alasan_batal' => 'Berubah pikiran, ingin batal.'])->assertSessionHas('success');
        $this->assertSame(1, $p->fresh()->stok);
        $this->assertSame('Dibatalkan', $cr->fresh()->status);
    }

    public function test_custom_request_rules_ownership_expiry_and_roles(): void
    {
        $seller = $this->makeSeller();
        $buyer = $this->makeBuyer();
        $other = $this->makeBuyer(['name' => 'Lain']);
        $p = $this->makeProduct($seller);

        $this->actingAs($seller)->get("/produk/{$p->id}/permintaan-khusus")->assertForbidden();
        $this->actingAs($buyer)->post("/produk/{$p->id}/permintaan-khusus", ['deskripsi' => 'pendek', 'jumlah' => 1])->assertSessionHasErrors('deskripsi');

        $cr = $this->quotedRequest($buyer, $seller, $p);
        $this->actingAs($other)->patch("/permintaan-khusus/{$cr->id}/setuju")->assertForbidden();
        $this->actingAs($buyer)->patch("/permintaan-khusus/{$cr->id}/tawar", ['harga_satuan' => 1000, 'hari_pengerjaan' => 1])->assertForbidden();
        $this->actingAs($this->makeSeller(['name' => 'S2']))->patch("/permintaan-khusus/{$cr->id}/tolak", ['catatan_penjual' => 'x'])->assertForbidden();
        $this->actingAs($seller)->patch("/permintaan-khusus/{$cr->id}/tawar", ['harga_satuan' => 10, 'hari_pengerjaan' => 1])->assertSessionHasErrors('harga_satuan');

        $this->actingAs($buyer)->patch("/permintaan-khusus/{$cr->id}/setuju")->assertRedirect();
        // pembeli lain tidak bisa checkout memakai permintaan orang lain
        $this->actingAs($other)->get("/orders/create/{$p->id}?permintaan={$cr->id}")->assertRedirect('/permintaan-khusus');
        $this->actingAs($other)->post('/orders/'.$p->id, $this->checkout(['permintaan_id' => $cr->id]))->assertSessionHasErrors();
        $this->assertSame(0, Order::count());

        // kedaluwarsa
        $cr->forceFill(['expires_at' => now()->subMinute()])->save();
        $this->actingAs($buyer)->get("/orders/create/{$p->id}?permintaan={$cr->id}")->assertRedirect('/permintaan-khusus');
        $this->actingAs($buyer)->post('/orders/'.$p->id, $this->checkout(['permintaan_id' => $cr->id]))->assertSessionHasErrors();
        $this->assertSame(0, Order::count());
    }

    public function test_seller_can_reject_and_buyer_can_cancel_request(): void
    {
        $seller = $this->makeSeller();
        $buyer = $this->makeBuyer();
        $p = $this->makeProduct($seller);
        $this->actingAs($buyer)->post("/produk/{$p->id}/permintaan-khusus", ['deskripsi' => 'Minta ukiran khusus nama keluarga besar.', 'jumlah' => 1]);
        $cr = CustomRequest::firstOrFail();

        $this->actingAs($seller)->patch("/permintaan-khusus/{$cr->id}/tolak", ['catatan_penjual' => ''])->assertSessionHasErrors('catatan_penjual');
        $this->actingAs($seller)->patch("/permintaan-khusus/{$cr->id}/tolak", ['catatan_penjual' => 'Sedang libur produksi.'])->assertSessionHas('success');
        $this->assertSame('Ditolak', $cr->fresh()->status);
        $this->actingAs($buyer)->get('/permintaan-khusus')->assertOk()->assertSee('Sedang libur produksi.');
        $this->actingAs($buyer)->patch("/permintaan-khusus/{$cr->id}/batal")->assertSessionHas('error');
    }

    // ---------- Voucher ----------
    public function test_percent_voucher_reduces_goods_total_and_is_single_use(): void
    {
        $seller = $this->makeSeller();
        $buyer = $this->makeBuyer();
        $p = $this->makeProduct($seller, ['harga' => 100000]);
        $this->voucher($seller, ['maks_potongan' => 15000]);

        $this->actingAs($buyer)->getJson("/voucher/cek?product_id={$p->id}&jumlah=2&kode=toba10")
            ->assertOk()->assertJsonPath('diskon', 15000); // 10% x 200.000 = 20.000, dibatasi maks 15.000

        $this->actingAs($buyer)->post('/orders/'.$p->id, $this->checkout(['voucher_kode' => 'toba10']))->assertRedirect();
        $o = Order::firstOrFail();
        $this->assertEquals(185000, $o->total_harga);
        $this->assertEquals(15000, $o->diskon);
        $this->assertSame('TOBA10', $o->voucher_kode);
        $this->assertEquals(185000, $o->grand_total);
        $this->assertSame(1, Voucher::first()->dipakai);

        $this->actingAs($buyer)->getJson("/voucher/cek?product_id={$p->id}&jumlah=2&kode=TOBA10")->assertStatus(422)->assertJsonPath('message', 'Kamu sudah pernah memakai voucher ini.');
        $this->actingAs($buyer)->post('/orders/'.$p->id, $this->checkout(['voucher_kode' => 'TOBA10']))->assertSessionHasErrors('voucher_kode');
        $this->assertSame(1, Order::count());
    }

    public function test_voucher_rejections_other_store_min_spend_quota_expired_inactive(): void
    {
        $seller = $this->makeSeller();
        $other = $this->makeSeller(['name' => 'Toko Lain']);
        $buyer = $this->makeBuyer();
        $p = $this->makeProduct($seller, ['harga' => 100000]);
        $theirs = $this->makeProduct($other, ['harga' => 100000]);

        $this->voucher($seller, ['kode' => 'MINIMAL', 'min_belanja' => 500000]);
        $this->voucher($seller, ['kode' => 'HABIS', 'kuota' => 1, 'dipakai' => 1]);
        $this->voucher($seller, ['kode' => 'LEWAT', 'berakhir_at' => now()->subDay()]);
        $this->voucher($seller, ['kode' => 'NANTI', 'mulai_at' => now()->addDay()]);
        $this->voucher($seller, ['kode' => 'MATI', 'aktif' => false]);
        $this->voucher($seller, ['kode' => 'TOKOKU']);

        foreach (['MINIMAL' => 'Minimal belanja', 'HABIS' => 'Kuota', 'LEWAT' => 'berakhir', 'NANTI' => 'belum berlaku', 'MATI' => 'tidak aktif', 'TAKADA' => 'tidak ditemukan'] as $kode => $frag) {
            $this->actingAs($buyer)->getJson("/voucher/cek?product_id={$p->id}&jumlah=1&kode={$kode}")->assertStatus(422);
            $this->actingAs($buyer)->post('/orders/'.$p->id, $this->checkout(['voucher_kode' => $kode, 'jumlah' => 1]))->assertSessionHasErrors('voucher_kode');
        }
        $this->actingAs($buyer)->getJson("/voucher/cek?product_id={$theirs->id}&jumlah=1&kode=TOKOKU")->assertStatus(422)->assertJsonPath('message', 'Voucher ini hanya berlaku untuk produk dari toko penerbitnya.');
        $this->assertSame(0, Order::count());
        $this->assertSame(0, VoucherRedemption::count());
    }

    public function test_voucher_never_makes_goods_free_and_releases_on_cancel(): void
    {
        $seller = $this->makeSeller();
        $buyer = $this->makeBuyer();
        $p = $this->makeProduct($seller, ['harga' => 20000]);
        $this->voucher($seller, ['kode' => 'GRATIS', 'tipe' => 'nominal', 'nilai' => 50000]);

        $this->actingAs($buyer)->post('/orders/'.$p->id, $this->checkout(['voucher_kode' => 'GRATIS', 'jumlah' => 1]))->assertRedirect();
        $o = Order::firstOrFail();
        $this->assertEquals(Voucher::MIN_PAYABLE, $o->total_harga);
        $this->assertEquals(19000, $o->diskon);
        $this->assertSame(1, Voucher::first()->dipakai);

        $this->actingAs($buyer)->patch("/orders/{$o->id}/cancel", ['alasan_batal' => 'Salah pilih produk, mau batal.'])->assertSessionHas('success');
        $this->assertSame(0, Voucher::first()->dipakai);
        $this->assertSame(0, VoucherRedemption::count());
        $this->assertSame(10, $p->fresh()->stok); // stok kembali juga
        // voucher dapat dipakai lagi setelah pesanan batal
        $this->actingAs($buyer)->post('/orders/'.$p->id, $this->checkout(['voucher_kode' => 'GRATIS', 'jumlah' => 1]))->assertRedirect();
        $this->assertSame(2, Order::count());
    }

    public function test_shipping_subsidy_voucher_reduces_ongkir(): void
    {
        $seller = $this->makeSeller(['store_province_code' => '12', 'store_regency_code' => '12.12', 'store_district_code' => '12.12.01', 'store_village_code' => '12.12.01.2001', 'store_province' => 'Sumatera Utara', 'store_regency' => 'Toba', 'store_district' => 'Silaen', 'store_village' => 'Silaen', 'kode_pos' => '22382']);
        $buyer = $this->makeBuyer();
        $p = $this->makeProduct($seller, ['harga' => 100000]);
        $this->voucher($seller, ['kode' => 'ONGKIRHEMAT', 'tipe' => 'ongkir', 'nilai' => 10000]);

        // Ongkir 18.000 dari kurir, disubsidi 10.000 -> pembeli bayar 8.000.
        $payload = $this->checkout(['voucher_kode' => 'ONGKIRHEMAT', 'jumlah' => 1, 'kurir' => 'jne', 'layanan' => 'REG']);
        $url = rtrim(config('services.wilayah.url'), '/');
        config(['services.rajaongkir.api_key' => 'k', 'services.rajaongkir.base_url' => 'https://rajaongkir.test/api/v1', 'services.rajaongkir.couriers' => 'jne']);
        $this->fakeHttp(function ($request) use ($url) {
            if (str_contains($request->url(), 'wilayah') || str_contains($request->url(), $url)) {
                return match (true) {
                    str_contains($request->url(), 'provinces') => \Illuminate\Support\Facades\Http::response(['data' => [['code' => '12', 'name' => 'Sumatera Utara']]]),
                    str_contains($request->url(), 'regencies') => \Illuminate\Support\Facades\Http::response(['data' => [['code' => '12.12', 'name' => 'Toba']]]),
                    str_contains($request->url(), 'districts') => \Illuminate\Support\Facades\Http::response(['data' => [['code' => '12.12.01', 'name' => 'Silaen']]]),
                    default => \Illuminate\Support\Facades\Http::response(['data' => [['code' => '12.12.01.2001', 'name' => 'Silaen']]]),
                };
            }
            if (str_contains($request->url(), 'domestic-destination')) {
                return \Illuminate\Support\Facades\Http::response(['data' => [['id' => 100, 'label' => 'SILAEN', 'province_name' => 'SUMATERA UTARA', 'city_name' => 'TOBA', 'district_name' => 'SILAEN', 'subdistrict_name' => 'SILAEN', 'zip_code' => '22382']]]);
            }

            return \Illuminate\Support\Facades\Http::response(['data' => [['code' => 'jne', 'name' => 'JNE', 'service' => 'REG', 'description' => 'Reguler', 'cost' => 18000, 'etd' => '2 day']]]);
        });

        $this->actingAs($buyer)->post('/orders/'.$p->id, $payload)->assertRedirect();
        $o = Order::firstOrFail();
        $this->assertEquals(100000, $o->total_harga);
        $this->assertEquals(10000, $o->diskon_ongkir);
        $this->assertEquals(8000, $o->ongkir);
        $this->assertEquals(108000, $o->grand_total);
    }

    public function test_voucher_management_is_for_sellers_and_validated(): void
    {
        $seller = $this->makeSeller();
        $other = $this->makeSeller(['name' => 'Lain']);
        $buyer = $this->makeBuyer();

        $this->actingAs($buyer)->get('/seller/voucher')->assertForbidden();
        $this->actingAs($seller)->post('/seller/voucher', ['kode' => 'musim 25!', 'tipe' => 'persen', 'nilai' => 95])->assertSessionHasErrors('nilai');
        $this->actingAs($seller)->post('/seller/voucher', ['kode' => 'musim 25!', 'tipe' => 'persen', 'nilai' => 25])->assertSessionHas('success');
        $v = Voucher::firstOrFail();
        $this->assertSame('MUSIM25', $v->kode);
        $this->actingAs($other)->post('/seller/voucher', ['kode' => 'MUSIM25', 'tipe' => 'nominal', 'nilai' => 5000])->assertSessionHasErrors('kode');

        $this->actingAs($seller)->get('/seller/voucher')->assertOk()->assertSee('MUSIM25');
        $this->actingAs($other)->patch("/seller/voucher/{$v->id}")->assertForbidden();
        $this->actingAs($other)->delete("/seller/voucher/{$v->id}")->assertForbidden();
        $this->actingAs($seller)->patch("/seller/voucher/{$v->id}");
        $this->assertFalse($v->fresh()->aktif);
        $v->update(['dipakai' => 1]);
        $this->actingAs($seller)->delete("/seller/voucher/{$v->id}")->assertSessionHas('error');
        $v->update(['dipakai' => 0]);
        $this->actingAs($seller)->delete("/seller/voucher/{$v->id}")->assertSessionHas('success');
        $this->assertSame(0, Voucher::count());
    }

    // ---------- Komplain: foto & notifikasi ----------
    public function test_complaint_with_photos_notifies_seller_and_admins_then_resolution_notifies_buyer(): void
    {
        Storage::fake('public');
        Notification::fake();
        config(['pasarlokal.notifications.email' => true]);

        $seller = $this->makeSeller();
        $buyer = $this->makeBuyer();
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Admin']);
        $order = $this->makeOrder($buyer, $this->makeProduct($seller), ['status' => 'Selesai']);

        $this->actingAs($buyer)->post("/orders/{$order->id}/komplain", [
            'jenis' => 'barang_rusak', 'deskripsi' => 'Gelas pecah di dalam kemasan saat dibuka.',
            'foto' => [UploadedFile::fake()->image('a.jpg', 2400, 1800), UploadedFile::fake()->image('b.png', 800, 600)],
        ])->assertRedirect('/orders');

        $c = OrderComplaint::firstOrFail();
        $this->assertCount(2, $c->foto);
        foreach ($c->foto as $path) {
            $this->assertStringStartsWith('komplain/', $path);
            Storage::disk('public')->assertExists($path);
        }
        Notification::assertSentTo($seller, ComplaintNotification::class, fn ($n) => $n->event === 'filed' && $n->audience === 'seller');
        Notification::assertSentTo($admin, ComplaintNotification::class, fn ($n) => $n->event === 'filed' && $n->audience === 'admin');
        Notification::assertNotSentTo($buyer, ComplaintNotification::class);

        $this->actingAs($admin)->get('/admin/komplain')->assertOk()->assertSee('Bukti komplain');
        $this->actingAs($admin)->patch("/admin/komplain/{$c->id}", ['status' => 'Disetujui', 'catatan_admin' => 'Bukti foto jelas, penjual mengganti barang.']);
        Notification::assertSentTo($buyer, ComplaintNotification::class, fn ($n) => $n->event === 'resolved' && $n->audience === 'buyer');
        Notification::assertSentTo($seller, ComplaintNotification::class, fn ($n) => $n->event === 'resolved' && $n->audience === 'seller');

        // menyimpan ulang tanpa perubahan tidak mengirim notifikasi lagi
        Notification::fake();
        $this->actingAs($admin)->patch("/admin/komplain/{$c->id}", ['status' => 'Disetujui', 'catatan_admin' => 'Bukti foto jelas, penjual mengganti barang.']);
        Notification::assertNothingSent();
    }

    public function test_complaint_photo_validation(): void
    {
        Storage::fake('public');
        $buyer = $this->makeBuyer();
        $order = $this->makeOrder($buyer, $this->makeProduct($this->makeSeller()), ['status' => 'Selesai']);
        $base = ['jenis' => 'retur', 'deskripsi' => 'Ingin mengembalikan karena ukuran tidak cocok.'];

        $four = array_map(fn ($i) => UploadedFile::fake()->image("f$i.jpg"), range(1, 4));
        $this->actingAs($buyer)->post("/orders/{$order->id}/komplain", $base + ['foto' => $four])->assertSessionHasErrors('foto');
        $this->actingAs($buyer)->post("/orders/{$order->id}/komplain", $base + ['foto' => [UploadedFile::fake()->create('virus.pdf', 10, 'application/pdf')]])->assertSessionHasErrors('foto.0');
        $this->assertSame(0, OrderComplaint::count());
        $this->actingAs($buyer)->post("/orders/{$order->id}/komplain", $base)->assertRedirect('/orders'); // foto opsional
        $this->assertNull(OrderComplaint::first()->foto);
    }

    public function test_midtrans_charges_the_net_amount_after_voucher(): void
    {
        config(['services.midtrans.server_key' => 'SB-Mid-server-test', 'services.midtrans.is_production' => false]);
        $seller = $this->makeSeller();
        $buyer = $this->makeBuyer();
        $p = $this->makeProduct($seller, ['harga' => 100000]);
        $this->voucher($seller, ['maks_potongan' => 15000]);

        $payload = $this->checkout(['voucher_kode' => 'TOBA10', 'payment_method' => 'ewallet']);
        $this->actingAs($buyer)->post('/orders/'.$p->id, $payload)->assertRedirect();
        $order = Order::firstOrFail();
        $this->fakeHttp(['app.sandbox.midtrans.com/*' => \Illuminate\Support\Facades\Http::response(['token' => 't', 'redirect_url' => 'https://pay.test/snap/x'], 201), '*' => \Illuminate\Support\Facades\Http::response([], 200)]);

        $this->actingAs($buyer)->post("/orders/{$order->id}/pay")->assertRedirect('https://pay.test/snap/x');
        \Illuminate\Support\Facades\Http::assertSent(function ($r) {
            if (!str_contains($r->url(), 'snap/v1/transactions')) {
                return false;
            }
            $items = collect($r['item_details'])->sum(fn ($i) => $i['price'] * $i['quantity']);

            return $r['transaction_details']['gross_amount'] === 185000 && $items === 185000;
        });
    }

    public function test_new_pages_render_for_each_role(): void
    {
        $seller = $this->makeSeller();
        $buyer = $this->makeBuyer();
        $p = $this->makeProduct($seller);

        $this->actingAs($buyer)->get("/produk/{$p->id}/permintaan-khusus")->assertOk()->assertSee('Minta Pesanan Khusus');
        $this->actingAs($buyer)->get("/products/{$p->id}")->assertOk()->assertSee('Chat penjual')->assertSee('Pesan khusus');
        $this->actingAs($buyer)->get("/penjual/{$seller->id}")->assertOk()->assertSee('Chat penjual');
        $this->actingAs($buyer)->get('/permintaan-khusus')->assertOk()->assertSee('Belum ada permintaan');
        $this->actingAs($buyer)->get('/chat')->assertOk()->assertSee('Belum ada percakapan');
        $this->actingAs($seller)->get('/permintaan-khusus')->assertOk();
        $this->actingAs($seller)->get('/seller/dashboard')->assertOk()->assertSee('Voucher Toko')->assertSee('Permintaan Khusus');
        $this->actingAs($buyer)->get('/buyer/dashboard')->assertOk()->assertSee('Permintaan Khusus');
        auth()->logout();
        $this->get("/products/{$p->id}")->assertOk()->assertDontSee('Chat penjual');
        $this->get('/permintaan-khusus')->assertRedirect('/login');
    }
}
