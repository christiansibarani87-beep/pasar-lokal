{{-- Modal kirim pesanan / isi nomor resi (penjual) --}}
<div class="modal fade" id="shipModal" tabindex="-1" aria-labelledby="shipTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><form method="POST" class="modal-content" data-loading>@csrf @method('PATCH')
    <input type="hidden" name="status" value="Dikirim">
    <div class="modal-header border-0"><h5 class="modal-title fw-bold" id="shipTitle">Kirim pesanan</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
    <div class="modal-body pt-0">
        <p class="mb-3">Pesanan <strong data-ship-title></strong><span class="d-block small text-secondary" data-ship-kurir></span></p>
        <label class="form-label" for="resiInput">Nomor resi <span class="text-secondary fw-normal" data-resi-hint>(opsional)</span></label>
        <input type="text" id="resiInput" name="resi" maxlength="100" pattern="[A-Za-z0-9\-_./]+" class="form-control" placeholder="Contoh: JNE1234567890">
        <div class="form-text" data-ship-note>Kosongkan bila pengiriman dipesan otomatis lewat Biteship; resi akan terisi sendiri.</div>
    </div>
    <div class="modal-footer border-0"><button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-red">Simpan</button></div>
</form></div></div>
