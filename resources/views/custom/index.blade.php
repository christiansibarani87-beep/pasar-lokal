@extends('layouts.marketplace')
@php($isSeller = auth()->user()->role === 'seller')
@section('title', 'Permintaan Khusus')
@section('heading', 'Permintaan Pesanan Khusus')

@section('content')
@forelse($requests as $r)
<div class="content-card mb-3">
    <div class="d-flex flex-wrap justify-content-between gap-2">
        <div><strong>#{{ $r->id }} · {{ $r->product->nama_produk ?? 'Produk' }}</strong>
            <div class="small text-secondary">{{ $isSeller ? 'Pembeli: '.$r->buyer->name : 'Penjual: '.($r->seller->nama_tampil ?? '–') }} · {{ $r->jumlah }} pcs @if($r->budget) · budget Rp {{ number_format($r->budget, 0, ',', '.') }}/pcs @endif · {{ $r->created_at->format('d M Y') }}</div></div>
        <span class="badge text-bg-{{ $r->status_color }} align-self-start">{{ $r->status }}@if($r->status === 'Ditawar' && $r->isExpired()) (kedaluwarsa)@endif</span>
    </div>
    <p class="my-3" style="white-space:pre-line">{{ $r->deskripsi }}</p>

    @if($r->harga_satuan)
    <div class="p-3 rounded-3 mb-3" style="background:var(--red-soft)">
        <strong>Penawaran:</strong> Rp {{ number_format($r->harga_satuan, 0, ',', '.') }} × {{ $r->jumlah }} = <strong>Rp {{ number_format($r->total, 0, ',', '.') }}</strong> · pengerjaan ±{{ $r->hari_pengerjaan }} hari
        @if($r->expires_at && in_array($r->status, ['Ditawar', 'Disetujui'], true))<small class="text-secondary"> · berlaku s.d. {{ $r->expires_at->format('d M Y') }}</small>@endif
        @if($r->catatan_penjual)<div class="small mt-1" style="white-space:pre-line">{{ $r->catatan_penjual }}</div>@endif
    </div>
    @elseif($r->status === 'Ditolak' && $r->catatan_penjual)
    <div class="small text-secondary mb-3">Alasan penjual: {{ $r->catatan_penjual }}</div>
    @endif

    <div class="d-flex flex-wrap gap-2 align-items-start">
    @if($isSeller && in_array($r->status, ['Diminta', 'Ditawar'], true))
        <form method="POST" action="{{ route('custom.quote', $r) }}" class="row g-2 flex-grow-1">@csrf @method('PATCH')
            <div class="col-md-3"><input type="number" name="harga_satuan" min="1000" required class="form-control form-control-sm" placeholder="Harga per pcs (Rp)" value="{{ $r->harga_satuan ? (int) $r->harga_satuan : '' }}"></div>
            <div class="col-md-2"><input type="number" name="hari_pengerjaan" min="1" max="180" required class="form-control form-control-sm" placeholder="Hari" value="{{ $r->hari_pengerjaan }}"></div>
            <div class="col-md-5"><input name="catatan_penjual" maxlength="1000" class="form-control form-control-sm" placeholder="Catatan (opsional)"></div>
            <div class="col-md-2"><button class="btn btn-sm btn-red w-100">{{ $r->status === 'Ditawar' ? 'Revisi' : 'Tawarkan' }}</button></div>
        </form>
        <form method="POST" action="{{ route('custom.reject', $r) }}" class="d-flex gap-2">@csrf @method('PATCH')<input name="catatan_penjual" required maxlength="1000" class="form-control form-control-sm" placeholder="Alasan menolak"><button class="btn btn-sm btn-outline-secondary">Tolak</button></form>
    @endif
    @if(!$isSeller)
        @if($r->isQuoted())<form method="POST" action="{{ route('custom.accept', $r) }}">@csrf @method('PATCH')<button class="btn btn-sm btn-red"><i class="bi bi-check2-circle me-1"></i>Setujui & checkout</button></form>@endif
        @if($r->isReadyForCheckout())<a class="btn btn-sm btn-red" href="{{ route('orders.create', ['id' => $r->product_id, 'permintaan' => $r->id]) }}"><i class="bi bi-bag-check me-1"></i>Lanjut checkout</a>@endif
        @if(in_array($r->status, ['Diminta', 'Ditawar', 'Disetujui'], true) && !$r->order_id)<form method="POST" action="{{ route('custom.cancel', $r) }}" onsubmit="return confirm('Batalkan permintaan ini?')">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-secondary">Batalkan</button></form>@endif
    @endif
    <a class="btn btn-sm btn-outline-secondary" href="{{ route('chat.start', $r->product_id) }}" @if($isSeller) hidden @endif><i class="bi bi-chat-dots me-1"></i>Chat</a>
    @if($isSeller)<a class="btn btn-sm btn-outline-secondary" href="{{ route('chat.index') }}"><i class="bi bi-chat-dots me-1"></i>Chat</a>@endif
    </div>
</div>
@empty
    <div class="content-card text-center text-secondary py-5"><div class="fs-1 text-red"><i class="bi bi-brush"></i></div>Belum ada permintaan pesanan khusus.@if(!$isSeller)<div class="mt-2 small">Buka halaman produk lalu tekan <strong>Pesan khusus</strong>.</div>@endif</div>
@endforelse
{{ $requests->links() }}
@endsection
