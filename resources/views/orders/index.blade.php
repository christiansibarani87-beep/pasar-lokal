@extends('layouts.marketplace')
@section('title', auth()->user()->role === 'seller' ? 'Pesanan Masuk' : 'Pesanan Saya')
@section('heading', auth()->user()->role === 'seller' ? 'Pesanan Masuk' : 'Pesanan Saya')
@php($isSeller = auth()->user()->role === 'seller')
@section('content')
<div class="status-tabs mb-3">
    <a class="category-chip {{ !request('status') ? 'active' : '' }}" href="{{ route('orders.index') }}">Semua <span class="opacity-75">{{ $counts->sum() }}</span></a>
    @foreach(\App\Models\Order::STATUSES as $s)<a class="category-chip {{ request('status') === $s ? 'active' : '' }}" href="{{ route('orders.index', ['status' => $s]) }}">{{ $s === 'Menunggu' ? 'Menunggu Konfirmasi' : $s }} <span class="opacity-75">{{ $counts[$s] ?? 0 }}</span></a>@endforeach
</div>

@if($isSeller)
<div class="content-card">
<div class="table-responsive"><table class="table align-middle mb-0">
<thead><tr><th>No.</th><th>Produk</th><th>Pembeli</th><th>Jml</th><th>Total</th><th>Status</th><th>Alamat</th><th style="min-width:200px">Aksi</th></tr></thead>
<tbody>
@forelse($orders as $order)
<tr>
    <td>#{{ $order->id }}<div class="small text-secondary">{{ $order->created_at->format('d/m/y H:i') }}</div></td>
    <td>@if($order->product)<a class="text-decoration-none fw-bold" href="{{ route('products.show', $order->product_id) }}">{{ $order->product->nama_produk }}</a>@else Produk tidak tersedia @endif
        @if($order->varian)<div class="small text-secondary">{{ $order->varian }}</div>@endif</td>
    <td>{{ $order->nama_pembeli }}<div class="small text-secondary">{{ $order->nomor_hp }}</div></td>
    <td>{{ $order->jumlah }}</td>
    <td>Rp {{ number_format($order->total_harga,0,',','.') }}</td>
    <td><span class="badge text-bg-{{ $order->status_color }}">{{ $order->status_label }}</span>
        @if($order->preorder_days)<div class="mt-1"><span class="badge text-bg-warning"><i class="bi bi-hourglass-split me-1"></i>Pre-order ±{{ $order->preorder_days }} hari</span></div>@endif
        @foreach($order->complaints as $cp)<div class="mt-1"><span class="badge {{ $cp->isOpen() ? 'text-bg-warning' : ($cp->status === 'Disetujui' ? 'text-bg-success' : 'text-bg-secondary') }}" title="{{ $cp->jenis_label }}: {{ $cp->catatan_admin }}"><i class="bi bi-flag-fill me-1"></i>Komplain #{{ $cp->id }}: {{ $cp->status }}</span></div>@endforeach
        @if($paymentEnabled || $order->payment_status !== 'unpaid' || $order->payment_method === 'cod')<div class="mt-1"><span class="badge text-bg-{{ $order->payment_color }}">{{ $order->payment_label }}</span></div>@endif
        @if($order->kurir_label)<div class="small text-secondary mt-1"><i class="bi bi-truck"></i> {{ $order->kurir_label }}@if($order->resi) · {{ $order->resi }}@endif</div>@endif
        @if($order->status === 'Dibatalkan')<div class="small text-secondary mt-1" style="max-width:170px">oleh {{ $order->dibatalkan_oleh ?? 'penjual' }}@if($order->alasan_batal): “{{ $order->alasan_batal }}”@endif</div>@endif</td>
    <td class="small" style="max-width:200px">{{ $order->alamat }}</td>
    <td>@include('orders._seller_actions')</td>
