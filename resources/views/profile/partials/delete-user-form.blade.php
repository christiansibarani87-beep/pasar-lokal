<section>
    <h5 class="fw-bold mb-1 text-danger">Hapus akun</h5>
    <p class="small text-secondary">Setelah dihapus, seluruh data akunmu dihapus permanen.</p>
    <button class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteAccount">Hapus akun</button>
    <div class="modal fade" id="deleteAccount" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><form method="post" action="{{ route('profile.destroy') }}" class="modal-content">@csrf @method('delete')
        <div class="modal-header border-0"><h5 class="modal-title fw-bold">Yakin menghapus akun?</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body pt-0"><p class="small text-secondary">Masukkan password untuk mengonfirmasi penghapusan akun secara permanen.</p>
            <input type="password" name="password" class="form-control @if($errors->userDeletion->has('password')) is-invalid @endif" placeholder="Password" required>@if($errors->userDeletion->has('password'))<div class="invalid-feedback">{{ $errors->userDeletion->first('password') }}</div>@endif</div>
        <div class="modal-footer border-0"><button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button><button class="btn btn-danger">Hapus akun</button></div>
    </form></div></div>
    @if($errors->userDeletion->isNotEmpty())<script>addEventListener('load',()=>new bootstrap.Modal('#deleteAccount').show())</script>@endif
</section>
