{{-- Aksi cepat penjual untuk satu pesanan --}}
@php
    $next = $order->nextStatus();
    $labels = ['Diproses' => ['Terima pesanan', 'bi-check2'], 'Dikirim' => ['Kirim pesanan', 'bi-truck'], 'Selesai' => ['Tandai selesai', 'bi-check2-all']];
    $blocked = $next === 'Diproses' && $order->payment_method !== 'cod' && config('pasarlokal.payment.required_before_processing') && !$order->isPaid();
@endphp
<div class="d-flex flex-wrap gap-1">
    @if($next === 'Dikirim')
        <button type="button" class="btn btn-sm btn-red" data-bs-toggle="modal" data-bs-target="#shipModal" data-mode="ship" data-action="{{ route('orders.status', $order) }}" data-title="#{{ $order->id }} — {{ $order->produk_label }}" data-kurir="{{ $order->kurir_label }}"><i class="bi bi-truck me-1"></i>Kirim pesanan</button>
    @elseif($next)
        <form method="POST" action="{{ route('orders.status', $order) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="{{ $next }}">
            <button class="btn btn-sm btn-red" @disabled($blocked) @if($blocked) title="Menunggu pembeli membayar" @endif><i class="bi {{ $labels[$next][1] }} me-1"></i>{{ $labels[$next][0] }}</button></form>
    @endif
    @if($order->status === 'Dikirim')
        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#shipModal" data-mode="resi" data-action="{{ route('orders.resi', $order) }}" data-title="#{{ $order->id }} — {{ $order->produk_label }}" data-kurir="{{ $order->kurir_label }}" data-resi="{{ $order->resi }}"><i class="bi bi-upc-scan me-1"></i>{{ $order->resi ? 'Ubah resi' : 'Isi resi' }}</button>
    @endif
    @if($order->canBeCancelledBySeller())
    <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#cancelModal" data-action="{{ route('orders.status', $order) }}" data-title="#{{ $order->id }} — {{ $order->produk_label }}"><i class="bi bi-x-circle me-1"></i>{{ $order->status === 'Menunggu' ? 'Tolak' : 'Batalkan' }}</button>
    @endif
    @if(!$next && !$order->canBeCancelledBySeller() && $order->status !== 'Dikirim')<span class="small text-secondary">Final</span>@endif
</div>
@if($blocked)<div class="small text-secondary mt-1"><i class="bi bi-credit-card"></i> Menunggu pembayaran</div>@endif

<div class="d-flex flex-wrap gap-1 mt-1">
@if($order->canGenerateResi())
    <form method="POST" action="{{ route('orders.resi.generate', $order) }}" data-loading>@csrf
        <button class="btn btn-sm btn-outline-secondary"><i class="bi bi-upc me-1"></i>Buat resi</button></form>
@endif
@if($order->resi)
    <a class="btn btn-sm btn-outline-secondary" href="{{ route('orders.label', ['order' => $order, 'print' => 1]) }}" target="_blank"><i class="bi bi-printer me-1"></i>Cetak resi</a>
    @if($order->hasInternalResi())<span class="small text-secondary align-self-center">Resi internal: {{ $order->resi }}</span>@endif
@endif
</div>
