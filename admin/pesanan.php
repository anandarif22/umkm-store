<?php
/**
 * Manajemen pesanan (Admin): daftar + filter, detail, dan ubah status.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $p = find_pesanan($_POST['kode'] ?? '');
    $baru = $_POST['status'] ?? '';
    if (!$p || !in_array($baru, ALUR_PESANAN[$p['status']], true)) {
        flash('danger', 'Perubahan status tidak valid.');
    } elseif ($baru === 'dibatalkan') {
        batalkan_pesanan((int) $p['id']);
        flash('warning', "Pesanan {$p['kode']} dibatalkan, stok dikembalikan.");
    } else {
        db()->prepare('UPDATE pesanan SET status = ? WHERE id = ?')->execute([$baru, $p['id']]);
        flash('success', "Status {$p['kode']} menjadi " . STATUS_PESANAN[$baru] . '.');
    }
    redirect('admin/pesanan.php?kode=' . urlencode($_POST['kode'] ?? ''));
}

$layout = 'admin';
$activeMenu = 'pesanan';

// ---------- Mode detail ----------
if (!empty($_GET['kode'])) {
    $p = find_pesanan($_GET['kode']);
    if (!$p) redirect('admin/pesanan.php');
    $pageTitle = 'Pesanan ' . $p['kode'];
    require __DIR__ . '/../includes/header.php'; ?>
    <a href="<?= url('admin/pesanan.php') ?>">← Semua pesanan</a>
    <div class="admin-grid wide-left mt">
        <div class="card">
            <div class="order-head"><h3><?= e($p['kode']) ?></h3><?= status_badge($p['status']) ?></div>
            <table class="table">
                <thead><tr><th>Produk</th><th>Harga</th><th>Qty</th><th>Subtotal</th></tr></thead>
                <tbody>
                <?php foreach ($p['items'] as $it): ?>
                    <tr><td><?= e($it['nama_produk']) ?></td><td><?= rupiah((int) $it['harga']) ?></td><td><?= (int) $it['qty'] ?></td><td><?= rupiah((int) $it['subtotal']) ?></td></tr>
                <?php endforeach; ?>
                <tr><td colspan="3">Ongkir</td><td><?= rupiah((int) $p['ongkir']) ?></td></tr>
                <tr><th colspan="3">Total</th><th><?= rupiah((int) $p['total']) ?></th></tr>
                </tbody>
            </table>
        </div>
        <div class="card">
            <h3>Pengiriman</h3>
            <p><strong><?= e($p['nama_penerima']) ?></strong> (<?= e($p['email']) ?>)<br><?= e($p['telepon']) ?><br><?= e($p['alamat']) ?></p>
            <?php if ($p['catatan']): ?><p class="muted">Catatan: <?= e($p['catatan']) ?></p><?php endif; ?>
            <p class="muted small">Metode: <?= e(METODE_BAYAR[$p['metode_bayar']]) ?><br>Dibuat: <?= e(tgl($p['created_at'])) ?><?= $p['dibayar_at'] ? '<br>Dibayar: ' . e(tgl($p['dibayar_at'])) : '' ?></p>
            <?php if (ALUR_PESANAN[$p['status']]): ?>
                <form method="post">
                    <?= csrf_field() ?><input type="hidden" name="kode" value="<?= e($p['kode']) ?>">
                    <label>Ubah status
                        <select name="status"><?php foreach (ALUR_PESANAN[$p['status']] as $s): ?><option value="<?= $s ?>"><?= STATUS_PESANAN[$s] ?></option><?php endforeach; ?></select>
                    </label>
                    <button class="btn btn-primary btn-block">Simpan Status</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
    <?php require __DIR__ . '/../includes/footer.php';
    exit;
}

// ---------- Mode daftar ----------
$status = $_GET['status'] ?? '';
$q = trim($_GET['q'] ?? '');
$where = ['1=1'];
$params = [];
if (isset(STATUS_PESANAN[$status])) { $where[] = 'status = ?'; $params[] = $status; }
if ($q !== '') { $where[] = '(kode LIKE ? OR nama_penerima LIKE ?)'; array_push($params, "%$q%", "%$q%"); }
$s = db()->prepare('SELECT * FROM pesanan WHERE ' . implode(' AND ', $where) . ' ORDER BY created_at DESC LIMIT 200');
$s->execute($params);
$list = $s->fetchAll();
$hitung = db()->query('SELECT status, COUNT(*) n FROM pesanan GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);

$pageTitle = 'Pesanan';
require __DIR__ . '/../includes/header.php';
?>
<div class="tabs">
    <a href="?" class="<?= $status === '' ? 'active' : '' ?>">Semua (<?= array_sum($hitung) ?>)</a>
    <?php foreach (STATUS_PESANAN as $k => $v): ?>
        <a href="?status=<?= $k ?>" class="<?= $status === $k ? 'active' : '' ?>"><?= $v ?> (<?= (int) ($hitung[$k] ?? 0) ?>)</a>
    <?php endforeach; ?>
</div>
<div class="card">
    <form method="get" class="inline-form mb"><input type="hidden" name="status" value="<?= e($status) ?>">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari kode / nama pembeli"><button class="btn btn-outline">Cari</button></form>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Kode</th><th>Tanggal</th><th>Pembeli</th><th>Metode</th><th>Total</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php if (!$list): ?><tr><td colspan="7" class="muted center">Tidak ada pesanan.</td></tr><?php endif; ?>
        <?php foreach ($list as $o): ?>
            <tr><td><strong><?= e($o['kode']) ?></strong></td><td><?= e(tgl($o['created_at'])) ?></td><td><?= e($o['nama_penerima']) ?></td>
                <td><?= e(ucfirst($o['metode_bayar'])) ?></td><td><?= rupiah((int) $o['total']) ?></td><td><?= status_badge($o['status']) ?></td>
                <td><a class="btn btn-sm btn-outline" href="?kode=<?= urlencode($o['kode']) ?>">Detail</a></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
