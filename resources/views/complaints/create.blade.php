@extends('layouts.marketplace')
@section('title', 'Ajukan Komplain')
@section('heading', 'Ajukan Komplain / Retur')

@section('content')
<div class="content-card" style="max-width:720px">
    <h5 class="fw-bold">Pesanan #{{ $order->id }} · {{ $order->produk_label }}</h5>
    <p class="text-secondary small">Jelaskan masalahnya sejelas mungkin. Tim PasarLokal akan meninjau dan memberi keputusan. Komplain dapat diajukan paling lambat {{ \App\Models\OrderComplaint::WINDOW_DAYS }} hari setelah pesanan selesai.</p>
    <form method="POST" action="{{ route('complaints.store', $order) }}" enctype="multipart/form-data" data-loading>@csrf
        <div class="mb-3"><label class="form-label" for="jenis">Jenis masalah *</label>
            <select id="jenis" name="jenis" class="form-select @error('jenis') is-invalid @enderror" required><option value="">Pilih jenis masalah</option>@foreach(\App\Models\OrderComplaint::JENIS as $k => $label)<option value="{{ $k }}" @selected(old('jenis') === $k)>{{ $label }}</option>@endforeach</select>
            @error('jenis')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <div class="mb-3"><label class="form-label" for="deskripsi">Ceritakan masalahnya *</label>
            <textarea id="deskripsi" name="deskripsi" rows="5" minlength="20" maxlength="2000" class="form-control @error('deskripsi') is-invalid @enderror" required placeholder="Minimal 20 karakter. Contoh: kemasan penyok dan gelas pecah saat dibuka.">{{ old('deskripsi') }}</textarea>
            @error('deskripsi')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <div class="mb-3"><label class="form-label" for="foto">Foto bukti <span class="text-secondary fw-normal">(opsional, maks. {{ \App\Models\OrderComplaint::MAX_PHOTOS }} foto)</span></label>
            <input id="foto" type="file" name="foto[]" accept="image/png,image/jpeg,image/webp" multiple class="form-control @error('foto') is-invalid @enderror @error('foto.*') is-invalid @enderror">
            @error('foto')<div class="invalid-feedback">{{ $message }}</div>@enderror @error('foto.*')<div class="invalid-feedback">{{ $message }}</div>@enderror
            <div class="form-text">Foto kerusakan atau kondisi barang mempercepat keputusan.</div></div>
        <div class="d-flex gap-2"><button class="btn btn-red">Kirim komplain</button><a href="{{ route('orders.index') }}" class="btn btn-outline-secondary">Batal</a></div>
    </form>
</div>
@endsection
