<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;
use Tests\TestHelpers;

/** PABI: CRUD products (web index terproteksi + API PUT/PATCH/DELETE). */
class ProductCrudTest extends TestCase
{
    use RefreshDatabase, TestHelpers;

    private function payload(array $o = []): array
    {
        $cat = Category::firstOrCreate(['nama_kategori' => 'Makanan']);

        return array_merge([
            'category_id' => $cat->id,
            'nama_produk' => 'Kopi Baru',
            'deskripsi' => 'Deskripsi produk yang cukup panjang untuk validasi.',
            'harga' => 65000,
            'stok' => 7,
            'asal_daerah' => 'Dairi',
            'berat_gram' => 300,
        ], $o);
    }

    /* ---------------- Web: index penjual (auth + pencarian + pagination) ---------------- */

    public function test_seller_product_index_requires_login_and_seller_role(): void
    {
        $this->get('/seller/products')->assertRedirect(route('login'));

        $this->actingAs($this->makeBuyer())->get('/seller/products')->assertForbidden();

        $this->actingAs($this->makeSeller())->get('/seller/products')->assertOk()->assertSee('Kelola Produk');
    }

    public function test_seller_product_index_searches_only_own_products(): void
    {
        $seller = $this->makeSeller();
        $other = $this->makeSeller(['email' => 'lain@example.com']);
        $this->makeProduct($seller, ['nama_produk' => 'Kopi Gayo']);
        $this->makeProduct($seller, ['nama_produk' => 'Madu Hutan']);
        $this->makeProduct($other, ['nama_produk' => 'Kopi Milik Orang Lain']);

        $res = $this->actingAs($seller)->get('/seller/products?q=Kopi')->assertOk();

        $this->assertSame(1, $res->viewData('products')->total());
        $res->assertSee('Kopi Gayo')->assertDontSee('Kopi Milik Orang Lain')->assertDontSee('Madu Hutan');
    }

    public function test_seller_product_index_paginates_and_keeps_query_string(): void
    {
        $seller = $this->makeSeller();
        for ($i = 1; $i <= 12; $i++) {
            $this->makeProduct($seller, ['nama_produk' => 'Produk '.str_pad((string) $i, 2, '0', STR_PAD_LEFT)]);
        }

        $res = $this->actingAs($seller)->get('/seller/products?q=Produk&status=aktif')->assertOk();
        $this->assertSame(12, $res->viewData('products')->total());
        $this->assertCount(10, $res->viewData('products')->items());
        $res->assertSee('q=Produk', false)->assertSee('status=aktif', false)->assertSee('page=2', false);

        $page2 = $this->actingAs($seller)->get('/seller/products?q=Produk&status=aktif&page=2')->assertOk();
        $this->assertCount(2, $page2->viewData('products')->items());
    }

    /* ---------------- API: PUT / PATCH ---------------- */

    public function test_api_update_requires_token_seller_role_and_ownership(): void
    {
        $owner = $this->makeSeller();
        $other = $this->makeSeller(['email' => 'lain@example.com']);
        $p = $this->makeProduct($owner);

        $this->putJson("/api/products/{$p->id}", $this->payload())->assertStatus(401)->assertJsonPath('success', false);

        Sanctum::actingAs($this->makeBuyer());
        $this->putJson("/api/products/{$p->id}", $this->payload())->assertStatus(403);

        Sanctum::actingAs($other);
        $this->putJson("/api/products/{$p->id}", $this->payload())->assertStatus(403);
        $this->assertSame('Kopi', $p->fresh()->nama_produk);

        Sanctum::actingAs($owner);
        $this->putJson('/api/products/999999', $this->payload())->assertStatus(404)->assertJsonPath('success', false);
    }

