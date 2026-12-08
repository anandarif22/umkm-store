# Penjelasan Logika Rekomendasi Produk
## Pasar Nusantara — E-Commerce UMKM

Kode lengkap: `includes/rekomendasi.php` (PHP) dan `assets/js/app.js` bagian 5 (JavaScript).

---

## 1. Data Perilaku yang Dikumpulkan

Setiap interaksi pelanggan dengan produk dicatat di tabel `aktivitas`:

| Perilaku | Kapan dicatat | File | Bobot |
|----------|---------------|------|-------|
| `lihat` | Membuka halaman detail produk | `detail.php` | 1 |
| `keranjang` | Menekan tombol "+ Keranjang" | `api/cart.php` | 3 |
| `beli` | Berhasil checkout | `checkout.php` | 5 |

Bobot "beli" paling besar karena membeli adalah sinyal minat paling kuat, sedangkan "melihat" bisa saja hanya iseng.

Pengunjung yang **belum login** tetap dicatat memakai `session_id`. Saat ia login, aktivitasnya dipindahkan ke akun (`attempt_login()` di `includes/auth.php`), sehingga rekomendasi tidak hilang.

Selain itu, tabel `pesanan_item` (histori pembelian seluruh pelanggan) dipakai untuk menghitung produk yang sering dibeli bersama.

---

## 2. Teknik 1 — "Sering Dibeli Bersama" (Item Co-occurrence / Association Rule)

**Ide:** jika banyak pesanan yang berisi produk A juga berisi produk B, maka pembeli A kemungkinan tertarik pada B.

**Rumus:**

```
support(A, B)     = jumlah pesanan yang berisi A DAN B
confidence(A → B) = support(A, B) / jumlah pesanan yang berisi A
```

**Contoh dari data aplikasi:**

| Fakta | Nilai |
|-------|-------|
| Pesanan berisi *Bumbu Rawon Instan* | 6 |
| Pesanan berisi *Bumbu Rawon* **dan** *Petis Udang* | 6 |
| confidence(Rawon → Petis) | 6 / 6 = **100%** |

Artinya semua pembeli bumbu rawon (pada data contoh) juga membeli petis udang. Ini masuk akal secara budaya, karena keduanya bumbu khas masakan Jawa Timur. Maka di halaman *Bumbu Rawon Instan* sistem menampilkan *Petis Udang Sidoarjo* dengan label "100% pembeli juga membeli ini". Angka ini berubah otomatis setiap ada pesanan baru.

**Query inti (self-join tabel `pesanan_item`):**

```sql
SELECT a.produk_id AS sumber, b.produk_id AS kandidat,
       COUNT(DISTINCT a.pesanan_id) AS support
FROM pesanan_item a
JOIN pesanan_item b ON b.pesanan_id = a.pesanan_id AND b.produk_id <> a.produk_id
JOIN pesanan ps ON ps.id = a.pesanan_id AND ps.status <> 'dibatalkan'
WHERE a.produk_id IN (:produk_sumber)
GROUP BY a.produk_id, b.produk_id;
```

**Dipakai di:**
- Halaman detail produk → bagian "Sering Dibeli Bersama"
- Halaman keranjang → "Lengkapi Belanjaan Anda" (sumber = semua isi keranjang)
- Dashboard admin → tabel "Insight Rekomendasi" (bahan ide paket *bundling*)

Kalau data pasangan belum cukup, sisa slot diisi produk **sekategori** yang paling laris (*fallback*).

---

## 3. Teknik 2 — "Rekomendasi untuk Anda" (Hybrid Scoring Personal)

Ditampilkan di beranda untuk pelanggan yang sudah punya histori. Langkahnya:

### Langkah 1: Hitung minat dengan *time decay*

Aktivitas lama dianggap kurang relevan dibanding aktivitas baru:

```
bobot_aktivitas = bobot_jenis × e^(−umur_hari / 30)
```

| Umur aktivitas | Pengali |
|----------------|---------|
| hari ini | 1,00 |
| 30 hari | 0,37 |
| 90 hari | 0,05 |

Dari sini dihitung dua hal:
- **minat_produk[p]** = total bobot aktivitas pada produk p
- **minat_kategori[k]** = total bobot aktivitas pada semua produk di kategori k

### Langkah 2: Ambil kandidat dari co-occurrence

