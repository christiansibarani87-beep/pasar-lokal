<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).


## Perbaikan PasarLokal (20 November 2026)

Versi ini mencakup:
- URL gambar dan upload file JPG/JPEG/PNG/WEBP/GIF/BMP/AVIF (maksimal 5 MB).
- URL tampilan gambar yang membedakan URL eksternal dan path hasil upload.
- Preview gambar pada form tambah dan edit produk.
- Penghapusan file gambar lama setelah gambar baru berhasil disimpan.
- Produk yang memiliki riwayat pesanan otomatis diarsipkan saat diminta dihapus; data pesanan tidak dihapus.
- Produk arsip disembunyikan dari marketplace dan dapat diaktifkan kembali dari dashboard penjual.

### Setelah menyalin folder project

1. Jalankan `composer install` jika folder `vendor` belum tersedia.
2. Pastikan file `.env` milik lokal sudah dikonfigurasi untuk database yang digunakan. File `.env` lokal sengaja tidak disertakan dalam ZIP.
3. Jalankan `php artisan migrate` untuk menambahkan kolom status aktif produk.
4. Jalankan `php artisan storage:link`. Jika muncul pesan link sudah ada, periksa bahwa `public/storage` menunjuk ke `storage/app/public`.
5. Jalankan `php artisan optimize:clear`.
6. Jalankan `php artisan serve`.

File upload disimpan pada `storage/app/public/produk` dan ditampilkan melalui URL `public/storage`.

## Integrasi WhatsApp Business Cloud API

Panduan konfigurasi Meta Cloud API, pembuatan template pesan, webhook, migrasi, dan pengujian tersedia di [WHATSAPP_SETUP.md](WHATSAPP_SETUP.md). Jangan membagikan file `.env` atau access token.

---

## Pembaruan fitur (November 2026)

Setelah `git pull`/ekstrak, jalankan:

```bash
composer install
php artisan migrate          # tabel baru: product_images, product_variants, reviews + kolom baru
php artisan storage:link     # bila belum
```

| Fitur | Ringkasan |
|---|---|
| Tema terang/gelap | Tombol di navbar/topbar/halaman login; tersimpan di `localStorage` (`pl-theme`), mengikuti pengaturan perangkat saat pertama kali. CSS: `public/css/pasarlokal-theme.css` |
| Interaktif | Pencarian & filter langsung (AJAX), toast notifikasi, animasi muncul saat scroll, counter angka, stepper jumlah, total checkout langsung berubah. JS: `public/js/pasarlokal.js` |
| Ulasan & rating | Hanya pembeli dengan pesanan **Selesai** untuk produk tsb. Satu ulasan/produk (bisa diubah/dihapus). Rata-rata bintang tampil di kartu produk, detail, dan profil toko |
| Profil & katalog penjual | `/penjual/{id}` — nama toko, lokasi, bio, statistik, katalog + cari/urut, ulasan terbaru. Diatur dari menu Profil & Akun |
| Jenis & ukuran | Penjual menambah banyak varian (jenis · ukuran · harga · stok). Harga produk = termurah, stok = total varian. Pembeli memilih varian di detail & checkout |
| Batalkan pesanan | Pembeli dapat membatalkan selama status **Menunggu** (dengan alasan); stok otomatis kembali. Penjual yang membatalkan juga mengembalikan stok; status Selesai/Dibatalkan bersifat final |
| Deskripsi produk | Wajib diisi (min. 20 karakter) dengan penghitung; tampil di tab Deskripsi (bisa "baca selengkapnya") dan cuplikan di kartu |
| Banyak foto + slider | Maks. 8 foto/produk (drag & drop, hapus, pilih sampul). Detail produk: carousel, thumbnail, swipe, tombol panah keyboard, dan zoom (lightbox) |
| Pencarian & filter di atas | Bilah pencarian menempel di atas daftar produk; panel filter (kategori, daerah, harga, rating, urutan, stok) bisa dibuka-tutup, dengan badge jumlah filter aktif dan chip filter |

