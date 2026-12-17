@extends('layouts.marketplace')
@section('title', 'Produk & Kurasi')
@section('heading', 'Produk & Kurasi')
@section('sidebar') @include('admin._sidebar') @endsection

@section('content')
<form class="row g-2 mb-3" method="GET">
    <div class="col-md-5"><input name="q" value="{{ $q }}" class="form-control" placeholder="Cari produk, daerah, atau penjual..."></div>
    <div class="col-md-3"><select name="status" class="form-select" onchange="this.form.submit()"><option value="">Semua produk</option><option value="featured" @selected(request('status')==='featured')>Pilihan kurasi</option><option value="inactive" @selected(request('status')==='inactive')>Nonaktif</option></select></div>
    <div class="col-auto"><button class="btn btn-red">Cari</button></div>
</form>
<div class="content-card p-0 table-responsive">
<table class="table align-middle mb-0">
    <thead><tr><th>Produk</th><th>Daerah</th><th>Penjual</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
    <tbody>
    @forelse($products as $p)
        <tr>
            <td><a href="{{ route('products.show', $p->id) }}" target="_blank" class="fw-semibold text-decoration-none">{{ $p->nama_produk }}</a><div class="small text-secondary">Rp {{ number_format($p->harga, 0, ',', '.') }} · stok {{ $p->stok }}</div></td>
            <td class="small">{{ $p->asal_daerah }}</td>
            <td class="small">{{ $p->seller?->nama_tampil ?? $p->nama_penjual }}</td>
            <td>@if($p->is_featured)<span class="badge" style="background:var(--red-soft);color:var(--red)"><i class="bi bi-stars"></i> Kurasi</span> @endif<span class="badge {{ $p->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $p->is_active ? 'Tayang' : 'Nonaktif' }}</span></td>
            <td class="text-end"><div class="d-inline-flex gap-1">
                <form method="POST" action="{{ route('admin.products.feature', $p) }}">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-danger">{{ $p->is_featured ? 'Lepas kurasi' : 'Kurasi' }}</button></form>
                <form method="POST" action="{{ route('admin.products.active', $p) }}" onsubmit="return confirm('Ubah status tayang produk ini?')">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-secondary">{{ $p->is_active ? 'Turunkan' : 'Tayangkan' }}</button></form>
            </div></td>
        </tr>
    @empty
        <tr><td colspan="5" class="text-center text-secondary py-4">Tidak ada produk.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
<div class="mt-3">{{ $products->links() }}</div>
@endsection
