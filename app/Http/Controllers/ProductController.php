<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductFilterRequest;
use App\Http\Requests\ProductRequest;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Services\ProductService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ProductController extends Controller
{
    public function __construct(private ProductService $products)
    {
    }

    public function index(ProductFilterRequest $request)
    {
        $filters = $request->filters();

        $products = Product::with(['category', 'seller'])
            ->withStats()
            ->where('is_active', true)
            ->filter($filters)
            ->paginate(12)
            ->withQueryString();

        $categories = Category::withCount(['products' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('nama_kategori')->get();

        $daerahList = Product::where('is_active', true)->distinct()->orderBy('asal_daerah')->pluck('asal_daerah');

        // Jumlah filter di panel (kata kunci tidak dihitung).
        $filterCount = collect(['category_id', 'daerah', 'min_price', 'max_price', 'min_rating', 'in_stock'])
            ->filter(fn ($key) => isset($filters[$key]))->count()
            + (isset($filters['sort']) && $filters['sort'] !== 'newest' ? 1 : 0);

        $stats = [
            'produk' => Product::where('is_active', true)->count(),
            'penjual' => Product::where('is_active', true)->whereNotNull('seller_id')->distinct()->count('seller_id'),
            'daerah' => Product::where('is_active', true)->distinct()->count('asal_daerah'),
        ];

        // Bagian kurasi & daerah hanya di beranda polos (tanpa pencarian/filter, halaman 1).
        $isPlainHome = $filters === [] || (count($filters) === 1 && ($filters['sort'] ?? 'newest') === 'newest');
        $isPlainHome = $isPlainHome && (int) $request->query('page', 1) === 1;
        $featured = $isPlainHome
            ? Product::with(['category', 'seller'])->withStats()->where('is_active', true)->featured()->latest()->limit(4)->get()
            : collect();
        $topRegions = $isPlainHome ? \App\Http\Controllers\RegionController::regions()->sortByDesc('produk')->take(8) : collect();

        return view('products.index', compact('products', 'categories', 'stats', 'daerahList', 'filterCount', 'filters', 'featured', 'topRegions'));
    }

    public function create()
    {
        $categories = Category::orderBy('nama_kategori')->get();

        return view('products.create', compact('categories'));
    }

    public function store(ProductRequest $request)
    {
        $product = $this->products->create(
            $request->user(),
            $request->validated(),
            $request->file('gambar_files', []),
            $request->filled('gambar') ? [$request->input('gambar')] : [],
        );

        return redirect()->route('seller.dashboard')->with('success', 'Produk "'.$product->nama_produk.'" berhasil ditambahkan.');
    }

    public function show(int $id)
    {
        $product = Product::with(['category', 'seller', 'images', 'variants'])
            ->withStats()
            ->where('is_active', true)
            ->findOrFail($id);

        $reviews = $product->reviews()->with('user')->get();

        $distribution = collect([5, 4, 3, 2, 1])->mapWithKeys(
            fn ($star) => [$star => $reviews->where('rating', $star)->count()]
        );

        $user = auth()->user();
        $myReview = $user ? $reviews->firstWhere('user_id', $user->id) : null;
        $canReview = $user
            && $user->role === 'buyer'
            && $product->seller_id !== $user->id
            && Order::where('buyer_id', $user->id)
                ->where('product_id', $product->id)
                ->where('status', 'Selesai')
                ->exists();

        $sellerStats = null;
        if ($product->seller) {
            $sellerStats = [
                'produk' => Product::where('seller_id', $product->seller_id)->where('is_active', true)->count(),
                'rating' => Review::whereIn('product_id', Product::where('seller_id', $product->seller_id)->select('id'))->avg('rating'),
            ];
        }

        $related = Product::with('category')
            ->withStats()
            ->where('is_active', true)
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->where('stok', '>', 0)
            ->latest()->take(4)->get();

        return view('products.show', compact(
            'product', 'related', 'reviews', 'distribution', 'myReview', 'canReview', 'sellerStats'
        ));
    }

    public function edit(int $id)
    {
        $product = $this->findOwnedProduct($id);
        $product->ensureGalleryRow();
        $product->load(['images', 'variants']);
        $categories = Category::orderBy('nama_kategori')->get();

        return view('products.edit', compact('product', 'categories'));
    }

    public function update(ProductRequest $request, int $id)
    {
        $product = $this->findOwnedProduct($id);
        $product->ensureGalleryRow();

        $data = $request->validated();
        $variants = $this->products->variantRows($data);

        $existing = $product->images()->get();
        $removeIds = $existing->pluck('id')->intersect(array_map('intval', (array) $request->input('hapus_gambar', [])))->values();
        $files = $request->file('gambar_files', []);
        $url = $request->filled('gambar') ? [$request->input('gambar')] : [];

        $trash = [];
        DB::transaction(function () use ($request, $product, $data, $variants, $existing, $removeIds, $files, $url, &$trash) {
            $attributes = collect($data)->only(ProductService::FIELDS)->all();
            $attributes['nama_penjual'] = $request->user()->nama_tampil;
            if ($variants) {
                unset($attributes['harga'], $attributes['stok']); // dihitung dari varian
            }
            $product->update($attributes);

            foreach ($existing->whereIn('id', $removeIds) as $image) {
                if (!$image->isRemote()) {
                    $trash[] = $image->path;
                }
                $image->delete();
            }

            // Foto sampul pilihan penjual dipindah ke urutan pertama.
            $remaining = $product->images()->get();
            if ($coverId = (int) $request->input('sampul_id')) {
                $remaining = $remaining->sortBy(fn ($image) => $image->id === $coverId ? 0 : 1)->values();
            }
            foreach ($remaining as $index => $image) {
                $image->update(['urutan' => $index]);
            }

            $this->products->appendImages($product, $files, $url);
            $this->products->saveVariants($product, $variants);
        });

        foreach ($trash as $path) {
            $this->products->deleteStoredImage($path);
        }

        return redirect()->route('seller.dashboard')->with('success', 'Produk berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $product = $this->findOwnedProduct($id, 'delete');

        if ($this->products->remove($product)) {
            return redirect()->route('seller.dashboard')
                ->with('success', 'Produk memiliki riwayat pesanan, sehingga diarsipkan dan disembunyikan dari marketplace. Riwayat pesanan tetap aman.');
        }

        return redirect()->route('seller.dashboard')->with('success', 'Produk berhasil dihapus.');
    }

    public function toggleArchive(int $id)
    {
        $product = $this->findOwnedProduct($id);
        $product->update(['is_active' => !$product->is_active]);

        $message = $product->is_active
            ? 'Produk berhasil diaktifkan kembali dan tampil di marketplace.'
            : 'Produk berhasil diarsipkan dan disembunyikan dari marketplace.';

        return redirect()->route('seller.dashboard')->with('success', $message);
    }

    /* ---------------------------------------------------------------- */

    /** Produk milik penjual yang sedang login (403 bila milik orang lain, 404 bila tidak ada). */
    private function findOwnedProduct(int $id, string $ability = 'update'): Product
    {
        $product = Product::findOrFail($id);
        Gate::authorize($ability, $product);

        return $product;
    }
}
