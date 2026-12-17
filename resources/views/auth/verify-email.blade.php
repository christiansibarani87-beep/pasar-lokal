<x-guest-layout>
    <h1 class="h4 fw-bold mb-2 display-font">Verifikasi email</h1>
    <p class="text-secondary small">Terima kasih sudah mendaftar! Klik tautan yang kami kirim ke emailmu. Belum menerimanya? Kami bisa kirim ulang.</p>
    @if(session('status') == 'verification-link-sent')<div class="alert alert-success small">Tautan verifikasi baru sudah dikirim ke emailmu.</div>@endif
    <div class="d-flex justify-content-between align-items-center mt-4">
        <form method="POST" action="{{ route('verification.send') }}">@csrf<button class="btn btn-red">Kirim ulang email</button></form>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-link text-secondary">Keluar</button></form>
    </div>
</x-guest-layout>
