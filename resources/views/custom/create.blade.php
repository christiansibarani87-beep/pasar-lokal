@extends('layouts.marketplace')
@section('title', 'Pesanan Khusus')
@section('heading', 'Minta Pesanan Khusus')

@section('content')
<div class="content-card" style="max-width:720px">
    <div class="d-flex gap-3 mb-3"><img src="{{ $product->gambar_url }}" alt="" style="width:72px;height:72px;object-fit:cover;border-radius:12px"><div><strong class="d-block">{{ $product->nama_produk }}</strong><small class="text-secondary">{{ $product->seller?->nama_tampil ?? $product->nama_penjual }} · harga standar Rp {{ number_format($product->harga, 0, ',', '.') }}</small></div></div>
    <p class="text-secondary small">Ceritakan karya yang kamu inginkan (ukuran, motif, warna, bahan). Penjual akan membalas dengan harga dan waktu pengerjaan. Kamu bebas menerima atau menolak penawarannya.</p>
    <form method="POST" action="{{ route('custom.store', $product->id) }}" data-loading>@csrf
        <div class="mb-3"><label class="form-label" for="deskripsi">Permintaanmu *</label>
            <textarea id="deskripsi" name="deskripsi" rows="5" minlength="20" maxlength="2000" required class="form-control @error('deskripsi') is-invalid @enderror" placeholder="Contoh: Ulos ukuran 180×70 cm, dominan merah-hitam, motif sadum, untuk hadiah pernikahan.">{{ old('deskripsi') }}</textarea>
            @error('deskripsi')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <div class="row g-3 mb-3">
            <div class="col-md-4"><label class="form-label" for="jumlah">Jumlah *</label><input id="jumlah" type="number" name="jumlah" min="1" max="1000" value="{{ old('jumlah', 1) }}" required class="form-control @error('jumlah') is-invalid @enderror">@error('jumlah')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-md-8"><label class="form-label" for="budget">Perkiraan budget per pcs <span class="text-secondary fw-normal">(opsional)</span></label><div class="input-group"><span class="input-group-text">Rp</span><input id="budget" type="number" name="budget" min="0" value="{{ old('budget') }}" class="form-control @error('budget') is-invalid @enderror"></div>@error('budget')<div class="text-danger small">{{ $message }}</div>@enderror</div>
        </div>
        <div class="d-flex gap-2"><button class="btn btn-red">Kirim permintaan</button><a href="{{ route('products.show', $product->id) }}" class="btn btn-outline-secondary">Batal</a></div>
    </form>
</div>
@endsection
