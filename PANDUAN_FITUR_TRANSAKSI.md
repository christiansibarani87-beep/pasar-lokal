# Panduan fitur pembayaran, ongkir, resi, dan Google Maps PasarLokal

## 1. Jalankan pembaruan database

Dari folder project:

```bash
php artisan migrate
php artisan optimize:clear
```

Migration baru menambahkan `kota_tujuan` ke tabel `orders`.

## 2. COD

COD tidak membutuhkan API pembayaran. Pembeli memilih COD saat checkout. Pesanan akan ditandai lunas ketika penjual menandai pesanan selesai (atau status pengiriman dari kurir menyatakan sudah terkirim). Penjual tetap perlu memastikan uang COD benar-benar diterima sebelum menyelesaikan pesanan.

## 3. E-wallet dan transfer bank

Integrasi online menggunakan Midtrans Snap. Buat akun Midtrans, ambil Server Key dan Client Key dari dashboard (mulai dengan Sandbox), lalu isi `.env`:

```dotenv
MIDTRANS_SERVER_KEY=SB-Mid-server-...
MIDTRANS_CLIENT_KEY=SB-Mid-client-...
MIDTRANS_IS_PRODUCTION=false
MIDTRANS_EXPIRY_MINUTES=1440
```

Pembeli memilih E-Wallet/QRIS atau Transfer Bank/Virtual Account saat checkout. Snap menampilkan kanal yang diaktifkan pada akun Midtrans. Kanal bank/e-wallet yang tersedia bergantung pada aktivasi akun dan pengaturan Midtrans.

Daftarkan Payment Notification URL di dashboard Midtrans:

```text
https://DOMAIN-KAMU/api/webhooks/midtrans
```

Jangan pernah menaruh Server Key di JavaScript/frontend atau membagikannya ke publik.

## 4. Ongkir dan ekspedisi

Checkout memakai RajaOngkir/Komerce V2 untuk mencari tarif kurir. Isi `.env`:

```dotenv
RAJAONGKIR_API_KEY=API_KEY_SHIPPING_COST
RAJAONGKIR_BASE_URL=https://rajaongkir.komerce.id/api/v1
RAJAONGKIR_COURIERS=jne:sicepat:jnt:anteraja
```

Lengkapi **lokasi dan kode pos toko** pada Profil > Profil Toko. Saat checkout, pembeli mengisi kecamatan/kota tujuan, alamat, dan kode pos. Aplikasi mencari ID wilayah RajaOngkir dari kode pos dan nama wilayah, lalu meminta tarif berdasarkan wilayah asal/tujuan dan berat paket. Jika satu kode pos cocok dengan beberapa kecamatan, tambahkan nama kecamatan agar lokasi dapat dibedakan. Kurir dan tarif yang tersedia mengikuti akun RajaOngkir.

RajaOngkir di konfigurasi ini dipakai untuk **menghitung tarif**. Penjual tetap mengatur pengiriman secara manual: ubah status menjadi Dikirim, lalu isi nomor resi. Pemesanan kurir otomatis melalui Biteship dimatikan agar tarif dari satu provider tidak dipakai untuk memesan layanan pada provider lain.

**Catatan:** Checkout keranjang saat cek ongkir aktif diarahkan ke checkout per produk, karena tarif perlu dihitung per produk/toko/berat. Fitur gabung checkout multi-toko memerlukan perhitungan dan pemecahan paket per penjual. API key RajaOngkir hanya diletakkan di server `.env`, jangan di JavaScript/frontend.

## 5. Template cetak resi

Setelah penjual mengisi nomor resi dan status pesanan menjadi Dikirim, tombol **Cetak resi** muncul pada daftar pesanan. Halaman label dapat dicetak ke printer atau disimpan sebagai PDF dari dialog print browser.

Template ini adalah label internal PasarLokal. Label resmi ekspedisi tetap harus diunduh dari dashboard ekspedisi/Biteship jika kurir mewajibkannya.

## 6. Google Maps

Aktifkan **Maps JavaScript API** pada Google Cloud Console, buat API key browser, lalu batasi key menggunakan HTTP referrer/domain website dan batasi API yang boleh dipakai. Isi:

```dotenv
GOOGLE_MAPS_BROWSER_KEY=API_KEY_BROWSER_GOOGLE_MAPS
```

Simpan lokasi dan kode pos toko pada profil penjual. Koordinat toko yang sudah tersedia akan ditampilkan pada peta interaktif. Jika key belum diisi, halaman memakai peta sematan Google Maps. Koordinat publik dibulatkan untuk mengurangi risiko membocorkan titik alamat persis.

Peta interaktif membutuhkan billing dan API yang sesuai pada project Google Cloud. Jangan gunakan key yang tidak dibatasi.

## 7. Bersihkan cache setelah mengubah `.env`

```bash
php artisan optimize:clear
php artisan config:clear
```

Untuk job notifikasi/pengiriman yang menggunakan queue, jalankan:

```bash
php artisan queue:work
```
