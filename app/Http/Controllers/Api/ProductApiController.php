<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductFilterRequest;
use App\Http\Requests\ProductRequest;
use App\Http\Responses\ApiResponse;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Support\Facades\Gate;

class ProductApiController extends Controller
{
    /** Hanya produk aktif, terpaginasi, dengan filter yang sama seperti katalog web. */
    public function index(ProductFilterRequest $request)
    {
        $perPage = min(max((int) $request->query('per_page', 12), 1), 50);

        $products = Product::with(['category', 'seller', 'images'])
            ->withStats()
            ->where('is_active', true)
            ->filter($request->filters())
            ->paginate($perPage)
            ->withQueryString();

        return ApiResponse::paginated($products, fn (Product $p) => $this->transform($p));
    }

    public function show(int $id)
    {
        $product = Product::with(['category', 'seller', 'images', 'variants'])
            ->withStats()->where('is_active', true)->findOrFail($id);

        return ApiResponse::success($this->transform($product, true));
    }

    /** Penjual yang login membuat produk; validasi identik dengan form web. */
    public function store(ProductRequest $request, ProductService $products)
    {
        Gate::authorize('create', Product::class);

        $product = $products->create(
            $request->user(),
            $request->validated(),
            $request->file('gambar_files', []),
            $request->filled('gambar') ? [$request->input('gambar')] : [],
        );

        return ApiResponse::success($this->transform($product->load(['category', 'seller', 'images', 'variants']), true), 'Produk berhasil ditambahkan.', 201);
    }

    /** PUT = ganti penuh, PATCH = ubah sebagian. Hanya penjual pemilik produk (403 bila bukan). */
    public function update(ProductRequest $request, ProductService $products, int $id)
    {
        $product = Product::findOrFail($id);
        Gate::authorize('update', $product);

        $products->update(
            $request->user(),
            $product,
            $request->validated(),
            $request->variantsSent(),
            $request->filled('gambar') ? [$request->input('gambar')] : [],
        );

        $product = Product::with(['category', 'seller', 'images', 'variants'])->withStats()->findOrFail($id);

        return ApiResponse::success($this->transform($product, true), 'Produk berhasil diperbarui.');
    }

    /** Hapus produk; bila sudah punya pesanan, diarsipkan (is_active=false) dan responsnya menjelaskan hal itu. */
    public function destroy(ProductService $products, int $id)
    {
        $product = Product::findOrFail($id);
        Gate::authorize('delete', $product);

        $archived = $products->remove($product);

        return ApiResponse::success(
            ['id' => $id, 'diarsipkan' => $archived],
            $archived
                ? 'Produk memiliki riwayat pesanan, sehingga diarsipkan dan disembunyikan dari marketplace.'
                : 'Produk berhasil dihapus.'
        );
    }

    private function transform(Product $p, bool $detail = false): array
    {
        $row = [
            'id' => $p->id,
            'nama_produk' => $p->nama_produk,
            'harga' => (float) $p->harga,
            'stok' => (int) $p->stok,
            'berat_gram' => (int) $p->berat_gram,
            'asal_daerah' => $p->asal_daerah,
            'kategori' => $p->category?->nama_kategori,
            'gambar' => $p->gambar_url,
            'rating' => isset($p->rating_avg) ? round((float) $p->rating_avg, 1) : null,
            'jumlah_ulasan' => $p->reviews_count ?? 0,
            'penjual' => $p->seller ? ['id' => $p->seller->id, 'nama' => $p->seller->nama_tampil] : ['id' => null, 'nama' => $p->nama_penjual],
        ];

        if ($detail) {
            $row['deskripsi'] = $p->deskripsi;
            $row['gambar_urls'] = $p->gambar_urls;
            $row['varian'] = $p->variants->map(fn ($v) => ['id' => $v->id, 'jenis' => $v->jenis, 'ukuran' => $v->ukuran, 'harga' => (float) $v->harga, 'stok' => (int) $v->stok])->values();
        }

        return $row;
    }
}
