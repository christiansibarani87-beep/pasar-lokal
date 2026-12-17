# Integrasi WhatsApp Pasar Lokal (Meta Cloud API)

## Fitur yang disiapkan
- Notifikasi konfirmasi pesanan kepada pembeli (hanya setelah pembeli mencentang persetujuan WhatsApp).
- Notifikasi pesanan baru kepada penjual (penjual harus mengisi nomor WhatsApp dan memberi persetujuan di profil).
- Tombol `Chat Penjual` di halaman detail produk, menggunakan tautan `wa.me`.
- Notifikasi perubahan status kepada pembeli yang menyetujui notifikasi.
- Chatbot FAQ sederhana melalui webhook WhatsApp (produk, cara pesan, pembayaran, pengiriman, admin).

## 1. Siapkan Meta Cloud API
1. Buka https://developers.facebook.com/ dan buat aplikasi Meta.
2. Tambahkan produk WhatsApp, lalu siapkan WhatsApp Business Account dan nomor bisnis.
3. Ambil **Phone Number ID** dan access token dari WhatsApp > API Setup.
4. Untuk produksi, buat System User access token yang sesuai dan berikan izin `whatsapp_business_messaging` serta `whatsapp_business_management` sesuai kebutuhan aplikasi. Jangan gunakan token sementara untuk server produksi.
5. Siapkan metode pembayaran/akun bisnis sesuai ketentuan Meta sebelum mengirim pesan produksi.

## 2. Buat tiga template Utility di WhatsApp Manager
Template harus disetujui Meta sebelum notifikasi transaksi dikirim di luar jendela layanan pelanggan 24 jam. Buat dengan bahasa Indonesian (`id`) dan isi body berikut. Gunakan placeholder sesuai urutan:

- Nama `pasarlokal_order_confirmation` (5 variabel):
  `Halo {{1}}, pesanan #{{2}} untuk produk {{3}} sebanyak {{4}} unit telah kami terima. Total: {{5}}. Terima kasih telah berbelanja di Pasar Lokal.`
- Nama `pasarlokal_new_order` (5 variabel):
  `Halo {{1}}, ada pesanan baru #{{2}}. Produk: {{3}}. Pembeli: {{4}}. Jumlah: {{5}}. Silakan buka dashboard Pasar Lokal untuk memproses pesanan.`
- Nama `pasarlokal_order_status` (4 variabel):
  `Halo {{1}}, status pesanan #{{2}} untuk produk {{3}} telah diperbarui menjadi: {{4}}.`

Nama template dan jumlah/urutan variabel harus sama dengan konfigurasi dan kode. Jika Meta menyetujui nama lain, sesuaikan nilai `WHATSAPP_TEMPLATE_*` pada `.env`.

## 3. Isi `.env`
Tambahkan nilai asli dari Meta pada server Laravel (jangan masukkan token ke Git atau kirim ke orang lain):

```dotenv
APP_URL=https://domain-pasarlokal-kamu.com
WHATSAPP_GRAPH_VERSION=v26.0
WHATSAPP_PHONE_NUMBER_ID=ISI_PHONE_NUMBER_ID
WHATSAPP_ACCESS_TOKEN=ISI_ACCESS_TOKEN
WHATSAPP_VERIFY_TOKEN=BUAT_STRING_RAHASIA_SENDIRI
WHATSAPP_APP_SECRET=ISI_APP_SECRET_META
WHATSAPP_ADMIN_NUMBER=628xxxxxxxxxx
WHATSAPP_TEMPLATE_LANGUAGE=id
WHATSAPP_TEMPLATE_ORDER_BUYER=pasarlokal_order_confirmation
WHATSAPP_TEMPLATE_ORDER_SELLER=pasarlokal_new_order
WHATSAPP_TEMPLATE_STATUS_UPDATE=pasarlokal_order_status
WHATSAPP_ALLOW_FREEFORM=true
```

Kemudian jalankan:

```bash
php artisan config:clear
php artisan cache:clear
```

## 4. Daftarkan webhook Meta
- Callback URL: `https://domain-pasarlokal-kamu.com/api/whatsapp/webhook`
- Verify Token: nilai yang sama dengan `WHATSAPP_VERIFY_TOKEN`.
- Subscribe ke field `messages` pada WhatsApp webhook.
- Pastikan website dapat diakses melalui HTTPS publik. `localhost` tidak dapat menerima webhook langsung dari Meta; untuk pengembangan gunakan tunnel HTTPS yang aman.

## 5. Jalankan migrasi

```bash
php artisan migrate
php artisan storage:link
```

Jalankan dari direktori utama project Laravel. Migrasi baru menambah `users.whatsapp_phone`, `users.whatsapp_opt_in`, dan `orders.whatsapp_opt_in`; tidak menghapus data lama.

## 6. Penggunaan
- Penjual: isi nomor WhatsApp dan centang persetujuan di menu Profile.
- Pembeli: pada checkout isi nomor HP dan centang persetujuan notifikasi WhatsApp.
- Penjual: buka menu Pesanan Masuk, pilih status, lalu Simpan. Pesan status dikirim jika pembeli menyetujui notifikasi.
- Chatbot: pelanggan mengirim pesan ke nomor WhatsApp bisnis. Balasan otomatis aktif setelah webhook `messages` berhasil dihubungkan.

## Catatan kebijakan dan batasan
- Pesan bebas (text) untuk chatbot dibalas setelah pelanggan lebih dulu mengirim pesan, selama jendela layanan pelanggan 24 jam masih terbuka.
- Pesan bisnis yang memulai percakapan atau dikirim di luar jendela 24 jam harus memakai template yang disetujui Meta. Template dan biaya mengikuti ketentuan Meta.
- Tombol `Chat Penjual` membuka percakapan langsung dengan nomor WhatsApp penjual melalui `wa.me`; itu bukan pesan yang dikirim melalui nomor API marketplace.
- Kode mencatat kegagalan API ke `storage/logs/laravel.log`. Token jangan pernah dicatat atau ditampilkan.
- Chatbot ini adalah FAQ berbasis kata kunci, bukan AI generatif dan belum terhubung ke data status pesanan individual.

Mulai 1 Oktober 2026, Meta juga mengenakan biaya per pesan terkirim untuk pesan service/non-template. Pesan template Utility juga mengikuti tarif per pesan berdasarkan negara penerima. Periksa tarif terbaru pada WhatsApp Manager/Meta Pricing sebelum produksi.
