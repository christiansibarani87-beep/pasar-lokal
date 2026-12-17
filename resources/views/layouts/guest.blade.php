<!DOCTYPE html>
<html lang="id" data-bs-theme="light"><head>
@include('partials.head')
<title>{{ config('app.name', 'PasarLokal') }}</title>
</head><body>
<div class="auth-wrap">
    <div class="position-fixed top-0 end-0 p-3">@include('partials.theme-toggle')</div>
    <div style="width:100%;max-width:460px">
        <div class="text-center mb-4"><x-pasar-logo /></div>
        <div class="auth-card">{{ $slot }}</div>
        <p class="text-center small text-secondary mt-3"><a href="{{ route('products.index') }}" class="text-decoration-none text-red"><i class="bi bi-arrow-left"></i> Kembali ke marketplace</a></p>
    </div>
</div>
@include('partials.flash')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/pasarlokal.js') }}?v=2"></script>
</body></html>
