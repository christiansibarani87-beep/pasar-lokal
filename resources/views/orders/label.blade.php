<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Resi Pesanan #{{ $order->id }} - PasarLokal</title>
<style>
*{box-sizing:border-box}body{font-family:Arial,sans-serif;color:#111;background:#f3f4f6;margin:0;padding:24px}
.sheet{background:#fff;max-width:780px;margin:0 auto;padding:28px;border:1px solid #ddd}
.top{display:flex;justify-content:space-between;align-items:flex-start;border-bottom:2px solid #111;padding-bottom:16px}
.brand{font-size:24px;font-weight:800;color:#c92332}.muted{color:#555;font-size:12px}.row{display:grid;grid-template-columns:1fr 1fr;gap:18px;margin:20px 0}
.block{border:1px solid #bbb;padding:14px;min-height:125px}.label{font-size:11px;color:#555;text-transform:uppercase;letter-spacing:.06em;margin-bottom:7px}
h3{margin:0 0 8px;font-size:15px}.tracking{text-align:center;border:2px dashed #333;padding:16px;margin:16px 0}
.tracking strong{font-size:22px;letter-spacing:2px}.meta{display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px;margin-top:16px}
.meta div{border:1px solid #ccc;padding:10px}.meta small{display:block;color:#555;font-size:10px;margin-bottom:5px}
table{width:100%;border-collapse:collapse;margin-top:15px}td,th{border:1px solid #bbb;padding:9px;text-align:left;font-size:12px}
.actions{max-width:780px;margin:12px auto;display:flex;justify-content:flex-end;gap:8px}
button,a.btn{padding:10px 15px;border:0;border-radius:6px;background:#c92332;color:#fff;text-decoration:none;cursor:pointer}
@media print{body{padding:0;background:#fff}.sheet{border:0;max-width:none;padding:8mm}.actions{display:none}@page{size:A5 portrait;margin:8mm}}
@media(max-width:600px){body{padding:8px}.row{grid-template-columns:1fr}.meta{grid-template-columns:1fr 1fr}}
</style>
</head>
<body>
<div class="actions"><button onclick="window.print()">Cetak resi</button><a class="btn" href="{{ route('orders.index') }}">Kembali</a></div>
<main class="sheet">
    <div class="top">
        <div><div class="brand">PasarLokal</div><div class="muted">Label pengiriman marketplace</div></div>
        <div style="text-align:right"><strong>ORDER #{{ $order->id }}</strong><div class="muted">{{ $order->created_at->format('d/m/Y H:i') }}</div></div>
    </div>
    <div class="tracking">
        <div class="label">Nomor resi / tracking</div>
        <strong>{{ $order->resi }}</strong>
        <div class="muted" style="margin-top:6px">{{ $order->kurir_label ?: strtoupper($order->kurir ?: 'Ekspedisi') }}</div>
        <svg id="resiBarcode" style="max-width:100%;height:62px;margin-top:10px"></svg>
    </div>
    <div class="row">
        <section class="block">
            <div class="label">Pengirim / Toko</div>
            <h3>{{ $order->product?->seller?->nama_tampil ?? $order->product?->nama_penjual ?? 'Penjual PasarLokal' }}</h3>
            <div>{{ $order->product?->seller?->lokasi ?? 'Alamat toko belum dicantumkan' }}</div>
            <div>{{ $order->product?->seller?->whatsapp_phone }}</div>
            <div class="muted">Asal: {{ $order->product?->seller?->lokasi ?? 'Indonesia' }}</div>
        </section>
        <section class="block">
            <div class="label">Penerima</div>
            <h3>{{ $order->nama_pembeli }}</h3>
            <div>{{ $order->alamat }}</div>
            <div>{{ $order->kota_tujuan }} {{ $order->kode_pos }}</div>
            <div>{{ $order->nomor_hp }}</div>
        </section>
    </div>
    <div class="meta">
        <div><small>EKSPEDISI</small><strong>{{ $order->kurir_label ?: 'Diisi penjual' }}</strong></div>
        <div><small>LAYANAN / ESTIMASI</small><strong>{{ $order->estimasi ?: '—' }}</strong></div>
        <div><small>BERAT / JUMLAH</small><strong>{{ $order->product?->berat_gram ? number_format($order->product->berat_gram * $order->jumlah).' gram' : '—' }} / {{ $order->jumlah }}</strong></div>
    </div>
    <table>
        <thead><tr><th>Nama produk</th><th>Varian</th><th>Jumlah</th><th>Total barang</th></tr></thead>
        <tbody><tr><td>{{ $order->product?->nama_produk ?? 'Produk' }}</td><td>{{ $order->varian ?: '—' }}</td><td>{{ $order->jumlah }}</td><td>Rp {{ number_format($order->total_harga,0,',','.') }}</td></tr></tbody>
    </table>
    <div class="muted" style="margin-top:18px">
        @if($order->hasInternalResi())
            Catatan: Nomor resi di atas adalah <strong>nomor internal PasarLokal</strong> (bukan waybill resmi ekspedisi). Tempel label ini pada paket, lalu serahkan ke kurir {{ $order->kurir_label ?: 'pilihan pembeli' }}. Bila ekspedisi menerbitkan nomor resi resmi, penjual dapat menggantinya lewat tombol "Ubah resi".
        @else
            Catatan: Template ini merupakan label internal PasarLokal, bukan label resmi yang diterbitkan ekspedisi. Untuk layanan pickup/drop-off, gunakan label resmi dari ekspedisi.
        @endif
    </div>
</main>
<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>
<script>
if (new URLSearchParams(location.search).get('print') === '1') { window.addEventListener('load', () => setTimeout(() => window.print(), 400)); }
try { JsBarcode("#resiBarcode", @json($order->resi), {format:"CODE128",displayValue:false,margin:0,lineColor:"#111"}); } catch(e) {}
</script>
</body></html>
