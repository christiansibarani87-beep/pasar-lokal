@extends('layouts.public')
@section('title', 'Jelajah Daerah')
@section('meta_description', 'Jelajahi karya UMKM dan pengrajin dari berbagai daerah di Indonesia. Dukung ekonomi lokal lewat PasarLokal.')
@section('content')
<div class="mb-4"><span class="kicker">Dukung daerah</span><h1 class="section-title mt-1 mb-1">Jelajah Karya per Daerah</h1><p class="text-secondary mb-0">Pilih daerah untuk melihat karya dan pengrajin dari sana.</p></div>
<div class="row g-3">
@forelse($regions as $r)
    <div class="col-6 col-md-4 col-lg-3"><a href="{{ route('regions.show', $r['slug']) }}" class="text-decoration-none text-body"><div class="panel p-3 h-100">
        <div class="fs-3 text-red"><i class="bi bi-geo-alt-fill"></i></div>
        <h5 class="fw-bold mb-1">{{ $r['nama'] }}</h5>
        <small class="text-secondary">{{ $r['produk'] }} produk · {{ $r['penjual'] }} penjual</small>
    </div></a></div>
@empty
    <div class="col-12"><div class="empty-state"><h5 class="fw-bold">Belum ada daerah</h5><p class="text-secondary mb-0">Produk akan muncul di sini setelah penjual menambahkannya.</p></div></div>
@endforelse
</div>
@endsection
