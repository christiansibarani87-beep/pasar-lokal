@extends('layouts.marketplace')
@section('title', 'Dashboard Penjual')
@section('heading', 'Dashboard Penjual')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div><h4 class="display-font fw-bold mb-1">Halo, {{ Auth::user()->name }}! 👋</h4><p class="text-secondary mb-0">Ringkasan operasional tokomu hari ini.</p></div>
    <a href="{{ route('products.create') }}" class="btn btn-red"><i class="bi bi-plus-lg me-1"></i>Tambah produk</a>
</div>

<div class="row g-3 g-xl-4 mb-4">
    @php($cards = [
        ['bi-hourglass-split', 'Pesanan baru', $stats['baru'], 'menunggu konfirmasi', route('orders.index', ['status' => 'Menunggu']), $stats['baru'] > 0],
        ['bi-truck', 'Pesanan aktif', $stats['aktif'], 'diproses / dikirim', route('orders.index'), false],
        ['bi-cash-coin', 'Total pendapatan', 'Rp '.number_format($stats['pendapatan'], 0, ',', '.'), $stats['selesai'].' pesanan selesai', route('orders.index', ['status' => 'Selesai']), false],
        ['bi-star-fill', 'Rating toko', $stats['rating'] ? number_format($stats['rating'], 1).' / 5' : '–', $stats['ulasan'].' ulasan', route('sellers.show', Auth::id()), false],
    ])
    @foreach($cards as [$icon, $label, $value, $sub, $url, $alert])
    <div class="col-6 col-xl-3 reveal"><a href="{{ $url }}" class="text-decoration-none text-body"><div class="stat-card" @if($alert) style="border-color:var(--red)" @endif>
        <div class="stat-icon"><i class="bi {{ $icon }}"></i></div>
        <p class="text-secondary mt-3 mb-1 small">{{ $label }}</p>
        <h3 class="mb-0" style="font-size:{{ strlen((string) $value) > 10 ? '20px' : '28px' }}">{{ $value }}</h3>
        <small class="text-secondary">{{ $sub }}</small>
    </div></a></div>
    @endforeach
</div>

<div class="row g-4 mb-4">
    <div class="col-xl-8"><div class="content-card h-100">
        <div class="d-flex justify-content-between align-items-center mb-3"><h5 class="fw-bold mb-0">Pesanan yang perlu ditindaklanjuti</h5><a href="{{ route('orders.index') }}" class="small text-red text-decoration-none">Lihat semua →</a></div>
        <div class="table-responsive"><table class="table align-middle mb-0">
            <thead><tr><th>No.</th><th>Produk</th><th>Pembeli</th><th>Total</th><th>Status</th><th style="min-width:190px">Aksi cepat</th></tr></thead>
            <tbody>
            @forelse($perluTindakan as $order)
                <tr><td>#{{ $order->id }}</td>
                    <td>{{ $order->product->nama_produk ?? '-' }} <span class="text-secondary">×{{ $order->jumlah }}</span>@if($order->varian)<div class="small text-secondary">{{ $order->varian }}</div>@endif</td>
                    <td>{{ $order->nama_pembeli }}</td>
                    <td>Rp {{ number_format($order->total_harga,0,',','.') }}</td>
                    <td><span class="badge text-bg-{{ $order->status_color }}">{{ $order->status_label }}</span></td>
                    <td>@include('orders._seller_actions')</td></tr>
            @empty
                <tr><td colspan="6" class="text-center text-secondary py-4"><i class="bi bi-check2-circle fs-3 d-block text-success"></i>Tidak ada pesanan yang menunggu tindakan.</td></tr>
            @endforelse
            </tbody></table></div>
    </div></div>
    <div class="col-xl-4"><div class="content-card h-100">
        <h5 class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill text-warning me-1"></i>Stok menipis</h5>
        <p class="small text-secondary">Stok ≤ {{ \App\Http\Controllers\SellerDashboardController::LOW_STOCK }} atau habis.</p>
        @forelse($stokMenipis as $row)
            <div class="low-stock"><div><a href="{{ route('products.edit', $row['product']->id) }}" class="text-decoration-none fw-bold text-body">{{ \Illuminate\Support\Str::limit($row['product']->nama_produk, 28) }}</a>@if($row['label'])<div class="small text-secondary">{{ $row['label'] }}</div>@endif</div>
                <span class="badge {{ $row['stok'] < 1 ? 'text-bg-danger' : 'text-bg-warning' }}">{{ $row['stok'] < 1 ? 'Habis' : 'Sisa '.$row['stok'] }}</span></div>
        @empty
            <div class="text-center text-secondary py-4"><i class="bi bi-box2-heart fs-3 d-block text-success"></i>Semua stok aman.</div>
        @endforelse
    </div></div>
