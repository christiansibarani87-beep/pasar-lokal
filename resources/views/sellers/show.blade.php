@extends('layouts.public')
@section('title', $seller->nama_tampil.' — Toko')
@section('meta_description', \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($seller->nama_tampil.($seller->lokasi ? ' — '.$seller->lokasi : '').'. '.($seller->cerita_pengrajin ?: $seller->bio)))), 155))
@section('content')
@php
    // Semua variabel dihitung dalam satu blok (direktif inline sebelum blok memicu salah-parse Blade).
    $mapLat = $seller->latitude !== null ? \App\Services\GeoService::publicCoordinate((float) $seller->latitude) : null;
    $mapLng = $seller->longitude !== null ? \App\Services\GeoService::publicCoordinate((float) $seller->longitude) : null;
    $wa = null;
    if ($seller->whatsapp_phone) {
        $n = preg_replace('/[^0-9]/', '', $seller->whatsapp_phone);
        $wa = str_starts_with($n, '0') ? '62'.substr($n, 1) : (str_starts_with($n, '8') ? '62'.$n : $n);
    }
@endphp
<div class="panel p-0 overflow-hidden reveal">
    <div class="seller-cover"></div>
    <div class="seller-head">
        <div class="d-flex flex-wrap align-items-end gap-3">
            <div class="avatar avatar-lg">{{ strtoupper(substr($seller->nama_tampil, 0, 1)) }}</div>
            <div class="flex-grow-1 pt-4">
                <h1 class="mb-1" style="font:800 26px 'Plus Jakarta Sans'">{{ $seller->nama_tampil }}@if($seller->verified_at) <span class="badge text-bg-success align-middle" style="font-size:12px" title="Identitas dan legalitas usaha telah diperiksa tim PasarLokal"><i class="bi bi-patch-check-fill"></i> Terverifikasi</span>@endif</h1>
                <div class="small text-secondary d-flex flex-wrap gap-3">
                    @if($seller->lokasi)<span><i class="bi bi-geo-alt me-1"></i>{{ $seller->lokasi }}</span>@endif
                    <span><i class="bi bi-calendar-check me-1"></i>Bergabung {{ $seller->created_at?->locale('id')->translatedFormat('F Y') }}</span>
                </div>
            </div>
            <div class="d-flex gap-2 pt-3">
                @if($wa)<a class="btn btn-outline-success" target="_blank" rel="noopener" href="https://wa.me/{{ $wa }}?text={{ rawurlencode('Halo '.$seller->nama_tampil.', saya melihat toko Anda di Pasar Lokal.') }}"><i class="bi bi-whatsapp me-1"></i>Chat</a>@endif
                @auth @if(auth()->user()->role === 'buyer' && $products->isNotEmpty())<a class="btn btn-outline-danger" href="{{ route('chat.start', $products->first()->id) }}"><i class="bi bi-chat-dots me-1"></i>Chat penjual</a>@endif @endauth
                @auth @if(auth()->id() === $seller->id)<a href="{{ route('profile.edit') }}" class="btn btn-soft"><i class="bi bi-pencil me-1"></i>Edit profil toko</a>@endif @endauth
            </div>
        </div>
        @if($seller->latitude !== null && $seller->longitude !== null)
            <div class="mt-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                    <h5 class="fw-bold mb-0"><i class="bi bi-geo-alt-fill text-danger me-1"></i>Lokasi toko</h5>
                    <a class="btn btn-sm btn-outline-danger" target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&query={{ $mapLat }},{{ $mapLng }}"><i class="bi bi-map me-1"></i>Buka di Google Maps</a>
                </div>
                @if(config('services.google_maps.browser_key'))
                    <div id="sellerGoogleMap" class="rounded-4 overflow-hidden border" style="height:300px;background:var(--surface-2)"></div>
                @else
                    <iframe title="Peta lokasi toko" class="w-100 rounded-4 border" style="height:300px" loading="lazy" referrerpolicy="no-referrer-when-downgrade" src="https://www.google.com/maps?q={{ $mapLat }},{{ $mapLng }}&output=embed"></iframe>
                    <div class="small text-secondary mt-1">Peta sematan dasar ditampilkan. Tambahkan GOOGLE_MAPS_BROWSER_KEY untuk mengaktifkan peta interaktif Google Maps JavaScript API.</div>
                @endif
                <div class="small text-secondary mt-1">Titik peta ditampilkan secara perkiraan untuk menjaga privasi alamat penjual.</div>
            </div>
        @elseif($seller->lokasi)
            <div class="mt-4">
                <h5 class="fw-bold mb-2"><i class="bi bi-geo-alt-fill text-danger me-1"></i>Lokasi toko</h5>
                <iframe title="Pencarian lokasi toko di Google Maps" class="w-100 rounded-4 border" style="height:300px" loading="lazy" referrerpolicy="no-referrer-when-downgrade" src="https://www.google.com/maps?q={{ urlencode($seller->lokasi) }}&output=embed"></iframe>
                <a class="btn btn-sm btn-outline-danger mt-2" target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&query={{ urlencode($seller->lokasi) }}"><i class="bi bi-map me-1"></i>Buka di Google Maps</a>
            </div>
        @endif
        @if(filled($seller->legalitas_usaha))<p class="mt-3 mb-0 small"><i class="bi bi-file-earmark-check me-1 text-success"></i><strong>Legalitas usaha:</strong> {{ $seller->legalitas_usaha }}</p>@endif
        @if(filled($seller->cerita_pengrajin))<div class="mt-3 p-3 rounded-3" style="background:var(--red-soft);max-width:760px"><h6 class="fw-bold mb-1"><i class="bi bi-book me-1 text-red"></i>Cerita pengrajin</h6><p class="mb-0" style="line-height:1.8">{!! nl2br(e($seller->cerita_pengrajin)) !!}</p></div>@endif
        @if($seller->bio)<p class="mt-3 mb-0 text-secondary" style="max-width:760px">{!! nl2br(e($seller->bio)) !!}</p>
        @elseif(auth()->id() === $seller->id)<p class="mt-3 mb-0 small text-secondary">Tambahkan deskripsi toko, lokasi, dan nama toko di <a href="{{ route('profile.edit') }}" class="text-red">pengaturan profil</a> agar pembeli lebih percaya.</p>@endif
        <div class="d-flex flex-wrap mt-4 border rounded-4" style="border-color:var(--line)!important">
            <div class="seller-stat flex-fill"><strong data-count="{{ $stats['produk'] }}">{{ $stats['produk'] }}</strong><small>Produk</small></div>
            <div class="seller-stat flex-fill"><strong data-count="{{ $stats['terjual'] }}">{{ $stats['terjual'] }}</strong><small>Terjual</small></div>
            <div class="seller-stat flex-fill"><strong>{{ $stats['rating'] ? number_format($stats['rating'], 1) : '–' }} <i class="bi bi-star-fill" style="color:var(--star);font-size:15px"></i></strong><small>Rating toko</small></div>
            <div class="seller-stat flex-fill"><strong>{{ $stats['ulasan'] }}</strong><small>Ulasan</small></div>
        </div>
    </div>
