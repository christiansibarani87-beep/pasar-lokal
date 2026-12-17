@extends('layouts.marketplace')
@section('title', 'Dashboard Pembeli')
@section('heading', 'Dashboard Pembeli')

@section('content')
<div class="mb-4"><h4 class="display-font fw-bold mb-1">Halo, {{ Auth::user()->name }}! 👋</h4><p class="text-secondary mb-0">Pantau pesananmu dan temukan produk lokal favorit.</p></div>

<div class="row g-3 g-xl-4 mb-4">
    @foreach([['bi-receipt','Total pesanan',$stats['total']],['bi-hourglass-split','Menunggu konfirmasi',$stats['menunggu']],['bi-truck','Sedang berjalan',$stats['berjalan']],['bi-bag-check','Selesai',$stats['selesai']]] as [$icon,$label,$value])
    <div class="col-6 col-xl-3 reveal"><div class="stat-card"><div class="stat-icon"><i class="bi {{ $icon }}"></i></div><p class="text-secondary mt-3 mb-1 small">{{ $label }}</p><h3 class="mb-0" data-count="{{ $value }}">{{ $value }}</h3></div></div>
    @endforeach
</div>

<div class="d-flex justify-content-between align-items-center mb-3"><h5 class="fw-bold mb-0">Pesanan terbaru</h5><a href="{{ route('orders.index') }}" class="small text-red text-decoration-none">Semua pesanan →</a></div>
<div class="d-grid gap-3 mb-5">
@forelse($riwayatPesanan as $order)
    <article class="order-card">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
            <div><a class="fw-bold text-decoration-none text-body" href="{{ route('products.show', $order->product_id) }}">{{ $order->product->nama_produk ?? 'Produk tidak tersedia' }}</a>@if($order->varian) <span class="badge" style="background:var(--red-soft);color:var(--red)">{{ $order->varian }}</span>@endif
                <div class="small text-secondary">#{{ $order->id }} · {{ $order->jumlah }}× · Rp {{ number_format($order->total_harga,0,',','.') }}</div></div>
            <span class="badge text-bg-{{ $order->status_color }}">{{ $order->status_label }}</span>
        </div>
        @include('orders._stepper')
        <div class="d-flex flex-wrap gap-2 mt-3">
            @if($order->canBeCancelledByBuyer())<button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#cancelModal" data-action="{{ route('orders.cancel', $order) }}" data-title="#{{ $order->id }} — {{ $order->produk_label }}"><i class="bi bi-x-circle me-1"></i>Batalkan</button>@endif
            @if($order->status === 'Selesai' && $order->product && !in_array($order->product_id, $reviewed))<a class="btn btn-sm btn-red" href="{{ route('products.show', $order->product_id) }}#ulasan"><i class="bi bi-star me-1"></i>Beri ulasan</a>@endif
        </div>
    </article>
@empty
    <div class="empty-state"><p class="text-secondary mb-3">Belum ada pesanan.</p><a href="{{ route('products.index') }}" class="btn btn-red">Mulai belanja</a></div>
@endforelse
</div>

<div class="d-flex justify-content-between align-items-center mb-3"><h5 class="fw-bold mb-0">Rekomendasi untukmu</h5><a href="{{ route('products.index') }}" class="small text-red text-decoration-none">Jelajahi marketplace →</a></div>
<div class="row g-3">
@forelse($produkTerbaru as $product)<div class="col-6 col-lg-3 reveal">@include('products._card')</div>
@empty<p class="text-secondary">Belum ada rekomendasi produk.</p>@endforelse
</div>
@include('orders._cancel_modal')
@endsection
