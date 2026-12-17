<x-guest-layout>
    <h1 class="h4 fw-bold mb-1 display-font">Hampir selesai 🎉</h1>
    <p class="text-secondary small mb-4">Akun Google <strong>{{ $pending['email'] }}</strong> belum terdaftar. Pilih peranmu untuk membuat akun PasarLokal.</p>
    <form method="POST" action="{{ route('auth.google.store') }}" data-loading>@csrf
        <div class="mb-3"><label class="form-label d-block">Daftar sebagai</label>
            <div class="row g-2">
                <div class="col-6"><input type="radio" class="btn-check" name="role" id="r-buyer" value="buyer" @checked(old('role','buyer')==='buyer')><label class="btn btn-outline-red w-100 py-3" for="r-buyer"><i class="bi bi-bag-heart d-block fs-4"></i>Pembeli</label></div>
                <div class="col-6"><input type="radio" class="btn-check" name="role" id="r-seller" value="seller" @checked(old('role')==='seller')><label class="btn btn-outline-red w-100 py-3" for="r-seller"><i class="bi bi-shop d-block fs-4"></i>Penjual</label></div>
            </div>@error('role')<div class="text-danger small mt-1">{{ $message }}</div>@enderror</div>
        <div class="mb-4"><label class="form-label" for="whatsapp_phone">Nomor HP / WhatsApp <span class="text-secondary fw-normal">(opsional, bisa dipakai untuk login)</span></label><input id="whatsapp_phone" name="whatsapp_phone" type="tel" maxlength="20" class="form-control @error('whatsapp_phone') is-invalid @enderror" value="{{ old('whatsapp_phone') }}" placeholder="08...">@error('whatsapp_phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
            <div class="form-check mt-2"><input class="form-check-input" type="checkbox" name="whatsapp_opt_in" value="1" id="wa_opt" @checked(old('whatsapp_opt_in'))><label class="form-check-label small text-secondary" for="wa_opt">Saya bersedia menerima notifikasi transaksi melalui WhatsApp.</label></div></div>
        <button type="submit" class="btn btn-red w-100 py-2">Buat akun</button>
    </form>
    <p class="text-center small text-secondary mt-4 mb-0"><a href="{{ route('login') }}" class="text-red text-decoration-none">Batal</a></p>
</x-guest-layout>