---

## Audit transaksi & operasional (v2)

Jalankan `php artisan migrate` (migrasi baru: `2026_11_24_000001_add_order_timeline_fields`).

**Aturan pesanan** (semua ada di `app/Services/OrderService.php`):

| Aksi | Siapa | Syarat |
|---|---|---|
| Checkout | Pembeli | Produk aktif, jumlah ≤ stok (stok dikunci `lockForUpdate`, produk lalu varian) |
| Batalkan | Pembeli pemilik pesanan | Hanya status *Menunggu*; **alasan wajib** |
| Tolak/batalkan | Penjual pemilik produk | Status *Menunggu* atau *Diproses*; **alasan wajib** |
| Diproses → Dikirim → Selesai | Penjual pemilik produk | Harus berurutan, tidak boleh melompat |
| *Selesai* & *Dibatalkan* | – | Final. Pembatalan mengembalikan stok varian/produk |

**WhatsApp** (`app/Services/OrderNotifier.php`): pesanan baru → pembeli & penjual; perubahan status → pembeli (+ penjual bila dibatalkan pembeli). Hanya ke yang opt-in. Dibungkus `try/catch`, dikirim setelah transaksi selesai. Dicoba sebagai pesan biasa dulu; bila gagal (di luar jendela 24 jam) memakai template Meta. Template `WHATSAPP_TEMPLATE_STATUS_UPDATE` kini berisi 5 variabel: nama, no. pesanan, produk/varian, status, catatan/alasan.

**Webhook**: wajib mengisi `WHATSAPP_VERIFY_TOKEN` dan `WHATSAPP_APP_SECRET` di `.env`. Jika kosong, webhook menjawab 503 (tidak lagi menerima token kosong / permintaan tanpa tanda tangan).

**Parameter katalog**: `q`, `category_id`, `min_price`, `max_price`, `in_stock`, `sort` (`newest|price_asc|price_desc|rating|best_seller|name`), plus `daerah` dan `min_rating`.

**Dihapus** (sisa fitur peminjaman, tidak punya migrasi): `Alat`, `Peminjaman`, `DetailPeminjaman`, `AlatController`, `PeminjamanController`, `Api/AlatApiController`, `views/index.blade.php`, `views/peminjaman/`.

---

## v3 — Hardening, antrean, dan integrasi API

### Setup
```bash
composer install
php artisan migrate                 # migrasi baru: 2026_11_25_000001_add_payment_shipping_geo_fields
php artisan queue:work --tries=3    # WAJIB berjalan di produksi: WhatsApp, email, booking kurir, dll.
php artisan test                    # 118 tes (PHPUnit)
```
Tambahkan kunci baru di `.env` (lihat bagian bawah `.env.example`): `MIDTRANS_*`, `BITESHIP_*`, `ORS_API_KEY`, `NOTIFY_EMAIL`, `WHATSAPP_APP_SECRET`. **Semua integrasi bersifat opsional**: bila kunci kosong, fiturnya nonaktif dan alur lama tetap berjalan. Di produksi pakai `QUEUE_CONNECTION=database` (atau redis) dan jalankan `queue:work` lewat Supervisor/systemd.

### URL webhook yang didaftarkan di dashboard penyedia
| Penyedia | URL | Pengamanan |
|---|---|---|
| Midtrans (Payment Notification URL) | `{APP_URL}/api/webhooks/midtrans` | `signature_key` = SHA512(order_id+status_code+gross_amount+server key), idempoten |
| Biteship (event `order.status`, `order.waybill_id`, `order.price`) | `{APP_URL}/api/webhooks/biteship` | header rahasia (`BITESHIP_WEBHOOK_HEADER` / `BITESHIP_WEBHOOK_SECRET`) |
| Meta WhatsApp | `{APP_URL}/api/whatsapp/webhook` | verify token + `X-Hub-Signature-256` (`WHATSAPP_APP_SECRET`) |

