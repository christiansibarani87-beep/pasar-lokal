@props(['light' => false, 'compact' => false])
<a href="{{ route('products.index') }}" {{ $attributes->merge(['class' => 'pasar-brand']) }} aria-label="PasarLokal - Beranda">
    <span class="pasar-brand-mark">
        <svg viewBox="0 0 48 48" role="img" aria-label="Logo PasarLokal" xmlns="http://www.w3.org/2000/svg">
            <rect x="2" y="2" width="44" height="44" rx="14" fill="currentColor"/>
            <path d="M12 20h24l-2 17H14l-2-17Z" fill="#fff" opacity=".98"/>
            <path d="M16 20a8 8 0 0 1 16 0" fill="none" stroke="#fff" stroke-width="3.2" stroke-linecap="round"/>
            <path d="M24 31c-5-1-7-5-6-9 5 0 8 3 8 7 1-5 4-7 8-7 0 5-3 9-9 9v3h-2v-3Z" fill="#B91C35"/>
        </svg>
    </span>
    @unless($compact)
        <span class="pasar-brand-copy"><strong>Pasar<span>Lokal</span></strong><small>Temukan karya, dukung daerah</small></span>
    @endunless
</a>
