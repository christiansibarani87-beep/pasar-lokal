@extends('layouts.public')
@section('title', 'Tambah Produk')
@section('no_nav_search', '1')
@section('content')
<div style="max-width:880px;margin:auto">
<div class="mb-4"><span class="badge rounded-pill" style="background:var(--red-soft);color:var(--red)">TOKO SAYA</span><h1 class="mt-2 mb-1" style="font:800 28px 'Plus Jakarta Sans'">Tambah produk baru</h1><p class="text-secondary mb-0">Lengkapi informasi produk agar mudah ditemukan pembeli.</p></div>
<form class="panel p-3 p-md-4" action="{{ route('products.store') }}" method="POST" enctype="multipart/form-data" data-loading>
@csrf 
@include('products._form', ['product' => null])
<div class="d-flex flex-wrap gap-2 mt-4"><button type="submit" class="btn btn-red px-4"><i class="bi bi-check2-circle me-2"></i>Simpan produk</button><a href="{{ route('seller.dashboard') }}" class="btn btn-light border rounded-3 px-4">Batal</a></div>
</form></div>
@endsection
@push('scripts')<script>document.body.dataset.maxImages='{{ \App\Models\Product::MAX_IMAGES }}'</script><script src="{{ asset('js/product-form.js') }}?v=2"></script>@endpush
