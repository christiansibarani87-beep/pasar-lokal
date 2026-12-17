{{-- Linimasa pesanan: Menunggu Konfirmasi → Diproses → Dikirim → Selesai / Dibatalkan --}}
@php
    $steps = [
        'Menunggu' => ['Menunggu Konfirmasi', 'bi-hourglass-split', $order->created_at],
        'Diproses' => ['Diproses', 'bi-box-seam', $order->diproses_pada],
        'Dikirim' => ['Dikirim', 'bi-truck', $order->dikirim_pada],
        'Selesai' => ['Selesai', 'bi-check2-circle', $order->selesai_pada],
    ];
    $cancelled = $order->status === 'Dibatalkan';
    $currentIndex = array_search($order->status, \App\Models\Order::FLOW, true);
@endphp
<div class="stepper" role="list" aria-label="Progres pesanan #{{ $order->id }}">
    @foreach($steps as $key => [$label, $icon, $when])
        @php
            $i = array_search($key, \App\Models\Order::FLOW, true);
            // Pada pesanan batal, tahap yang pernah dilalui (Menunggu, dan Diproses bila sempat) tetap ditandai.
            $done = $cancelled ? ($key === 'Menunggu' || ($key === 'Diproses' && $order->diproses_pada)) : $i <= $currentIndex;
            $current = !$cancelled && $i === $currentIndex;
        @endphp
        <div class="st {{ $done ? 'done' : '' }} {{ $current ? 'current' : '' }}" role="listitem">
            <div class="dot"><i class="bi {{ $done ? 'bi-check-lg' : $icon }}"></i></div>
            <div class="lbl">{{ $label }}</div>
            <div class="when">{{ $when && $done ? $when->format('d/m H:i') : '' }}</div>
        </div>
    @endforeach
    @if($cancelled)
        <div class="st cancelled" role="listitem">
            <div class="dot"><i class="bi bi-x-lg"></i></div>
            <div class="lbl">Dibatalkan</div>
            <div class="when">{{ $order->dibatalkan_pada?->format('d/m H:i') }}</div>
        </div>
    @endif
</div>
@if($cancelled)
<div class="cancel-note mt-2"><i class="bi bi-info-circle me-1"></i><strong>Dibatalkan oleh {{ $order->dibatalkan_oleh ?? 'penjual' }}.</strong>
    @if($order->alasan_batal)<span class="d-block text-secondary">Alasan: {{ $order->alasan_batal }}</span>@endif</div>
@endif
