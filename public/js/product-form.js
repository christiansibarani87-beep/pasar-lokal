/* Form tambah/ubah produk: foto banyak, varian jenis & ukuran, penghitung deskripsi */
(function () {
  'use strict';
  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));
  const MAX = +document.body.dataset.maxImages || 8;
  const MAX_BYTES = 5 * 1024 * 1024;

  /* ----- Foto: kelola daftar file lewat DataTransfer agar bisa dihapus satu-satu ----- */
  const input = $('#gambarFiles'), grid = $('#newPreviews'), zone = $('#dropzone');
  const dt = new DataTransfer();
  const existingKept = () => $$('#existingImages .preview-item:not(.marked)').length;

  function render() {
    grid.innerHTML = '';
    Array.from(dt.files).forEach((file, i) => {
      const item = document.createElement('div'); item.className = 'preview-item';
      const img = document.createElement('img'); img.src = URL.createObjectURL(file); img.alt = file.name;
      const rm = document.createElement('button'); rm.type = 'button'; rm.className = 'rm'; rm.innerHTML = '<i class="bi bi-x-lg"></i>'; rm.title = 'Hapus foto';
      rm.onclick = () => { const n = new DataTransfer(); Array.from(dt.files).forEach((f, j) => j !== i && n.items.add(f)); dt.items.clear(); Array.from(n.files).forEach(f => dt.items.add(f)); input.files = dt.files; render(); };
      item.append(img, rm);
      if (i === 0 && existingKept() === 0) { const b = document.createElement('span'); b.className = 'badge-cover'; b.textContent = 'Sampul'; item.appendChild(b); }
      grid.appendChild(item);
    });
    $('#photoCounter').textContent = (existingKept() + dt.files.length) + ' / ' + MAX + ' foto';
  }
  function addFiles(files) {
    Array.from(files).forEach(f => {
      if (!f.type.startsWith('image/')) return alert('"' + f.name + '" bukan file gambar.');
      if (f.size > MAX_BYTES) return alert('"' + f.name + '" melebihi 5 MB.');
      if (existingKept() + dt.files.length >= MAX) return alert('Maksimal ' + MAX + ' foto per produk.');
      dt.items.add(f);
    });
    input.files = dt.files; render();
  }
  if (input) {
    input.addEventListener('change', () => { const picked = Array.from(input.files); input.files = dt.files; addFiles(picked); });
    ['dragenter', 'dragover'].forEach(ev => zone.addEventListener(ev, e => { e.preventDefault(); zone.classList.add('drag'); }));
    ['dragleave', 'drop'].forEach(ev => zone.addEventListener(ev, e => { e.preventDefault(); zone.classList.remove('drag'); }));
    zone.addEventListener('drop', e => addFiles(e.dataTransfer.files));
    zone.addEventListener('click', () => input.click());
    render();
  }

  // Foto lama: tandai untuk dihapus
  $$('#existingImages .preview-item').forEach(item => {
    const cb = $('input[name="hapus_gambar[]"]', item);
    $('.rm', item).onclick = () => { cb.checked = !cb.checked; item.classList.toggle('marked', cb.checked); render(); };
  });

  /* ----- Varian ----- */
  const list = $('#variantList'), tpl = $('#variantTpl');
  const priceInput = $('input[name="harga"]'), stockInput = $('input[name="stok"]');
  let idx = +(list?.dataset.next || 0);

  function toggleBase() {
    const has = $$('.variant-row', list).length > 0;
    [priceInput, stockInput].forEach(i => { i.disabled = has; i.required = !has; });
    $('#baseNote').classList.toggle('d-none', !has);
    $('#variantEmpty').classList.toggle('d-none', has);
    summary();
  }
  function summary() {
    const rows = $$('.variant-row', list);
    if (!rows.length) { $('#variantSummary').textContent = ''; return; }
    const prices = rows.map(r => $('[name$="[harga]"]', r).value).filter(v => v !== '').map(Number), stock = rows.reduce((s, r) => s + (+$('[name$="[stok]"]', r).value || 0), 0);
    $('#variantSummary').textContent = rows.length + ' varian' + (prices.length ? ' · harga mulai Rp ' + Math.min(...prices).toLocaleString('id-ID') : '') + ' · total stok ' + stock;
  }
  function addRow(data) {
    const html = tpl.innerHTML.replaceAll('__i__', idx++);
    const wrap = document.createElement('div'); wrap.innerHTML = html.trim();
    const row = wrap.firstElementChild; list.appendChild(row);
    if (data) Object.entries(data).forEach(([k, v]) => { const f = $('[name$="[' + k + ']"]', row); if (f) f.value = v ?? ''; });
    $('[data-remove]', row).onclick = () => { row.remove(); toggleBase(); };
    $$('input', row).forEach(i => i.addEventListener('input', summary));
    toggleBase();
    return row;
  }
  if (list) {
    $('#addVariant').onclick = () => { const r = addRow({ harga: priceInput.value || '' }); $('input', r).focus(); };
    $$('[data-preset]').forEach(b => b.onclick = () => {
      const [field, values] = [b.dataset.preset, b.dataset.values.split('|')];
      values.forEach(v => addRow({ [field]: v, harga: priceInput.value || '', stok: 0 }));
    });
    (JSON.parse(list.dataset.initial || '[]')).forEach(v => addRow(v));
    toggleBase();
  }

  /* ----- Penghitung karakter deskripsi ----- */
  const desc = $('#deskripsi'), cnt = $('#descCount');
  if (desc) {
    const upd = () => { const n = desc.value.trim().length; cnt.textContent = n + ' / 5000 karakter' + (n < 20 ? ' (minimal 20)' : ''); cnt.classList.toggle('text-danger', n < 20); };
    desc.addEventListener('input', upd); upd();
  }
})();
