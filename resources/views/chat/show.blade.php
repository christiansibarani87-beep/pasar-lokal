@extends('layouts.marketplace')
@section('title', 'Chat dengan '.$partner->nama_tampil)
@section('heading', 'Chat')

@section('content')
<div class="content-card" style="max-width:820px">
    <div class="d-flex align-items-center gap-3 pb-3 border-bottom mb-3">
        <a href="{{ route('chat.index') }}" class="text-decoration-none text-secondary" aria-label="Kembali"><i class="bi bi-arrow-left fs-5"></i></a>
        <div class="avatar">{{ strtoupper(substr($partner->nama_tampil, 0, 1)) }}</div>
        <div><strong class="d-block">{{ $partner->nama_tampil }}@if($partner->verified_at) <i class="bi bi-patch-check-fill text-success" title="Terverifikasi"></i>@endif</strong>
            @if($partner->role === 'seller')<a class="small text-red text-decoration-none" href="{{ route('sellers.show', $partner->id) }}">Lihat toko</a>@else<small class="text-secondary">Pembeli</small>@endif</div>
    </div>

    <div id="chatBox" style="height:420px;overflow-y:auto" class="d-flex flex-column gap-2 mb-3" aria-live="polite">
        @foreach($messages as $m)
            @include('chat._message', ['m' => $m, 'mine' => $m->sender_id === auth()->id()])
        @endforeach
        <div id="emptyChat" class="text-center text-secondary my-auto" @if($messages->isNotEmpty()) hidden @endif>Mulai percakapan dengan menulis pesan di bawah.</div>
    </div>

    <form id="chatForm" method="POST" action="{{ route('chat.send', $conversation) }}" class="d-flex gap-2 align-items-start">@csrf
        @if($product)<input type="hidden" name="product_id" value="{{ $product->id }}">@endif
        <div class="flex-grow-1">
            @if($product)<div class="small text-secondary mb-1"><i class="bi bi-box-seam me-1"></i>Tentang produk: <strong>{{ $product->nama_produk }}</strong></div>@endif
            <textarea name="body" id="chatBody" rows="2" maxlength="1000" class="form-control" required placeholder="Tulis pesan...">{{ $product && $messages->isEmpty() ? 'Halo, saya tertarik dengan '.$product->nama_produk.'. Apakah masih tersedia?' : '' }}</textarea>
        </div>
        <button class="btn btn-red mt-4" id="chatSend"><i class="bi bi-send"></i></button>
    </form>
    <small class="text-secondary d-block mt-2">Jaga keamanan: lakukan pembayaran hanya lewat checkout PasarLokal.</small>
</div>
@endsection

@push('scripts')
<script>
(function(){
  const box = document.getElementById('chatBox'), form = document.getElementById('chatForm'), body = document.getElementById('chatBody');
  const csrf = document.querySelector('meta[name=csrf-token]').content;
  let last = {{ (int) ($messages->last()->id ?? 0) }};
  const pollUrl = @json(route('chat.poll', $conversation));
  const esc = s => { const d = document.createElement('div'); d.textContent = s; return d.innerHTML; };
  function add(m){
    document.getElementById('emptyChat').hidden = true;
    const w = document.createElement('div');
    w.className = 'd-flex ' + (m.mine ? 'justify-content-end' : 'justify-content-start');
    w.innerHTML = '<div style="max-width:78%" class="px-3 py-2 rounded-3 ' + (m.mine ? 'text-white' : 'border') + '" ' + (m.mine ? 'style="background:var(--red)"' : '') + '>' +
      (m.product ? '<div class="small opacity-75 mb-1"><i class="bi bi-box-seam me-1"></i><a class="' + (m.mine ? 'text-white' : 'text-red') + '" href="' + esc(m.product.url) + '">' + esc(m.product.name) + '</a></div>' : '') +
      '<div style="white-space:pre-line">' + esc(m.body) + '</div><div class="small opacity-75 text-end mt-1">' + esc(m.time) + '</div></div>';
    if (m.mine) w.firstChild.style.background = 'var(--red)';
    box.insertBefore(w, document.getElementById('emptyChat'));
    last = Math.max(last, m.id);
    box.scrollTop = box.scrollHeight;
  }
  box.scrollTop = box.scrollHeight;
  async function poll(){
    if (document.hidden) return;
    try { const r = await fetch(pollUrl + '?after=' + last, {headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}}); if (r.ok) (await r.json()).messages.forEach(add); } catch(e) {}
  }
  setInterval(poll, 5000);
  form.addEventListener('submit', async e => {
    e.preventDefault(); e.stopImmediatePropagation();
    const text = body.value.trim(); if (!text) return;
    document.getElementById('chatSend').disabled = true;
    try {
      const fd = new FormData(form);
      const r = await fetch(form.action, {method:'POST', body: fd, headers:{'Accept':'application/json','X-CSRF-TOKEN':csrf,'X-Requested-With':'XMLHttpRequest'}});
      if (!r.ok) throw new Error('Pesan gagal dikirim.');
      add(await r.json()); body.value = '';
      const pid = form.querySelector('[name=product_id]'); if (pid) pid.remove();
    } catch (err) { PL.toast(err.message || 'Pesan gagal dikirim.', 'error'); }
    finally { document.getElementById('chatSend').disabled = false; body.focus(); }
  }, true);
})();
</script>
@endpush
