@php
    $photos = max($product->images_count ?? 0, filled($product->gambar) ? 1 : 0);
    $hasVariants = ($product->variants_count ?? 0) > 0;
@endphp
<article class="product-card">
    <a class="product-image-wrap" href="{{ route('products.show',$product->id) }}" aria-label="{{ $product->nama_produk }}">
        <img class="product-image fade-img" loading="lazy" src="{{ $product->gambar_url }}" onerror="this.onerror=null;this.src='https://placehold.co/640x480/F4E8E5/B91C35?text=Gambar+Tidak+Tersedia';" alt="{{ $product->nama_produk }}">
        <span class="product-tag">{{ $product->category->nama_kategori ?? 'Produk lokal' }}</span>
        <span class="stock-tag {{ $product->stok < 1 ? 'empty' : '' }}">{{ $product->stok > 0 ? ($product->isPreorder() ? 'Pre-order' : 'Tersedia') : 'Stok habis' }}</span>
        @if($photos > 1)<span class="photo-count"><i class="bi bi-images me-1"></i>{{ $photos }}</span>@endif
    </a>
    <div class="p-3 d-flex flex-column flex-grow-1">
        <a class="product-name" href="{{ route('products.show',$product->id) }}">{{ $product->nama_produk }}</a>
        <div class="rating-line mt-1">
            @if(($product->reviews_count ?? 0) > 0)
                <x-stars :value="$product->rating_avg" /> <strong class="text-body">{{ number_format($product->rating_avg, 1) }}</strong> ({{ $product->reviews_count }})
            @else
                <span><i class="bi bi-star"></i> Belum ada ulasan</span>
            @endif
            @if(($product->terjual ?? 0) > 0)<span>· {{ number_format($product->terjual) }} terjual</span>@endif
        </div>
        <div class="product-price mt-2">@if($hasVariants)<small>Mulai </small>@endif Rp {{ number_format($product->harga,0,',','.') }}</div>
        @if(filled($product->deskripsi))<p class="product-meta mt-2 mb-0">{{ \Illuminate\Support\Str::limit(strip_tags($product->deskripsi), 70) }}</p>@endif
        <div class="product-meta mt-2"><i class="bi bi-geo-alt me-1"></i>@php($regionSlug = \App\Models\Product::regionSlug((string) $product->asal_daerah))@if($regionSlug !== '')<a href="{{ route('regions.show', $regionSlug) }}" class="text-reset text-decoration-none">{{ $product->asal_daerah }}</a>@else{{ $product->asal_daerah }}@endif</div>
        <div class="product-meta mt-1"><i class="bi bi-shop me-1"></i>@if($product->seller_id)<a href="{{ route('sellers.show', $product->seller_id) }}">{{ $product->seller?->nama_tampil ?? $product->nama_penjual }}</a>@if($product->seller?->verified_at) <i class="bi bi-patch-check-fill text-success" title="Penjual terverifikasi"></i>@endif@else{{ $product->nama_penjual }}@endif</div>
        <div class="card-bottom d-flex align-items-center justify-content-between mt-auto">
            <span class="small text-secondary d-flex align-items-center gap-2">Stok: {{ $product->stok }}
                @if(auth()->check() && auth()->user()->role === 'buyer')
                <form method="POST" action="{{ route('wishlist.toggle', $product->id) }}" class="d-inline">@csrf<button class="btn btn-sm p-0 border-0 text-red" aria-label="Favorit" title="Favorit"><i class="bi {{ in_array($product->id, auth()->user()->wishlistedProductIds()) ? 'bi-heart-fill' : 'bi-heart' }}"></i></button></form>
                @endif
            </span>
            <a href="{{ route('products.show',$product->id) }}" class="btn btn-sm btn-red">Lihat detail <i class="bi bi-arrow-up-right ms-1"></i></a>
        </div>
        @if(auth()->check() && auth()->user()->role === 'seller' && $product->seller_id === auth()->id())
        <div class="d-flex gap-2 mt-2">
            <a href="{{ route('products.edit',$product->id) }}" class="btn btn-sm btn-outline-secondary flex-fill">Edit</a>
            @if(($product->orders_count ?? $product->orders()->count()) > 0)
                <form action="{{ route('products.archive',$product->id) }}" method="POST" class="flex-fill" onsubmit="return confirm('Produk ini memiliki riwayat pesanan. Arsipkan agar tidak tampil di marketplace?')">@csrf<button class="btn btn-sm btn-outline-danger w-100">Arsipkan</button></form>
            @else
                <form action="{{ route('products.destroy',$product->id) }}" method="POST" class="flex-fill" onsubmit="return confirm('Hapus produk ini secara permanen?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger w-100">Hapus</button></form>
            @endif
        </div>
        @endif
    </div>
</article>
