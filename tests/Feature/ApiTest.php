<?php

namespace Tests\Feature;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;
use Tests\TestHelpers;

class ApiTest extends TestCase
{
    use RefreshDatabase, TestHelpers;

    private function envelope($response): void
    {
        $response->assertJsonStructure(['success', 'message', 'data', 'errors']);
    }

    public function test_public_products_only_active_paginated_and_enveloped(): void
    {
        $s = $this->makeSeller();
        $this->makeProduct($s, ['nama_produk' => 'Aktif']);
        $this->makeProduct($s, ['nama_produk' => 'Disembunyikan', 'is_active' => false]);

        $res = $this->getJson('/api/products')->assertOk();
        $this->envelope($res);
        $res->assertJsonPath('success', true)->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.nama_produk', 'Aktif');
        $this->assertStringNotContainsString('Disembunyikan', $res->getContent());

        $hidden = \App\Models\Product::where('is_active', false)->first();
        $this->getJson("/api/products/{$hidden->id}")->assertNotFound()->assertJsonPath('success', false);
        $this->getJson('/api/products?q=Aktif&min_price=1000&sort=price_asc&per_page=500')->assertOk()->assertJsonPath('meta.per_page', 50);
    }

    public function test_errors_are_always_json_even_without_accept_header(): void
    {
        $this->get('/api/orders')->assertStatus(401)->assertJsonPath('success', false)->assertJsonStructure(['message', 'errors']);
        $this->get('/api/products/99999')->assertStatus(404)->assertJsonPath('success', false);
        $this->post('/api/auth/token', [])->assertStatus(422)->assertJsonPath('success', false)->assertJsonStructure(['errors' => ['email', 'password']]);
    }

    public function test_token_issue_use_and_revoke_with_generic_error(): void
    {
        $b = $this->makeBuyer(['email' => 'b@example.com', 'password' => bcrypt('rahasia123')]);

        $this->postJson('/api/auth/token', ['email' => 'b@example.com', 'password' => 'salah', 'device_name' => 't'])->assertStatus(422)->assertJsonPath('errors.email.0', 'Email atau password salah.');
        $this->postJson('/api/auth/token', ['email' => 'tidak@ada.com', 'password' => 'x', 'device_name' => 't'])->assertStatus(422)->assertJsonPath('errors.email.0', 'Email atau password salah.');

        $res = $this->postJson('/api/auth/token', ['email' => 'b@example.com', 'password' => 'rahasia123', 'device_name' => 'tes'])->assertStatus(201);
        $token = $res->json('data.token');
        $this->assertNotEmpty($token);

        $this->withToken($token)->getJson('/api/orders')->assertOk()->assertJsonPath('success', true);
        $this->withToken($token)->deleteJson('/api/auth/token')->assertOk();
        $this->assertSame(0, $b->tokens()->count());
    }

    public function test_token_endpoint_is_rate_limited(): void
    {
        $last = null;
        for ($i = 0; $i < 7; $i++) {
            $last = $this->postJson('/api/auth/token', ['email' => 'x@example.com', 'password' => 'salah', 'device_name' => 't']);
        }
        $last->assertStatus(429)->assertJsonPath('success', false);
    }

    public function test_only_sellers_create_products_via_api_with_same_validation(): void
    {
        $cat = \App\Models\Category::create(['nama_kategori' => 'K']);
        $payload = ['category_id' => $cat->id, 'nama_produk' => 'Dari API', 'deskripsi' => 'Deskripsi produk dari API yang cukup panjang.', 'harga' => 12000, 'stok' => 3, 'asal_daerah' => 'Medan', 'berat_gram' => 250];

        Sanctum::actingAs($this->makeBuyer());
        $this->postJson('/api/products', $payload)->assertStatus(403)->assertJsonPath('success', false);

        $seller = $this->makeSeller();
        Sanctum::actingAs($seller);
        $this->postJson('/api/products', array_merge($payload, ['deskripsi' => 'pendek']))->assertStatus(422)->assertJsonStructure(['errors' => ['deskripsi']]);
        $this->postJson('/api/products', $payload)->assertStatus(201)->assertJsonPath('data.nama_produk', 'Dari API')->assertJsonPath('data.berat_gram', 250);
        $this->assertSame($seller->id, \App\Models\Product::first()->seller_id);
    }

