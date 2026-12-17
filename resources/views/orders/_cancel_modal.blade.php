{{-- Modal alasan pembatalan (dipakai pembeli & penjual). Alasan wajib diisi. --}}
@php($seller = auth()->user()->role === 'seller')
<div class="modal fade" id="cancelModal" tabindex="-1" aria-labelledby="cancelTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><form method="POST" class="modal-content" data-loading>@csrf @method('PATCH')
    <input type="hidden" name="status" value="Dibatalkan">
    <div class="modal-header border-0"><h5 class="modal-title fw-bold" id="cancelTitle">{{ $seller ? 'Tolak / batalkan pesanan?' : 'Batalkan pesanan?' }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
    <div class="modal-body pt-0">
        <p class="mb-3">Pesanan <strong data-cancel-title></strong> akan dibatalkan dan stok dikembalikan. {{ $seller ? 'Pembeli akan diberi tahu beserta alasannya.' : '' }} Tindakan ini tidak dapat diurungkan.</p>
        <label class="form-label" for="alasan">Alasan pembatalan <span class="text-danger">*</span></label>
        <select class="form-select mb-2" onchange="document.getElementById('alasan').value=this.value">
            <option value="">Pilih alasan cepat...</option>
            @if($seller)<option>Stok sedang habis</option><option>Produk tidak dapat dikirim ke alamat tujuan</option><option>Pesanan tidak dapat diproses saat ini</option>
            @else<option>Salah memilih produk/varian</option><option>Ingin mengubah alamat pengiriman</option><option>Menemukan harga lebih murah</option><option>Tidak jadi membeli</option>@endif
        </select>
        <input type="text" id="alasan" name="alasan_batal" minlength="3" maxlength="255" required class="form-control" placeholder="Tulis alasan pembatalan">
    </div>
    <div class="modal-footer border-0"><button type="button" class="btn btn-light border" data-bs-dismiss="modal">Kembali</button><button type="submit" class="btn btn-danger">Ya, batalkan pesanan</button></div>
</form></div></div>
