<?php
require_once __DIR__ . '/includes/bootstrap.php';

$items = cart_items();
$tot = cart_totals($items);
$ids = array_map('intval', array_column($items, 'id'));
// Rekomendasi "lengkapi belanjaan" berdasarkan isi keranjang (co-occurrence)
$saran = $ids ? rek_dibeli_bersama($ids, 4, $ids) : rek_terlaris(4);

$pageTitle = 'Keranjang Belanja';
require __DIR__ . '/includes/header.php';
?>
<h1 class="h2">Keranjang Belanja</h1>

<?php if (!$items): ?>
    <div class="empty">
        <div class="empty-ico">🛒</div>
        <h3>Keranjang Anda masih kosong</h3>
        <p class="muted">Yuk, temukan produk UMKM favorit Anda.</p>
        <a class="btn btn-primary" href="<?= url('produk.php') ?>">Mulai Belanja</a>
    </div>
<?php else: ?>
<div class="cart-layout" id="cartPage">
    <div class="card">
        <?php foreach ($items as $it): ?>
            <div class="cart-item" data-id="<?= (int) $it['id'] ?>" data-harga="<?= (int) $it['harga'] ?>">
                <img src="<?= e(produk_img($it)) ?>" alt="">
                <div class="ci-info">
                    <a href="<?= url('detail.php?slug=' . urlencode($it['slug'])) ?>"><?= e($it['nama']) ?></a>
                    <span class="muted"><?= rupiah((int) $it['harga']) ?> · stok <?= (int) $it['stok'] ?></span>
                </div>
                <div class="qty" data-max="<?= (int) $it['stok'] ?>">
                    <button type="button" class="qty-btn" data-step="-1" aria-label="Kurangi">−</button>
                    <input type="number" class="js-cart-qty" value="<?= (int) $it['qty'] ?>" min="1" max="<?= (int) $it['stok'] ?>" aria-label="Jumlah">
                    <button type="button" class="qty-btn" data-step="1" aria-label="Tambah">+</button>
                </div>
                <strong class="ci-sub"><?= rupiah($it['subtotal']) ?></strong>
                <button class="icon-btn js-cart-remove" aria-label="Hapus">🗑</button>
            </div>
        <?php endforeach; ?>
    </div>

    <aside class="card summary">
        <h3>Ringkasan Belanja</h3>
        <dl>
            <dt>Total barang</dt><dd id="sumJumlah"><?= $tot['jumlah'] ?></dd>
            <dt>Subtotal</dt><dd id="sumSubtotal"><?= rupiah($tot['subtotal']) ?></dd>
            <dt>Ongkos kirim</dt><dd id="sumOngkir"><?= $tot['ongkir'] ? rupiah($tot['ongkir']) : 'Gratis' ?></dd>
            <dt class="total">Total</dt><dd class="total" id="sumTotal"><?= rupiah($tot['total']) ?></dd>
        </dl>
        <div class="ongkir-bar" id="ongkirBar" data-min="<?= GRATIS_ONGKIR_MIN ?>">
            <div class="bar"><span style="width: <?= min(100, round($tot['subtotal'] / GRATIS_ONGKIR_MIN * 100)) ?>%"></span></div>
            <small id="ongkirMsg"><?= $tot['subtotal'] >= GRATIS_ONGKIR_MIN ? '🎉 Anda mendapat gratis ongkir!' : 'Belanja ' . rupiah(GRATIS_ONGKIR_MIN - $tot['subtotal']) . ' lagi untuk gratis ongkir' ?></small>
        </div>
        <a class="btn btn-primary btn-block btn-lg" href="<?= url('checkout.php') ?>">Lanjut ke Checkout</a>
    </aside>
</div>
<?php endif; ?>

<?php if ($saran): ?>
<section class="section">
    <div class="section-head"><h2><?= $items ? 'Lengkapi Belanjaan Anda' : 'Produk Terlaris' ?></h2></div>
    <div class="product-grid">
        <?php foreach ($saran as $p) echo kartu_produk($p, $p['alasan'] ?? null); ?>
    </div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
