<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GenerateResiTest extends TestCase
{
    use RefreshDatabase;

    private function setup_order(string $status): array
    {
        $seller = User::factory()->create(['role' => 'seller', 'name' => 'Penjual']);
        $buyer = User::factory()->create(['role' => 'buyer', 'name' => 'Pembeli']);
        $product = Product::create([
            'seller_id' => $seller->id, 'category_id' => Category::firstOrCreate(['nama_kategori' => 'Makanan'])->id,
            'nama_produk' => 'Kopi', 'deskripsi' => 'Kopi arabika pilihan dari dataran tinggi.', 'harga' => 50000, 'stok' => 10,
            'nama_penjual' => $seller->name, 'asal_daerah' => 'Dairi', 'is_active' => true,
        ]);
        $order = Order::create([
            'buyer_id' => $buyer->id, 'product_id' => $product->id, 'nama_pembeli' => $buyer->name, 'nomor_hp' => '0812345678',
            'jumlah' => 1, 'total_harga' => 50000, 'alamat' => 'Jl. Merdeka No. 1', 'status' => $status,
        ]);

        return [$seller, $buyer, $order];
    }

    public function test_seller_can_generate_and_print_internal_resi(): void
    {
        [$seller, , $order] = $this->setup_order('Diproses');

        $this->actingAs($seller)->post("/orders/{$order->id}/resi/generate")->assertSessionHas('success');
        $resi = $order->fresh()->resi;
        $this->assertMatchesRegularExpression('/^PL-\d{6}-'.str_pad((string) $order->id, 6, '0', STR_PAD_LEFT).'-[A-Z0-9]{4}$/', $resi);

        $this->actingAs($seller)->get("/orders/{$order->id}/label")->assertOk()->assertSee($resi);
    }

    public function test_resi_is_not_overwritten_and_rejected_for_wrong_status(): void
    {
        [$seller, , $order] = $this->setup_order('Diproses');
        $this->actingAs($seller)->post("/orders/{$order->id}/resi/generate");
        $first = $order->fresh()->resi;
        $this->actingAs($seller)->post("/orders/{$order->id}/resi/generate")->assertSessionHas('error');
        $this->assertSame($first, $order->fresh()->resi);

        [$seller2, , $waiting] = $this->setup_order('Menunggu');
        $this->actingAs($seller2)->post("/orders/{$waiting->id}/resi/generate")->assertSessionHas('error');
        $this->assertNull($waiting->fresh()->resi);
    }

    public function test_buyer_and_other_sellers_cannot_generate_resi(): void
    {
        [, $buyer, $order] = $this->setup_order('Diproses');
        $other = User::factory()->create(['role' => 'seller', 'name' => 'Lain']);

        $this->actingAs($buyer)->post("/orders/{$order->id}/resi/generate")->assertForbidden();
        $this->actingAs($other)->post("/orders/{$order->id}/resi/generate")->assertForbidden();
        $this->assertNull($order->fresh()->resi);
    }
}
