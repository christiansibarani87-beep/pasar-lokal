<div class="d-flex {{ $mine ? 'justify-content-end' : 'justify-content-start' }}">
    <div style="max-width:78%;{{ $mine ? 'background:var(--red)' : '' }}" class="px-3 py-2 rounded-3 {{ $mine ? 'text-white' : 'border' }}">
        @if($m->product)<div class="small opacity-75 mb-1"><i class="bi bi-box-seam me-1"></i><a class="{{ $mine ? 'text-white' : 'text-red' }}" href="{{ route('products.show', $m->product_id) }}">{{ $m->product->nama_produk }}</a></div>@endif
        <div style="white-space:pre-line">{{ $m->body }}</div>
        <div class="small opacity-75 text-end mt-1">{{ $m->created_at->format('d M H:i') }}</div>
    </div>
</div>
