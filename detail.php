<?php
require_once __DIR__ . '/includes/bootstrap.php';

$s = db()->prepare(produk_query('p.slug = ?', 'p.id', 1));
$s->execute([$_GET['slug'] ?? '']);
$p = $s->fetch();
if (!$p) {
    http_response_code(404);
    $pageTitle = 'Produk tidak ditemukan';
    require __DIR__ . '/includes/header.php';
    echo '<div class="empty"><div class="empty-ico">📦</div><h3>Produk tidak ditemukan</h3><a class="btn btn-primary" href="' . url('produk.php') . '">Kembali ke katalog</a></div>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

log_aktivitas((int) $p['id'], 'lihat');            // catat perilaku "melihat produk"
$bersama = rek_dibeli_bersama([(int) $p['id']], 4);  // rekomendasi co-occurrence
$habis = (int) $p['stok'] <= 0;

$pageTitle = $p['nama'];
require __DIR__ . '/includes/header.php';
?>
<nav class="breadcrumb">
    <a href="<?= url('index.php') ?>">Beranda</a> ›
    <a href="<?= url('produk.php?kategori=' . $p['kategori_slug']) ?>"><?= e($p['kategori']) ?></a> ›
    <span><?= e($p['nama']) ?></span>
</nav>

<div class="product-detail" id="productDetail"
     data-id="<?= (int) $p['id'] ?>" data-nama="<?= e($p['nama']) ?>" data-slug="<?= e($p['slug']) ?>"
     data-harga="<?= (int) $p['harga'] ?>" data-img="<?= e(produk_img($p)) ?>">
    <div class="pd-img"><img src="<?= e(produk_img($p)) ?>" alt="<?= e($p['nama']) ?>"></div>
    <div class="pd-info">
        <span class="tag"><?= e($p['kategori']) ?></span>
        <h1><?= e($p['nama']) ?></h1>
        <p class="muted"><?= (int) $p['terjual'] ?> terjual · Berat <?= (int) $p['berat_gram'] ?> g</p>
        <div class="pd-price"><?= rupiah((int) $p['harga']) ?></div>

        <p class="pd-stock <?= $habis ? 'out' : ($p['stok'] <= 5 ? 'low' : '') ?>">
            <?= $habis ? 'Stok habis' : ($p['stok'] <= 5 ? 'Segera habis! Sisa ' . (int) $p['stok'] : 'Stok tersedia: ' . (int) $p['stok']) ?>
        </p>

        <?php if (!$habis): ?>
        <div class="qty-row">
            <div class="qty" data-max="<?= (int) $p['stok'] ?>">
                <button type="button" class="qty-btn" data-step="-1" aria-label="Kurangi">−</button>
                <input type="number" id="qtyInput" value="1" min="1" max="<?= (int) $p['stok'] ?>" aria-label="Jumlah">
                <button type="button" class="qty-btn" data-step="1" aria-label="Tambah">+</button>
            </div>
            <button class="btn btn-primary btn-lg js-add-cart" data-id="<?= (int) $p['id'] ?>" data-qty-input="#qtyInput">+ Masukkan Keranjang</button>
        </div>
        <?php endif; ?>

        <h3>Deskripsi</h3>
        <p class="pre"><?= e($p['deskripsi']) ?></p>
        <ul class="perks">
            <li>✅ Produk asli UMKM lokal</li>
            <li>🚚 Gratis ongkir min. <?= rupiah(GRATIS_ONGKIR_MIN) ?></li>
            <li>🔒 Pembayaran aman (simulasi)</li>
        </ul>
    </div>
</div>

<?php if ($bersama): ?>
<section class="section">
    <div class="section-head">
        <div>
            <h2>Sering Dibeli Bersama</h2>
            <p class="muted">Berdasarkan histori pesanan pelanggan lain yang membeli <?= e($p['nama']) ?>.</p>
        </div>
    </div>
    <div class="product-grid">
        <?php foreach ($bersama as $r) echo kartu_produk($r, $r['alasan']); ?>
    </div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
