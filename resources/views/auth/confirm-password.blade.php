<x-guest-layout>
    <h1 class="h4 fw-bold mb-1 display-font">Konfirmasi password</h1>
    <p class="text-secondary small mb-4">Area aman. Masukkan password untuk melanjutkan.</p>
    <form method="POST" action="{{ route('password.confirm') }}" data-loading>@csrf
        <div class="mb-4"><label class="form-label" for="password">Password</label><input id="password" name="password" type="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="current-password">@error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <button type="submit" class="btn btn-red w-100 py-2">Konfirmasi</button>
    </form>
</x-guest-layout>
