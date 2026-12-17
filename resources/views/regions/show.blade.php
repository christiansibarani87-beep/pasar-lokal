@extends('layouts.public')
@section('title', 'Karya dari '.$region['nama'])
@section('meta_description', 'Belanja '.$region['produk'].' karya asli dari '.$region['nama'].' langsung dari pengrajin dan UMKM setempat di PasarLokal.')
@section('content')
<nav class="small mb-3"><a href="{{ route('regions.index') }}" class="text-decoration-none text-red">← Semua daerah</a></nav>
<div class="mb-4"><span class="kicker">Karya daerah</span><h1 class="section-title mt-1 mb-1">Karya dari {{ $region['nama'] }}</h1><p class="text-secondary mb-0">{{ $region['produk'] }} produk dari {{ $region['penjual'] }} penjual. Setiap pembelian langsung menggerakkan ekonomi daerah ini.</p></div>

@if($sellers->isNotEmpty())
<h5 class="fw-bold mb-2">Pengrajin & penjual</h5>
<div class="d-flex gap-3 overflow-auto pb-2 mb-4">
    @foreach($sellers as $s)
    <a href="{{ route('sellers.show', $s->id) }}" class="seller-mini text-decoration-none" style="min-width:230px"><div class="avatar">{{ strtoupper(substr($s->nama_tampil, 0, 1)) }}</div>
        <div><strong class="d-block">{{ $s->nama_tampil }}@if($s->verified_at) <i class="bi bi-patch-check-fill text-success" title="Terverifikasi"></i>@endif</strong><small class="text-secondary">{{ $s->lokasi ?: $region['nama'] }}</small></div></a>
    @endforeach
</div>
@endif

<div class="row g-3 g-xl-4">
@foreach($products as $product)
    <div class="col-6 col-md-4 col-xl-3">@include('products._card')</div>
@endforeach
</div>
<div class="mt-4">{{ $products->links() }}</div>
@endsection
