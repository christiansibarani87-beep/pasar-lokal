@extends('layouts.public')
@section('title', 'Produk Lokal, Cerita Nusantara')
@section('no_nav_search', '1')

@php
    $labels = [
        'q' => fn ($v) => 'Cari: "'.$v.'"',
        'category_id' => fn ($v) => 'Kategori: '.($categories->firstWhere('id', (int) $v)->nama_kategori ?? $v),
        'daerah' => fn ($v) => 'Daerah: '.$v,
        'min_price' => fn ($v) => 'Min Rp '.number_format((float) $v, 0, ',', '.'),
        'max_price' => fn ($v) => 'Maks Rp '.number_format((float) $v, 0, ',', '.'),
        'min_rating' => fn ($v) => 'Rating ≥ '.$v.' ★',
        'in_stock' => fn ($v) => 'Hanya tersedia',
    ];
    $activeKeys = collect(array_keys($labels))->filter(fn ($k) => !empty($filters[$k]) || (in_array($k, ['min_price', 'max_price'], true) && isset($filters[$k])));
@endphp

@section('content')
{{-- ===== Pencarian & filter (di atas, filter bisa dibuka-tutup) ===== --}}
<form id="searchForm" method="GET" action="{{ route('products.index') }}" class="search-toolbar" role="search">
    <div class="d-flex gap-2 align-items-center">
        <div class="search-input {{ request('q') ? 'has-text' : '' }}">
            <i class="bi bi-search"></i>
            <input type="search" name="q" class="form-control" value="{{ request('q') }}" placeholder="Cari produk, penjual, atau daerah..." autocomplete="off" aria-label="Cari produk">
            <button type="button" class="clear-search" aria-label="Hapus pencarian"><i class="bi bi-x-circle-fill"></i></button>
        </div>
        <button class="filter-btn" type="button" data-bs-toggle="collapse" data-bs-target="#filterPanel" aria-expanded="false" aria-controls="filterPanel">
            <i class="bi bi-sliders me-1"></i><span class="d-none d-sm-inline">Filter</span><span id="filterBadge">@if($filterCount)<span class="filter-count">{{ $filterCount }}</span>@endif</span> <i class="bi bi-chevron-down caret ms-1"></i>
        </button>
        <button class="btn btn-red d-none d-md-inline-flex align-items-center px-4" style="height:48px;border-radius:14px">Cari</button>
    </div>
    <div class="collapse" id="filterPanel">
        <div class="filter-panel">
            <div class="row g-3">
                <div class="col-sm-6 col-lg-3"><label class="filter-label" for="f-kategori">Kategori</label>
                    <select id="f-kategori" name="category_id" class="form-select"><option value="">Semua kategori</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>{{ $category->nama_kategori }}</option>@endforeach</select></div>
                <div class="col-sm-6 col-lg-3"><label class="filter-label" for="f-daerah">Asal daerah</label>
                    <input id="f-daerah" name="daerah" list="daerahList" class="form-control" value="{{ request('daerah') }}" placeholder="Contoh: Medan, Bali" autocomplete="off">
                    <datalist id="daerahList">@foreach($daerahList as $d)<option value="{{ $d }}">@endforeach</datalist></div>
                <div class="col-sm-6 col-lg-3"><label class="filter-label">Rentang harga (Rp)</label>
                    <div class="d-flex gap-2"><input type="number" min="0" name="min_price" class="form-control" value="{{ request('min_price') }}" placeholder="Minimum" aria-label="Harga minimum"><input type="number" min="0" name="max_price" class="form-control" value="{{ request('max_price') }}" placeholder="Maksimum" aria-label="Harga maksimum"></div></div>
                <div class="col-sm-6 col-lg-3"><label class="filter-label" for="f-rating">Rating minimal</label>
                    <select id="f-rating" name="min_rating" class="form-select"><option value="">Semua rating</option>@foreach([4,3,2,1] as $r)<option value="{{ $r }}" @selected(request('min_rating') == $r)>{{ $r }} ★ ke atas</option>@endforeach</select></div>
                <div class="col-sm-6 col-lg-3"><label class="filter-label" for="f-urut">Urutkan</label>
                    <select id="f-urut" name="sort" class="form-select">@foreach(['newest'=>'Terbaru','best_seller'=>'Terlaris','rating'=>'Rating tertinggi','price_asc'=>'Harga terendah','price_desc'=>'Harga tertinggi','name'=>'Nama A–Z'] as $k => $v)<option value="{{ $k }}" @selected(($filters['sort'] ?? 'newest') === $k)>{{ $v }}</option>@endforeach</select></div>
                <div class="col-sm-6 col-lg-3 d-flex align-items-end"><div class="form-check form-switch fs-6 mb-2"><input class="form-check-input" type="checkbox" role="switch" name="in_stock" value="1" id="in_stock" @checked(request()->boolean('in_stock'))><label class="form-check-label small fw-bold" for="in_stock">Hanya produk tersedia</label></div></div>
                <div class="col-lg-6 d-flex align-items-end justify-content-lg-end gap-2"><button type="button" class="btn btn-outline-secondary" data-reset-filters><i class="bi bi-arrow-counterclockwise me-1"></i>Reset</button><button class="btn btn-red px-4"><i class="bi bi-funnel me-1"></i>Terapkan</button></div>
            </div>
        </div>
    </div>
    <div id="activeFilters" class="d-flex flex-wrap gap-2 {{ $activeKeys->isNotEmpty() ? 'mt-2' : '' }}">
        @foreach($activeKeys as $key)
            <a class="active-chip" href="{{ route('products.index', request()->except($key, 'page')) }}" title="Hapus filter">{{ $labels[$key](request($key)) }} <i class="bi bi-x-lg"></i></a>
        @endforeach
        @if($activeKeys->count() > 1)<a class="active-chip" href="{{ route('products.index') }}" style="background:transparent;border:1px solid var(--line)">Hapus semua</a>@endif
    </div>
