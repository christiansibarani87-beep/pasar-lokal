{{-- Form bersama untuk tambah & ubah produk. Variabel: $product (null saat tambah), $categories --}}
@php
    $p = $product ?? null;
    $initialVariants = old('variants', $p ? $p->variants->map(fn ($v) => ['id' => $v->id, 'jenis' => $v->jenis, 'ukuran' => $v->ukuran, 'harga' => (int) $v->harga, 'stok' => $v->stok])->all() : []);
    $hasVar = count($initialVariants) > 0;
@endphp
@if($errors->any())<div class="alert alert-danger rounded-3"><strong>Periksa kembali data berikut:</strong><ul class="mb-0 mt-2">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

<h6 class="fw-bold mb-3"><i class="bi bi-1-circle-fill text-red me-2"></i>Informasi dasar</h6>
<div class="row g-3 mb-4">
    <div class="col-md-8"><label class="form-label">Nama produk *</label><input name="nama_produk" class="form-control" value="{{ old('nama_produk', $p->nama_produk ?? '') }}" placeholder="Contoh: Kopi Arabika Sidikalang" required maxlength="255"></div>
    <div class="col-md-4"><label class="form-label">Kategori *</label><select name="category_id" class="form-select" required><option value="">Pilih kategori</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id', $p->category_id ?? '') == $category->id)>{{ $category->nama_kategori }}</option>@endforeach</select></div>
    <div class="col-md-6"><label class="form-label">Asal daerah *</label><input name="asal_daerah" class="form-control" value="{{ old('asal_daerah', $p->asal_daerah ?? '') }}" placeholder="Contoh: Dairi, Sumatera Utara" required></div>
    <div class="col-12">
        <label class="form-label" for="deskripsi">Deskripsi produk *</label>
        <textarea id="deskripsi" name="deskripsi" class="form-control" rows="6" required minlength="20" maxlength="5000" placeholder="Ceritakan keunggulan, bahan, proses pembuatan, cara penggunaan, dan hal penting lain yang ingin diketahui pembeli...">{{ old('deskripsi', $p->deskripsi ?? '') }}</textarea>
        <div class="d-flex justify-content-between small mt-1"><span class="text-secondary">Deskripsi yang lengkap membuat pembeli lebih yakin.</span><span id="descCount" class="text-secondary"></span></div>
    </div>
    <div class="col-12">
        <label class="form-label" for="cerita"><i class="bi bi-book me-1 text-red"></i>Cerita di balik karya <span class="text-secondary fw-normal">(opsional)</span></label>
        <textarea id="cerita" name="cerita" class="form-control" rows="4" maxlength="3000" placeholder="Siapa yang membuatnya? Apa makna budayanya? Bagaimana prosesnya turun-temurun? Cerita membuat produk lokal lebih bernilai.">{{ old('cerita', $p->cerita ?? '') }}</textarea>
        @error('cerita')<div class="text-danger small">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6"><label class="form-label" for="bahan">Bahan utama <span class="text-secondary fw-normal">(opsional)</span></label><input id="bahan" name="bahan" class="form-control" maxlength="150" value="{{ old('bahan', $p->bahan ?? '') }}" placeholder="Contoh: Kain tenun ulos, pewarna alami"></div>
    <div class="col-md-6"><label class="form-label" for="sertifikasi">Sertifikasi / legalitas <span class="text-secondary fw-normal">(opsional)</span></label><input id="sertifikasi" name="sertifikasi" class="form-control" maxlength="200" value="{{ old('sertifikasi', $p->sertifikasi ?? '') }}" placeholder="Contoh: PIRT 2051207010123, Halal MUI, Indikasi Geografis"></div>
    <div class="col-md-6"><label class="form-label" for="preorder_days">Pre-order (hari pengerjaan) <span class="text-secondary fw-normal">(kosongkan bila siap kirim)</span></label><input id="preorder_days" type="number" min="1" max="90" name="preorder_days" class="form-control" value="{{ old('preorder_days', $p->preorder_days ?? '') }}" placeholder="Contoh: 7"><div class="form-text">Untuk karya yang dibuat setelah dipesan. Isi stok sebagai kuota pesanan yang sanggup Anda kerjakan.</div></div>
</div>

