@extends('layouts.marketplace')
@section('title', 'Admin')
@section('heading', 'Panel Admin')
@section('sidebar') @include('admin._sidebar') @endsection

@section('content')
<div class="row g-3 g-xl-4 mb-4">
    @php($cards = [
        ['bi-shop', 'Penjual', $stats['penjual'], $stats['penjual_belum_verifikasi'].' belum diverifikasi', route('admin.sellers', ['status' => 'unverified']), $stats['penjual_belum_verifikasi'] > 0],
        ['bi-box-seam', 'Produk tayang', $stats['produk'], $stats['unggulan'].' pilihan kurasi', route('admin.products'), false],
        ['bi-receipt', 'Pesanan', $stats['pesanan'], $stats['pesanan_selesai'].' selesai', route('admin.products'), false],
        ['bi-chat-left-dots', 'Komplain terbuka', $stats['komplain_terbuka'], 'perlu ditangani', route('admin.complaints'), $stats['komplain_terbuka'] > 0],
    ])
    @foreach($cards as [$icon, $label, $value, $sub, $url, $alert])
    <div class="col-6 col-xl-3"><a href="{{ $url }}" class="text-decoration-none text-body"><div class="stat-card" @if($alert) style="border-color:var(--red)" @endif>
        <div class="stat-icon"><i class="bi {{ $icon }}"></i></div>
        <p class="text-secondary mt-3 mb-1 small">{{ $label }}</p><h3 class="mb-0">{{ $value }}</h3><small class="text-secondary">{{ $sub }}</small>
    </div></a></div>
    @endforeach
</div>
<div class="content-card">
    <div class="d-flex justify-content-between align-items-center mb-3"><h5 class="fw-bold mb-0">Komplain terbaru yang belum selesai</h5><a href="{{ route('admin.complaints') }}" class="small text-red text-decoration-none">Lihat semua →</a></div>
    @forelse($komplain as $c)
        <div class="d-flex justify-content-between gap-3 border-top py-2"><div><strong>#{{ $c->id }} · {{ $c->jenis_label }}</strong><div class="small text-secondary">Pesanan #{{ $c->order_id }} · {{ $c->order->product->nama_produk ?? 'Produk' }} · {{ $c->user->name }}</div></div><span class="badge text-bg-warning align-self-center">{{ $c->status }}</span></div>
    @empty
        <p class="text-secondary mb-0">Tidak ada komplain yang menunggu. 🎉</p>
    @endforelse
</div>
@endsection
