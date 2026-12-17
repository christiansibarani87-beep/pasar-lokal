@extends('layouts.marketplace')
@section('title', 'Kelola Produk')
@section('heading', 'Kelola Produk')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="display-font fw-bold mb-1">Produk saya</h4>
        <p class="text-secondary mb-0">Tambah, ubah, arsipkan, atau hapus produk tokomu.</p>
    </div>
    <a href="{{ route('products.create') }}" class="btn btn-red"><i class="bi bi-plus-lg me-1"></i>Tambah produk</a>
</div>

<div class="content-card">
    {{-- Pencarian --}}
    <form method="GET" action="{{ route('seller.products.index') }}" class="row g-2 align-items-center mb-3" role="search">
        <div class="col-12 col-md">
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="search" name="q" value="{{ $q }}" class="form-control" maxlength="100"
                       placeholder="Cari nama produk, daerah, atau kategori..." aria-label="Cari produk">
            </div>
        </div>
        <div class="col-6 col-md-3">
            <select name="status" class="form-select" aria-label="Filter status">
                <option value="">Semua status</option>
                <option value="aktif" @selected($status === 'aktif')>Aktif</option>
                <option value="nonaktif" @selected($status === 'nonaktif')>Nonaktif</option>
            </select>
        </div>
        <div class="col-6 col-md-auto d-flex gap-2">
            <button class="btn btn-red px-4">Cari</button>
            @if($q !== '' || $status)
                <a href="{{ route('seller.products.index') }}" class="btn btn-outline-secondary">Reset</a>
            @endif
        </div>
    </form>

    <div class="small text-secondary mb-2">
        Menampilkan <strong class="text-body">{{ $products->firstItem() ?? 0 }}–{{ $products->lastItem() ?? 0 }}</strong>
        dari <strong class="text-body">{{ $products->total() }}</strong> produk
        @if($q !== '') untuk “{{ $q }}” @endif
    </div>

    {{-- Tabel --}}
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr><th>Produk</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Status</th><th style="min-width:150px">Aksi</th></tr>
            </thead>
            <tbody>
            @forelse($products as $product)
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <img src="{{ $product->gambar_url }}" alt="" style="width:44px;height:44px;border-radius:10px;object-fit:cover">
                            <div>
                                <a href="{{ route('products.show', $product->id) }}" class="text-decoration-none fw-bold text-body">{{ $product->nama_produk }}</a>
                                <div class="small text-secondary">{{ $product->asal_daerah }}@if($product->variants_count) · {{ $product->variants_count }} varian @endif</div>
                            </div>
                        </div>
                    </td>
                    <td>{{ $product->category->nama_kategori ?? '–' }}</td>
                    <td>@if($product->variants_count)<small class="text-secondary">mulai </small>@endif Rp {{ number_format($product->harga, 0, ',', '.') }}</td>
                    <td>
                        @if($product->stok < 1)<span class="badge text-bg-danger">Habis</span>
                        @elseif($product->stok <= \App\Http\Controllers\SellerDashboardController::LOW_STOCK)<span class="badge text-bg-warning">{{ $product->stok }}</span>
                        @else{{ $product->stok }}@endif
                    </td>
                    <td>
                        <form method="POST" action="{{ route('products.archive', $product->id) }}">@csrf
                            <button class="switch-btn {{ $product->is_active ? 'on' : '' }}" role="switch" aria-checked="{{ $product->is_active ? 'true' : 'false' }}"
                                    title="Klik untuk {{ $product->is_active ? 'menyembunyikan' : 'menampilkan' }} produk"><span class="track"></span>{{ $product->is_active ? 'Aktif' : 'Nonaktif' }}</button>
                        </form>
                    </td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="{{ route('products.edit', $product->id) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                            <form action="{{ route('products.destroy', $product->id) }}" method="POST"
                                  onsubmit="return confirm('{{ $product->orders_count ? 'Produk ini punya riwayat pesanan, sehingga akan diarsipkan (bukan dihapus). Lanjutkan?' : 'Hapus produk ini secara permanen?' }}')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">{{ $product->orders_count ? 'Arsipkan' : 'Hapus' }}</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-secondary py-5">
                    @if($q !== '' || $status)
                        Tidak ada produk yang cocok. <a href="{{ route('seller.products.index') }}" class="text-red">Tampilkan semua</a>.
                    @else
                        Belum ada produk. <a href="{{ route('products.create') }}" class="text-red">Tambah produk pertamamu</a>.
                    @endif
                </td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4 d-flex justify-content-center">{{ $products->links('pagination::bootstrap-5') }}</div>
</div>
@endsection