<h6 class="fw-bold mb-3"><i class="bi bi-2-circle-fill text-red me-2"></i>Foto produk <small class="text-secondary fw-normal">— foto pertama menjadi sampul</small></h6>
<div class="mb-4">
    @if($p && $p->images->isNotEmpty())
    <div class="preview-grid mb-3" id="existingImages">
        @foreach($p->images as $img)
        <div class="preview-item">
            <img src="{{ $img->url }}" alt="Foto {{ $loop->iteration }}" onerror="this.onerror=null;this.src='https://placehold.co/300x300/F4E8E5/B91C35?text=?';">
            <input type="checkbox" name="hapus_gambar[]" value="{{ $img->id }}" hidden>
            <button type="button" class="rm" title="Hapus foto ini"><i class="bi bi-trash"></i></button>
            <label class="cover-pick"><input type="radio" name="sampul_id" value="{{ $img->id }}" @checked($loop->first)>Sampul</label>
        </div>
        @endforeach
    </div>
    @else<div id="existingImages" hidden></div>@endif
    <div class="dropzone" id="dropzone"><i class="bi bi-cloud-arrow-up fs-2 text-red"></i><div class="fw-bold">Tarik foto ke sini atau klik untuk memilih</div><small class="text-secondary">Bisa pilih banyak sekaligus · JPG, PNG, WEBP, GIF, AVIF · maks. 5 MB/foto · <span id="photoCounter">0 / {{ \App\Models\Product::MAX_IMAGES }} foto</span></small></div>
    <input type="file" id="gambarFiles" name="gambar_files[]" multiple hidden accept=".jpg,.jpeg,.png,.webp,.gif,.bmp,.avif">
    <div class="preview-grid mt-3" id="newPreviews"></div>
    <details class="mt-3"><summary class="small text-secondary" style="cursor:pointer">Atau tambahkan foto lewat URL</summary><input type="url" name="gambar" class="form-control mt-2" value="{{ old('gambar') }}" placeholder="https://alamat-gambar-langsung.jpg"></details>
</div>

<h6 class="fw-bold mb-3"><i class="bi bi-3-circle-fill text-red me-2"></i>Harga &amp; stok</h6>
<div class="row g-3 mb-2">
    <div class="col-md-6"><label class="form-label">Harga (Rp) *</label><input type="number" name="harga" class="form-control" min="0" step="1" value="{{ old('harga', isset($p) ? (int) $p->harga : '') }}" placeholder="50000" @disabled($hasVar) @required(!$hasVar)></div>
    <div class="col-md-6"><label class="form-label">Berat per satuan (gram) *</label><input type="number" name="berat_gram" class="form-control" min="1" max="100000" value="{{ old('berat_gram', $p->berat_gram ?? 500) }}" required><div class="form-text">Dipakai untuk menghitung ongkir.</div></div>
    <div class="col-md-6"><label class="form-label">Stok *</label><input type="number" name="stok" class="form-control" min="0" value="{{ old('stok', $p->stok ?? 0) }}" @disabled($hasVar) @required(!$hasVar)></div>
</div>
<div class="alert alert-info small py-2 {{ $hasVar ? '' : 'd-none' }}" id="baseNote"><i class="bi bi-info-circle me-1"></i>Harga dan stok dihitung otomatis dari varian di bawah (harga = termurah, stok = total).</div>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-4 mb-2">
    <h6 class="fw-bold mb-0"><i class="bi bi-4-circle-fill text-red me-2"></i>Jenis &amp; ukuran <small class="text-secondary fw-normal">(opsional)</small></h6>
    <div class="d-flex flex-wrap gap-2"><button type="button" class="btn btn-sm btn-soft" data-preset="ukuran" data-values="S|M|L|XL">+ Ukuran S–XL</button><button type="button" class="btn btn-sm btn-soft" data-preset="ukuran" data-values="250 gr|500 gr|1 kg">+ Berat</button><button type="button" class="btn btn-sm btn-red" id="addVariant"><i class="bi bi-plus-lg me-1"></i>Tambah varian</button></div>
</div>
<p class="small text-secondary mb-2" id="variantEmpty">Produk dijual satu pilihan saja. Klik <strong>Tambah varian</strong> bila produk punya beberapa jenis (mis. Original, Pedas) atau ukuran (mis. 250 gr, L) dengan harga &amp; stok berbeda.</p>
<div class="d-grid gap-2" id="variantList" data-next="{{ count($initialVariants) + 100 }}" data-initial='@json(array_values($initialVariants), JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)'></div>
<div class="small fw-bold mt-2 text-red" id="variantSummary"></div>
<template id="variantTpl">
    <div class="variant-row"><div class="row g-2 align-items-end">
        <input type="hidden" name="variants[__i__][id]">
        <div class="col-6 col-md-3"><label class="form-label small mb-1">Jenis</label><input name="variants[__i__][jenis]" class="form-control form-control-sm" maxlength="60" placeholder="Pedas"></div>
        <div class="col-6 col-md-3"><label class="form-label small mb-1">Ukuran</label><input name="variants[__i__][ukuran]" class="form-control form-control-sm" maxlength="60" placeholder="250 gr"></div>
        <div class="col-5 col-md-3"><label class="form-label small mb-1">Harga (Rp)</label><input type="number" min="0" step="1" name="variants[__i__][harga]" class="form-control form-control-sm" required></div>
        <div class="col-5 col-md-2"><label class="form-label small mb-1">Stok</label><input type="number" min="0" name="variants[__i__][stok]" class="form-control form-control-sm" value="0" required></div>
        <div class="col-2 col-md-1 text-end"><button type="button" class="btn btn-sm btn-outline-danger" data-remove aria-label="Hapus varian"><i class="bi bi-trash"></i></button></div>
    </div></div>
</template>
