<x-guest-layout>
    <h1 class="h4 fw-bold mb-4 display-font">Buat password baru</h1>
    <form method="POST" action="{{ route('password.store') }}" data-loading>@csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <div class="mb-3"><label class="form-label" for="email">Email</label><input id="email" name="email" type="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $request->email) }}" required autofocus autocomplete="username">@error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <div class="mb-3"><label class="form-label" for="password">Password baru</label><input id="password" name="password" type="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="new-password">@error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <div class="mb-4"><label class="form-label" for="password_confirmation">Konfirmasi password</label><input id="password_confirmation" name="password_confirmation" type="password" class="form-control" required autocomplete="new-password"></div>
        <button type="submit" class="btn btn-red w-100 py-2">Simpan password</button>
    </form>
</x-guest-layout>
