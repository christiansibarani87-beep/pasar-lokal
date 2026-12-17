/* PasarLokal — interaksi umum */
(function () {
  'use strict';
  const root = document.documentElement;
  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));

  /* ---------- Tema terang / gelap ---------- */
  function applyTheme(t) {
    root.setAttribute('data-bs-theme', t);
    try { localStorage.setItem('pl-theme', t); } catch (e) {}
    $$('[data-theme-toggle]').forEach(b => b.setAttribute('aria-label', t === 'dark' ? 'Ganti ke mode terang' : 'Ganti ke mode gelap'));
  }
  document.addEventListener('click', e => {
    const btn = e.target.closest('[data-theme-toggle]');
    if (!btn) return;
    applyTheme(root.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark');
  });
  applyTheme(root.getAttribute('data-bs-theme') || 'light');

  /* ---------- Toast ---------- */
  window.PL = window.PL || {};
  PL.toast = function (msg, type) {
    let stack = $('.toast-stack');
    if (!stack) { stack = document.createElement('div'); stack.className = 'toast-stack'; document.body.appendChild(stack); }
    const t = document.createElement('div');
    t.className = 'pl-toast ' + (type === 'error' ? 'error' : '');
    t.setAttribute('role', 'status');
    const icon = document.createElement('i');
    icon.className = 'bi ' + (type === 'error' ? 'bi-exclamation-octagon-fill text-danger' : 'bi-check-circle-fill text-success');
    const span = document.createElement('div'); span.className = 'flex-grow-1 small'; span.textContent = msg;
    const x = document.createElement('button'); x.className = 'btn-close btn-sm'; x.setAttribute('aria-label', 'Tutup');
    t.append(icon, span, x); stack.appendChild(t);
    const close = () => { t.classList.add('leaving'); setTimeout(() => t.remove(), 300); };
    x.onclick = close; setTimeout(close, 5500);
  };
  $$('[data-flash]').forEach(el => PL.toast(el.dataset.flash, el.dataset.type));

  /* ---------- Muncul saat scroll, hitung angka, gambar fade ---------- */
  const io = 'IntersectionObserver' in window ? new IntersectionObserver(es => es.forEach(en => {
    if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); }
  }), { threshold: .08 }) : null;
  function observeReveal(scope) {
    $$('.reveal:not(.in)', scope).forEach((el, i) => {
      el.style.transitionDelay = Math.min(i % 12, 8) * 45 + 'ms';
      io ? io.observe(el) : el.classList.add('in');
    });
    $$('img.fade-img', scope).forEach(img => {
      const done = () => img.classList.add('loaded');
      img.complete ? done() : (img.addEventListener('load', done), img.addEventListener('error', done));
    });
    $$('.bar-fill[data-w]', scope).forEach(b => setTimeout(() => b.style.width = b.dataset.w + '%', 150));
  }
  PL.refresh = observeReveal;
  observeReveal(document);

  $$('[data-count]').forEach(el => {
    const target = +el.dataset.count, suffix = el.dataset.suffix || '';
    let started = false;
    const run = () => {
      if (started) return; started = true;
      const t0 = performance.now();
      const tick = n => { const p = Math.min((n - t0) / 900, 1); el.textContent = Math.round(target * (1 - Math.pow(1 - p, 3))).toLocaleString('id-ID') + suffix; if (p < 1) requestAnimationFrame(tick); };
      requestAnimationFrame(tick);
    };
    io ? new IntersectionObserver((es, o) => es.forEach(en => { if (en.isIntersecting) { run(); o.disconnect(); } })).observe(el) : run();
  });

  /* ---------- Tombol kembali ke atas ---------- */
  const top = $('.to-top');
  if (top) {
    addEventListener('scroll', () => top.classList.toggle('show', scrollY > 500), { passive: true });
    top.onclick = () => scrollTo({ top: 0, behavior: 'smooth' });
  }

  /* ---------- Pencarian & filter langsung (tanpa reload) ---------- */
  const form = $('#searchForm');
  const results = $('#productResults');
  if (form && results) {
    let timer, ctrl;
    const search = $('input[name="q"]', form);
    const wrap = search && search.closest('.search-input');
    const syncClear = () => wrap && wrap.classList.toggle('has-text', search.value.length > 0);
    syncClear();

    function syncForm(url) {
      const p = new URL(url, location.href).searchParams;
      $$('input, select', form).forEach(el => {
        if (!el.name) return;
        if (el.type === 'checkbox') el.checked = p.get(el.name) === '1';
        else el.value = p.get(el.name) ?? (el.tagName === 'SELECT' ? el.options[0].value : '');
      });
      syncClear();
    }
    async function load(url, push) {
      ctrl && ctrl.abort(); ctrl = new AbortController();
      results.classList.add('is-loading');
      try {
        const res = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, signal: ctrl.signal });
        const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
        const fresh = $('#productResults', doc);
        if (!fresh) throw new Error('bad response');
        results.innerHTML = fresh.innerHTML;
        ['#filterBadge', '#activeFilters', '#categoryChips'].forEach(sel => { const a = $(sel), b = $(sel, doc); if (a && b) a.innerHTML = b.innerHTML; });
        syncForm(url);
        push !== false && history.pushState({}, '', url);
        observeReveal(results);
      } catch (err) {
        if (err.name !== 'AbortError') location.href = url;
      } finally { results.classList.remove('is-loading'); }
    }
    const urlFromForm = () => {
      const p = new URLSearchParams();
      new FormData(form).forEach((v, k) => { if (String(v).trim() !== '' && !(k === 'sort' && v === 'newest')) p.append(k, v); });
      return form.action.split('?')[0] + (p.toString() ? '?' + p : '');
    };
    form.addEventListener('submit', e => { e.preventDefault(); clearTimeout(timer); load(urlFromForm()); });
    search && search.addEventListener('input', () => { syncClear(); clearTimeout(timer); timer = setTimeout(() => load(urlFromForm()), 380); });
    form.addEventListener('change', e => { if (e.target !== search && e.target.type !== 'number' && e.target.type !== 'text') load(urlFromForm()); });
    $$('input[type="number"], input[name="daerah"]', form).forEach(i => i.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(() => load(urlFromForm()), 600); }));
    $('.clear-search', form)?.addEventListener('click', () => { search.value = ''; syncClear(); load(urlFromForm()); search.focus(); });
    $('[data-reset-filters]', form)?.addEventListener('click', e => {
      e.preventDefault(); form.reset(); search.value = '';
      $$('input[type=number],input[name=daerah]', form).forEach(i => i.value = '');
      $$('select', form).forEach(s => s.selectedIndex = 0);
      $$('input[type=checkbox]', form).forEach(c => c.checked = false);
      syncClear(); load(form.action);
    });
    // chip kategori, chip filter aktif, dan paginasi memakai ajax juga
    document.addEventListener('click', e => {
      const a = e.target.closest('#categoryChips a, #activeFilters a, #productResults .pagination a');
      if (!a || e.metaKey || e.ctrlKey) return;
      e.preventDefault(); load(a.href);
      if (a.closest('.pagination')) $('#productResults').scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
    addEventListener('popstate', () => load(location.href, false));
  }

  /* ---------- Stepper jumlah ---------- */
  $$('.qty').forEach(q => {
    const input = $('input', q);
    const clamp = () => { const max = +input.max || 9999; input.value = Math.min(Math.max(+input.value || 1, 1), max); input.dispatchEvent(new Event('change', { bubbles: true })); };
    $('[data-step="-1"]', q).onclick = () => { input.value = (+input.value || 1) - 1; clamp(); };
    $('[data-step="1"]', q).onclick = () => { input.value = (+input.value || 1) + 1; clamp(); };
    input.addEventListener('input', () => { if (input.value !== '') clamp(); });
  });

  /* ---------- Modal batalkan pesanan ---------- */
  const cancelModal = $('#cancelModal');
  if (cancelModal) cancelModal.addEventListener('show.bs.modal', e => {
    const b = e.relatedTarget;
    $('form', cancelModal).action = b.dataset.action;
    $('[data-cancel-title]', cancelModal).textContent = b.dataset.title;
  });

  /* ---------- Modal kirim pesanan / isi resi ---------- */
  const shipModal = $('#shipModal');
  if (shipModal) shipModal.addEventListener('show.bs.modal', e => {
    const b = e.relatedTarget, mode = b.dataset.mode, f = $('form', shipModal);
    f.action = b.dataset.action;
    $('[data-ship-title]', shipModal).textContent = b.dataset.title;
    $('[data-ship-kurir]', shipModal).textContent = b.dataset.kurir ? 'Kurir: ' + b.dataset.kurir : '';
    $('input[name="status"]', f).disabled = mode === 'resi';
    const resi = $('#resiInput', shipModal); resi.value = b.dataset.resi || ''; resi.required = mode === 'resi';
    $('#shipTitle', shipModal).textContent = mode === 'resi' ? 'Isi nomor resi' : 'Kirim pesanan';
    $('[data-resi-hint]', shipModal).textContent = mode === 'resi' ? '(wajib)' : '(opsional)';
    $('[data-ship-note]', shipModal).hidden = mode === 'resi';
  });

  /* ---------- Tombol kirim: tampilkan loading ---------- */
  $$('form[data-loading]').forEach(f => f.addEventListener('submit', () => {
    const b = $('button[type=submit]:not([data-no-loading]), button:not([type])', f);
    if (b && f.checkValidity()) { b.disabled = true; b.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Memproses...'; }
  }));
})();
