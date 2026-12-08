<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
$pdo = db();

$valid = "status NOT IN ('dibatalkan','menunggu_pembayaran')";
$omzetBulan = (int) $pdo->query("SELECT COALESCE(SUM(total),0) FROM pesanan WHERE $valid AND DATE_FORMAT(created_at,'%Y-%m') = DATE_FORMAT(NOW(),'%Y-%m')")->fetchColumn();
$perluProses = (int) $pdo->query("SELECT COUNT(*) FROM pesanan WHERE status IN ('dibayar','diproses')")->fetchColumn();
$menungguBayar = (int) $pdo->query("SELECT COUNT(*) FROM pesanan WHERE status = 'menunggu_pembayaran'")->fetchColumn();
$stokTipis = $pdo->query('SELECT id, nama, stok FROM produk WHERE aktif = 1 AND stok <= 5 ORDER BY stok')->fetchAll();
$pelanggan = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'pelanggan'")->fetchColumn();

// Omzet 6 bulan terakhir (untuk grafik)
$bulanLabel = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$omzet = [];
for ($i = 5; $i >= 0; $i--) {
    $t = strtotime("first day of -$i month");
    $omzet[date('Y-m', $t)] = ['label' => $bulanLabel[(int) date('n', $t)], 'nilai' => 0, 'order' => 0];
}
foreach ($pdo->query("SELECT DATE_FORMAT(created_at,'%Y-%m') ym, SUM(total) n, COUNT(*) c FROM pesanan WHERE $valid GROUP BY ym") as $r) {
    if (isset($omzet[$r['ym']])) { $omzet[$r['ym']]['nilai'] = (int) $r['n']; $omzet[$r['ym']]['order'] = (int) $r['c']; }
}

$topProduk = $pdo->query(produk_query('1=1', 'terjual DESC', 5))->fetchAll();
$terbaru = $pdo->query('SELECT kode, nama_penerima, total, status, created_at FROM pesanan ORDER BY created_at DESC LIMIT 6')->fetchAll();

// Insight mesin rekomendasi: pasangan produk yang paling sering dibeli bersama (association rules)
$pasangan = $pdo->query(
    "SELECT pa.nama AS a, pb.nama AS b, COUNT(DISTINCT x.pesanan_id) AS support,
            ROUND(COUNT(DISTINCT x.pesanan_id) / (SELECT COUNT(DISTINCT i.pesanan_id) FROM pesanan_item i JOIN pesanan s ON s.id=i.pesanan_id AND s.status<>'dibatalkan' WHERE i.produk_id = x.produk_id) * 100) AS confidence
     FROM pesanan_item x
     JOIN pesanan_item y ON y.pesanan_id = x.pesanan_id AND y.produk_id > x.produk_id
     JOIN pesanan ps ON ps.id = x.pesanan_id AND ps.status <> 'dibatalkan'
     JOIN produk pa ON pa.id = x.produk_id JOIN produk pb ON pb.id = y.produk_id
     GROUP BY x.produk_id, y.produk_id ORDER BY support DESC, confidence DESC LIMIT 6"
)->fetchAll();

$pageTitle = 'Dashboard';
$layout = 'admin';
$activeMenu = 'index';
$useChart = true;
require __DIR__ . '/../includes/header.php';
?>
<div class="stats">
    <div class="stat"><span>Omzet bulan ini</span><strong><?= rupiah($omzetBulan) ?></strong></div>
    <a class="stat warn" href="<?= url('admin/pesanan.php?status=dibayar') ?>"><span>Perlu diproses</span><strong><?= $perluProses ?></strong></a>
    <a class="stat" href="<?= url('admin/pesanan.php?status=menunggu_pembayaran') ?>"><span>Menunggu bayar</span><strong><?= $menungguBayar ?></strong></a>
    <a class="stat danger" href="<?= url('admin/produk.php?stok=tipis') ?>"><span>Stok menipis</span><strong><?= count($stokTipis) ?></strong></a>
    <div class="stat"><span>Pelanggan</span><strong><?= $pelanggan ?></strong></div>
</div>

<div class="admin-grid">
    <div class="card">
        <h3>Omzet 6 Bulan Terakhir</h3>
        <div class="chart-box"><canvas id="chartOmzet" data-labels='<?= e(json_encode(array_column(array_values($omzet), 'label'))) ?>'
             data-omzet='<?= e(json_encode(array_column(array_values($omzet), 'nilai'))) ?>'
             data-order='<?= e(json_encode(array_column(array_values($omzet), 'order'))) ?>'></canvas></div>
    </div>
    <div class="card">
        <h3>Produk Terlaris</h3>
        <ol class="rank">
            <?php foreach ($topProduk as $p): ?>
                <li><span><?= e($p['nama']) ?></span><strong><?= (int) $p['terjual'] ?> terjual</strong></li>
            <?php endforeach; ?>
        </ol>
        <?php if ($stokTipis): ?>
            <h3 class="mt">⚠ Stok Menipis</h3>
            <ul class="rank">
                <?php foreach ($stokTipis as $s): ?>
                    <li><a href="<?= url('admin/produk_form.php?id=' . $s['id']) ?>"><?= e($s['nama']) ?></a><strong class="text-danger"><?= (int) $s['stok'] ?></strong></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>

<div class="admin-grid">
    <div class="card">
        <h3>Pesanan Terbaru</h3>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Kode</th><th>Pembeli</th><th>Total</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($terbaru as $o): ?>
                <tr><td><a href="<?= url('admin/pesanan.php?kode=' . $o['kode']) ?>"><?= e($o['kode']) ?></a><br><small class="muted"><?= e(tgl($o['created_at'])) ?></small></td>
                    <td><?= e($o['nama_penerima']) ?></td><td><?= rupiah((int) $o['total']) ?></td><td><?= status_badge($o['status']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </div>
    <div class="card">
        <h3>Insight Rekomendasi: Sering Dibeli Bersama</h3>
        <p class="muted small">Pasangan produk dengan <em>support</em> (jumlah pesanan bersama) tertinggi. Dipakai sebagai dasar rekomendasi dan ide paket bundling.</p>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Produk A</th><th>Produk B</th><th>Support</th><th>Conf. A→B</th></tr></thead>
            <tbody>
            <?php foreach ($pasangan as $r): ?>
                <tr><td><?= e($r['a']) ?></td><td><?= e($r['b']) ?></td><td><?= (int) $r['support'] ?> pesanan</td><td><?= (int) $r['confidence'] ?>%</td></tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
