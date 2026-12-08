<?php
/**
 * ============================================================
 *  MESIN REKOMENDASI PRODUK (berbasis perilaku pengguna)
 * ============================================================
 * Tiga teknik sederhana yang saling melengkapi:
 *
 * 1. "Sering dibeli bersama" (Item-to-Item Co-occurrence / Association Rule)
 *    Menghitung berapa banyak pesanan yang berisi produk A dan produk B sekaligus.
 *      support(A,B)    = jumlah pesanan berisi A dan B
 *      confidence(A→B) = support(A,B) / jumlah pesanan berisi A
 *    Makin tinggi confidence, makin kuat rekomendasi B saat pelanggan melihat A.
 *
 * 2. "Rekomendasi untuk Anda" (Personalized, Hybrid Scoring)
 *    Dari histori perilaku pengguna (lihat = 1, keranjang = 3, beli = 5 poin,
 *    dikurangi oleh umur aktivitas / time decay) dihitung:
 *      a. minat per produk  -> sumber co-occurrence (teknik 1)
 *      b. minat per kategori -> kategori favorit
 *    Skor akhir kandidat:
 *      skor = 0.50 × skor_co-occurrence + 0.35 × skor_kategori + 0.15 × skor_popularitas
 *    (setiap komponen dinormalisasi ke 0..1)
 *
 * 3. Cold start (pengguna baru tanpa histori) -> produk terlaris.
 * ============================================================
 */

const BOBOT_AKTIVITAS = ['lihat' => 1, 'keranjang' => 3, 'beli' => 5];
const HARI_DECAY = 30; // setelah 30 hari, bobot aktivitas tinggal ±37% (e^-1)

/** Query dasar produk + jumlah terjual. */
function produk_query(string $where = '1=1', string $order = 'p.id DESC', int $limit = 12): string
{
    return "SELECT p.*, k.nama AS kategori, k.slug AS kategori_slug, COALESCE(t.terjual, 0) AS terjual
            FROM produk p
            JOIN kategori k ON k.id = p.kategori_id
            LEFT JOIN (
                SELECT i.produk_id, SUM(i.qty) AS terjual
                FROM pesanan_item i JOIN pesanan ps ON ps.id = i.pesanan_id
                WHERE ps.status NOT IN ('dibatalkan','menunggu_pembayaran')
                GROUP BY i.produk_id
            ) t ON t.produk_id = p.id
            WHERE p.aktif = 1 AND $where
            ORDER BY $order
            LIMIT $limit";
}

function produk_by_ids(array $ids): array
{
    if (!$ids) return [];
    $ids = array_map('intval', $ids);
    $rows = db()->query(produk_query('p.id IN (' . implode(',', $ids) . ')', 'p.id', 100))->fetchAll();
    $map = array_column($rows, null, 'id');
    $out = [];
    foreach ($ids as $id) {              // jaga urutan sesuai ranking
        if (isset($map[$id])) $out[] = $map[$id];
    }
    return $out;
}

function rek_terlaris(int $limit = 8, array $exclude = []): array
{
    $where = 'p.stok > 0' . ($exclude ? ' AND p.id NOT IN (' . implode(',', array_map('intval', $exclude)) . ')' : '');
    return db()->query(produk_query($where, 'terjual DESC, p.id DESC', $limit))->fetchAll();
}

/**
 * Teknik 1: co-occurrence.
 * @return array [produk_id => ['support'=>int, 'confidence'=>float, 'sumber'=>int]]
 */
function cooccurrence(array $sumberIds, array $exclude = []): array
{
    $sumberIds = array_values(array_unique(array_map('intval', $sumberIds)));
    if (!$sumberIds) return [];
    $in = implode(',', $sumberIds);
    $ex = implode(',', array_map('intval', array_merge($exclude, $sumberIds)));

    // Jumlah pesanan yang mengandung setiap produk sumber (penyebut confidence)
    $basis = db()->query(
        "SELECT i.produk_id, COUNT(DISTINCT i.pesanan_id) n
         FROM pesanan_item i JOIN pesanan ps ON ps.id = i.pesanan_id AND ps.status <> 'dibatalkan'
         WHERE i.produk_id IN ($in) GROUP BY i.produk_id"
    )->fetchAll(PDO::FETCH_KEY_PAIR);

    // Pasangan (sumber A, kandidat B) dan berapa pesanan memuat keduanya
    $rows = db()->query(
        "SELECT a.produk_id AS sumber, b.produk_id AS kandidat, COUNT(DISTINCT a.pesanan_id) AS support
         FROM pesanan_item a
         JOIN pesanan_item b ON b.pesanan_id = a.pesanan_id AND b.produk_id <> a.produk_id
         JOIN pesanan ps ON ps.id = a.pesanan_id AND ps.status <> 'dibatalkan'
         JOIN produk p ON p.id = b.produk_id AND p.aktif = 1 AND p.stok > 0
         WHERE a.produk_id IN ($in) AND b.produk_id NOT IN ($ex)
         GROUP BY a.produk_id, b.produk_id"
    )->fetchAll();

    $hasil = [];
    foreach ($rows as $r) {
        $conf = $r['support'] / max(1, $basis[$r['sumber']] ?? 1);
        $k = (int) $r['kandidat'];
        // simpan pasangan dengan confidence tertinggi untuk tiap kandidat
        if (!isset($hasil[$k]) || $conf > $hasil[$k]['confidence']) {
            $hasil[$k] = ['support' => (int) $r['support'], 'confidence' => $conf, 'sumber' => (int) $r['sumber']];
        }
    }
    uasort($hasil, fn($x, $y) => $y['confidence'] <=> $x['confidence'] ?: $y['support'] <=> $x['support']);
    return $hasil;
}

