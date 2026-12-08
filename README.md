# Pasar Nusantara — E-Commerce UMKM

Aplikasi e-commerce untuk mendukung UMKM lokal Jawa Timur, dilengkapi **rekomendasi produk berbasis perilaku pengguna**.
Dibuat untuk **Tugas Akhir Pemrograman Web Lanjut — Soal 2** (Universitas 17 Agustus 1945 Surabaya).

> **Demo online:** `https://<isi-url-hosting-anda>`
> **Repository:** `https://github.com/<username>/umkm-store`

## Fitur (sesuai soal)

| No | Fitur | Implementasi |
|----|-------|--------------|
| a | Katalog produk dengan pencarian & filter | Pencarian + saran otomatis (AJAX), filter kategori, rentang harga, ketersediaan stok, 5 pilihan urutan, paginasi |
| b | Keranjang, checkout, simulasi pembayaran | Keranjang berbasis session (tanpa reload), checkout dengan transaksi database + kunci stok, simulasi Virtual Account / QRIS / E-wallet / COD, hitung mundur 24 jam, pembatalan otomatis bila tidak dibayar |
| c | Rekomendasi produk berbasis perilaku | PHP: *co-occurrence* (sering dibeli bersama) + skor personal hibrida (perilaku lihat/keranjang/beli + *time decay*). JS: "Terakhir dilihat" (localStorage). Lihat [docs/LOGIKA_REKOMENDASI.md](docs/LOGIKA_REKOMENDASI.md) |
| d | Manajemen produk, stok, pesanan (Admin) | Dashboard omzet (Chart.js), CRUD produk + upload foto, update stok cepat, kategori, pengelolaan status pesanan, insight produk yang sering dibeli bersama |
| e | Tampilan responsif & user-friendly | Mobile-first, CSS Grid/Flexbox, lihat [docs/DESAIN_UI_UX.md](docs/DESAIN_UI_UX.md) |

## Akun Demo

| Role | Email | Password |
|------|-------|----------|
| Admin | admin@umkm.id | admin123 |
| Pelanggan | andi@mail.com, dewi@mail.com, rizky@mail.com, maya@mail.com, fajar@mail.com | user123 |

Database contoh sudah berisi 20 produk dan 42 pesanan riwayat, sehingga rekomendasi langsung bisa dicoba.

## Teknologi

HTML5 · CSS3 · JavaScript (ES6, Fetch API, localStorage) · PHP 8 native (PDO) · MySQL/MariaDB · Chart.js (disertakan lokal)

## Struktur Folder

```
umkm-store/
├── admin/                # Dashboard, produk, kategori, pesanan
├── api/                  # cart.php (keranjang AJAX), search.php (autocomplete)
├── assets/css, assets/js # Tampilan & interaksi
├── config/config.php     # Pengaturan database, ongkir, batas bayar
├── database/umkm_store.sql
├── docs/                 # Logika rekomendasi, desain UI/UX, screenshot
├── includes/
│   ├── rekomendasi.php   # ★ Mesin rekomendasi
│   ├── cart.php          # Logika keranjang
│   └── auth.php, functions.php, header.php, footer.php, ...
├── uploads/produk/       # Foto produk
├── index.php  produk.php  detail.php  keranjang.php  checkout.php
├── bayar.php  pesanan.php  login.php  register.php  img.php
```

## Instalasi Lokal (XAMPP)

1. Salin folder ke `C:\xampp\htdocs\umkm-store`.
2. Start **Apache** & **MySQL**.
3. phpMyAdmin → **Import** `database/umkm_store.sql`.
4. Buka `http://localhost/umkm-store`.

## Deploy ke Hosting (InfinityFree)

Langkahnya sama dengan Soal 1:
1. Buat database baru di **MySQL Databases** (misalnya `if0_xxx_umkm`).
2. Hapus baris `CREATE DATABASE ...` dan `USE umkm_store;` dari file SQL, lalu import.
3. Di salinan khusus hosting, isi `config/config.php` dengan data database hosting dan tambahkan `define('BASE_URL', '');`.
4. Upload isi folder ke `htdocs` (atau ke akun hosting / subdomain kedua jika Soal 1 sudah memakai `htdocs`).

## Keamanan

PDO prepared statement · `htmlspecialchars` untuk semua output · token CSRF di setiap form & AJAX · `password_hash` · `session_regenerate_id` · transaksi DB + `SELECT … FOR UPDATE` saat checkout (mencegah stok minus) · validasi MIME upload & larangan eksekusi PHP di folder uploads · otorisasi admin di sisi server.
