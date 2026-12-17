@extends('layouts.marketplace')
@section('title', 'Voucher Toko')
@section('heading', 'Voucher Toko')

@section('content')
<div class="row g-4">
    <div class="col-lg-5">
        <div class="content-card">
            <h5 class="fw-bold">Buat voucher</h5>
            <p class="small text-secondary">Voucher berlaku untuk semua produk tokomu dan <strong>ditanggung toko</strong> (pendapatan pesanan berkurang sebesar potongan). Satu pembeli dapat memakainya satu kali.</p>
            <form method="POST" action="{{ route('vouchers.store') }}">@csrf
                <div class="mb-3"><label class="form-label" for="kode">Kode *</label><input id="kode" name="kode" value="{{ old('kode') }}" maxlength="40" required class="form-control text-uppercase @error('kode') is-invalid @enderror" placeholder="Contoh: TOBA10">@error('kode')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="mb-3"><label class="form-label" for="tipe">Jenis *</label><select id="tipe" name="tipe" class="form-select">@foreach(\App\Models\Voucher::TIPE as $k => $l)<option value="{{ $k }}" @selected(old('tipe') === $k)>{{ $l }}</option>@endforeach</select></div>
                <div class="mb-3"><label class="form-label" for="nilai">Nilai * <small class="text-secondary fw-normal">(% untuk diskon persen, Rp untuk lainnya)</small></label><input id="nilai" type="number" step="any" min="1" name="nilai" value="{{ old('nilai') }}" required class="form-control @error('nilai') is-invalid @enderror">@error('nilai')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="row g-2 mb-3">
                    <div class="col-6"><label class="form-label" for="min_belanja">Min. belanja (Rp)</label><input id="min_belanja" type="number" min="0" name="min_belanja" value="{{ old('min_belanja') }}" class="form-control"></div>
                    <div class="col-6"><label class="form-label" for="maks_potongan">Maks. potongan (Rp)</label><input id="maks_potongan" type="number" min="1" name="maks_potongan" value="{{ old('maks_potongan') }}" class="form-control" placeholder="khusus persen"></div>
                </div>
                <div class="mb-3"><label class="form-label" for="kuota">Kuota pemakaian <small class="text-secondary fw-normal">(kosong = tanpa batas)</small></label><input id="kuota" type="number" min="1" name="kuota" value="{{ old('kuota') }}" class="form-control"></div>
                <div class="row g-2 mb-3">
                    <div class="col-6"><label class="form-label" for="mulai_at">Mulai</label><input id="mulai_at" type="date" name="mulai_at" value="{{ old('mulai_at') }}" class="form-control"></div>
                    <div class="col-6"><label class="form-label" for="berakhir_at">Berakhir</label><input id="berakhir_at" type="date" name="berakhir_at" value="{{ old('berakhir_at') }}" class="form-control @error('berakhir_at') is-invalid @enderror">@error('berakhir_at')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                </div>
                <button class="btn btn-red w-100">Simpan voucher</button>
            </form>
        </div>
    </div>
    <div class="col-lg-7">
        @forelse($vouchers as $v)
        <div class="content-card mb-3">
            <div class="d-flex justify-content-between gap-2"><div><strong class="font-monospace">{{ $v->kode }}</strong> <span class="badge {{ $v->aktif ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $v->aktif ? 'Aktif' : 'Nonaktif' }}</span>
                <div class="small text-secondary">{{ \App\Models\Voucher::TIPE[$v->tipe] }}: {{ $v->label }}@if($v->min_belanja > 0) · min. Rp {{ number_format($v->min_belanja, 0, ',', '.') }}@endif</div>
                <div class="small text-secondary">Dipakai {{ $v->dipakai }}{{ $v->kuota ? ' / '.$v->kuota : '' }}@if($v->berakhir_at) · berakhir {{ $v->berakhir_at->format('d M Y') }}@endif</div></div>
                <div class="d-flex gap-1 align-self-start">
                    <form method="POST" action="{{ route('vouchers.toggle', $v) }}">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-secondary">{{ $v->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
                    <form method="POST" action="{{ route('vouchers.destroy', $v) }}" onsubmit="return confirm('Hapus voucher ini?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Hapus</button></form>
                </div></div>
        </div>
        @empty
            <div class="content-card text-center text-secondary py-5">Belum ada voucher.</div>
        @endforelse
    </div>
</div>
@endsection
