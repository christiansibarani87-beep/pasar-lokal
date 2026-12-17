{{-- Modal pelacakan paket (data dari endpoint JSON orders.tracking) --}}
<div class="modal fade" id="trackModal" tabindex="-1" aria-labelledby="trackTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
    <div class="modal-header border-0"><h5 class="modal-title fw-bold" id="trackTitle">Lacak pengiriman</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
    <div class="modal-body pt-0" id="trackBody"><div class="text-center py-4"><span class="spinner-border text-danger"></span></div></div>
</div></div></div>
@push('scripts')
<script>
document.getElementById('trackModal')?.addEventListener('show.bs.modal', async e => {
  const body = document.getElementById('trackBody'); const url = e.relatedTarget.dataset.url;
  body.innerHTML = '<div class="text-center py-4"><span class="spinner-border text-danger"></span></div>';
  const esc = t => { const d = document.createElement('div'); d.textContent = t ?? ''; return d.innerHTML; };
  try {
    const res = await fetch(url, {headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}}); const j = await res.json();
    if (!res.ok || !j.success) throw new Error(j.message);
    const d = j.data;
    let html = '<div class="spec-row"><span>Kurir</span><strong>' + esc(d.courier || '-') + '</strong></div><div class="spec-row"><span>Nomor resi</span><strong>' + esc(d.resi || 'Belum tersedia') + '</strong></div><div class="spec-row"><span>Status</span><strong>' + esc(d.status || '-') + '</strong></div>';
    html += d.history.length ? '<div class="mt-3">' + d.history.map(h => '<div class="review-item py-2"><div class="fw-bold small">' + esc(h.status || '') + '</div><div class="small">' + esc(h.note || '') + '</div><div class="small text-secondary">' + esc(h.time || '') + '</div></div>').join('') + '</div>' : '<p class="small text-secondary mt-3 mb-0">Riwayat perjalanan belum tersedia.</p>';
    body.innerHTML = html;
  } catch (err) { body.innerHTML = '<div class="alert alert-danger mb-0">' + esc(err.message || 'Gagal memuat pelacakan.') + '</div>'; }
});
</script>
@endpush
