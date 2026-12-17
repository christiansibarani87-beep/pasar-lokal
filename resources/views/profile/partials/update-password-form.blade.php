<section>
    <h5 class="fw-bold mb-1">Ubah password</h5>
    <p class="small text-secondary mb-4">Gunakan password yang panjang dan acak agar akunmu aman.</p>
    @if(session('status') === 'password-updated')<div class="alert alert-success small">Password berhasil diperbarui.</div>@endif
    <form method="post" action="{{ route('password.update') }}" data-loading>@csrf @method('put')
        @php($b = $errors->updatePassword)
        <div class="mb-3"><label class="form-label" for="current_password">Password saat ini</label><input id="current_password" name="current_password" type="password" class="form-control @if($b->has('current_password')) is-invalid @endif" autocomplete="current-password">@if($b->has('current_password'))<div class="invalid-feedback">{{ $b->first('current_password') }}</div>@endif</div>
        <div class="row g-3"><div class="col-md-6"><label class="form-label" for="new_password">Password baru</label><input id="new_password" name="password" type="password" class="form-control @if($b->has('password')) is-invalid @endif" autocomplete="new-password">@if($b->has('password'))<div class="invalid-feedback">{{ $b->first('password') }}</div>@endif</div>
        <div class="col-md-6"><label class="form-label" for="new_password_confirmation">Konfirmasi password</label><input id="new_password_confirmation" name="password_confirmation" type="password" class="form-control" autocomplete="new-password"></div></div>
        <button type="submit" class="btn btn-red mt-4 px-4">Simpan password</button>
    </form>
</section>
