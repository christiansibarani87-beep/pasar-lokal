<x-guest-layout>
    <h1 class="h4 fw-bold mb-1 display-font">Lupa password?</h1>
    <p class="text-secondary small mb-4">Masukkan email akunmu dan kami kirim tautan untuk membuat password baru.</p>
    @if(session('status'))<div class="alert alert-success small">{{ session('status') }}</div>@endif
    <form method="POST" action="{{ route('password.email') }}" data-loading>@csrf
        <div class="mb-4"><label class="form-label" for="email">Email</label><input id="email" name="email" type="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" required autofocus>@error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <button type="submit" class="btn btn-red w-100 py-2">Kirim tautan reset</button>
    </form>
    <p class="text-center small mt-4 mb-0"><a href="{{ route('login') }}" class="text-red text-decoration-none">Kembali masuk</a></p>
</x-guest-layout>
