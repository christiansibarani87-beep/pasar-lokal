@extends('layouts.marketplace')
@section('title', 'Favorit')
@section('heading', 'Produk Favorit')

@section('content')
<div class="row g-3 g-xl-4">
@forelse($products as $product)
    <div class="col-6 col-md-4 col-xl-3">@include('products._card')</div>
@empty
    <div class="col-12"><div class="empty-state"><div class="display-4 mb-2 text-red"><i class="bi bi-heart"></i></div><h5 class="fw-bold">Belum ada favorit</h5><p class="text-secondary mb-3">Tekan ikon hati pada produk untuk menyimpannya di sini.</p><a href="{{ route('products.index') }}" class="btn btn-red">Jelajahi produk</a></div></div>
@endforelse
</div>
<div class="mt-4">{{ $products->links() }}</div>
@endsection
