<?php

namespace App\Providers;

use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Policies\OrderPolicy;
use App\Policies\ProductPolicy;
use App\Policies\ReviewPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::define('access-seller', fn ($user) => $user->role === 'seller');
        Gate::define('access-buyer', fn ($user) => $user->role === 'buyer');
        Gate::define('access-admin', fn ($user) => $user->role === 'admin');

        Gate::policy(Product::class, ProductPolicy::class);
        Gate::policy(Order::class, OrderPolicy::class);
        Gate::policy(Review::class, ReviewPolicy::class);

        $this->configureRateLimiting();
    }

    private function configureRateLimiting(): void
    {
        // API umum: per pengguna (token) atau per IP bila anonim.
        RateLimiter::for('api', fn (Request $r) => Limit::perMinute(60)->by($r->user()?->id ?: $r->ip()));

        // Penerbitan token: ketat, per kombinasi email + IP (anti brute-force).
        RateLimiter::for('api-auth', fn (Request $r) => [
            Limit::perMinute(5)->by(strtolower((string) $r->input('email')).'|'.$r->ip()),
            Limit::perMinute(20)->by($r->ip()),
        ]);

        // Webhook penyedia: per IP, cukup longgar untuk retry resmi tetapi menahan banjir permintaan.
        RateLimiter::for('webhook', fn (Request $r) => Limit::perMinute(120)->by($r->ip()));

        // Endpoint mahal yang memanggil API berbayar/berkuota (ongkir, geocode, pembayaran).
        RateLimiter::for('external-api', fn (Request $r) => Limit::perMinute(20)->by($r->user()?->id ?: $r->ip()));

        // Checkout: mencegah spam pesanan.
        RateLimiter::for('checkout', fn (Request $r) => Limit::perMinute(10)->by($r->user()?->id ?: $r->ip()));
    }
}
