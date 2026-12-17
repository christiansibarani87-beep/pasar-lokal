@extends('layouts.marketplace')
@section('title', 'Penjual')
@section('heading', 'Verifikasi Penjual')
@section('sidebar') @include('admin._sidebar') @endsection

@section('content')
<form class="row g-2 mb-3" method="GET">
    <div class="col-md-5"><input name="q" value="{{ $q }}" class="form-control" placeholder="Cari nama, toko, atau email..."></div>
    <div class="col-md-3"><select name="status" class="form-select" onchange="this.form.submit()"><option value="">Semua status</option><option value="verified" @selected(request('status')==='verified')>Terverifikasi</option><option value="unverified" @selected(request('status')==='unverified')>Belum diverifikasi</option></select></div>
    <div class="col-auto"><button class="btn btn-red">Cari</button></div>
</form>
<div class="content-card p-0 table-responsive">
<table class="table align-middle mb-0">
    <thead><tr><th>Toko</th><th>Lokasi</th><th>Legalitas usaha</th><th class="text-center">Produk</th><th class="text-end">Aksi</th></tr></thead>
    <tbody>
    @forelse($sellers as $s)
        <tr>
            <td><a href="{{ route('sellers.show', $s->id) }}" target="_blank" class="fw-semibold text-decoration-none">{{ $s->nama_tampil }}</a> @if($s->verified_at)<span class="badge text-bg-success"><i class="bi bi-patch-check-fill"></i> Terverifikasi</span>@endif<div class="small text-secondary">{{ $s->email }}</div></td>
            <td class="small">{{ $s->lokasi ?: '–' }}</td>
            <td class="small">{{ $s->legalitas_usaha ?: '–' }}</td>
            <td class="text-center">{{ $s->products_count }}</td>
            <td class="text-end"><form method="POST" action="{{ route('admin.sellers.verify', $s) }}">@csrf @method('PATCH')<button class="btn btn-sm {{ $s->verified_at ? 'btn-outline-secondary' : 'btn-red' }}">{{ $s->verified_at ? 'Cabut verifikasi' : 'Verifikasi' }}</button></form></td>
        </tr>
    @empty
        <tr><td colspan="5" class="text-center text-secondary py-4">Tidak ada penjual.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
<div class="mt-3">{{ $sellers->links() }}</div>
@endsection
