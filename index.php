<?php
require_once __DIR__ . '/includes/bootstrap.php';

$user = current_user();
$rekomendasi = rek_untuk_user(8);
$terlaris = rek_terlaris(4);
$terbaru = db()->query(produk_query('p.stok > 0', 'p.created_at DESC, p.id DESC', 4))->fetchAll();
$kategori = db()->query('SELECT k.*, COUNT(p.id) jml FROM kategori k LEFT JOIN produk p ON p.kategori_id = k.id AND p.aktif = 1 GROUP BY k.id')->fetchAll();
$adaHistori = $rekomendasi && $rekomendasi[0]['skor'] !== null;

$pageTitle = 'Beranda';
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <div>
        <span class="eyebrow">Produk lokal · Kualitas pilihan</span>
        <h1>Dukung UMKM, belanja produk khas Jawa Timur</h1>
        <p>Keripik tempe Malang, kopi Ijen, petis Sidoarjo, hingga batik tulis Madura, langsung dari produsennya.</p>
        <div class="hero-cta">
            <a class="btn btn-primary" href="<?= url('produk.php') ?>">Mulai Belanja</a>
            <span class="muted">🚚 Gratis ongkir min. <?= rupiah(GRATIS_ONGKIR_MIN) ?></span>
        </div>
    </div>
    <div class="hero-art" aria-hidden="true">🍪☕🌶️<br>👘🧺🛍️</div>
</section>

<section class="section">
    <div class="cat-grid">
        <?php foreach ($kategori as $k): ?>
            <a class="cat-card" href="<?= url('produk.php?kategori=' . $k['slug']) ?>">
                <span class="cat-ico"><?= $k['ikon'] ?></span>
                <strong><?= e($k['nama']) ?></strong>
                <small><?= (int) $k['jml'] ?> produk</small>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<section class="section">
    <div class="section-head">
        <div>
            <h2><?= $adaHistori ? 'Rekomendasi untuk ' . e(explode(' ', $user['nama'] ?? 'Anda')[0]) : 'Paling Banyak Dibeli' ?></h2>
            <p class="muted"><?= $adaHistori
                ? 'Disusun dari produk yang Anda lihat, masukkan ke keranjang, dan beli.'
                : 'Belum ada histori belanja. Lihat-lihat produk dulu, rekomendasi akan menyesuaikan.' ?></p>
        </div>
    </div>
    <div class="product-grid">
        <?php foreach ($rekomendasi as $p) echo kartu_produk($p, $p['alasan'] ?? null); ?>
    </div>
</section>

<section class="section">
    <div class="section-head"><h2>Baru Masuk</h2><a href="<?= url('produk.php?urut=terbaru') ?>">Lihat semua →</a></div>
    <div class="product-grid">
        <?php foreach ($terbaru as $p) echo kartu_produk($p); ?>
    </div>
</section>

<section class="section">
    <div class="section-head"><h2>Terlaris Bulan Ini</h2><a href="<?= url('produk.php?urut=terlaris') ?>">Lihat semua →</a></div>
    <div class="product-grid">
        <?php foreach ($terlaris as $p) echo kartu_produk($p); ?>
    </div>
</section>

<section class="section" id="recentSection" hidden>
    <div class="section-head"><h2>Terakhir Anda Lihat</h2></div>
    <div class="recent-list" id="recentList"></div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
