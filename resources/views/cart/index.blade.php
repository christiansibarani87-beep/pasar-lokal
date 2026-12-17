@extends('layouts.public')
@section('title', 'Keranjang Belanja')

@section('content')
<div class="container py-4">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
        <div>
            <div class="text-secondary small">PasarLokal / Keranjang</div>
            <h1 class="h3 fw-bold mb-1"><i class="bi bi-cart3 me-2 text-danger"></i>Keranjang Belanja</h1>
            <p class="text-secondary mb-0">Periksa beberapa produk sebelum membuat pesanan.</p>
        </div>
        <a href="{{ route('products.index') }}" class="btn btn-outline-danger rounded-pill"><i class="bi bi-arrow-left me-1"></i>Lanjut belanja</a>
    </div>

    @if($items->isEmpty())
        <div class="panel text-center p-5">
            <div class="display-3 text-secondary mb-3"><i class="bi bi-cart-x"></i></div>
            <h4>Keranjang masih kosong</h4>
            <p class="text-secondary">Tambahkan produk yang ingin dibeli dari marketplace.</p>
            <a href="{{ route('products.index') }}" class="btn btn-danger rounded-pill px-4">Jelajahi produk</a>
        </div>
    @else
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="panel p-3 p-md-4">
                    @foreach($items as $item)
                    <div class="d-flex gap-3 py-3 {{ !$loop->last ? 'border-bottom' : '' }}">
                        <img src="{{ $item['product']->gambar_url }}" alt="{{ $item['product']->nama_produk }}"
                             style="width:104px;height:104px;object-fit:cover;border-radius:14px"
                             onerror="this.src='https://placehold.co/200x200?text=Produk'">
                        <div class="flex-grow-1 min-w-0">
                            <a href="{{ route('products.show', $item['product']->id) }}" class="fw-bold text-decoration-none text-body">{{ $item['product']->nama_produk }}</a>
                            <div class="small text-secondary">{{ $item['product']->seller?->nama_tampil ?? $item['product']->nama_penjual }}</div>
                            @if($item['variant'])
                                <div class="small text-secondary">Varian: {{ $item['variant']->label }}</div>
                            @endif
                            <div class="text-danger fw-bold mt-1">Rp {{ number_format($item['price'],0,',','.') }}</div>
                            <div class="d-flex align-items-center flex-wrap gap-2 mt-2">
                                <form method="POST" action="{{ route('cart.update', $item['key']) }}" class="d-flex align-items-center gap-2">
                                    @csrf @method('PATCH')
                                    <label class="small text-secondary" for="qty-{{ $loop->index }}">Jumlah</label>
                                    <input id="qty-{{ $loop->index }}" type="number" name="quantity" min="1" max="{{ $item['stock'] }}" value="{{ $item['quantity'] }}" class="form-control form-control-sm" style="width:78px">
                                    <button class="btn btn-sm btn-outline-secondary">Perbarui</button>
                                </form>
                                <form method="POST" action="{{ route('cart.remove', $item['key']) }}" onsubmit="return confirm('Hapus produk ini dari keranjang?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-link text-danger text-decoration-none"><i class="bi bi-trash me-1"></i>Hapus</button>
                                </form>
                            </div>
                            @if($item['quantity'] > $item['stock'])
                                <div class="small text-danger mt-1">Stok tersisa {{ $item['stock'] }}. Perbarui jumlah sebelum checkout.</div>
                            @endif
                        </div>
                        <div class="text-end fw-bold d-none d-sm-block">Rp {{ number_format($item['subtotal'],0,',','.') }}</div>
                    </div>
                    @endforeach
                </div>
            </div>

            <div class="col-lg-4">
                <div class="panel p-3 p-md-4 sticky-top" style="top:20px">
                    <h5 class="fw-bold mb-3">Ringkasan belanja</h5>
                    <div class="d-flex justify-content-between mb-2"><span class="text-secondary">{{ $items->sum('quantity') }} barang</span><strong>Rp {{ number_format($total,0,',','.') }}</strong></div>
                    <div class="d-flex justify-content-between border-top pt-3 fs-5"><strong>Total produk</strong><strong class="text-danger">Rp {{ number_format($total,0,',','.') }}</strong></div>
                    <p class="small text-secondary mt-2">Ongkos kirim (jika tersedia) ditangani pada proses checkout produk.</p>
                    <form method="POST" action="{{ route('cart.checkout') }}" class="mt-3">
                        @csrf
                        <label class="form-label fw-semibold">Nomor HP penerima</label>
                        <input name="nomor_hp" value="{{ old('nomor_hp', auth()->user()->whatsapp_phone ?? '') }}" class="form-control mb-3" required maxlength="20" placeholder="08xxxxxxxxxx">
                        @error('nomor_hp')<div class="small text-danger mb-2">{{ $message }}</div>@enderror
                        <label class="form-label fw-semibold">Kota/Kabupaten tujuan</label>
                        <input name="kota_tujuan" value="{{ old('kota_tujuan') }}" class="form-control mb-3" required maxlength="120" placeholder="Contoh: Balige, Kabupaten Toba">
                        <label class="form-label fw-semibold">Alamat lengkap pengiriman</label>
                        <textarea name="alamat" rows="3" class="form-control" required minlength="10" placeholder="Nama jalan, nomor rumah, desa/kelurahan, kecamatan, kabupaten...">{{ old('alamat') }}</textarea>
                        @error('alamat')<div class="small text-danger mb-2">{{ $message }}</div>@enderror
                        <label class="form-label fw-semibold mt-3">Metode pembayaran</label>
                        <select name="payment_method" class="form-select" required>
                            <option value="cod" @selected(old('payment_method') === 'cod')>COD - Bayar saat barang tiba</option>
                            <option value="ewallet" @selected(old('payment_method', app(\App\Services\PaymentService::class)->enabled() ? 'ewallet' : 'cod') === 'ewallet') @disabled(!app(\App\Services\PaymentService::class)->enabled())>E-Wallet / QRIS</option>
                            <option value="bank_transfer" @selected(old('payment_method') === 'bank_transfer') @disabled(!app(\App\Services\PaymentService::class)->enabled())>Transfer Bank / Virtual Account</option>
                        </select>
                        <button class="btn btn-danger w-100 rounded-pill mt-3" onclick="return confirm('Buat pesanan untuk semua produk di keranjang?')">
                            <i class="bi bi-bag-check me-2"></i>Checkout semua produk
                        </button>
                    </form>
                    <div class="small text-secondary mt-3"><i class="bi bi-shield-check me-1"></i>Stok akan diperiksa kembali saat pesanan dibuat.</div>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