</tr>
@empty
<tr><td colspan="8" class="text-center text-secondary py-5"><div class="fs-1 text-red"><i class="bi bi-receipt"></i></div>Belum ada pesanan{{ request('status') ? ' dengan status '.request('status') : '' }}.</td></tr>
@endforelse
</tbody></table></div>
<div class="mt-3">{{ $orders->links('pagination::bootstrap-5') }}</div>
</div>
@include('orders._ship_modal')
@include('orders._track_modal')
@else
<div class="d-grid gap-3">
@forelse($orders as $order)
    <article class="order-card reveal">
        <div class="d-flex flex-wrap gap-3 align-items-start mb-3">
            <img class="order-thumb" src="{{ $order->product?->gambar_url ?? \App\Models\Product::PLACEHOLDER }}" alt="">
            <div class="flex-grow-1" style="min-width:200px">
                <div class="d-flex flex-wrap justify-content-between gap-2">
                    <div>@if($order->product)<a class="text-decoration-none fw-bold text-body" href="{{ route('products.show', $order->product_id) }}">{{ $order->product->nama_produk }}</a>@else<strong>Produk tidak tersedia</strong>@endif
                        @if($order->varian)<span class="badge" style="background:var(--red-soft);color:var(--red)">{{ $order->varian }}</span>@endif
                        <div class="small text-secondary">Pesanan #{{ $order->id }} · {{ $order->created_at->format('d M Y H:i') }}@if($order->product?->seller_id) · <a class="text-secondary" href="{{ route('sellers.show', $order->product->seller_id) }}">{{ $order->product->seller->nama_tampil ?? $order->product->nama_penjual }}</a>@endif</div></div>
                    <span class="badge text-bg-{{ $order->status_color }} align-self-start">{{ $order->status_label }}</span>
                </div>
                <div class="mt-2 small">{{ $order->jumlah }} × · Barang Rp {{ number_format($order->total_harga,0,',','.') }}@if($order->ongkir > 0) · Ongkir Rp {{ number_format($order->ongkir,0,',','.') }}@endif · Total <strong class="text-red">Rp {{ number_format($order->grand_total,0,',','.') }}</strong></div>
                <div class="mt-1 small text-secondary"><i class="bi bi-geo-alt"></i> {{ \Illuminate\Support\Str::limit($order->alamat, 60) }}@if($order->jarak_km !== null) · ±{{ number_format($order->jarak_km, 1, ',', '.') }} km dari toko @endif</div>
                <div class="mt-2 d-flex flex-wrap gap-2 align-items-center">
                    @if($paymentEnabled || $order->payment_status !== 'unpaid' || $order->payment_method === 'cod')<span class="badge text-bg-{{ $order->payment_color }}">{{ $order->payment_label }}</span>@endif
                    @if($order->preorder_days)<span class="badge text-bg-warning"><i class="bi bi-hourglass-split me-1"></i>Pre-order · ±{{ $order->preorder_days }} hari pengerjaan</span>@endif
                    @if($order->kurir_label)<span class="small text-secondary"><i class="bi bi-truck"></i> {{ $order->kurir_label }}@if($order->estimasi) · {{ $order->estimasi }}@endif</span>@endif
                    @if($order->resi)<span class="small"><i class="bi bi-upc-scan"></i> Resi <strong>{{ $order->resi }}</strong></span><a class="btn btn-sm btn-outline-secondary" href="{{ route('orders.label', $order) }}" target="_blank"><i class="bi bi-printer me-1"></i>Cetak resi</a>@endif
                    @foreach($order->complaints as $cp)<span class="badge {{ $cp->isOpen() ? 'text-bg-warning' : ($cp->status === 'Disetujui' ? 'text-bg-success' : 'text-bg-secondary') }}" title="{{ $cp->catatan_admin }}"><i class="bi bi-flag-fill me-1"></i>Komplain #{{ $cp->id }}: {{ $cp->status }}</span>@endforeach
                </div>
            </div>
        </div>
        @include('orders._stepper')
        <div class="d-flex flex-wrap gap-2 mt-3">
            @if($paymentEnabled && $order->payment_method !== 'cod' && $order->isPayable() && !$order->isPaid())
                <form method="POST" action="{{ route('orders.pay', $order) }}">@csrf<button class="btn btn-sm btn-red"><i class="bi bi-credit-card me-1"></i>{{ $order->payment_status === 'pending' ? 'Lanjutkan pembayaran' : 'Bayar sekarang' }}</button></form>
            @endif
            @if(in_array($order->status, ['Dikirim', 'Selesai']) && ($order->resi || $order->shipping_ref))
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#trackModal" data-url="{{ route('orders.tracking', $order) }}"><i class="bi bi-geo me-1"></i>Lacak paket</button>
            @endif
            @if($order->canBeCancelledByBuyer())
                <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#cancelModal" data-action="{{ route('orders.cancel', $order) }}" data-title="#{{ $order->id }} — {{ $order->produk_label }}"><i class="bi bi-x-circle me-1"></i>Batalkan pesanan</button>
            @elseif(in_array($order->status, ['Menunggu', 'Diproses', 'Dikirim']))
                <span class="small text-secondary align-self-center"><i class="bi bi-lock me-1"></i>Pesanan sudah diproses penjual dan tidak dapat dibatalkan.</span>
            @endif
            @if(auth()->user()->role === 'buyer' && $order->canBeComplainedByBuyer())
                <a class="btn btn-sm btn-outline-secondary" href="{{ route('complaints.create', $order) }}"><i class="bi bi-flag me-1"></i>Ajukan komplain / retur</a>
            @endif
            @if($order->status === 'Selesai' && $order->product && !in_array($order->product_id, $reviewed))
                <a class="btn btn-sm btn-red" href="{{ route('products.show', $order->product_id) }}#ulasan"><i class="bi bi-star me-1"></i>Beri ulasan</a>
            @elseif($order->status === 'Selesai' && $order->product)
                <a class="btn btn-sm btn-outline-secondary" href="{{ route('products.show', $order->product_id) }}#ulasan"><i class="bi bi-star-fill me-1" style="color:var(--star)"></i>Lihat ulasanmu</a>
            @endif
        </div>
    </article>
@empty
    <div class="empty-state"><div class="display-4 text-red mb-2"><i class="bi bi-receipt"></i></div><h5 class="fw-bold">Belum ada pesanan{{ request('status') ? ' dengan status '.request('status') : '' }}</h5><a href="{{ route('products.index') }}" class="btn btn-red mt-2">Mulai belanja</a></div>
@endforelse
</div>
<div class="mt-3">{{ $orders->links('pagination::bootstrap-5') }}</div>
@endif

@include('orders._cancel_modal')
@if(!$isSeller)@include('orders._track_modal')@endif
@endsection