</div>

<div class="content-card">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><h5 class="fw-bold mb-0">Produk saya <span class="text-secondary fw-normal fs-6">({{ $stats['produk_aktif'] }} aktif dari {{ $stats['produk'] }})</span></h5><span class="d-flex gap-3"><a href="{{ route('seller.products.index') }}" class="small text-red text-decoration-none">Kelola semua produk →</a><a href="{{ route('sellers.show', Auth::id()) }}" class="small text-red text-decoration-none">Lihat toko publik →</a></span></div>
    <div class="table-responsive"><table class="table align-middle mb-0">
        <thead><tr><th>Produk</th><th>Harga</th><th>Stok</th><th>Rating</th><th>Tampil di toko</th><th>Aksi</th></tr></thead>
        <tbody>
        @forelse($daftarProduk as $product)
            <tr>
                <td><div class="d-flex align-items-center gap-2"><img src="{{ $product->gambar_url }}" alt="" style="width:44px;height:44px;border-radius:10px;object-fit:cover"><div><a href="{{ route('products.show', $product->id) }}" class="text-decoration-none fw-bold text-body">{{ $product->nama_produk }}</a>@if($product->variants_count)<div class="small text-secondary">{{ $product->variants_count }} varian</div>@endif</div></div></td>
                <td>@if($product->variants_count)<small class="text-secondary">mulai </small>@endif Rp {{ number_format($product->harga,0,',','.') }}</td>
                <td>@if($product->stok < 1)<span class="badge text-bg-danger">Habis</span>@elseif($product->stok <= \App\Http\Controllers\SellerDashboardController::LOW_STOCK)<span class="badge text-bg-warning">{{ $product->stok }}</span>@else{{ $product->stok }}@endif</td>
                <td>@if($product->reviews_count)<i class="bi bi-star-fill" style="color:var(--star)"></i> {{ number_format($product->rating_avg,1) }} <small class="text-secondary">({{ $product->reviews_count }})</small>@else<span class="text-secondary">–</span>@endif</td>
                <td><form method="POST" action="{{ route('products.archive', $product->id) }}">@csrf
                    <button class="switch-btn {{ $product->is_active ? 'on' : '' }}" title="Klik untuk {{ $product->is_active ? 'menyembunyikan' : 'menampilkan' }} produk" role="switch" aria-checked="{{ $product->is_active ? 'true' : 'false' }}"><span class="track"></span>{{ $product->is_active ? 'Aktif' : 'Nonaktif' }}</button></form></td>
                <td><div class="d-flex gap-1"><a href="{{ route('products.edit', $product->id) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                    @if($product->orders_count === 0)
                        <form action="{{ route('products.destroy', $product->id) }}" method="POST" onsubmit="return confirm('Hapus produk ini secara permanen?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Hapus</button></form>
                    @endif</div></td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center text-secondary py-5">Belum ada produk. <a href="{{ route('products.create') }}" class="text-red">Tambah produk pertamamu</a>.</td></tr>
        @endforelse
        </tbody></table></div>
</div>
@include('orders._cancel_modal')
@include('orders._ship_modal')
@endsection
