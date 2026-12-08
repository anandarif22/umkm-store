<?php
require_once __DIR__ . '/includes/bootstrap.php';
$user = require_login();

$s = db()->prepare('SELECT p.*, (SELECT COUNT(*) FROM pesanan_item i WHERE i.pesanan_id = p.id) AS jml_item,
                           (SELECT nama_produk FROM pesanan_item i WHERE i.pesanan_id = p.id ORDER BY i.id LIMIT 1) AS produk_pertama
                    FROM pesanan p WHERE p.user_id = ? ORDER BY p.created_at DESC');
$s->execute([$user['id']]);
$pesanan = $s->fetchAll();

$pageTitle = 'Pesanan Saya';
require __DIR__ . '/includes/header.php';
?>
<h1 class="h2">Pesanan Saya</h1>
<?php if (!$pesanan): ?>
    <div class="empty"><div class="empty-ico">📦</div><h3>Belum ada pesanan</h3>
        <a class="btn btn-primary" href="<?= url('produk.php') ?>">Mulai Belanja</a></div>
<?php endif; ?>
<div class="order-list">
    <?php foreach ($pesanan as $p): ?>
        <a class="card order-card" href="<?= url('bayar.php?kode=' . $p['kode']) ?>">
            <div>
                <strong><?= e($p['kode']) ?></strong>
                <span class="muted"><?= e(tgl($p['created_at'])) ?></span>
                <p><?= e($p['produk_pertama']) ?><?= $p['jml_item'] > 1 ? ' + ' . ($p['jml_item'] - 1) . ' produk lain' : '' ?></p>
            </div>
            <div class="oc-right">
                <?= status_badge($p['status']) ?>
                <strong><?= rupiah((int) $p['total']) ?></strong>
            </div>
        </a>
    <?php endforeach; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
