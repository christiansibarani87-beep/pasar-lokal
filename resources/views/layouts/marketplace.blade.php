<!DOCTYPE html>
<html lang="id" data-bs-theme="light"><head>
@include('partials.head')
<title>@yield('title', 'Dashboard') · PasarLokal</title>
@stack('styles')
</head>
<body>
<aside class="sidebar">
    <x-pasar-logo />
    <div class="side-label">Menu utama</div>
    @hasSection('sidebar')
        @yield('sidebar')
    @else
        @if(Auth::user()->role === 'seller')
            <a class="side-link" href="{{ route('seller.dashboard') }}"><i class="bi bi-grid"></i><span>Dashboard</span></a>
            <a class="side-link {{ request()->routeIs('seller.products.*') ? 'active' : '' }}" href="{{ route('seller.products.index') }}"><i class="bi bi-boxes"></i><span>Kelola Produk</span></a>
            <a class="side-link" href="{{ route('sellers.show', Auth::id()) }}"><i class="bi bi-box-seam"></i><span>Toko Saya</span></a>
            <a class="side-link {{ request()->routeIs('orders.*') ? 'active' : '' }}" href="{{ route('orders.index') }}"><i class="bi bi-receipt"></i><span>Pesanan Masuk</span></a>
            <a class="side-link {{ request()->routeIs('custom.*') ? 'active' : '' }}" href="{{ route('custom.index') }}"><i class="bi bi-brush"></i><span>Permintaan Khusus</span></a>
            <a class="side-link {{ request()->routeIs('vouchers.*') ? 'active' : '' }}" href="{{ route('vouchers.index') }}"><i class="bi bi-ticket-perforated"></i><span>Voucher Toko</span></a>
        @else
            <a class="side-link" href="{{ route('buyer.dashboard') }}"><i class="bi bi-grid"></i><span>Dashboard</span></a>
            <a class="side-link {{ request()->routeIs('orders.*') ? 'active' : '' }}" href="{{ route('orders.index') }}"><i class="bi bi-receipt"></i><span>Pesanan Saya</span></a>
            <a class="side-link {{ request()->routeIs('cart.*') ? 'active' : '' }}" href="{{ route('cart.index') }}"><i class="bi bi-cart3"></i><span>Keranjang</span></a>
            <a class="side-link {{ request()->routeIs('wishlist.*') ? 'active' : '' }}" href="{{ route('wishlist.index') }}"><i class="bi bi-heart"></i><span>Favorit</span></a>
            <a class="side-link {{ request()->routeIs('custom.*') ? 'active' : '' }}" href="{{ route('custom.index') }}"><i class="bi bi-brush"></i><span>Permintaan Khusus</span></a>
        @endif
    @endif
    <div class="side-label mt-3">Jelajahi</div>
    @if(in_array(Auth::user()->role, ['buyer', 'seller'], true))
    @php($unreadChat = Auth::user()->unreadMessagesCount())
    <a class="side-link {{ request()->routeIs('chat.*') ? 'active' : '' }}" href="{{ route('chat.index') }}"><i class="bi bi-chat-dots"></i><span>Chat @if($unreadChat > 0)<span class="badge rounded-pill bg-danger ms-1">{{ $unreadChat }}</span>@endif</span></a>
    @endif
    <a class="side-link" href="{{ route('products.index') }}"><i class="bi bi-shop-window"></i><span>Marketplace</span></a>
    <a class="side-link" href="{{ route('regions.index') }}"><i class="bi bi-geo-alt"></i><span>Jelajah Daerah</span></a>
    <a class="side-link {{ request()->routeIs('profile.*') ? 'active' : '' }}" href="{{ route('profile.edit') }}"><i class="bi bi-person-gear"></i><span>Profil & Akun</span></a>
    <div class="side-bottom">
        <form action="{{ route('logout') }}" method="POST">@csrf<button class="side-link w-100 text-start"><i class="bi bi-box-arrow-left"></i><span>Keluar akun</span></button></form>
    </div>
</aside>
<main class="main-content">
    <header class="topbar d-flex justify-content-between align-items-center gap-3">
        <div><h5 class="mb-1">@yield('heading','Dashboard')</h5><small class="text-secondary">Kelola aktivitas PasarLokal dengan mudah.</small></div>
        <div class="d-flex align-items-center gap-3">
            @include('partials.theme-toggle')
            <div class="d-flex align-items-center gap-2"><div class="text-end d-none d-sm-block"><strong>{{ Auth::user()->name }}</strong><div class="small text-secondary">{{ ['seller' => 'Penjual', 'admin' => 'Admin'][Auth::user()->role] ?? 'Pembeli' }}</div></div><div class="user-avatar">{{ strtoupper(substr(Auth::user()->name,0,1)) }}</div></div>
        </div>
    </header>
    @include('partials.flash')
    @yield('content')
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/pasarlokal.js') }}?v=2"></script>
@stack('scripts')
</body></html>
