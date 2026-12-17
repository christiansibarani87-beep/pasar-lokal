@extends('layouts.public')
@section('title', 'Checkout')
@section('no_nav_search', '1')
@php
    $custom = $custom ?? null;
    $variantData = ($custom ? collect() : $product->variants)->map(fn ($v) => ['id' => $v->id, 'label' => $v->label, 'harga' => (float) $v->harga, 'stok' => (int) $v->stok])->values();
    $startId = old('variant_id', $selectedVariant->id ?? null);
@endphp
@section('content')
<div style="max-width:920px;margin:auto">
<h1 class="mb-1" style="font:800 28px 'Plus Jakarta Sans'">Checkout Pesanan</h1>
<p class="text-secondary">Periksa produk dan lengkapi data pengiriman.</p>
<div class="row g-4">
  <div class="col-lg-7">
    <form class="panel" action="{{ route('orders.store',$product->id) }}" method="POST" data-loading id="checkoutForm">@csrf
        @if($custom)<input type="hidden" name="permintaan_id" value="{{ $custom->id }}"><div class="alert alert-info py-2"><i class="bi bi-stars me-1"></i><strong>Pesanan khusus #{{ $custom->id }}</strong> — harga Rp {{ number_format($custom->harga_satuan,0,',','.') }} × {{ $custom->jumlah }}, pengerjaan ±{{ $custom->hari_pengerjaan }} hari. Penawaran berlaku sampai {{ $custom->expires_at?->format('d M Y') }}.</div>@endif
        <input type="hidden" name="voucher_kode" id="voucherKode" value="">
        @if($errors->any())<div class="alert alert-danger rounded-3"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        @if(!$custom && $product->variants->isNotEmpty())
        <div class="mb-4"><label class="form-label">Pilih varian (jenis · ukuran) *</label>
            <input type="hidden" name="variant_id" id="variantId" value="{{ $startId }}">
            <div class="d-flex flex-wrap gap-2" id="variantChips">
                @foreach($product->variants as $v)<button type="button" class="variant-chip {{ $startId == $v->id ? 'active' : '' }}" data-id="{{ $v->id }}" @disabled($v->stok < 1)>{{ $v->label }} <small class="opacity-75">· Rp {{ number_format($v->harga,0,',','.') }}</small></button>@endforeach
            </div></div>
        @endif
        <div class="mb-3"><label class="form-label">Nama Pembeli</label><input class="form-control" value="{{ auth()->user()->name }}" disabled></div>
        <div class="mb-3"><label class="form-label">Nomor HP</label><input name="nomor_hp" class="form-control" value="{{ old('nomor_hp', auth()->user()->whatsapp_phone) }}" required maxlength="20" inputmode="tel"></div>
        <div class="mb-3"><label class="form-label d-block">Jumlah</label><div class="qty"><button type="button" data-step="-1" aria-label="Kurangi" @disabled($custom)>−</button><input type="number" name="jumlah" id="qtyInput" min="1" max="{{ $custom ? $custom->jumlah : $product->stok }}" value="{{ $custom ? $custom->jumlah : old('jumlah',1) }}" required @readonly($custom)><button type="button" data-step="1" aria-label="Tambah" @disabled($custom)>+</button></div> <small class="text-secondary ms-2" id="qtyStock"></small></div>
        <div class="mb-3"><label class="form-label">Provinsi tujuan *</label><select id="province_code" name="province_code" class="form-select" required data-selected="{{ old('province_code') }}"><option value="">Pilih provinsi</option></select></div>
        <div class="mb-3"><label class="form-label">Kabupaten/kota tujuan *</label><select id="regency_code" name="regency_code" class="form-select" required data-selected="{{ old('regency_code') }}" disabled><option value="">Pilih kabupaten/kota</option></select></div>
        <div class="mb-3"><label class="form-label">Kecamatan tujuan *</label><select id="district_code" name="district_code" class="form-select" required data-selected="{{ old('district_code') }}" disabled><option value="">Pilih kecamatan</option></select></div>
        <div class="mb-3"><label class="form-label">Desa/kelurahan tujuan *</label><select id="village_code" name="village_code" class="form-select" required data-selected="{{ old('village_code') }}" disabled><option value="">Pilih desa/kelurahan</option></select></div>
        <input type="hidden" name="kota_tujuan" id="kota_tujuan" value="{{ old('kota_tujuan') }}">
        <div class="mb-3"><label class="form-label">Alamat Pengiriman *</label><textarea name="alamat" class="form-control" rows="3" required minlength="10">{{ old('alamat') }}</textarea></div>
        <div class="mb-3"><label class="form-label" for="kode_pos">Kode pos tujuan (opsional)</label>
            <div class="input-group"><input id="kode_pos" name="kode_pos" inputmode="numeric" maxlength="5" pattern="[0-9]{5}" class="form-control" value="{{ old('kode_pos') }}" placeholder="5 digit jika diketahui">
            @if($shippingEnabled)<button type="button" class="btn btn-outline-red" id="calcShip"><i class="bi bi-truck me-1"></i>Hitung ongkir</button>@endif</div>
            @if($shippingEnabled)<div class="form-text">Tarif dihitung dari wilayah yang dipilih. Kode pos opsional dan membantu mempersempit kecocokan lokasi.</div>@endif
        </div>
        @if($shippingEnabled)
        <input type="hidden" name="kurir" id="kurir" value="{{ old('kurir') }}"><input type="hidden" name="layanan" id="layanan" value="{{ old('layanan') }}">
        <div class="mb-3" id="shipBox" hidden><label class="form-label">Pilih pengiriman *</label><div class="d-grid gap-2" id="shipOptions"></div></div>
        @endif
        <div class="mb-4">
            <label class="form-label fw-semibold">Metode pembayaran *</label>
            <div class="d-grid gap-2">
                <label class="border rounded-3 p-3 d-flex gap-2 align-items-start"><input class="form-check-input mt-1" type="radio" name="payment_method" value="cod" @checked(old('payment_method', app(\App\Services\PaymentService::class)->enabled() ? 'ewallet' : 'cod') === 'cod')><span><strong>COD (Bayar di tempat)</strong><small class="d-block text-secondary">Bayar tunai kepada kurir saat pesanan diterima.</small></span></label>
                <label class="border rounded-3 p-3 d-flex gap-2 align-items-start"><input class="form-check-input mt-1" type="radio" name="payment_method" value="ewallet" @checked(old('payment_method', app(\App\Services\PaymentService::class)->enabled() ? 'ewallet' : 'cod') === 'ewallet') @disabled(!app(\App\Services\PaymentService::class)->enabled())><span><strong>E-Wallet / QRIS</strong><small class="d-block text-secondary">GoPay, ShopeePay, QRIS (melalui Midtrans).</small></span></label>
                <label class="border rounded-3 p-3 d-flex gap-2 align-items-start"><input class="form-check-input mt-1" type="radio" name="payment_method" value="bank_transfer" @checked(old('payment_method') === 'bank_transfer') @disabled(!app(\App\Services\PaymentService::class)->enabled())><span><strong>Transfer Bank / Virtual Account</strong><small class="d-block text-secondary">BCA, BNI, BRI, Permata dan opsi VA yang tersedia di Midtrans.</small></span></label>
            </div>
            @if(!$shippingEnabled)<small class="text-secondary d-block mt-2">Ongkir online belum aktif. Silakan konfirmasi biaya pengiriman dengan penjual.</small>@endif
            @if(!app(\App\Services\PaymentService::class)->enabled())<small class="text-danger d-block mt-2">E-wallet/transfer memerlukan konfigurasi Midtrans. COD tetap dapat dipilih.</small>@endif
        </div>
        <div class="form-check mb-4"><input class="form-check-input" type="checkbox" name="whatsapp_opt_in" value="1" id="whatsapp_opt_in" @checked(old('whatsapp_opt_in'))><label class="form-check-label small" for="whatsapp_opt_in">Saya setuju menerima konfirmasi dan pembaruan pesanan melalui WhatsApp.</label></div>
        @unless($custom)
        <div class="mb-4"><label class="form-label" for="voucherInput">Kode voucher toko <span class="text-secondary fw-normal">(opsional)</span></label>
            <div class="input-group"><input id="voucherInput" class="form-control text-uppercase" maxlength="40" placeholder="Masukkan kode" autocomplete="off"><button type="button" class="btn btn-outline-red" id="voucherBtn">Terapkan</button></div>
            <div class="form-text" id="voucherMsg"></div></div>
        @endunless
        @if($product->isPreorder() || $custom)<div class="alert alert-warning py-2 small"><i class="bi bi-hourglass-split me-1"></i>Produk ini dikerjakan setelah dipesan: siap dalam ±{{ $custom ? $custom->hari_pengerjaan : $product->preorder_days }} hari, belum termasuk waktu pengiriman.</div>@endif
        <button type="submit" class="btn btn-red px-4 py-2"><i class="bi bi-bag-check me-2"></i>Buat Pesanan</button> <a href="{{ route('products.show',$product->id) }}" class="btn btn-outline-secondary px-4 py-2">Kembali</a>
    </form>
  </div>
  <div class="col-lg-5"><div class="panel" style="position:sticky;top:90px">
    <h6 class="fw-bold mb-3">Ringkasan pesanan</h6>
    <div class="d-flex gap-3 mb-3"><img src="{{ $product->gambar_url }}" alt="" style="width:78px;height:78px;object-fit:cover;border-radius:14px"><div><strong class="d-block">{{ $product->nama_produk }}</strong><small class="text-secondary">Penjual: {{ $product->seller?->nama_tampil ?? $product->nama_penjual }}</small><div class="small mt-1" id="sumVariant"></div></div></div>
    <div class="spec-row"><span>Harga satuan</span><strong id="sumPrice">Rp {{ number_format($product->harga,0,',','.') }}</strong></div>
    <div class="spec-row"><span>Jumlah</span><strong id="sumQty">1</strong></div>
    <div class="spec-row" id="rowDisc" hidden><span>Diskon voucher</span><strong id="sumDisc" class="text-success">–</strong></div>
    <div class="spec-row"><span>Ongkir <small class="text-secondary" id="sumShipLabel"></small></span><strong id="sumShip">@if($shippingEnabled)–@else Rp 0 @endif</strong></div>
    <div class="spec-row" id="rowShipDisc" hidden><span>Subsidi ongkir</span><strong id="sumShipDisc" class="text-success">–</strong></div>
    <div class="d-flex justify-content-between align-items-center pt-3"><span class="fw-bold">Total</span><span class="price-big" style="font-size:26px" id="sumTotal">Rp 0</span></div>
    <p class="small text-secondary mt-3 mb-0"><i class="bi bi-info-circle me-1"></i>Pesanan dapat dibatalkan selama statusnya masih <strong>Menunggu</strong>.</p>
  </div></div>
