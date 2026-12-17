<x-guest-layout>
    <h1 class="h4 fw-bold mb-1 display-font">Buat akun PasarLokal</h1>
    <p class="text-secondary small mb-4">Belanja produk lokal atau mulai berjualan.</p>
    <form method="POST" action="{{ route('register') }}" data-loading>@csrf
        <div class="mb-3"><label class="form-label" for="name">Nama Lengkap</label><input id="name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" required autofocus autocomplete="name">@error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <div class="mb-3"><label class="form-label" for="email">Email</label><input id="email" name="email" type="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" required autocomplete="username">@error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <div class="mb-3"><label class="form-label d-block">Daftar sebagai</label>
            <div class="row g-2">
                <div class="col-6"><input type="radio" class="btn-check" name="role" id="r-buyer" value="buyer" @checked(old('role','buyer')==='buyer')><label class="btn btn-outline-red w-100 py-3" for="r-buyer"><i class="bi bi-bag-heart d-block fs-4"></i>Pembeli</label></div>
                <div class="col-6"><input type="radio" class="btn-check" name="role" id="r-seller" value="seller" @checked(old('role')==='seller')><label class="btn btn-outline-red w-100 py-3" for="r-seller"><i class="bi bi-shop d-block fs-4"></i>Penjual</label></div>
            </div>@error('role')<div class="text-danger small mt-1">{{ $message }}</div>@enderror</div>
        <div class="mb-3"><label class="form-label" for="whatsapp_phone">Nomor WhatsApp <span class="text-secondary fw-normal">(opsional, format 08..., bisa dipakai untuk login)</span></label><input id="whatsapp_phone" name="whatsapp_phone" type="tel" maxlength="20" class="form-control @error('whatsapp_phone') is-invalid @enderror" value="{{ old('whatsapp_phone') }}">@error('whatsapp_phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
            <div class="form-check mt-2"><input class="form-check-input" type="checkbox" name="whatsapp_opt_in" value="1" id="wa_opt" @checked(old('whatsapp_opt_in'))><label class="form-check-label small text-secondary" for="wa_opt">Saya bersedia menerima notifikasi transaksi melalui WhatsApp.</label></div></div>
        <div class="mb-3"><label class="form-label" for="password">Password</label><input id="password" name="password" type="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="new-password">@error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <div class="mb-4"><label class="form-label" for="password_confirmation">Konfirmasi Password</label><input id="password_confirmation" name="password_confirmation" type="password" class="form-control" required autocomplete="new-password"></div>
        <button type="submit" class="btn btn-red w-100 py-2">Daftar</button>
    </form>
    @include('auth._google-button')
    <p class="text-center small text-secondary mt-4 mb-0">Sudah punya akun? <a href="{{ route('login') }}" class="text-red fw-bold text-decoration-none">Masuk</a></p>
</x-guest-layout>