</form>

<section class="hero reveal"><div class="hero-content"><span class="hero-kicker"><i class="bi bi-stars"></i> CERITA DAN KARYA DARI NUSANTARA</span><h1>Belanja Lokal,<br>Bangga Indonesia.</h1><p>Temukan produk pilihan dari UMKM dan pengrajin daerah. Setiap pembelian ikut menggerakkan ekonomi lokal.</p><a href="#jelajahi" class="btn">Jelajahi Produk <i class="bi bi-arrow-down ms-2"></i></a></div><div class="hero-art"><i class="bi bi-bag-heart-fill"></i></div></section>
<section class="stat-strip"><div class="row g-3">
    <div class="col-4"><div class="stat-box"><strong><span data-count="{{ $stats['produk'] }}">{{ $stats['produk'] }}</span>+</strong><small>Produk lokal</small></div></div>
    <div class="col-4"><div class="stat-box"><strong><span data-count="{{ $stats['penjual'] }}">{{ $stats['penjual'] }}</span>+</strong><small>Penjual</small></div></div>
    <div class="col-4"><div class="stat-box"><strong><span data-count="{{ $stats['daerah'] }}">{{ $stats['daerah'] }}</span>+</strong><small>Daerah</small></div></div>
</div></section>

<section class="mt-5" id="jelajahi">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3"><div><span class="kicker">Temukan favoritmu</span><h2 class="section-title mb-0 mt-1">Jelajahi Kategori</h2></div></div>
    <div id="categoryChips"><div class="d-flex gap-2 overflow-auto pb-2">
        <a class="category-chip {{ !request('category_id') ? 'active' : '' }}" href="{{ route('products.index', request()->except('category_id','page')) }}"><i class="bi bi-grid"></i>Semua</a>
        @foreach($categories as $category)<a class="category-chip {{ request('category_id') == $category->id ? 'active' : '' }}" href="{{ route('products.index', array_merge(request()->except('category_id','page'), ['category_id'=>$category->id])) }}"><i class="bi bi-tag"></i>{{ $category->nama_kategori }} <span class="opacity-75">{{ $category->products_count }}</span></a>@endforeach
    </div></div>
</section>

@if($featured->isNotEmpty())
<section class="mt-5">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3"><div><span class="kicker">Dikurasi tim PasarLokal</span><h2 class="section-title mb-0 mt-1">Pilihan Kurasi</h2></div></div>
    <div class="row g-3 g-xl-4">@foreach($featured as $product)<div class="col-6 col-md-3">@include('products._card')</div>@endforeach</div>
</section>
@endif
@if($topRegions->isNotEmpty())
<section class="mt-5">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3"><div><span class="kicker">Dukung daerah</span><h2 class="section-title mb-0 mt-1">Jelajah per Daerah</h2></div><a href="{{ route('regions.index') }}" class="small text-red text-decoration-none">Semua daerah →</a></div>
    <div class="d-flex gap-2 overflow-auto pb-2">@foreach($topRegions as $r)<a class="category-chip" href="{{ route('regions.show', $r['slug']) }}"><i class="bi bi-geo-alt"></i>{{ $r['nama'] }} <span class="opacity-75">{{ $r['produk'] }}</span></a>@endforeach</div>
</section>
@endif

<section class="mt-4">
    <h2 class="section-title mb-3">Produk pilihan</h2>
    <div id="productResults">
        <div class="small text-secondary mb-3">Menampilkan <strong class="text-body">{{ $products->firstItem() ?? 0 }}–{{ $products->lastItem() ?? 0 }}</strong> dari <strong class="text-body">{{ $products->total() }}</strong> produk</div>
        <div class="row g-3 g-xl-4">
        @forelse($products as $product)
            <div class="col-6 col-md-4 col-xl-3 reveal">@include('products._card')</div>
        @empty
            <div class="col-12"><div class="empty-state"><div class="display-4 mb-3 text-red"><i class="bi bi-search-heart"></i></div><h5 class="fw-bold">Produk belum ditemukan</h5><p class="text-secondary mb-3">Coba ubah kata kunci atau kurangi filter pencarianmu.</p><a href="{{ route('products.index') }}" class="btn btn-red">Tampilkan semua produk</a></div></div>
        @endforelse
        </div>
        <div class="mt-4 d-flex justify-content-center">{{ $products->links('pagination::bootstrap-5') }}</div>
    </div>
</section>
@endsection
