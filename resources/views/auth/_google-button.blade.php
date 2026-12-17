@if(filled(config('services.google.client_id')) && filled(config('services.google.client_secret')))
    <div class="d-flex align-items-center my-3"><hr class="flex-grow-1 m-0"><span class="px-2 small text-secondary">atau</span><hr class="flex-grow-1 m-0"></div>
    <a href="{{ route('auth.google') }}" class="btn btn-outline-secondary w-100 py-2"><i class="bi bi-google me-2"></i>Lanjutkan dengan Google</a>
@endif