/** "Pelanggan yang membeli produk ini juga membeli..." (halaman detail & keranjang) */
function rek_dibeli_bersama(array $produkIds, int $limit = 4, array $exclude = []): array
{
    $co = array_slice(cooccurrence($produkIds, $exclude), 0, $limit, true);
    $produk = produk_by_ids(array_keys($co));
    foreach ($produk as &$p) {
        $c = $co[$p['id']];
        $p['alasan'] = round($c['confidence'] * 100) . '% pembeli juga membeli ini';
        $p['skor'] = round($c['confidence'], 3);
    }
    unset($p);
    // jika data belum cukup, isi dengan produk sekategori
    if (count($produk) < $limit && $produkIds) {
        $sudah = array_merge($produkIds, array_column($produk, 'id'), $exclude);
        $kat = db()->query('SELECT kategori_id FROM produk WHERE id = ' . (int) $produkIds[0])->fetchColumn();
        $tambah = db()->query(produk_query(
            'p.stok > 0 AND p.kategori_id = ' . (int) $kat . ' AND p.id NOT IN (' . implode(',', array_map('intval', $sudah)) . ')',
            'terjual DESC', $limit - count($produk)
        ))->fetchAll();
        foreach ($tambah as $t) { $t['alasan'] = 'Produk serupa'; $produk[] = $t; }
    }
    return $produk;
}

/** Teknik 2: rekomendasi personal berdasarkan histori perilaku pengguna. */
function rek_untuk_user(int $limit = 8): array
{
    $user = current_user();
    $s = db()->prepare(
        'SELECT a.produk_id, a.jenis, p.kategori_id, k.nama AS kategori, p.nama, DATEDIFF(NOW(), a.created_at) AS umur
         FROM aktivitas a JOIN produk p ON p.id = a.produk_id JOIN kategori k ON k.id = p.kategori_id
         WHERE ' . ($user ? 'a.user_id = ?' : 'a.session_id = ?') . ' AND a.created_at >= NOW() - INTERVAL 180 DAY'
    );
    $s->execute([$user ? $user['id'] : session_id()]);
    $akt = $s->fetchAll();

    if (!$akt) { // cold start
        return array_map(fn($p) => $p + ['alasan' => 'Terlaris di toko', 'skor' => null], rek_terlaris($limit));
    }

    // a. hitung minat per produk & per kategori (dengan time decay)
    $minatProduk = $minatKategori = $namaKategori = $namaProduk = [];
    $dibeli = [];
    foreach ($akt as $a) {
        $w = BOBOT_AKTIVITAS[$a['jenis']] * exp(-$a['umur'] / HARI_DECAY);
        $minatProduk[$a['produk_id']] = ($minatProduk[$a['produk_id']] ?? 0) + $w;
        $minatKategori[$a['kategori_id']] = ($minatKategori[$a['kategori_id']] ?? 0) + $w;
        $namaKategori[$a['kategori_id']] = $a['kategori'];
        $namaProduk[$a['produk_id']] = $a['nama'];
        if ($a['jenis'] === 'beli' && $a['umur'] <= 14) $dibeli[] = (int) $a['produk_id'];
    }
    arsort($minatProduk);
    $maxKat = max($minatKategori);

    // b. kandidat dari co-occurrence produk yang paling diminati (maks 5 sumber)
    $sumber = array_slice(array_keys($minatProduk), 0, 5);
    $co = cooccurrence($sumber, array_unique($dibeli));
    $maxCo = 0;
    foreach ($co as $c) $maxCo = max($maxCo, $c['confidence'] * $minatProduk[$c['sumber']]);

    // c. skor semua produk aktif yang masih ada stok
    $kandidat = db()->query(produk_query('p.stok > 0', 'p.id', 500))->fetchAll();
    $maxJual = max(1, max(array_column($kandidat, 'terjual')));
    foreach ($kandidat as &$p) {
        $id = (int) $p['id'];
        $sCo  = isset($co[$id]) && $maxCo > 0 ? ($co[$id]['confidence'] * $minatProduk[$co[$id]['sumber']]) / $maxCo : 0;
        $sKat = ($minatKategori[$p['kategori_id']] ?? 0) / $maxKat;
        $sPop = $p['terjual'] / $maxJual;
        $skor = 0.50 * $sCo + 0.35 * $sKat + 0.15 * $sPop;
        if (in_array($id, $dibeli, true)) $skor *= 0.2;        // baru saja dibeli -> turunkan
        elseif (isset($minatProduk[$id])) $skor *= 0.8;          // sudah pernah dilihat -> sedikit turunkan
        $p['skor'] = round($skor, 3);
        // alasan yang ditampilkan ke pengguna (transparansi rekomendasi)
        if ($sCo >= $sKat * 0.6 && isset($co[$id])) {
            $p['alasan'] = 'Karena Anda tertarik ' . $namaProduk[$co[$id]['sumber']];
        } elseif ($sKat > 0) {
            $p['alasan'] = 'Kategori favorit Anda: ' . $namaKategori[$p['kategori_id']];
        } else {
            $p['alasan'] = 'Sedang populer';
        }
    }
    unset($p);
    usort($kandidat, fn($a, $b) => $b['skor'] <=> $a['skor']);
    return array_slice($kandidat, 0, $limit);
}
