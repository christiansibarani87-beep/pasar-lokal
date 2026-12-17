<?php

namespace Tests\Feature;

use App\Jobs\BookBiteshipShipment;
use App\Jobs\ResolveOrderLocation;
use App\Models\Order;
use App\Models\WebhookEvent;
use App\Services\GeoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;
use Tests\TestHelpers;

class GeoShippingTest extends TestCase
{
    use RefreshDatabase, TestHelpers;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config([
            'services.openrouteservice.api_key' => 'ors-key', 'services.openrouteservice.base_url' => 'https://ors.test',
            'services.biteship.api_key' => 'bite-key', 'services.biteship.base_url' => 'https://bite.test/v1',
            'services.biteship.webhook_header' => 'X-Biteship-Signature', 'services.biteship.webhook_secret' => 'sekret-bite',
        ]);
    }

    private function rates(): array
    {
        return ['pricing' => [
            ['courier_name' => 'JNE', 'courier_code' => 'jne', 'courier_service_name' => 'Reguler', 'courier_service_code' => 'reg', 'duration' => '2 - 3 days', 'price' => 21000],
            ['courier_name' => 'SiCepat', 'courier_code' => 'sicepat', 'courier_service_name' => 'Halu', 'courier_service_code' => 'halu', 'shipment_duration_range' => '1 - 2', 'shipment_duration_unit' => 'days', 'price' => 15000.0],
            ['courier_name' => 'Rusak', 'courier_code' => 'x', 'courier_service_code' => 'y', 'price' => 'abc'],
        ]];
    }

    /* ----------------------------- GEO ----------------------------- */

    public function test_geocode_parses_caches_and_hits_api_once(): void
    {
        $this->fakeHttp(['ors.test/geocode/search*' => Http::response(['features' => [['geometry' => ['coordinates' => [98.6722, 3.5952]], 'properties' => ['label' => 'Medan, Sumatera Utara, Indonesia']]]], 200)]);
        $geo = app(GeoService::class);

        $a = $geo->geocode('  Jl. Gatot Subroto   Medan ');
        $this->assertEqualsWithDelta(3.5952, $a['lat'], 0.0001);
        $this->assertEqualsWithDelta(98.6722, $a['lng'], 0.0001);       // ORS mengembalikan [lng, lat]
        $this->assertSame($a, $geo->geocode('jl. gatot subroto medan')); // cache: normalisasi spasi & huruf
        Http::assertSentCount(1);
        Http::assertSent(fn ($r) => $r->hasHeader('Authorization', 'ors-key') && $r['boundary.country'] === 'ID' && $r['size'] == 1);
    }

    public function test_geocode_failures_and_not_found_degrade_gracefully(): void
    {
        $geo = app(GeoService::class);
        $this->fakeHttp(['ors.test/*' => Http::response(['features' => []], 200)]);
        $this->assertNull($geo->geocode('alamat ngawur 123'));
        $this->assertNull($geo->geocode('alamat ngawur 123'));
        Http::assertSentCount(1); // "tidak ditemukan" dicache agar tidak buang kuota

        $this->fakeHttp(['ors.test/*' => Http::response([], 500)]);
        $this->assertNull($geo->geocode('alamat lain'));
        $this->fakeHttp(fn () => throw new \RuntimeException('down'));
        $this->assertNull($geo->geocode('alamat ketiga'));
        config(['services.openrouteservice.api_key' => null]);
        $this->assertNull($geo->geocode('tanpa kunci'));
    }

    public function test_distance_route_and_haversine_fallback(): void
    {
        $geo = app(GeoService::class);
        $this->fakeHttp(['ors.test/v2/directions/driving-car' => Http::response(['routes' => [['summary' => ['distance' => 12345.6, 'duration' => 1260]]]], 200)]);
        $r = $geo->distance(3.5952, 98.6722, 3.65, 98.7);
        $this->assertSame(['km' => 12.35, 'minutes' => 21, 'method' => 'route'], $r);
        Http::assertSent(fn ($req) => $req['coordinates'] === [[98.6722, 3.5952], [98.7, 3.65]]);

        Cache::flush();
        $this->fakeHttp(['ors.test/*' => Http::response(['error' => 'no route'], 404)]);
        $f = $geo->distance(-6.2, 106.8, -6.9, 107.6);   // Jakarta - Bandung
        $this->assertSame('straight_line', $f['method']);
        $this->assertEqualsWithDelta(116, $f['km'], 6);

        $this->assertEqualsWithDelta(0.0, $geo->haversineKm(1, 1, 1, 1), 0.0001);
        $this->assertSame(3.57, GeoService::publicCoordinate(3.5712345));
    }

    public function test_geo_api_requires_auth_validates_and_seller_location_is_rounded(): void
    {
        $this->fakeHttp(['ors.test/geocode/search*' => Http::response(['features' => [['geometry' => ['coordinates' => [98.6, 3.5]], 'properties' => ['label' => 'X']]]], 200)]);
        $this->getJson('/api/geo/geocode?q=medan')->assertStatus(401);

        Sanctum::actingAs($this->makeBuyer());
        $this->getJson('/api/geo/geocode?q=ab')->assertStatus(422);
        $this->getJson('/api/geo/geocode?q=Medan Baru')->assertOk()->assertJsonPath('data.lat', 3.5);
        $this->getJson('/api/geo/distance?from_lat=999&from_lng=1&to_lat=1&to_lng=1')->assertStatus(422);

        $seller = $this->makeSeller(['nama_toko' => 'Toko A', 'lokasi' => 'Medan', 'latitude' => 3.5952123, 'longitude' => 98.6722456]);
        $res = $this->getJson("/api/sellers/{$seller->id}?lat=3.7&lng=98.7")->assertOk();
        $res->assertJsonPath('data.latitude', 3.6)->assertJsonPath('data.longitude', 98.67)->assertJsonStructure(['data' => ['jarak' => ['km', 'method']]]);
        $this->assertStringNotContainsString('3.5952123', $res->getContent()); // koordinat persis tidak bocor
        $this->getJson('/api/sellers/'.$this->makeBuyer(['email' => 'n@example.com'])->id)->assertNotFound();
    }

    public function test_order_location_job_resolves_coordinates_and_distance(): void
    {
        $this->fakeHttp(['ors.test/geocode/search*' => Http::response(['features' => [['geometry' => ['coordinates' => [98.70, 3.60]], 'properties' => ['label' => 'x']]]], 200),
            'ors.test/v2/directions/*' => Http::response(['routes' => [['summary' => ['distance' => 5000, 'duration' => 600]]]], 200)]);
        $s = $this->makeSeller(['latitude' => 3.5952, 'longitude' => 98.6722]);
        $o = $this->makeOrder($this->makeBuyer(), $this->makeProduct($s), ['kode_pos' => '20111']);

        (new ResolveOrderLocation($o->id))->handle(app(GeoService::class));
        $o->refresh();
        $this->assertEqualsWithDelta(3.60, (float) $o->latitude, 0.001);
        $this->assertEquals(5.0, (float) $o->jarak_km);
    }

    public function test_seller_profile_geocodes_address_on_save_but_survives_api_failure(): void
    {
        $this->fakeHttp(['ors.test/geocode/search*' => Http::response(['features' => [['geometry' => ['coordinates' => [99.0, 2.9]], 'properties' => ['label' => 'x']]]], 200)]);
        $s = $this->makeSeller();
        $this->actingAs($s)->patch('/profile', ['name' => $s->name, 'email' => $s->email, 'lokasi' => 'Balige, Toba', 'kode_pos' => '22312'])->assertRedirect('/profile');
        $s->refresh();
        $this->assertEqualsWithDelta(2.9, (float) $s->latitude, 0.001);
        $this->assertSame('22312', $s->kode_pos);

        $this->fakeHttp(fn () => throw new \RuntimeException('down'));
        $this->actingAs($s)->patch('/profile', ['name' => $s->name, 'email' => $s->email, 'lokasi' => 'Parapat', 'kode_pos' => '21174'])->assertRedirect('/profile');
        $this->assertSame('Parapat', $s->fresh()->lokasi); // tersimpan walau peta gagal
        $this->actingAs($s)->patch('/profile', ['name' => $s->name, 'email' => $s->email, 'kode_pos' => 'abc'])->assertSessionHasErrors('kode_pos');
    }

    /* --------------------------- SHIPPING -------------------------- */

    public function test_rates_endpoint_normalizes_sorts_and_caches(): void
    {
        $this->fakeHttp(['bite.test/v1/rates/couriers' => Http::response($this->rates(), 200)]);
        $seller = $this->makeSeller(['kode_pos' => '22381']);
        $p = $this->makeProduct($seller, ['berat_gram' => 400, 'harga' => 50000]);
        Sanctum::actingAs($this->makeBuyer());

        $body = ['product_id' => $p->id, 'jumlah' => 3, 'kode_pos' => '40115'];
        $res = $this->postJson('/api/shipping/rates', $body)->assertOk();
        $opts = $res->json('data.options');
        $this->assertCount(2, $opts);                                  // opsi dengan harga tidak valid dibuang
        $this->assertSame([15000, 21000], array_column($opts, 'price')); // urut termurah
        $this->assertSame('1 - 2 days', trim($opts[0]['estimate']));
        $this->assertSame(1200, $res->json('data.weight_gram'));        // 400 g × 3

        Http::assertSent(fn ($r) => $r->hasHeader('Authorization', 'Bearer bite-key')
            && $r['origin_postal_code'] === 22381 && $r['destination_postal_code'] === 40115
            && $r['items'][0]['weight'] === 1200 && $r['items'][0]['value'] === 150000);
        $this->postJson('/api/shipping/rates', $body)->assertOk();
        Http::assertSentCount(1); // cache

        $this->postJson('/api/shipping/rates', ['product_id' => $p->id, 'jumlah' => 1, 'kode_pos' => '12'])->assertStatus(422);
    }

    public function test_rates_rejection_message_matches_cause(): void
    {
        config(['app.debug' => false]);
        $seller = $this->makeSeller(['kode_pos' => '22316']);
        $p = $this->makeProduct($seller);
        Sanctum::actingAs($this->makeBuyer());
        $body = ['product_id' => $p->id, 'jumlah' => 1, 'kode_pos' => '22382'];

        $this->fakeHttp(['*' => Http::response(['error' => 'Invalid API key'], 401)]);
        $this->postJson('/api/shipping/rates', $body)->assertStatus(502)
            ->assertJsonPath('message', fn ($m) => str_contains($m, 'kunci Biteship') && !str_contains($m, 'Invalid API key'));

        Cache::flush();
        $this->fakeHttp(['*' => Http::response(['error' => 'bad postal'], 400)]);
        $this->postJson('/api/shipping/rates', $body)->assertStatus(422)
            ->assertJsonPath('message', fn ($m) => str_contains($m, 'kode pos'));

        Cache::flush();
        $this->fakeHttp(['*' => Http::response([], 429)]);
        $this->postJson('/api/shipping/rates', $body)->assertStatus(429);

        // Mode debug: alasan asli dari Biteship ikut ditampilkan agar mudah didiagnosis.
        Cache::flush();
        config(['app.debug' => true]);
        $this->fakeHttp(['*' => Http::response(['error' => 'Invalid API key'], 401)]);
        $this->postJson('/api/shipping/rates', $body)->assertStatus(502)
            ->assertJsonPath('message', fn ($m) => str_contains($m, '[Biteship 401: Invalid API key]'));
    }

    public function test_rates_errors_are_mapped(): void
    {
        $seller = $this->makeSeller(['kode_pos' => null]);
        $p = $this->makeProduct($seller);
        Sanctum::actingAs($this->makeBuyer());
        $body = ['product_id' => $p->id, 'jumlah' => 1, 'kode_pos' => '40115'];
        $this->postJson('/api/shipping/rates', $body)->assertStatus(422)->assertJsonPath('success', false); // penjual belum isi kode pos

        $seller->update(['kode_pos' => '22381']);
        $this->fakeHttp(['*' => Http::response(['error' => 'bad'], 400)]);
        $this->postJson('/api/shipping/rates', $body)->assertStatus(422);
        Cache::flush();
        $this->fakeHttp(fn () => throw new \RuntimeException('down'));
        $this->postJson('/api/shipping/rates', $body)->assertStatus(503);
        config(['services.biteship.api_key' => null]);
        $this->postJson('/api/shipping/rates', $body)->assertStatus(503);
        // penjual tidak boleh menghitung ongkir (khusus pembeli)
        Sanctum::actingAs($seller);
        $this->postJson('/api/shipping/rates', $body)->assertStatus(403);
    }

    private function checkoutPayload(array $o = []): array
    {
        return array_merge(['nomor_hp' => '081234567890', 'jumlah' => 2, 'alamat' => 'Jl. Merdeka No. 1 Bandung', 'kota_tujuan' => 'Medan', 'payment_method' => 'cod', 'kode_pos' => '40115', 'kurir' => 'jne', 'layanan' => 'reg'], $o);
    }

    public function test_checkout_recomputes_shipping_on_server_and_ignores_client_price(): void
    {
        Queue::fake([ResolveOrderLocation::class]);
        $this->fakeHttp(['bite.test/v1/rates/couriers' => Http::response($this->rates(), 200)]);
        $seller = $this->makeSeller(['kode_pos' => '22381']);
        $p = $this->makeProduct($seller, ['harga' => 50000, 'stok' => 10]);
        $buyer = $this->makeBuyer();

        $this->actingAs($buyer)->post("/orders/{$p->id}", $this->checkoutPayload(['ongkir' => 1, 'total_harga' => 1]))->assertRedirect('/orders');
        $o = Order::firstOrFail();
        $this->assertEquals(21000, (float) $o->ongkir);                 // harga dari Biteship, bukan dari klien
        $this->assertEquals(100000, (float) $o->total_harga);
        $this->assertEquals(121000, $o->grand_total);
        $this->assertSame(['jne', 'reg', 'JNE - Reguler'], [$o->kurir, $o->layanan, $o->kurir_label]);
        $this->assertSame('40115', $o->kode_pos);
        Queue::assertPushed(ResolveOrderLocation::class);
    }

    public function test_checkout_requires_courier_when_enabled_and_rejects_unknown_option(): void
    {
        $this->fakeHttp(['bite.test/v1/rates/couriers' => Http::response($this->rates(), 200)]);
        $seller = $this->makeSeller(['kode_pos' => '22381']);
        $p = $this->makeProduct($seller, ['stok' => 10]);
        $buyer = $this->makeBuyer();

        $this->actingAs($buyer)->post("/orders/{$p->id}", $this->checkoutPayload(['kurir' => '', 'layanan' => '']))->assertSessionHasErrors('kurir');
        $this->actingAs($buyer)->post("/orders/{$p->id}", $this->checkoutPayload(['kode_pos' => '']))->assertSessionHasErrors('kode_pos');
        $this->actingAs($buyer)->post("/orders/{$p->id}", $this->checkoutPayload(['layanan' => 'super-murah']))->assertSessionHasErrors('kurir');
        $this->assertSame(0, Order::count());
        $this->assertSame(10, $p->fresh()->stok);

        // seller tanpa kode pos -> ditolak jelas
        $seller->update(['kode_pos' => null]);
        $this->actingAs($buyer)->post("/orders/{$p->id}", $this->checkoutPayload())->assertSessionHasErrors('kurir');
    }

    public function test_checkout_without_biteship_keeps_old_flow(): void
    {
        config(['services.biteship.api_key' => null]);
        Queue::fake([ResolveOrderLocation::class]);
        $p = $this->makeProduct($this->makeSeller(), ['stok' => 5]);
        $this->actingAs($this->makeBuyer())->post("/orders/{$p->id}", ['nomor_hp' => '081234567890', 'jumlah' => 1, 'alamat' => 'Jl. Merdeka No. 1 Medan', 'kota_tujuan' => 'Medan', 'payment_method' => 'cod'])->assertRedirect('/orders');
        $this->assertEquals(0, (float) Order::first()->ongkir);
    }

    public function test_shipping_notified_with_resi_and_auto_booking(): void
    {
        Queue::fake([BookBiteshipShipment::class]);
        config(['pasarlokal.shipping.auto_book' => true]);
        $seller = $this->makeSeller(['kode_pos' => '22381']);
        $buyer = $this->makeBuyer();
        $o = $this->makeOrder($buyer, $this->makeProduct($seller), ['status' => 'Diproses', 'kurir' => 'jne', 'layanan' => 'reg', 'kurir_label' => 'JNE - Reguler', 'kode_pos' => '40115']);

        // tanpa resi: pesan kurir otomatis
        $this->actingAs($seller)->patch("/orders/{$o->id}/status", ['status' => 'Dikirim'])->assertSessionHas('success');
        Queue::assertPushed(BookBiteshipShipment::class, fn ($j) => $j->orderId === $o->id);
        $this->assertNotNull($o->fresh()->dikirim_pada);

        // resi manual valid vs tidak valid
        $o2 = $this->makeOrder($buyer, $o->product, ['status' => 'Diproses']);
        $this->actingAs($seller)->patch("/orders/{$o2->id}/status", ['status' => 'Dikirim', 'resi' => '<script>'])->assertSessionHasErrors('resi');
        $this->actingAs($seller)->patch("/orders/{$o2->id}/status", ['status' => 'Dikirim', 'resi' => 'JNE-123/45'])->assertSessionHas('success');
        $this->assertSame('JNE-123/45', $o2->fresh()->resi);
        Queue::assertPushed(BookBiteshipShipment::class, 1); // resi manual: tidak auto-book

        // isi resi hanya saat Dikirim
        $o3 = $this->makeOrder($buyer, $o->product);
        $this->actingAs($seller)->patch("/orders/{$o3->id}/resi", ['resi' => 'ABC123'])->assertSessionHas('error');
        $this->actingAs($this->makeSeller(['email' => 'o@example.com']))->patch("/orders/{$o2->id}/resi", ['resi' => 'ABC'])->assertForbidden();
    }

    public function test_booking_job_stores_reference_and_is_idempotent(): void
    {
        $this->fakeHttp(['bite.test/v1/orders' => Http::response(['id' => 'bite-ord-1', 'status' => 'confirmed', 'courier' => ['waybill_id' => 'WB-777']], 200)]);
        $seller = $this->makeSeller(['kode_pos' => '22381', 'nama_toko' => 'Toko Kopi', 'whatsapp_phone' => '081111111111']);
        $o = $this->makeOrder($this->makeBuyer(), $this->makeProduct($seller, ['berat_gram' => 300]), [
            'status' => 'Dikirim', 'kurir' => 'jne', 'layanan' => 'reg', 'kurir_label' => 'JNE', 'kode_pos' => '40115', 'jumlah' => 2, 'total_harga' => 100000]);

        (new BookBiteshipShipment($o->id))->handle(app(\App\Services\ShippingService::class), app(\App\Services\OrderNotifier::class));
        $o->refresh();
        $this->assertSame(['bite-ord-1', 'WB-777', 'confirmed'], [$o->shipping_ref, $o->resi, $o->shipping_status]);
        Http::assertSent(fn ($r) => $r['courier_company'] === 'jne' && $r['courier_type'] === 'reg' && $r['origin_postal_code'] === 22381
            && $r['destination_postal_code'] === 40115 && $r['items'][0]['weight'] === 600 && $r['items'][0]['value'] === 100000);

        (new BookBiteshipShipment($o->id))->handle(app(\App\Services\ShippingService::class), app(\App\Services\OrderNotifier::class));
        Http::assertSentCount(1); // sudah dipesan -> tidak memesan kurir dua kali
    }

    public function test_booking_failure_throws_for_retry(): void
    {
        $this->fakeHttp(['bite.test/*' => Http::response(['error' => 'x'], 500)]);
        $seller = $this->makeSeller(['kode_pos' => '22381']);
        $o = $this->makeOrder($this->makeBuyer(), $this->makeProduct($seller), ['status' => 'Dikirim', 'kurir' => 'jne', 'layanan' => 'reg', 'kode_pos' => '40115']);
        $this->expectException(\App\Exceptions\ExternalServiceException::class);
        (new BookBiteshipShipment($o->id))->handle(app(\App\Services\ShippingService::class), app(\App\Services\OrderNotifier::class));
    }

    public function test_tracking_endpoint_authorization_and_data(): void
    {
        $this->fakeHttp(['bite.test/v1/trackings/*' => Http::response(['status' => 'dropping_off', 'history' => [['status' => 'picked', 'note' => 'Diambil kurir', 'updated_at' => '2026-11-27T10:00:00+07:00']]], 200)]);
        $seller = $this->makeSeller(); $buyer = $this->makeBuyer();
        $o = $this->makeOrder($buyer, $this->makeProduct($seller), ['status' => 'Dikirim', 'kurir' => 'jne', 'kurir_label' => 'JNE - Reguler', 'resi' => 'WB-1']);

        $this->getJson("/api/orders/{$o->id}/tracking")->assertStatus(401);
        Sanctum::actingAs($this->makeBuyer(['email' => 'z@example.com']));
        $this->getJson("/api/orders/{$o->id}/tracking")->assertForbidden();

        Sanctum::actingAs($buyer);
        $this->getJson("/api/orders/{$o->id}/tracking")->assertOk()->assertJsonPath('data.status', 'dropping_off')->assertJsonPath('data.history.0.note', 'Diambil kurir');
        Http::assertSent(fn ($r) => str_contains($r->url(), '/trackings/WB-1/couriers/jne'));
        $this->actingAs($seller)->getJson("/orders/{$o->id}/tracking")->assertOk(); // rute web juga

        // tanpa resi -> hanya data lokal, tidak memanggil API
        $o2 = $this->makeOrder($buyer, $o->product, ['status' => 'Dikirim', 'shipping_status' => 'confirmed']);
        Sanctum::actingAs($buyer);
        $this->getJson("/api/orders/{$o2->id}/tracking")->assertOk()->assertJsonPath('data.status', 'confirmed');
    }

    /* ---------------------------- WEBHOOK -------------------------- */

    private function hook(array $payload, ?string $secret = 'sekret-bite')
    {
        return $this->postJson('/api/webhooks/biteship', $payload, $secret === null ? [] : ['X-Biteship-Signature' => $secret]);
    }

    public function test_biteship_webhook_requires_secret_header(): void
    {
        $payload = ['event' => 'order.status', 'order_id' => 'b1', 'status' => 'picked'];
        $this->hook($payload, null)->assertStatus(401)->assertJsonPath('success', false);
        $this->hook($payload, 'salah')->assertStatus(401);
        config(['services.biteship.webhook_secret' => '']);
        $this->hook($payload, '')->assertStatus(503);
    }

    public function test_biteship_status_waybill_delivered_flow_and_idempotency(): void
    {
        $seller = $this->makeSeller(); $buyer = $this->makeBuyer();
        $o = $this->makeOrder($buyer, $this->makeProduct($seller), ['status' => 'Dikirim', 'shipping_ref' => 'bite-1', 'kurir' => 'jne']);

        $this->hook(['event' => 'order.waybill_id', 'order_id' => 'bite-1', 'courier_waybill_id' => 'WB-9', 'status' => 'allocated'])->assertOk()->assertJsonPath('data.result', 'updated');
        $this->assertSame(['WB-9', 'allocated'], [$o->fresh()->resi, $o->fresh()->shipping_status]);

        $this->hook(['event' => 'order.status', 'order_id' => 'bite-1', 'courier_waybill_id' => 'WB-9', 'status' => 'picked'])->assertOk();
        $this->assertSame('picked', $o->fresh()->shipping_status);
        $this->assertSame('Dikirim', $o->fresh()->status);

        $delivered = ['event' => 'order.status', 'order_id' => 'bite-1', 'courier_waybill_id' => 'WB-9', 'status' => 'delivered'];
        $this->hook($delivered)->assertOk()->assertJsonPath('data.result', 'updated');
        $o->refresh();
        $this->assertSame('Selesai', $o->status);
        $selesai = $o->selesai_pada;

        $this->travel(10)->minutes();
        $this->hook($delivered)->assertOk()->assertJsonPath('data.result', 'duplicate');
        $this->assertEquals($selesai, $o->fresh()->selesai_pada);
        $this->assertSame(3, WebhookEvent::where('provider', 'biteship')->count());

        // order tidak dikenal / event tak relevan diabaikan
        $this->hook(['event' => 'order.status', 'order_id' => 'tidak-ada', 'status' => 'picked'])->assertOk()->assertJsonPath('data.result', 'ignored');
        $this->hook(['event' => 'lain', 'order_id' => 'bite-1'])->assertOk()->assertJsonPath('data.result', 'ignored');
    }

    public function test_delivered_does_not_complete_order_that_is_not_shipped_or_cancelled(): void
    {
        $o = $this->makeOrder($this->makeBuyer(), $this->makeProduct($this->makeSeller()), ['status' => 'Dibatalkan', 'shipping_ref' => 'bite-2']);
        $this->hook(['event' => 'order.status', 'order_id' => 'bite-2', 'status' => 'delivered'])->assertOk();
        $this->assertSame('Dibatalkan', $o->fresh()->status);
    }
}