    public function test_api_put_replaces_and_validates(): void
    {
        $owner = $this->makeSeller();
        $p = $this->makeProduct($owner);
        Sanctum::actingAs($owner);

        $this->putJson("/api/products/{$p->id}", $this->payload(['deskripsi' => 'pendek']))
            ->assertStatus(422)->assertJsonStructure(['errors' => ['deskripsi']]);

        $this->putJson("/api/products/{$p->id}", $this->payload())
            ->assertOk()
            ->assertJsonStructure(['success', 'message', 'data', 'errors'])
            ->assertJsonPath('data.nama_produk', 'Kopi Baru')
            ->assertJsonPath('data.harga', 65000)
            ->assertJsonPath('data.stok', 7);

        $this->assertSame('Kopi Baru', $p->fresh()->nama_produk);
    }

    public function test_api_patch_changes_only_sent_fields_and_keeps_variants(): void
    {
        $owner = $this->makeSeller();
        $p = $this->makeProduct($owner, ['nama_produk' => 'Kopi Varian']);
        ProductVariant::create(['product_id' => $p->id, 'jenis' => 'Biji', 'ukuran' => '250g', 'harga' => 40000, 'stok' => 3]);
        $p->syncFromVariants();
        Sanctum::actingAs($owner);

        $this->patchJson("/api/products/{$p->id}", ['nama_produk' => 'Kopi Varian Premium'])
            ->assertOk()->assertJsonPath('data.nama_produk', 'Kopi Varian Premium');

        $fresh = $p->fresh();
        $this->assertSame('Kopi Varian Premium', $fresh->nama_produk);
        $this->assertSame('Dairi', $fresh->asal_daerah);        // tidak ikut berubah
        $this->assertSame(1, $fresh->variants()->count());       // varian tidak terhapus
        $this->assertEquals(40000, $fresh->harga);               // harga tetap dari varian

        $this->patchJson("/api/products/{$p->id}", ['stok' => -5])->assertStatus(422);
    }

    /* ---------------- API: DELETE ---------------- */

    public function test_api_delete_enforces_ownership_and_removes_product(): void
    {
        $owner = $this->makeSeller();
        $other = $this->makeSeller(['email' => 'lain@example.com']);
        $p = $this->makeProduct($owner);

        $this->deleteJson("/api/products/{$p->id}")->assertStatus(401);

        Sanctum::actingAs($this->makeBuyer());
        $this->deleteJson("/api/products/{$p->id}")->assertStatus(403);

        Sanctum::actingAs($other);
        $this->deleteJson("/api/products/{$p->id}")->assertStatus(403);
        $this->assertNotNull(Product::find($p->id));

        Sanctum::actingAs($owner);
        $this->deleteJson("/api/products/{$p->id}")
            ->assertOk()->assertJsonPath('success', true)->assertJsonPath('data.diarsipkan', false);
        $this->assertNull(Product::find($p->id));

        $this->deleteJson("/api/products/{$p->id}")->assertStatus(404)->assertJsonPath('success', false);
    }

    public function test_api_delete_archives_product_that_has_orders(): void
    {
        $owner = $this->makeSeller();
        $p = $this->makeProduct($owner);
        $this->makeOrder($this->makeBuyer(), $p);
        Sanctum::actingAs($owner);

        $this->deleteJson("/api/products/{$p->id}")
            ->assertOk()->assertJsonPath('data.diarsipkan', true);

        $this->assertFalse((bool) $p->fresh()->is_active);
    }

    /* ---------------- Web: CRUD tetap terproteksi ---------------- */

    public function test_web_crud_routes_redirect_guests_and_block_other_sellers(): void
    {
        $owner = $this->makeSeller();
        $other = $this->makeSeller(['email' => 'lain@example.com']);
        $p = $this->makeProduct($owner);

        $this->get('/products/create')->assertRedirect(route('login'));
        $this->get("/products/{$p->id}/edit")->assertRedirect(route('login'));
        $this->delete("/products/{$p->id}")->assertRedirect(route('login'));

        $this->actingAs($other)->get("/products/{$p->id}/edit")->assertForbidden();
        $this->actingAs($other)->put("/products/{$p->id}", $this->payload())->assertForbidden();
        $this->actingAs($other)->delete("/products/{$p->id}")->assertForbidden();
        $this->assertNotNull(Product::find($p->id));
    }
}
