<section>
    <h5 class="fw-bold mb-1">Informasi profil</h5>
    <p class="small text-secondary mb-4">Perbarui nama, email, dan kontakmu.@if($user->role === 'seller') Informasi toko akan tampil di halaman profil penjual.@endif</p>
    @if(session('status') === 'store-location-found')<div class="alert alert-success py-2" role="status">Lokasi toko tersimpan dan koordinat peta berhasil diperbarui.</div>@endif
    @if(session('status') === 'store-location-not-found')<div class="alert alert-warning py-2" role="status">Profil tersimpan, tetapi koordinat lokasi belum ditemukan. Periksa alamat dan kode pos toko, serta pastikan ORS_API_KEY sudah diisi.</div>@endif
    <form id="send-verification" method="post" action="{{ route('verification.send') }}">@csrf</form>
    <form method="post" action="{{ route('profile.update') }}" data-loading>@csrf @method('patch')
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="name">Nama</label><input id="name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $user->name) }}" required autocomplete="name">@error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-md-6"><label class="form-label" for="email">Email</label><input id="email" name="email" type="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $user->email) }}" required autocomplete="username">@error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                @if($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())<div class="small mt-2">Email belum diverifikasi. <button form="send-verification" class="btn btn-link btn-sm p-0 text-red">Kirim ulang verifikasi</button></div>@endif</div>
            <div class="col-12"><label class="form-label" for="whatsapp_phone">Nomor WhatsApp (format 08...)</label><input id="whatsapp_phone" name="whatsapp_phone" type="tel" maxlength="20" class="form-control @error('whatsapp_phone') is-invalid @enderror" value="{{ old('whatsapp_phone', $user->whatsapp_phone) }}">@error('whatsapp_phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="form-check mt-2"><input class="form-check-input" type="checkbox" name="whatsapp_opt_in" value="1" id="wa_opt" @checked(old('whatsapp_opt_in', $user->whatsapp_opt_in))><label class="form-check-label small" for="wa_opt">Saya setuju menerima notifikasi transaksi melalui WhatsApp.</label></div></div>
            @if($user->role === 'seller')
            <div class="col-12"><hr class="my-1"><h6 class="fw-bold mt-3 mb-0"><i class="bi bi-shop me-2 text-red"></i>Profil toko</h6></div>
            <div class="col-md-6"><label class="form-label" for="nama_toko">Nama toko</label><input id="nama_toko" name="nama_toko" maxlength="255" class="form-control @error('nama_toko') is-invalid @enderror" value="{{ old('nama_toko', $user->nama_toko) }}" placeholder="{{ $user->name }}">@error('nama_toko')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-12"><label class="form-label" for="lokasi">Alamat jalan toko</label><input id="lokasi" name="lokasi" maxlength="255" class="form-control @error('lokasi') is-invalid @enderror" value="{{ old('lokasi', $user->lokasi) }}" placeholder="Nama jalan, nomor, dusun/lingkungan" required>@error('lokasi')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-md-6"><label class="form-label" for="store_province_code">Provinsi toko</label><select id="store_province_code" name="store_province_code" class="form-select @error('store_province_code') is-invalid @enderror" required data-selected="{{ old('store_province_code', $user->store_province_code) }}"><option value="">Pilih provinsi</option></select>@error('store_province_code')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-md-6"><label class="form-label" for="store_regency_code">Kabupaten/kota toko</label><select id="store_regency_code" name="store_regency_code" class="form-select @error('store_regency_code') is-invalid @enderror" required data-selected="{{ old('store_regency_code', $user->store_regency_code) }}" disabled><option value="">Pilih kabupaten/kota</option></select>@error('store_regency_code')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-md-6"><label class="form-label" for="store_district_code">Kecamatan toko</label><select id="store_district_code" name="store_district_code" class="form-select @error('store_district_code') is-invalid @enderror" required data-selected="{{ old('store_district_code', $user->store_district_code) }}" disabled><option value="">Pilih kecamatan</option></select>@error('store_district_code')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-md-6"><label class="form-label" for="store_village_code">Desa/kelurahan toko</label><select id="store_village_code" name="store_village_code" class="form-select @error('store_village_code') is-invalid @enderror" required data-selected="{{ old('store_village_code', $user->store_village_code) }}" disabled><option value="">Pilih desa/kelurahan</option></select>@error('store_village_code')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-md-6"><label class="form-label" for="kode_pos">Kode pos toko <span class="text-secondary fw-normal">(opsional, membantu pencocokan ongkir)</span></label><input id="kode_pos" name="kode_pos" inputmode="numeric" maxlength="5" class="form-control @error('kode_pos') is-invalid @enderror" value="{{ old('kode_pos', $user->kode_pos) }}" placeholder="5 digit">@error('kode_pos')<div class="invalid-feedback">{{ $message }}</div>@enderror<div class="form-text">Wilayah toko tetap harus dipilih agar asal pengiriman akurat.@if($user->latitude !== null) <i class="bi bi-geo-alt-fill text-success"></i> Lokasi peta tersimpan.@endif</div></div>
            <div class="col-12"><label class="form-label" for="cerita_pengrajin">Cerita pengrajin <span class="text-secondary fw-normal">(opsional)</span></label><textarea id="cerita_pengrajin" name="cerita_pengrajin" rows="4" maxlength="3000" class="form-control @error('cerita_pengrajin') is-invalid @enderror" placeholder="Ceritakan siapa Anda, sudah berapa lama berkarya, dan nilai budaya yang dijaga.">{{ old('cerita_pengrajin', $user->cerita_pengrajin) }}</textarea>@error('cerita_pengrajin')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-12"><label class="form-label" for="legalitas_usaha">Legalitas usaha <span class="text-secondary fw-normal">(opsional; diperiksa admin untuk badge Terverifikasi)</span></label><input id="legalitas_usaha" name="legalitas_usaha" maxlength="200" class="form-control @error('legalitas_usaha') is-invalid @enderror" value="{{ old('legalitas_usaha', $user->legalitas_usaha) }}" placeholder="Contoh: NIB 1234567890123, IUMK, PIRT"></div>
            <div class="col-12"><label class="form-label" for="bio">Tentang toko</label><textarea id="bio" name="bio" rows="4" maxlength="1000" class="form-control @error('bio') is-invalid @enderror" placeholder="Ceritakan kisah usaha, keunggulan, dan produk andalanmu...">{{ old('bio', $user->bio) }}</textarea>@error('bio')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            @endif
        </div>
        <button type="submit" class="btn btn-red mt-4 px-4">Simpan perubahan</button>
    </form>
</section>
@if($user->role === 'seller')
@push('scripts')
<script>
(function(){
  const wilayahBase=@json(url('/wilayah'));
  const fields=[['store_province_code','provinces','Pilih provinsi'],['store_regency_code','regencies','Pilih kabupaten/kota'],['store_district_code','districts','Pilih kecamatan'],['store_village_code','villages','Pilih desa/kelurahan']];
  const selects=fields.map(([id])=>document.getElementById(id));
  async function fill(index,parent,selected=''){
    const select=selects[index], [id,level,placeholder]=fields[index];
    select.innerHTML='<option value="">'+placeholder+'</option>'; select.disabled=true;
    if(index>0&&!parent)return;
    const url=wilayahBase+'/'+level+(parent?'/'+encodeURIComponent(parent):'');
    const response=await fetch(url,{headers:{Accept:'application/json'}}); const body=await response.json();
    if(!response.ok||!body.success)throw new Error(body.message||'Data wilayah gagal dimuat.');
    for(const item of body.data.items){const option=document.createElement('option');option.value=item.code;option.textContent=item.name;select.append(option);}
    select.disabled=false; if(selected)select.value=selected;
  }
  async function init(){
    try{
      const saved=selects.map(s=>s.dataset.selected);
      await fill(0,null,saved[0]);
      for(let i=1;i<4;i++)await fill(i,selects[i-1].value,saved[i]);
      selects.forEach((select,index)=>select.addEventListener('change',async()=>{
        try{for(let next=index+1;next<4;next++)await fill(next,selects[next-1].value,'');}
        catch(error){PL.toast(error.message,'error');}
      }));
    }catch(error){PL.toast(error.message,'error');}
  }
  init();
})();
</script>
@endpush
@endif