</div></div>
@endsection
@push('scripts')
<script>
(function(){
  const shippingEnabled = {{ $shippingEnabled ? 'true' : 'false' }}, ratesUrl = @json(route('shipping.rates')), productId = {{ $product->id }};
  const wilayahBase = @json(url('/wilayah'));
  const regionFields=[['province_code','provinces','Pilih provinsi'],['regency_code','regencies','Pilih kabupaten/kota'],['district_code','districts','Pilih kecamatan'],['village_code','villages','Pilih desa/kelurahan']];
  const regions=regionFields.map(([id])=>document.getElementById(id));
  async function fillRegion(index,parent,selected=''){
    const select=regions[index], [id,level,label]=regionFields[index];
    select.innerHTML='<option value="">'+label+'</option>';select.disabled=true;
    if(index>0&&!parent)return;
    const response=await fetch(wilayahBase+'/'+level+(parent?'/'+encodeURIComponent(parent):''),{headers:{Accept:'application/json'}});
    const body=await response.json();if(!response.ok||!body.success)throw new Error(body.message||'Data wilayah gagal dimuat.');
    body.data.items.forEach(item=>{const option=document.createElement('option');option.value=item.code;option.textContent=item.name;select.append(option);});
    select.disabled=false;if(selected)select.value=selected;
  }
  function syncLocation(){document.getElementById('kota_tujuan').value=regions.filter(s=>s.value).reverse().map(s=>s.selectedOptions[0]?.textContent).filter(Boolean).join(', ');}
  async function initRegions(){
    try{const saved=regions.map(s=>s.dataset.selected);await fillRegion(0,null,saved[0]);for(let i=1;i<4;i++)await fillRegion(i,regions[i-1].value,saved[i]);
      regions.forEach((select,index)=>select.addEventListener('change',async()=>{try{for(let next=index+1;next<4;next++)await fillRegion(next,regions[next-1].value,'');syncLocation();if(shippingEnabled)resetShip();}catch(error){PL.toast(error.message,'error');}}));syncLocation();
    }catch(error){PL.toast(error.message,'error');}
  }
  initRegions();
  let ship = 0, shipChosen = false, disc = 0, shipDisc = 0, voucherCode = '';
  const variants = @json($variantData), basePrice = {{ (float) ($custom ? $custom->harga_satuan : $product->harga) }}, baseStock = {{ (int) ($custom ? $custom->jumlah : $product->stok) }};
  const idEl = document.getElementById('variantId'), qty = document.getElementById('qtyInput');
  const fmt = n => 'Rp ' + Math.round(n).toLocaleString('id-ID');
  function calc(){
    const v = variants.find(x => String(x.id) === String(idEl?.value));
    const price = variants.length ? (v ? v.harga : 0) : basePrice;
    const stock = variants.length ? (v ? v.stok : 0) : baseStock;
    qty.max = Math.max(stock, 1);
    if (+qty.value > stock && stock > 0) qty.value = stock;
    const q = +qty.value || 1;
    document.getElementById('sumVariant').textContent = v ? v.label : (variants.length ? 'Pilih varian terlebih dahulu' : '');
    document.getElementById('sumPrice').textContent = variants.length && !v ? '–' : fmt(price);
    document.getElementById('sumQty').textContent = q;
    document.getElementById('sumShip').textContent = shipChosen ? fmt(ship) : (shippingEnabled ? '–' : 'Rp 0');
    document.getElementById('rowDisc').hidden = !(disc > 0); document.getElementById('sumDisc').textContent = '− ' + fmt(disc);
    document.getElementById('rowShipDisc').hidden = !(shipChosen && shipDisc > 0); document.getElementById('sumShipDisc').textContent = '− ' + fmt(shipDisc);
    document.getElementById('sumTotal').textContent = fmt(Math.max(0, price * q - disc) + (shipChosen ? Math.max(0, ship - shipDisc) : 0));
    document.getElementById('qtyStock').textContent = (variants.length && !v) ? '' : 'Stok: ' + stock;
  }
  document.querySelectorAll('#variantChips .variant-chip').forEach(b => b.addEventListener('click', () => {
    document.querySelectorAll('#variantChips .variant-chip').forEach(x => x.classList.remove('active'));
    b.classList.add('active'); idEl.value = b.dataset.id; calc(); refreshVoucher();
  }));
  function resetShip(){ if(!shippingEnabled) return; shipChosen=false; ship=0; shipDisc=0; document.getElementById('kurir').value=''; document.getElementById('layanan').value=''; document.getElementById('shipBox').hidden=true; document.getElementById('sumShipLabel').textContent=''; calc(); }
  qty.addEventListener('change', () => { if (shipChosen) resetShip(); calc(); refreshVoucher(); }); qty.addEventListener('input', calc);
  document.querySelectorAll('#variantChips .variant-chip').forEach(b => b.addEventListener('click', resetShip));
  if (shippingEnabled) {
    document.getElementById('calcShip').addEventListener('click', async () => {
      const kp = document.getElementById('kode_pos').value.trim(); const btn = document.getElementById('calcShip');
      if (kp && !/^[0-9]{5}$/.test(kp)) return PL.toast('Kode pos harus berisi 5 digit, atau kosongkan jika tidak diketahui.', 'error');
      if (regions.some(select=>!select.value)) return PL.toast('Pilih provinsi, kabupaten/kota, kecamatan, dan desa/kelurahan tujuan.', 'error');
      if (variants.length && !idEl.value) return PL.toast('Pilih varian produk terlebih dahulu.', 'error');
      btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Menghitung...';
      try {
        const res = await fetch(ratesUrl, {method:'POST', headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content,'X-Requested-With':'XMLHttpRequest'}, body: JSON.stringify({product_id: productId, variant_id: idEl?.value || null, jumlah: +qty.value || 1, kode_pos: kp, province_code:regions[0].value, regency_code:regions[1].value, district_code:regions[2].value, village_code:regions[3].value})});
        const json = await res.json();
        if (!res.ok || !json.success) throw new Error(json.errors ? Object.values(json.errors).flat()[0] : json.message);
        const box = document.getElementById('shipOptions'); box.innerHTML = '';
        if (!json.data.options.length) throw new Error('Tidak ada kurir yang melayani tujuan ini.');
        json.data.options.forEach(o => {
          const lab = document.createElement('label'); lab.className = 'variant-chip d-flex justify-content-between align-items-center w-100'; lab.style.cursor = 'pointer';
          const r = document.createElement('input'); r.type = 'radio'; r.name = 'ship_choice'; r.className = 'form-check-input me-2';
          r.onchange = () => { document.getElementById('kurir').value = o.courier_code; document.getElementById('layanan').value = o.service_code; ship = o.price; shipChosen = true; document.getElementById('sumShipLabel').textContent = '(' + o.label + ')'; calc(); refreshVoucher(); };
          const left = document.createElement('span'); left.append(r, document.createTextNode(o.label + (o.estimate ? ' · ' + o.estimate : '')));
          const price = document.createElement('strong'); price.textContent = fmt(o.price);
          lab.append(left, price); box.appendChild(lab);
        });
        document.getElementById('shipBox').hidden = false;
      } catch (e) { PL.toast(e.message || 'Gagal menghitung ongkir.', 'error'); }
      finally { btn.disabled = false; btn.innerHTML = '<i class="bi bi-truck me-1"></i>Hitung ongkir'; }
    });
    document.getElementById('kode_pos').addEventListener('input', resetShip);
  }
  // ---- Voucher toko: pratinjau dari server; potongan sebenarnya dihitung ulang server saat pesanan dibuat ----
  const vIn = document.getElementById('voucherInput'), vBtn = document.getElementById('voucherBtn'), vMsg = document.getElementById('voucherMsg'), vHidden = document.getElementById('voucherKode');
  function clearVoucher(){ voucherCode = ''; disc = 0; shipDisc = 0; if (vHidden) vHidden.value = ''; }
  async function applyVoucher(silent){
    const kode = (vIn?.value || '').trim(); if (!vIn) return;
    if (!kode) { clearVoucher(); vMsg.textContent = ''; calc(); return; }
    if (variants.length && !idEl.value) { if (!silent) PL.toast('Pilih varian produk terlebih dahulu.', 'error'); return; }
    const p = new URLSearchParams({product_id: productId, jumlah: +qty.value || 1, kode});
    if (idEl?.value) p.set('variant_id', idEl.value);
    if (shipChosen) p.set('ongkir', ship);
    try {
      const r = await fetch(@json(route('vouchers.check')) + '?' + p, {headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}});
      const j = await r.json();
      if (!r.ok || !j.ok) throw new Error(j.message || (j.errors ? Object.values(j.errors).flat()[0] : 'Voucher tidak valid.'));
      voucherCode = j.kode; disc = j.diskon || 0; shipDisc = j.diskon_ongkir || 0; vHidden.value = j.kode;
      vMsg.className = 'form-text text-success'; vMsg.textContent = j.message;
    } catch (e) { clearVoucher(); vMsg.className = 'form-text text-danger'; vMsg.textContent = e.message; }
    calc();
  }
  function refreshVoucher(){ if (voucherCode) applyVoucher(true); }
  if (vBtn) { vBtn.addEventListener('click', () => applyVoucher(false)); vIn.addEventListener('input', () => { if (voucherCode && vIn.value.trim().toUpperCase() !== voucherCode) { clearVoucher(); vMsg.textContent = ''; calc(); } }); }
  document.getElementById('checkoutForm').addEventListener('submit', e => { if (variants.length && !idEl.value) { e.preventDefault(); e.stopImmediatePropagation(); PL.toast('Pilih varian produk terlebih dahulu.', 'error'); } else if (shippingEnabled && !shipChosen) { e.preventDefault(); e.stopImmediatePropagation(); PL.toast('Hitung dan pilih pengiriman terlebih dahulu.', 'error'); } }, true);
  calc();
})();
</script>
@endpush