</div>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-5 mb-3">
    <h2 class="section-title mb-0">Katalog produk</h2>
    <form method="GET" class="d-flex flex-wrap gap-2" role="search">
        <input type="search" name="q" class="form-control" style="width:210px" value="{{ request('q') }}" placeholder="Cari di toko ini...">
        @if($categories->count() > 1)<select name="category_id" class="form-select" style="width:auto" onchange="this.form.submit()"><option value="">Semua kategori</option>@foreach($categories as $c)<option value="{{ $c->id }}" @selected(request('category_id') == $c->id)>{{ $c->nama_kategori }}</option>@endforeach</select>@endif
        <select name="sort" class="form-select" style="width:auto" onchange="this.form.submit()">@foreach(['newest'=>'Terbaru','best_seller'=>'Terlaris','rating'=>'Rating tertinggi','price_asc'=>'Harga terendah','price_desc'=>'Harga tertinggi'] as $k=>$v)<option value="{{ $k }}" @selected(request('sort','newest')===$k)>{{ $v }}</option>@endforeach</select>
        <button class="btn btn-red"><i class="bi bi-search"></i></button>
    </form>
</div>
<div class="row g-3 g-xl-4">
@forelse($products as $product)
    <div class="col-6 col-md-4 col-xl-3 reveal">@include('products._card')</div>
@empty
    <div class="col-12"><div class="empty-state"><div class="display-4 mb-3 text-red"><i class="bi bi-box-seam"></i></div><h5 class="fw-bold">Belum ada produk</h5><p class="text-secondary mb-0">Toko ini belum memiliki produk yang cocok.</p></div></div>
@endforelse
</div>
<div class="mt-4 d-flex justify-content-center">{{ $products->links('pagination::bootstrap-5') }}</div>

@if($latestReviews->isNotEmpty())
<h2 class="section-title mt-5 mb-3">Ulasan terbaru pembeli</h2>
<div class="row g-3">@foreach($latestReviews as $r)
    <div class="col-md-6 reveal"><div class="panel h-100"><div class="d-flex gap-3"><div class="avatar">{{ strtoupper(substr($r->user->name ?? '?', 0, 1)) }}</div><div><strong>{{ $r->user->name ?? 'Pengguna' }}</strong> <x-stars :value="$r->rating" /><div class="small text-secondary">pada <a class="text-red text-decoration-none" href="{{ route('products.show', $r->product_id) }}#ulasan">{{ $r->product->nama_produk }}</a></div>@if($r->komentar)<p class="mb-0 mt-2">{{ \Illuminate\Support\Str::limit($r->komentar, 160) }}</p>@endif</div></div></div></div>
@endforeach</div>
@endif
@endsection

@push('scripts')
@if($seller->latitude !== null && $seller->longitude !== null && config('services.google_maps.browser_key'))
<script>
window.initPasarLokalSellerMap = function () {
    const el = document.getElementById('sellerGoogleMap');
    if (!el || !window.google?.maps) return;
    const position = {lat: {{ (float) $mapLat }}, lng: {{ (float) $mapLng }}};
    const map = new google.maps.Map(el, {center: position, zoom: 15, mapTypeControl: false, streetViewControl: false, fullscreenControl: true});
    new google.maps.Marker({position, map, title: @json($seller->nama_tampil)});
};
</script>
<script async defer src="https://maps.googleapis.com/maps/api/js?key={{ urlencode(config('services.google_maps.browser_key')) }}&callback=initPasarLokalSellerMap"></script>
@endif
@endpush
