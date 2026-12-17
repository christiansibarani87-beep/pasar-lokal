<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\CustomRequestController;
use App\Http\Controllers\VoucherController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\WishlistController;
use App\Http\Controllers\RegionController;
use App\Http\Controllers\BuyerDashboardController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderLabelController;
use App\Http\Controllers\OrderStatusController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ShippingController;
use App\Http\Controllers\WilayahController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SellerController;
use App\Http\Controllers\SellerDashboardController;
use App\Http\Controllers\SellerProductController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Marketplace dan detail produk dapat dilihat publik.
Route::get('/', [ProductController::class, 'index'])->name('products.index');
Route::get('/products/{id}', [ProductController::class, 'show'])
    ->whereNumber('id')
    ->name('products.show');

// Profil publik penjual + katalog produknya.
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');

// Jelajah per daerah.
Route::get('/daerah', [RegionController::class, 'index'])->name('regions.index');
Route::get('/daerah/{slug}', [RegionController::class, 'show'])->where('slug', '[a-z0-9\-]+')->name('regions.show');

Route::get('/penjual/{id}', [SellerController::class, 'show'])->whereNumber('id')->name('sellers.show');

Route::middleware('auth')->group(function () {
    Route::get('/wilayah/{level}/{parent?}', [WilayahController::class, 'index'])
        ->where('level', 'provinces|regencies|districts|villages')
        ->name('wilayah.data');

    // Satu pintu dashboard setelah login/register.
    Route::get('/dashboard', function () {
        return match (Auth::user()->role) {
            'admin' => redirect()->route('admin.dashboard'),
            'seller' => redirect()->route('seller.dashboard'),
            default => redirect()->route('buyer.dashboard'),
        };
    })->name('dashboard');

    // Komplain / retur oleh pembeli.
    Route::middleware('can:access-buyer')->group(function () {
        Route::get('/orders/{order}/komplain', [ComplaintController::class, 'create'])->whereNumber('order')->name('complaints.create');
        Route::post('/orders/{order}/komplain', [ComplaintController::class, 'store'])->whereNumber('order')->middleware('throttle:10,1')->name('complaints.store');

        Route::get('/produk/{product}/permintaan-khusus', [CustomRequestController::class, 'create'])->whereNumber('product')->name('custom.create');
        Route::post('/produk/{product}/permintaan-khusus', [CustomRequestController::class, 'store'])->whereNumber('product')->middleware('throttle:10,1')->name('custom.store');
        Route::patch('/permintaan-khusus/{customRequest}/setuju', [CustomRequestController::class, 'accept'])->whereNumber('customRequest')->name('custom.accept');
        Route::patch('/permintaan-khusus/{customRequest}/batal', [CustomRequestController::class, 'cancel'])->whereNumber('customRequest')->name('custom.cancel');
        Route::get('/voucher/cek', [VoucherController::class, 'check'])->middleware('throttle:30,1')->name('vouchers.check');
        Route::get('/chat/mulai/{product}', [ChatController::class, 'start'])->whereNumber('product')->name('chat.start');

        Route::get('/favorit', [WishlistController::class, 'index'])->name('wishlist.index');
        Route::post('/favorit/{product}', [WishlistController::class, 'toggle'])->whereNumber('product')->name('wishlist.toggle');
    });

    // Penjual: menawar permintaan khusus & kelola voucher toko.
    Route::middleware('can:access-seller')->group(function () {
        Route::patch('/permintaan-khusus/{customRequest}/tawar', [CustomRequestController::class, 'quote'])->whereNumber('customRequest')->name('custom.quote');
        Route::patch('/permintaan-khusus/{customRequest}/tolak', [CustomRequestController::class, 'reject'])->whereNumber('customRequest')->name('custom.reject');
        Route::get('/seller/voucher', [VoucherController::class, 'index'])->name('vouchers.index');
        Route::post('/seller/voucher', [VoucherController::class, 'store'])->name('vouchers.store');
        Route::patch('/seller/voucher/{voucher}', [VoucherController::class, 'toggle'])->whereNumber('voucher')->name('vouchers.toggle');
        Route::delete('/seller/voucher/{voucher}', [VoucherController::class, 'destroy'])->whereNumber('voucher')->name('vouchers.destroy');
    });

    // Daftar permintaan khusus (pembeli & penjual) dan chat (pembeli & penjual).
    Route::get('/permintaan-khusus', [CustomRequestController::class, 'index'])->name('custom.index');
    Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
    Route::get('/chat/{conversation}', [ChatController::class, 'show'])->whereNumber('conversation')->name('chat.show');
    Route::get('/chat/{conversation}/pesan', [ChatController::class, 'poll'])->whereNumber('conversation')->name('chat.poll');
    Route::post('/chat/{conversation}', [ChatController::class, 'send'])->whereNumber('conversation')->middleware('throttle:30,1')->name('chat.send');

    // Panel admin: verifikasi penjual, kurasi produk, penanganan komplain.
    Route::middleware('can:access-admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [AdminController::class, 'index'])->name('dashboard');
        Route::get('/penjual', [AdminController::class, 'sellers'])->name('sellers');
        Route::patch('/penjual/{user}/verifikasi', [AdminController::class, 'toggleVerify'])->whereNumber('user')->name('sellers.verify');
        Route::get('/produk', [AdminController::class, 'products'])->name('products');
        Route::patch('/produk/{product}/kurasi', [AdminController::class, 'toggleFeatured'])->whereNumber('product')->name('products.feature');
        Route::patch('/produk/{product}/tayang', [AdminController::class, 'toggleActive'])->whereNumber('product')->name('products.active');
        Route::get('/komplain', [AdminController::class, 'complaints'])->name('complaints');
        Route::patch('/komplain/{complaint}', [AdminController::class, 'resolveComplaint'])->whereNumber('complaint')->name('complaints.resolve');
    });

    Route::get('/seller/dashboard', [SellerDashboardController::class, 'index'])
        ->middleware('can:access-seller')
        ->name('seller.dashboard');

    Route::get('/buyer/dashboard', [BuyerDashboardController::class, 'index'])
        ->middleware('can:access-buyer')
        ->name('buyer.dashboard');

    // Penjual saja yang boleh mengelola produk.
    Route::middleware('can:access-seller')->group(function () {
        // Daftar produk milik penjual: pencarian + pagination (CRUD index terproteksi login).
        Route::get('/seller/products', [SellerProductController::class, 'index'])->name('seller.products.index');
        Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::get('/products/{id}/edit', [ProductController::class, 'edit'])->whereNumber('id')->name('products.edit');
        Route::put('/products/{id}', [ProductController::class, 'update'])->whereNumber('id')->name('products.update');
        Route::delete('/products/{id}', [ProductController::class, 'destroy'])->whereNumber('id')->name('products.destroy');
        Route::post('/products/{id}/archive', [ProductController::class, 'toggleArchive'])->whereNumber('id')->name('products.archive');
    });

    // Keranjang belanja pembeli (disimpan dalam session).
    Route::middleware('can:access-buyer')->group(function () {
        Route::get('/keranjang', [CartController::class, 'index'])->name('cart.index');
        Route::post('/keranjang/{product}', [CartController::class, 'add'])->whereNumber('product')->name('cart.add');
        Route::patch('/keranjang/{key}', [CartController::class, 'update'])->name('cart.update');
        Route::delete('/keranjang/{key}', [CartController::class, 'remove'])->name('cart.remove');
        Route::post('/keranjang/checkout', [CartController::class, 'checkout'])->middleware('throttle:checkout')->name('cart.checkout');
    });

    // Pembeli saja yang boleh checkout; riwayat pesanan tersedia untuk kedua role.
    Route::middleware('can:access-buyer')->group(function () {
        Route::get('/orders/create/{id}', [OrderController::class, 'create'])->whereNumber('id')->name('orders.create');
        Route::post('/orders/{id}', [OrderController::class, 'store'])->whereNumber('id')->middleware('throttle:checkout')->name('orders.store');
        Route::post('/orders/{order}/pay', [PaymentController::class, 'pay'])->whereNumber('order')->middleware('throttle:external-api')->name('orders.pay');
        Route::post('/shipping/rates', [ShippingController::class, 'rates'])->middleware('throttle:external-api')->name('shipping.rates');
        Route::patch('/orders/{order}/cancel', [OrderController::class, 'cancel'])->whereNumber('order')->name('orders.cancel');

        // Ulasan & rating (hanya setelah pesanan selesai).
        Route::post('/products/{id}/reviews', [ReviewController::class, 'store'])->whereNumber('id')->name('reviews.store');
        Route::delete('/reviews/{review}', [ReviewController::class, 'destroy'])->whereNumber('review')->name('reviews.destroy');
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/orders/{order}/tracking', [ShippingController::class, 'tracking'])->whereNumber('order')->name('orders.tracking');
    Route::get('/orders/{order}/label', [OrderLabelController::class, 'show'])->whereNumber('order')->name('orders.label');
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::patch('/orders/{order}/status', [OrderStatusController::class, 'update'])->whereNumber('order')->middleware('can:access-seller')->name('orders.status');
    Route::patch('/orders/{order}/resi', [OrderStatusController::class, 'resi'])->whereNumber('order')->middleware('can:access-seller')->name('orders.resi');
    Route::post('/orders/{order}/resi/generate', [OrderStatusController::class, 'generateResi'])->whereNumber('order')->middleware('can:access-seller')->name('orders.resi.generate');
});

require __DIR__.'/auth.php';
