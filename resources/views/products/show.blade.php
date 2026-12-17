@extends('layouts.public')
@section('title', $product->nama_produk)
@section('meta_description', \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($product->nama_produk.' dari '.$product->asal_daerah.'. '.$product->deskripsi))), 155))
@section('og_type', 'product')
@section('og_image', $product->gambar_url)
@push('meta')
<script type="application/ld+json">{!! json_encode(array_filter([
    '@context' => 'https://schema.org',
    '@type' => 'Product',
    'name' => $product->nama_produk,
    'description' => \Illuminate\Support\Str::limit(strip_tags((string) $product->deskripsi), 300),
    'image' => $product->gambar_urls,
    'category' => $product->category->nama_kategori ?? null,
    'material' => $product->bahan ?: null,
    'countryOfOrigin' => ['@type' => 'Country', 'name' => 'ID'],
    'brand' => ['@type' => 'Brand', 'name' => $product->seller?->nama_tampil ?? $product->nama_penjual],
    'aggregateRating' => $product->reviews_count ? ['@type' => 'AggregateRating', 'ratingValue' => round((float) $product->rating_avg, 1), 'reviewCount' => (int) $product->reviews_count] : null,
    'offers' => [
        '@type' => 'Offer', 'url' => route('products.show', $product->id), 'priceCurrency' => 'IDR',
        'price' => (string) (int) $product->harga,
        'availability' => $product->stok > 0 ? ($product->isPreorder() ? 'https://schema.org/PreOrder' : 'https://schema.org/InStock') : 'https://schema.org/OutOfStock',
        'itemCondition' => 'https://schema.org/NewCondition',
    ],
]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endpush

@php
    $images = $product->gambar_urls;
    $variantData = $product->variants->map(fn ($v) => ['id' => $v->id, 'jenis' => $v->jenis, 'ukuran' => $v->ukuran, 'harga' => (float) $v->harga, 'stok' => (int) $v->stok, 'label' => $v->label])->values();
    $isBuyer = auth()->check() && auth()->user()->role === 'buyer' && $product->seller_id !== auth()->id();
    $wa = null;
    if ($product->seller?->whatsapp_phone) {
        $n = preg_replace('/[^0-9]/', '', $product->seller->whatsapp_phone);
        $wa = str_starts_with($n, '0') ? '62'.substr($n, 1) : (str_starts_with($n, '8') ? '62'.$n : $n);
    }
    $sellerName = $product->seller?->nama_tampil ?? $product->nama_penjual;
@endphp

@section('content')
<nav aria-label="breadcrumb" class="mb-3 small"><ol class="breadcrumb mb-0">
    <li class="breadcrumb-item"><a href="{{ route('products.index') }}" class="text-decoration-none text-red">Marketplace</a></li>
    @if($product->category)<li class="breadcrumb-item"><a href="{{ route('products.index', ['category_id' => $product->category_id]) }}" class="text-decoration-none text-red">{{ $product->category->nama_kategori }}</a></li>@endif
    <li class="breadcrumb-item active" aria-current="page">{{ \Illuminate\Support\Str::limit($product->nama_produk, 40) }}</li>
</ol></nav>

<div class="panel p-3 p-md-4 reveal"><div class="row g-4 g-lg-5">
    {{-- ===== Galeri foto dengan slide ===== --}}
    <div class="col-lg-6">
        <div class="gallery-main" id="galleryMain">
            <div id="gallery" class="carousel slide" data-bs-ride="false" data-bs-touch="true">
                @if(count($images) > 1)
                <div class="carousel-indicators mb-2">@foreach($images as $i => $u)<button type="button" data-bs-target="#gallery" data-bs-slide-to="{{ $i }}" class="{{ $i === 0 ? 'active' : '' }}" aria-label="Foto {{ $i + 1 }}"></button>@endforeach</div>
                @endif
                <div class="carousel-inner">
                    @foreach($images as $i => $u)
                    <div class="carousel-item {{ $i === 0 ? 'active' : '' }}"><img src="{{ $u }}" alt="{{ $product->nama_produk }} - foto {{ $i + 1 }}" onerror="this.onerror=null;this.src='https://placehold.co/900x700/F4E8E5/B91C35?text=Gambar+Tidak+Tersedia';"></div>
                    @endforeach
                </div>
                @if(count($images) > 1)
                <button class="carousel-control-prev" type="button" data-bs-target="#gallery" data-bs-slide="prev" aria-label="Foto sebelumnya"><span class="ctrl"><i class="bi bi-chevron-left"></i></span></button>
                <button class="carousel-control-next" type="button" data-bs-target="#gallery" data-bs-slide="next" aria-label="Foto berikutnya"><span class="ctrl"><i class="bi bi-chevron-right"></i></span></button>
                @endif
            </div>
            <span class="gallery-zoom-hint d-none d-md-inline"><i class="bi bi-arrows-fullscreen me-1"></i>Klik untuk memperbesar</span>
            @if(count($images) > 1)<span class="gallery-counter" id="galleryCounter">1 / {{ count($images) }}</span>@endif
        </div>
        @if(count($images) > 1)
        <div class="thumbs" id="thumbs">@foreach($images as $i => $u)<button type="button" class="thumb {{ $i === 0 ? 'active' : '' }}" data-index="{{ $i }}" aria-label="Lihat foto {{ $i + 1 }}"><img src="{{ $u }}" alt="" loading="lazy"></button>@endforeach</div>
        @endif
    </div>

    {{-- ===== Info produk ===== --}}
    <div class="col-lg-6">
        <span class="badge rounded-pill px-3 py-2" style="background:var(--red-soft);color:var(--red)">{{ $product->category->nama_kategori ?? 'Produk lokal' }}</span>
        @if($isBuyer)<form method="POST" action="{{ route('wishlist.toggle', $product->id) }}" class="d-inline float-end">@csrf<button class="btn btn-outline-danger btn-sm rounded-pill"><i class="bi {{ in_array($product->id, auth()->user()->wishlistedProductIds()) ? 'bi-heart-fill' : 'bi-heart' }} me-1"></i>Favorit</button></form>@endif
        @if($product->isPreorder())<span class="badge rounded-pill px-3 py-2 ms-1 text-bg-warning"><i class="bi bi-hourglass-split me-1"></i>Pre-order · siap dalam {{ $product->preorder_days }} hari</span>@endif
        <h1 class="mt-3 mb-2" style="font:800 clamp(26px,4vw,36px) 'Plus Jakarta Sans'">{{ $product->nama_produk }}</h1>
        <div class="d-flex flex-wrap align-items-center gap-3 mb-3 small">
            @if($product->reviews_count)
                <a href="#ulasan" class="text-decoration-none text-body" data-open-tab="tab-ulasan"><x-stars :value="$product->rating_avg" /> <strong>{{ number_format($product->rating_avg, 1) }}</strong> <span class="text-secondary">({{ $product->reviews_count }} ulasan)</span></a>
            @else
                <span class="text-secondary"><i class="bi bi-star"></i> Belum ada ulasan</span>
            @endif
            <span class="text-secondary"><i class="bi bi-bag-check me-1"></i>{{ number_format($product->terjual ?? 0) }} terjual</span>
        </div>

        <div class="price-big mb-1" id="priceView">Rp {{ number_format($product->harga,0,',','.') }}</div>
        <div class="small text-secondary mb-3" id="stockView">{{ $product->stok > 0 ? 'Stok tersedia: '.$product->stok : 'Stok habis' }}</div>

        @if($product->hasVariants())
        <div class="mb-3" id="variantPicker">
            @if($product->variants->whereNotNull('jenis')->isNotEmpty())
            <div class="mb-3"><div class="filter-label">Jenis <span class="text-secondary fw-normal" id="jenisSel"></span></div><div class="d-flex flex-wrap gap-2" id="jenisChips"></div></div>
            @endif
            @if($product->variants->whereNotNull('ukuran')->isNotEmpty())
            <div class="mb-1"><div class="filter-label">Ukuran <span class="text-secondary fw-normal" id="ukuranSel"></span></div><div class="d-flex flex-wrap gap-2" id="ukuranChips"></div></div>
            @endif
        </div>
        @endif

        <div class="d-flex flex-wrap gap-2 mb-4">
            @if($product->stok < 1)
                <button class="btn btn-secondary" disabled>Stok habis</button>
            @elseif($isBuyer)
                <a href="{{ route('orders.create',$product->id) }}" id="buyBtn" class="btn btn-red px-4 py-2" data-base="{{ route('orders.create',$product->id) }}" data-needs-variant="{{ $product->hasVariants() ? 1 : 0 }}"><i class="bi bi-bag-check me-2"></i>Beli sekarang</a>
                <form method="POST" action="{{ route('cart.add', $product->id) }}" id="addCartForm" class="d-flex align-items-center gap-2">
                    @csrf
                    <input type="hidden" name="variant_id" id="cartVariantId">
                    <input type="hidden" name="quantity" value="1">
                    <button type="submit" class="btn btn-outline-danger px-3 py-2" id="addCartBtn" {{ $product->hasVariants() ? 'disabled' : '' }}>
                        <i class="bi bi-cart-plus me-1"></i>Tambah ke keranjang
                    </button>
                </form>
                <a href="{{ route('chat.start', $product->id) }}" class="btn btn-outline-secondary px-3 py-2"><i class="bi bi-chat-dots me-1"></i>Chat penjual</a>
                <a href="{{ route('custom.create', $product->id) }}" class="btn btn-outline-secondary px-3 py-2"><i class="bi bi-brush me-1"></i>Pesan khusus</a>
            @elseif(!auth()->check())
                <a href="{{ route('login') }}" class="btn btn-red px-4 py-2">Masuk untuk membeli</a>
            @elseif(auth()->user()->role === 'seller' && $product->seller_id === auth()->id())
                <a href="{{ route('products.edit',$product->id) }}" class="btn btn-red px-4 py-2">Edit produk saya</a>
            @else
                <div class="alert alert-info rounded-3 mb-0">Akun penjual tidak dapat membeli produk. Masuk sebagai pembeli untuk berbelanja.</div>
            @endif
            @if($wa)<a href="https://wa.me/{{ $wa }}?text={{ rawurlencode('Halo, saya tertarik dengan produk '.$product->nama_produk.' di Pasar Lokal. Apakah masih tersedia? '.route('products.show', $product->id)) }}" target="_blank" rel="noopener" class="btn btn-outline-success px-3 py-2"><i class="bi bi-whatsapp me-2"></i>Chat Penjual</a>@endif
        </div>

        @if($product->seller)
        <a href="{{ route('sellers.show', $product->seller_id) }}" class="seller-mini">
            <div class="avatar">{{ strtoupper(substr($sellerName, 0, 1)) }}</div>
            <div class="flex-grow-1"><strong class="d-block">{{ $sellerName }}@if($product->seller->verified_at) <span class="badge text-bg-success ms-1" style="font-size:11px"><i class="bi bi-patch-check-fill"></i> Terverifikasi</span>@endif</strong>
                <small class="text-secondary"><i class="bi bi-geo-alt"></i> {{ $product->seller->lokasi ?: $product->asal_daerah }} · {{ $sellerStats['produk'] }} produk {!! $sellerStats['rating'] ? '· <i class="bi bi-star-fill" style="color:var(--star)"></i> '.number_format($sellerStats['rating'], 1) : '' !!}</small></div>
            <span class="btn btn-sm btn-soft">Lihat toko <i class="bi bi-arrow-right"></i></span>
        </a>
        @else
        <div class="small text-secondary"><i class="bi bi-shop me-1"></i>{{ $product->nama_penjual }}</div>
        @endif
    </div>
</div></div>

{{-- ===== Tab: deskripsi / ulasan / info ===== --}}
<div class="panel mt-4 reveal">
    <ul class="nav nav-tabs-pl nav mb-4" role="tablist">
        <li class="nav-item"><button class="nav-link active" id="tab-deskripsi" data-bs-toggle="tab" data-bs-target="#pane-deskripsi" type="button" role="tab"><i class="bi bi-card-text me-1"></i>Deskripsi</button></li>
        <li class="nav-item"><button class="nav-link" id="tab-ulasan" data-bs-toggle="tab" data-bs-target="#pane-ulasan" type="button" role="tab"><i class="bi bi-star me-1"></i>Ulasan <span class="badge rounded-pill" style="background:var(--red-soft);color:var(--red)">{{ $product->reviews_count }}</span></button></li>
        <li class="nav-item"><button class="nav-link" id="tab-info" data-bs-toggle="tab" data-bs-target="#pane-info" type="button" role="tab"><i class="bi bi-info-circle me-1"></i>Informasi</button></li>
    </ul>
    <div class="tab-content">
        <div class="tab-pane fade show active" id="pane-deskripsi" role="tabpanel">
            @php($desc = filled($product->deskripsi) ? $product->deskripsi : 'Produk pilihan dari pelaku usaha lokal Indonesia.')
            @if(filled($product->bahan) || filled($product->sertifikasi))
            <div class="d-flex flex-wrap gap-2 mb-3">
                @if(filled($product->bahan))<span class="badge rounded-pill text-bg-light border"><i class="bi bi-layers me-1"></i>Bahan: {{ $product->bahan }}</span>@endif
                @if(filled($product->sertifikasi))<span class="badge rounded-pill text-bg-light border"><i class="bi bi-patch-check me-1"></i>{{ $product->sertifikasi }}</span>@endif
            </div>
            @endif
            <div class="desc-clamp {{ strlen($desc) > 500 ? 'fade' : 'open' }}" id="descBox" style="line-height:1.8">{!! nl2br(e($desc)) !!}</div>
            @if(strlen($desc) > 500)<button class="btn btn-link text-red fw-bold p-0 mt-2 text-decoration-none" id="descToggle">Baca selengkapnya <i class="bi bi-chevron-down"></i></button>@endif
            @if(filled($product->cerita) || filled($product->seller?->cerita_pengrajin))
            <div class="mt-4 p-3 rounded-3" style="background:var(--red-soft)">
                <h6 class="fw-bold"><i class="bi bi-book me-1 text-red"></i>Cerita di balik karya</h6>
                @if(filled($product->cerita))<p class="mb-2" style="line-height:1.8">{!! nl2br(e($product->cerita)) !!}</p>@endif
                @if(filled($product->seller?->cerita_pengrajin))<p class="mb-0 small text-secondary"><strong>Tentang pengrajin:</strong> {{ \Illuminate\Support\Str::limit($product->seller->cerita_pengrajin, 400) }} <a href="{{ route('sellers.show', $product->seller_id) }}" class="text-red">Selengkapnya</a></p>@endif
            </div>
            @endif
        </div>

        <div class="tab-pane fade" id="pane-ulasan" role="tabpanel">
            <div id="ulasan" class="row g-4">
                <div class="col-lg-4">
                    <div class="text-center text-lg-start">
                        <div class="rating-big">{{ $product->reviews_count ? number_format($product->rating_avg, 1) : '–' }}<small class="fs-5 text-secondary fw-normal"> / 5</small></div>
                        <x-stars :value="$product->rating_avg ?? 0" size="22px" />
                        <div class="small text-secondary mt-1">{{ $product->reviews_count }} ulasan pembeli</div>
                    </div>
                    <div class="mt-3">@foreach($distribution as $star => $count)
                        <div class="d-flex align-items-center gap-2 small mb-2"><span style="width:26px">{{ $star }} <i class="bi bi-star-fill" style="color:var(--star)"></i></span><div class="bar-track"><div class="bar-fill" data-w="{{ $product->reviews_count ? round($count / $product->reviews_count * 100) : 0 }}"></div></div><span class="text-secondary" style="width:24px">{{ $count }}</span></div>
                    @endforeach</div>
                </div>
                <div class="col-lg-8">
                    @if($canReview)
                    <form method="POST" action="{{ route('reviews.store', $product->id) }}" class="p-3 mb-3 rounded-4" style="background:var(--red-soft)">@csrf
                        <strong class="d-block mb-2">{{ $myReview ? 'Ubah ulasanmu' : 'Tulis ulasan untuk produk ini' }}</strong>
                        <div class="star-input mb-2" role="radiogroup" aria-label="Beri rating">
                            @for($s = 5; $s >= 1; $s--)<input type="radio" name="rating" id="star{{ $s }}" value="{{ $s }}" required @checked(old('rating', $myReview->rating ?? 0) == $s)><label for="star{{ $s }}" title="{{ $s }} bintang"><i class="bi bi-star-fill"></i></label>@endfor
                        </div>
                        @error('rating')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
                        <textarea name="komentar" rows="3" maxlength="1000" class="form-control mb-2" placeholder="Bagaimana kualitas produk, kemasan, dan pengirimannya?">{{ old('komentar', $myReview->komentar ?? '') }}</textarea>
                        @error('komentar')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
                        <button class="btn btn-red">{{ $myReview ? 'Perbarui ulasan' : 'Kirim ulasan' }}</button>
                    </form>
                    @elseif($isBuyer)
                    <div class="alert alert-light border rounded-4 small"><i class="bi bi-info-circle me-1"></i>Kamu dapat memberi ulasan setelah pesanan produk ini berstatus <strong>Selesai</strong>.</div>
                    @elseif(!auth()->check())
                    <div class="alert alert-light border rounded-4 small"><a href="{{ route('login') }}" class="text-red fw-bold">Masuk</a> sebagai pembeli untuk menulis ulasan.</div>
                    @endif

                    @forelse($reviews as $review)
                    <div class="review-item d-flex gap-3">
                        <div class="avatar">{{ strtoupper(substr($review->user->name ?? '?', 0, 1)) }}</div>
                        <div class="flex-grow-1">
                            <div class="d-flex flex-wrap justify-content-between gap-2"><strong>{{ $review->user->name ?? 'Pengguna' }} @if(auth()->id() === $review->user_id)<span class="badge" style="background:var(--red-soft);color:var(--red)">Ulasanmu</span>@endif</strong><small class="text-secondary">{{ $review->updated_at->locale('id')->diffForHumans() }}</small></div>
                            <x-stars :value="$review->rating" />
                            <span class="badge text-bg-success-subtle small ms-1" style="font-weight:600"><i class="bi bi-patch-check-fill"></i> Pembeli terverifikasi</span>
                            @if($review->komentar)<p class="mb-1 mt-2">{!! nl2br(e($review->komentar)) !!}</p>@endif
                            @if(auth()->id() === $review->user_id)<form action="{{ route('reviews.destroy', $review) }}" method="POST" onsubmit="return confirm('Hapus ulasanmu?')">@csrf @method('DELETE')<button class="btn btn-link btn-sm text-danger p-0 text-decoration-none">Hapus ulasan</button></form>@endif
                        </div>
                    </div>
                    @empty
                    <div class="empty-state py-4"><div class="fs-1 text-red"><i class="bi bi-chat-heart"></i></div><p class="mb-0 text-secondary">Belum ada ulasan. Jadilah yang pertama setelah membeli!</p></div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="tab-pane fade" id="pane-info" role="tabpanel">
            <div class="row g-4"><div class="col-lg-6">
                <div class="spec-row"><span>Kategori</span><strong>{{ $product->category->nama_kategori ?? '-' }}</strong></div>
                <div class="spec-row"><span>Asal daerah</span><strong>{{ $product->asal_daerah }}</strong></div>
                <div class="spec-row"><span>Penjual</span><strong>{{ $sellerName }}@if($product->seller?->verified_at) <i class="bi bi-patch-check-fill text-success" title="Penjual terverifikasi"></i>@endif</strong></div>
                @if(filled($product->bahan))<div class="spec-row"><span>Bahan</span><strong>{{ $product->bahan }}</strong></div>@endif
                @if(filled($product->sertifikasi))<div class="spec-row"><span>Sertifikasi</span><strong>{{ $product->sertifikasi }}</strong></div>@endif
                @if($product->isPreorder())<div class="spec-row"><span>Waktu pengerjaan</span><strong>{{ $product->preorder_days }} hari (pre-order)</strong></div>@endif
                <div class="spec-row"><span>Total stok</span><strong>{{ $product->stok }}</strong></div>
                <div class="spec-row"><span>Dipublikasikan</span><strong>{{ $product->created_at?->locale('id')->translatedFormat('d F Y') }}</strong></div>
            </div>
            @if($product->hasVariants())<div class="col-lg-6"><div class="table-responsive"><table class="table table-sm align-middle mb-0"><thead><tr><th>Jenis</th><th>Ukuran</th><th class="text-end">Harga</th><th class="text-end">Stok</th></tr></thead><tbody>@foreach($product->variants as $v)<tr><td>{{ $v->jenis ?: '–' }}</td><td>{{ $v->ukuran ?: '–' }}</td><td class="text-end">Rp {{ number_format($v->harga,0,',','.') }}</td><td class="text-end">{!! $v->stok > 0 ? $v->stok : '<span class="text-danger">Habis</span>' !!}</td></tr>@endforeach</tbody></table></div></div>@endif
            </div>
        </div>
    </div>
</div>

@if($related->isNotEmpty())
<div class="mt-5"><h3 class="section-title mb-3" style="font-size:22px">Kamu mungkin juga suka</h3><div class="row g-3">@foreach($related as $product)<div class="col-6 col-lg-3 reveal">@include('products._card')</div>@endforeach</div></div>
@endif

{{-- Lightbox --}}
<div class="modal fade lightbox" id="lightbox" tabindex="-1" aria-label="Pratinjau foto"><div class="modal-dialog modal-dialog-centered modal-xl"><div class="modal-content"><div class="modal-body text-center position-relative p-2 p-md-4">
    <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3" style="z-index:5" data-bs-dismiss="modal" aria-label="Tutup"></button>
    @if(count($images) > 1)<button class="lb-nav lb-prev" id="lbPrev" aria-label="Sebelumnya"><i class="bi bi-chevron-left"></i></button><button class="lb-nav lb-next" id="lbNext" aria-label="Berikutnya"><i class="bi bi-chevron-right"></i></button>@endif
    <img id="lbImg" src="" alt="{{ $product->nama_produk }}">
</div></div></div></div>
@endsection

@push('scripts')
<script>
(function(){
  const images = @json($images), variants = @json($variantData);
  const $ = (s) => document.querySelector(s);

  /* Galeri */
  const car = document.getElementById('gallery'), thumbs = document.querySelectorAll('#thumbs .thumb');
  let current = 0;
  if (car) {
    const bs = bootstrap.Carousel.getOrCreateInstance(car, {interval:false, touch:true, wrap:true});
    car.addEventListener('slid.bs.carousel', e => {
      current = e.to;
      thumbs.forEach((t,i)=>t.classList.toggle('active', i===current));
      const c = $('#galleryCounter'); if (c) c.textContent = (current+1)+' / '+images.length;
      thumbs[current]?.scrollIntoView({block:'nearest', inline:'center', behavior:'smooth'});
    });
    thumbs.forEach(t => t.addEventListener('click', () => bs.to(+t.dataset.index)));
    document.addEventListener('keydown', e => {
      if (document.getElementById('lightbox').classList.contains('show')) return;
      if (e.target.matches('input,textarea,select')) return;
      if (e.key==='ArrowLeft') bs.prev(); if (e.key==='ArrowRight') bs.next();
    });
  }
  const lb = document.getElementById('lightbox'), lbImg = $('#lbImg');
  const lbShow = i => { current = (i+images.length)%images.length; lbImg.src = images[current]; };
  document.getElementById('galleryMain').addEventListener('click', e => { if (e.target.closest('.carousel-control-prev,.carousel-control-next,.carousel-indicators')) return; lbShow(current); bootstrap.Modal.getOrCreateInstance(lb).show(); });
  $('#lbPrev')?.addEventListener('click', () => lbShow(current-1));
  $('#lbNext')?.addEventListener('click', () => lbShow(current+1));
  lb.addEventListener('keydown', e => { if (e.key==='ArrowLeft') lbShow(current-1); if (e.key==='ArrowRight') lbShow(current+1); });
  lb.addEventListener('hidden.bs.modal', () => { if (car) bootstrap.Carousel.getInstance(car).to(current); });

  /* Deskripsi */
  const dt = $('#descToggle'), db = $('#descBox');
  dt?.addEventListener('click', () => { const o = db.classList.toggle('open'); db.classList.toggle('fade', !o); dt.innerHTML = o ? 'Tampilkan lebih sedikit <i class="bi bi-chevron-up"></i>' : 'Baca selengkapnya <i class="bi bi-chevron-down"></i>'; });

  /* Buka tab ulasan dari tautan / hash */
  const openTab = id => { const el = document.getElementById(id); el && bootstrap.Tab.getOrCreateInstance(el).show(); };
  document.querySelectorAll('[data-open-tab]').forEach(a => a.addEventListener('click', () => openTab(a.dataset.openTab)));
  if (location.hash === '#ulasan') { openTab('tab-ulasan'); setTimeout(()=>document.getElementById('ulasan')?.scrollIntoView({behavior:'smooth', block:'center'}), 250); }
  document.getElementById('tab-ulasan')?.addEventListener('shown.bs.tab', () => document.querySelectorAll('.bar-fill[data-w]').forEach(b => { const w=b.dataset.w; b.style.width=0; requestAnimationFrame(()=>b.style.width=w+'%'); }));

  /* Varian: jenis & ukuran */
  if (!variants.length) return;
  const fmt = n => 'Rp ' + Math.round(n).toLocaleString('id-ID');
  const uniq = k => [...new Set(variants.map(v => v[k]).filter(Boolean))];
  const jenisList = uniq('jenis'), ukuranList = uniq('ukuran');
  const sel = {jenis: null, ukuran: null};
  const price = $('#priceView'), stock = $('#stockView'), buy = $('#buyBtn');
  const match = () => variants.filter(v => (!jenisList.length || v.jenis === sel.jenis) && (!ukuranList.length || v.ukuran === sel.ukuran));
  const complete = () => (!jenisList.length || sel.jenis) && (!ukuranList.length || sel.ukuran);

  function chips(key, list, box) {
    const el = $(box); if (!el) return; el.innerHTML = '';
    list.forEach(val => {
      const other = key === 'jenis' ? 'ukuran' : 'jenis';
      const ok = variants.some(v => v[key] === val && v.stok > 0 && (!sel[other] || v[other] === sel[other]));
      const b = document.createElement('button'); b.type='button'; b.className='variant-chip'+(sel[key]===val?' active':''); b.textContent=val; b.disabled=!ok;
      b.onclick = () => { sel[key] = sel[key]===val ? null : val; render(true); };
      el.appendChild(b);
    });
    const label = $('#'+key+'Sel'); if (label) label.textContent = sel[key] ? '· '+sel[key] : '';
  }
  function render(pop) {
    chips('jenis', jenisList, '#jenisChips'); chips('ukuran', ukuranList, '#ukuranChips');
    let v = complete() ? match()[0] : null;
    if (v) { price.textContent = fmt(v.harga); stock.textContent = v.stok>0 ? 'Stok tersedia: '+v.stok : 'Stok habis'; }
    else {
      const ps = variants.map(x=>x.harga), lo = Math.min(...ps), hi = Math.max(...ps);
      price.textContent = lo===hi ? fmt(lo) : fmt(lo)+' – '+fmt(hi);
      stock.textContent = 'Pilih '+[jenisList.length?'jenis':'', ukuranList.length?'ukuran':''].filter(Boolean).join(' & ')+' untuk melihat harga & stok';
    }
    if (pop) { price.classList.add('pop'); setTimeout(()=>price.classList.remove('pop'),220); }
    if (buy) {
      const ready = v && v.stok > 0;
      buy.classList.toggle('disabled', !ready); buy.setAttribute('aria-disabled', !ready);
      buy.href = ready ? buy.dataset.base + '?varian=' + v.id : '#';
      const cartVariant = $('#cartVariantId'), cartButton = $('#addCartBtn');
      if (cartVariant) cartVariant.value = ready ? v.id : '';
      if (cartButton) cartButton.disabled = !ready;
    }
  }
  buy?.addEventListener('click', e => { if (buy.classList.contains('disabled')) { e.preventDefault(); PL.toast('Pilih jenis dan ukuran produk terlebih dahulu.', 'error'); document.getElementById('variantPicker')?.scrollIntoView({behavior:'smooth', block:'center'}); } });
  // otomatis pilih bila hanya ada satu opsi tersedia
  if (jenisList.length === 1) sel.jenis = jenisList[0];
  if (ukuranList.length === 1) sel.ukuran = ukuranList[0];
  render(false);
})();
</script>
@endpush
