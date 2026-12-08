# Desain Antarmuka (UI/UX)
## Pasar Nusantara — E-Commerce UMKM

Tangkapan layar ada di folder `docs/screenshots/`.

---

## 1. Persona Pengguna

| Persona | Kebutuhan | Implikasi desain |
|---------|-----------|------------------|
| **Pembeli** (mahasiswa/pekerja, 18–40 th, belanja lewat HP) | Cepat menemukan produk, harga jelas, bayar mudah | Desain *mobile-first*, pencarian di posisi paling atas, harga besar dan tebal |
| **Pemilik UMKM** (admin, tidak terlalu teknis) | Mengelola stok & pesanan tanpa ribet | Dashboard berisi angka penting, update stok langsung dari tabel, peringatan stok menipis |

## 2. Identitas Visual

| Elemen | Pilihan | Alasan |
|--------|---------|--------|
| Warna utama | Hijau teal `#0f766e` | Kesan alami, segar, dan terpercaya, cocok untuk produk lokal |
| Warna aksen | Oranye bata `#ea580c` | Kontras tinggi untuk elemen penting: jumlah keranjang, stok menipis, hitung mundur pembayaran |
| Latar | Putih kehijauan `#f8faf9` | Lembut di mata, membuat kartu produk menonjol |
| Font | *System font* (Segoe UI / Roboto / SF) | Cepat dimuat (tidak perlu unduh font), terbaca baik di semua perangkat |
| Sudut | *Rounded* 10–14 px | Kesan ramah dan modern |
| Ikon kategori | Emoji | Langsung dikenali tanpa file gambar tambahan |

Gambar produk yang belum diunggah admin dibuat otomatis (`img.php`) sebagai ilustrasi SVG dengan warna sesuai kategori, sehingga katalog tetap rapi dan konsisten.

## 3. Alur Pengguna (User Flow) Pembeli

```
Beranda ──► Katalog (cari / filter) ──► Detail produk ──► + Keranjang
                                                              │
     Pesanan Saya ◄── Simulasi bayar ◄── Checkout ◄── Keranjang
                         (VA / QRIS / E-wallet / COD)
```

Login **tidak diwajibkan** sampai checkout. Pengunjung bisa langsung menjelajah dan mengisi keranjang. Ini mengurangi hambatan (*friction*) yang sering membuat calon pembeli pergi.

## 4. Prinsip UX yang Diterapkan

| Prinsip | Penerapan |
|---------|-----------|
| **Umpan balik instan** | Tambah ke keranjang tanpa reload, angka keranjang "memantul", muncul *toast* "Lihat keranjang" |
| **Mencegah kesalahan** | Tombol +/− dibatasi stok, tombol dinonaktifkan saat stok habis, validasi form langsung menunjuk kolom yang salah |
| **Pengenalan, bukan hafalan** | Saran otomatis saat mengetik di kotak pencarian, lengkap dengan foto dan harga |
| **Visibilitas status** | Langkah checkout (1-2-3), *stepper* status pesanan, label warna untuk setiap status |
| **Motivasi belanja** | Progress bar "Belanja RpX lagi untuk gratis ongkir" di keranjang |
| **Transparansi rekomendasi** | Setiap produk rekomendasi menampilkan alasan, misalnya "100% pembeli juga membeli ini" |
| **Rasa urgensi yang jujur** | Label "Sisa 4" hanya muncul bila stok memang ≤ 5; hitung mundur batas bayar |
| **Keadaan kosong yang membantu** | Keranjang kosong / pencarian tanpa hasil menampilkan ilustrasi dan tombol ajakan |

## 5. Desain Responsif

| Lebar layar | Perubahan tata letak |
|-------------|----------------------|
| > 960 px | Katalog dengan panel filter di samping, grid produk 4–5 kolom |
| ≤ 960 px | Panel filter disembunyikan (dibuka lewat tombol "⚙ Filter"), detail produk & keranjang menjadi satu kolom |
| ≤ 768 px | Sidebar admin berubah menjadi menu ☰ |
| ≤ 640 px | Kotak pencarian turun ke baris sendiri, grid produk 2 kolom, item keranjang tersusun ulang dengan CSS Grid Areas |

Teknik CSS yang dipakai: CSS Variables, Flexbox, Grid (`auto-fill`, `minmax`, `grid-template-areas`), `aspect-ratio`, `clamp()` untuk ukuran judul, dan selektor `:has()` untuk menyorot metode bayar yang dipilih.

## 6. Aksesibilitas Dasar

- Semua tombol ikon memiliki `aria-label` (keranjang, hapus, +/−)
- Kontras teks memenuhi rasio WCAG AA
- Fokus input diberi *outline* jelas
- Navigasi saran pencarian bisa memakai keyboard (↑ ↓ Enter Esc)
- `aria-live` pada area *toast* agar dibacakan *screen reader*
