<x-guest-layout>
    <h1 class="h4 fw-bold mb-1 display-font">Selamat datang kembali 👋</h1>
    <p class="text-secondary small mb-4">Masuk untuk berbelanja atau mengelola tokomu.</p>
    @if(session('status'))<div class="alert alert-success small">{{ session('status') }}</div>@endif
    <form method="POST" action="{{ route('login') }}" data-loading>@csrf
        <div class="mb-3"><label class="form-label" for="email">Email atau nomor HP</label><input id="email" name="email" type="text" inputmode="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" placeholder="nama@email.com atau 08..." required autofocus autocomplete="username">@error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <div class="mb-3"><label class="form-label" for="password">Password</label><div class="input-group"><input id="password" name="password" type="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="current-password"><button class="btn btn-outline-secondary" type="button" onclick="const i=document.getElementById('password');i.type=i.type==='password'?'text':'password';this.firstElementChild.classList.toggle('bi-eye-slash')" aria-label="Tampilkan password"><i class="bi bi-eye"></i></button>@error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror</div></div>
        <div class="d-flex justify-content-between align-items-center mb-4"><div class="form-check"><input class="form-check-input" type="checkbox" name="remember" id="remember_me"><label class="form-check-label small" for="remember_me">Ingat saya</label></div>@if(Route::has('password.request'))<a class="small text-red text-decoration-none" href="{{ route('password.request') }}">Lupa password?</a>@endif</div>
        <button type="submit" class="btn btn-red w-100 py-2">Masuk</button>
    </form>
    @include('auth._google-button')
    <p class="text-center small text-secondary mt-4 mb-0">Belum punya akun? <a href="{{ route('register') }}" class="text-red fw-bold text-decoration-none">Daftar</a></p>
</x-guest-layout>