    public function test_order_endpoints_enforce_ownership_and_transitions(): void
    {
        $seller = $this->makeSeller();
        $other = $this->makeSeller(['email' => 'o@example.com']);
        $buyer = $this->makeBuyer();
        $stranger = $this->makeBuyer(['email' => 's@example.com']);
        $p = $this->makeProduct($seller, ['stok' => 5]);
        $o = $this->makeOrder($buyer, $p, ['jumlah' => 2]);
        $p->decrement('stok', 2);

        // kepemilikan
        Sanctum::actingAs($stranger);
        $this->getJson("/api/orders/{$o->id}")->assertForbidden();
        $this->postJson("/api/orders/{$o->id}/cancel", ['alasan_batal' => 'iseng'])->assertForbidden();
        Sanctum::actingAs($other);
        $this->patchJson("/api/orders/{$o->id}/status", ['status' => 'Diproses'])->assertForbidden();

        // pembeli tidak bisa mengubah status (bukan penjual)
        Sanctum::actingAs($buyer);
        $this->patchJson("/api/orders/{$o->id}/status", ['status' => 'Diproses'])->assertForbidden();
        $this->getJson("/api/orders/{$o->id}")->assertOk()->assertJsonPath('data.id', $o->id)->assertJsonPath('data.status', 'Menunggu');
        $this->getJson('/api/orders')->assertOk()->assertJsonPath('meta.total', 1);

        // penjual: tidak boleh melompat; alasan wajib
        Sanctum::actingAs($seller);
        $this->patchJson("/api/orders/{$o->id}/status", ['status' => 'Selesai'])->assertStatus(409)->assertJsonPath('success', false);
        $this->patchJson("/api/orders/{$o->id}/status", ['status' => 'Dibatalkan'])->assertStatus(422)->assertJsonStructure(['errors' => ['alasan_batal']]);
        $this->patchJson("/api/orders/{$o->id}/status", ['status' => 'Diproses'])->assertOk()->assertJsonPath('data.status', 'Diproses');
        $this->patchJson("/api/orders/{$o->id}/status", ['status' => 'Dikirim', 'resi' => 'JNE123'])->assertOk()->assertJsonPath('data.pengiriman.resi', 'JNE123');
        $this->patchJson("/api/orders/{$o->id}/resi", ['resi' => 'bad resi!!'])->assertStatus(422);
        $this->patchJson("/api/orders/{$o->id}/resi", ['resi' => 'JNE999'])->assertOk()->assertJsonPath('data.pengiriman.resi', 'JNE999');
        $this->patchJson("/api/orders/{$o->id}/status", ['status' => 'Selesai'])->assertOk();
        // final
        $this->patchJson("/api/orders/{$o->id}/status", ['status' => 'Dibatalkan', 'alasan_batal' => 'telat'])->assertStatus(409);
        $this->assertSame(3, $p->fresh()->stok); // tidak ada restock palsu
    }

    public function test_buyer_cancel_via_api_restocks_and_requires_reason(): void
    {
        $seller = $this->makeSeller();
        $buyer = $this->makeBuyer();
        $p = $this->makeProduct($seller, ['stok' => 5]);
        $o = $this->makeOrder($buyer, $p, ['jumlah' => 2]);
        $p->decrement('stok', 2);

        Sanctum::actingAs($buyer);
        $this->postJson("/api/orders/{$o->id}/cancel", [])->assertStatus(422);
        $this->postJson("/api/orders/{$o->id}/cancel", ['alasan_batal' => 'Salah pesan'])->assertOk()->assertJsonPath('data.pembatalan.oleh', 'pembeli');
        $this->assertSame(5, $p->fresh()->stok);
        $this->postJson("/api/orders/{$o->id}/cancel", ['alasan_batal' => 'Lagi'])->assertStatus(409);
        $this->assertSame(5, $p->fresh()->stok);
    }
}