Ketiganya menolak permintaan (503) bila rahasianya belum dikonfigurasi, dan dibatasi 120 permintaan/menit/IP.

### API REST (`/api`, format `{success, message, data, errors}`)
| Endpoint | Akses |
|---|---|
| `GET /products`, `GET /products/{id}`, `GET /sellers/{id}` | publik (hanya produk aktif; koordinat penjual dibulatkan ±1 km) |
| `POST /auth/token`, `DELETE /auth/token` | email+password → token Sanctum 30 hari (5 percobaan/menit/email+IP) |
| `POST /products` | penjual |
| `GET /orders`, `GET /orders/{id}`, `POST /orders/{id}/cancel`, `GET /orders/{id}/tracking` | pembeli pemilik / penjual pemilik produk (`OrderPolicy`) |
| `PATCH /orders/{id}/status`, `PATCH /orders/{id}/resi` | penjual pemilik produk |
| `POST /orders/{id}/pay`, `POST /shipping/rates`, `GET /geo/geocode`, `GET /geo/distance` | pembeli / login; 20 permintaan/menit (melindungi kuota API berbayar) |

Kode status: `401` belum login, `403` bukan pemilik/peran salah, `404`, `409` melanggar aturan status/stok, `422` validasi, `429` rate limit, `503` layanan eksternal tidak aktif/tidak terjangkau.

### Alur pembayaran, pengiriman, dan notifikasi
- **Ongkir** selalu dihitung ulang di server saat checkout (harga dari klien diabaikan). Setelah `BITESHIP_API_KEY` diisi, kurir + kode pos tujuan wajib; penjual wajib mengisi kode pos toko di Profil.
- **Pembayaran**: *Bayar sekarang* → Midtrans Snap. Status: `unpaid → pending → paid`, tidak pernah mundur. Kedaluwarsa pada pesanan *Menunggu* → dibatalkan otomatis (stok kembali). Pesanan terbayar lalu dibatalkan → `refund_pending` (**pengembalian dana dilakukan manual di dashboard Midtrans**; aplikasi hanya menandainya). `PAYMENT_REQUIRED_BEFORE_PROCESSING=true` mewajibkan lunas sebelum penjual memproses.
- **Pengiriman**: penjual mengisi resi manual, atau `SHIPPING_AUTO_BOOK=true` agar kurir dipesan otomatis lewat Biteship. Webhook `delivered` → pesanan otomatis *Selesai*.
- **Notifikasi**: WhatsApp (hanya yang opt-in) dan email berjalan lewat antrean; kegagalan tidak menggagalkan transaksi, WhatsApp di-retry 4× (30 dtk, 2 mnt, 10 mnt). Email dikirim berdampingan sebagai jalur kedua.


---

## v4 — Penyesuaian Proyek Akhir PABI

| Komponen PABI | Implementasi |
|---|---|
| Autentikasi | Laravel Breeze (login/register/reset password); CRUD & dashboard di balik `auth` + `can:access-seller` |
| Entitas utama | `Product` / tabel `products` (`seller_id` → `users.id`, `category_id` → `categories.id`, `nama_produk`, `deskripsi`, `harga`, `stok`, `asal_daerah`, `berat_gram`, `is_active`, `timestamps`) |
| CRUD web | `ProductController` (create/store/edit/update/destroy) + `ProductPolicy` (`create`, `update`, `delete`) |
| Index + cari + paginate | Publik: `GET /` (12/halaman). Penjual: `GET /seller/products` (10/halaman, `q`, `status`, `withQueryString()`) |
| API JSON | `GET/POST /api/products`, `GET/PUT/PATCH/DELETE /api/products/{id}` (token Sanctum untuk tulis) |
| Sisa modul peminjaman | Dipindah ke `_legacy_labborrow/` (di luar autoload); aman dihapus |

Uji: `php artisan test --filter=ProductCrudTest`
