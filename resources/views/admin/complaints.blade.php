@extends('layouts.marketplace')
@section('title', 'Komplain')
@section('heading', 'Komplain & Retur')
@section('sidebar') @include('admin._sidebar') @endsection

@section('content')
<div class="d-flex flex-wrap gap-2 mb-3">
    <a class="btn btn-sm {{ !$status ? 'btn-red' : 'btn-outline-secondary' }}" href="{{ route('admin.complaints') }}">Semua</a>
    @foreach(\App\Models\OrderComplaint::STATUSES as $st)
        <a class="btn btn-sm {{ $status === $st ? 'btn-red' : 'btn-outline-secondary' }}" href="{{ route('admin.complaints', ['status' => $st]) }}">{{ $st }}</a>
    @endforeach
</div>
@forelse($complaints as $c)
<div class="content-card mb-3">
    <div class="d-flex flex-wrap justify-content-between gap-2">
        <div><strong>#{{ $c->id }} · {{ $c->jenis_label }}</strong>
            <div class="small text-secondary">Pesanan #{{ $c->order_id }} · {{ $c->order->product->nama_produk ?? 'Produk' }} · Rp {{ number_format($c->order->total_harga, 0, ',', '.') }}</div>
            <div class="small text-secondary">Pembeli: {{ $c->user->name }} · Penjual: {{ $c->order->product?->seller?->nama_tampil ?? '–' }} · {{ $c->created_at->format('d M Y H:i') }}</div></div>
        <span class="badge align-self-start {{ $c->isOpen() ? 'text-bg-warning' : ($c->status === 'Disetujui' ? 'text-bg-success' : 'text-bg-secondary') }}">{{ $c->status }}</span>
    </div>
    <p class="mt-3 mb-3" style="white-space:pre-line">{{ $c->deskripsi }}</p>
    @if(count($c->foto_urls))<div class="d-flex flex-wrap gap-2 mb-3">@foreach($c->foto_urls as $u)<a href="{{ $u }}" target="_blank" rel="noopener"><img src="{{ $u }}" alt="Bukti komplain" style="height:90px;width:90px;object-fit:cover;border-radius:10px"></a>@endforeach</div>@endif
    <form method="POST" action="{{ route('admin.complaints.resolve', $c) }}" class="row g-2">@csrf @method('PATCH')
        <div class="col-md-3"><select name="status" class="form-select">@foreach(\App\Models\OrderComplaint::STATUSES as $st)<option @selected($c->status === $st)>{{ $st }}</option>@endforeach</select></div>
        <div class="col-md-7"><input name="catatan_admin" class="form-control @error('catatan_admin') is-invalid @enderror" maxlength="2000" value="{{ old('catatan_admin', $c->catatan_admin) }}" placeholder="Catatan keputusan (wajib saat Disetujui/Ditolak)">@error('catatan_admin')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <div class="col-md-2"><button class="btn btn-red w-100">Simpan</button></div>
    </form>
</div>
@empty
    <div class="content-card text-center text-secondary py-5">Belum ada komplain.</div>
@endforelse
{{ $complaints->links() }}
@endsection
