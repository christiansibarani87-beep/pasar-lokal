<!DOCTYPE html>
<html lang="id" data-bs-theme="light"><head>
@include('partials.head')
<title>@yield('title', 'PasarLokal') · PasarLokal</title>
@php($metaDesc = trim($__env->yieldContent('meta_description')) ?: 'PasarLokal — temukan karya UMKM dan pengrajin daerah di seluruh Indonesia. Belanja lokal, dukung daerah.')
<meta name="description" content="{{ $metaDesc }}">
<link rel="canonical" href="{{ url()->current() }}">
<meta property="og:site_name" content="PasarLokal"><meta property="og:locale" content="id_ID">
<meta property="og:type" content="@yield('og_type', 'website')"><meta property="og:title" content="@yield('title', 'PasarLokal') · PasarLokal">
<meta property="og:description" content="{{ $metaDesc }}"><meta property="og:url" content="{{ url()->current() }}">
@hasSection('og_image')<meta property="og:image" content="@yield('og_image')"><meta name="twitter:card" content="summary_large_image">@else<meta name="twitter:card" content="summary">@endif
@stack('meta')
@stack('styles')
</head><body>
<nav class="navbar navbar-expand-lg sticky-top pl-navbar"><div class="container">
    <x-pasar-logo />
    @unless(View::hasSection('no_nav_search'))
    <form action="{{ route('products.index') }}" method="GET" class="nav-search d-none d-lg-flex mx-lg-4" role="search">
        <input type="search" name="q" class="form-control" placeholder="Cari produk lokal..." aria-label="Cari produk">
        <button class="btn btn-red" aria-label="Cari"><i class="bi bi-search"></i></button>
    </form>
    @endunless
    <div class="d-flex align-items-center gap-2 ms-auto order-lg-last">
        @include('partials.theme-toggle')
        @auth
            @if(auth()->user()->role === 'buyer')
                @php($cartCount = collect(session('cart', []))->sum('quantity'))
                <a href="{{ route('cart.index') }}" class="btn btn-outline-danger position-relative rounded-circle d-inline-flex align-items-center justify-content-center" style="width:42px;height:42px" aria-label="Keranjang belanja" title="Keranjang belanja">
                    <i class="bi bi-cart3 fs-5"></i>
                    @if($cartCount > 0)<span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">{{ $cartCount > 99 ? '99+' : $cartCount }}</span>@endif
                </a>
            @endif
        @endauth
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-label="Menu"><span class="navbar-toggler-icon"></span></button>
    </div>
    <div class="collapse navbar-collapse flex-grow-0" id="mainNav"><div class="d-flex flex-column flex-lg-row gap-2 align-items-lg-center mt-3 mt-lg-0 ms-lg-3">
      @auth
        <a href="{{ route('dashboard') }}" class="btn btn-light nav-action"><i class="bi bi-grid me-1"></i>Dashboard</a>
        <a href="{{ route('orders.index') }}" class="btn btn-light nav-action"><i class="bi bi-receipt me-1"></i>Pesanan</a>
        @if(auth()->user()->role === 'seller')<a href="{{ route('products.create') }}" class="btn btn-red nav-action"><i class="bi bi-plus-lg me-1"></i>Jual Produk</a>@endif
        <form action="{{ route('logout') }}" method="POST">@csrf<button class="btn btn-outline-secondary nav-action w-100"><i class="bi bi-box-arrow-right me-1"></i>Keluar</button></form>
      @else
        <a href="{{ route('login') }}" class="btn btn-light nav-action">Masuk</a><a href="{{ route('register') }}" class="btn btn-red nav-action">Mulai Berjualan</a>
      @endauth
    </div></div>
</div></nav>
@include('partials.flash')
<main class="container py-4 py-lg-5">@yield('content')</main>
<footer class="footer"><div class="container d-flex flex-wrap justify-content-between align-items-center gap-3"><div class="d-flex align-items-center gap-2"><x-pasar-logo /><span class="small text-white-50 ms-2">Belanja Lokal, Bangga Indonesia.</span></div><small class="text-white-50">© {{ date('Y') }} PasarLokal. Dukung UMKM Nusantara.</small></div></footer>
<button class="to-top" aria-label="Kembali ke atas"><i class="bi bi-arrow-up"></i></button>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/pasarlokal.js') }}?v=2"></script>
@stack('scripts')
</body></html>