Lima produk dengan minat tertinggi dijadikan "sumber", lalu dicari pasangan co-occurrence-nya (Teknik 1).

### Langkah 3: Hitung skor gabungan setiap produk

```
skor = 0,50 × S_cooccurrence + 0,35 × S_kategori + 0,15 × S_popularitas
```

| Komponen | Arti | Normalisasi |
|----------|------|-------------|
| S_cooccurrence | confidence × minat pada produk sumber | dibagi nilai tertinggi (0..1) |
| S_kategori | minat pengguna pada kategori produk ini | dibagi kategori terfavorit (0..1) |
| S_popularitas | jumlah terjual produk | dibagi produk terlaris (0..1) |

**Penyesuaian:**
- Produk yang **baru dibeli** (≤ 14 hari) → skor × 0,2, karena kecil kemungkinan dibeli lagi dalam waktu dekat.
- Produk yang **sudah pernah dilihat** → skor × 0,8, supaya muncul variasi produk baru.

### Langkah 4: Urutkan dan beri alasan

Delapan skor tertinggi ditampilkan beserta **alasan** yang mudah dipahami pengguna (transparansi):
- "Karena Anda tertarik *Kopi Arabika Ijen 200g*" → bila komponen co-occurrence dominan
- "Kategori favorit Anda: *Minuman & Kopi*" → bila komponen kategori dominan
- "Sedang populer" → selainnya

### Contoh perhitungan (ilustrasi, angka dibulatkan)

Pelanggan **Andi** sering membeli kopi dan keripik tempe. Untuk kandidat *Keripik Singkong Balado*:

| Komponen | Nilai | × Bobot | Hasil |
|----------|-------|---------|-------|
| S_cooccurrence (Keripik Tempe → Singkong, confidence tinggi) | 0,80 | 0,50 | 0,400 |
| S_kategori (Makanan Ringan, kategori favorit kedua) | 0,60 | 0,35 | 0,210 |
| S_popularitas (13 terjual / 18 tertinggi) | 0,72 | 0,15 | 0,108 |
| **Skor** | | | **0,718** |

Bandingkan dengan *Kain Batik Tulis* (Andi tidak pernah melihat batik): S_co = 0, S_kategori = 0, S_pop = 0 → skor 0. Produk ini tidak direkomendasikan untuk Andi.

---

## 4. Teknik 3 — Cold Start

Pengguna baru belum punya histori, sehingga rumus di atas tidak bisa dihitung. Solusinya, sistem menampilkan **produk terlaris** dengan judul "Paling Banyak Dibeli". Begitu pengguna mulai melihat produk, beranda langsung berubah menjadi "Rekomendasi untuk Anda". Ini bisa didemonstrasikan saat presentasi.

---

## 5. Peran JavaScript: "Terakhir Anda Lihat"

Di `assets/js/app.js` (bagian 5), setiap kali halaman detail dibuka, data produk disimpan ke **localStorage** browser (maksimal 10 produk terbaru). Beranda lalu menampilkan deretan "Terakhir Anda Lihat" tanpa request ke server.

| | Rekomendasi PHP | Rekomendasi JavaScript |
|---|---|---|
| Lokasi data | Database server | Browser pengguna (localStorage) |
| Dasar | Histori semua pelanggan + perilaku pengguna | Riwayat lihat pengguna itu saja |
| Kelebihan | Bisa menemukan pola antar-pelanggan | Instan, tanpa beban server, tetap jalan walau belum login |

---

## 6. Keterbatasan & Pengembangan Lanjut

1. **Data sedikit = rekomendasi kurang akurat.** Pada toko baru, co-occurrence bisa bias. Ini diatasi dengan fallback kategori dan terlaris.
2. **Skalabilitas.** Self-join `pesanan_item` dihitung setiap kali halaman dibuka. Untuk ribuan pesanan, hasil co-occurrence sebaiknya dihitung berkala (*cron job*) dan disimpan di tabel cache.
3. **Bobot (0,50 / 0,35 / 0,15) ditentukan secara heuristik.** Idealnya diuji dengan A/B testing atau metrik *click-through rate*.
4. **Pengembangan:** *collaborative filtering* berbasis kemiripan pengguna (*user-based*), *matrix factorization*, atau algoritma Apriori untuk aturan asosiasi yang lebih dari dua produk.
