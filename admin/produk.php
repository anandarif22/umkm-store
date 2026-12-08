<?php
/**
 * Manajemen produk & stok (Admin).
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    switch ($_POST['aksi'] ?? '') {
        case 'stok': // update stok cepat dari tabel
            $stok = max(0, (int) ($_POST['stok'] ?? 0));
            db()->prepare('UPDATE produk SET stok = ? WHERE id = ?')->execute([$stok, $id]);
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) json_response(['ok' => true, 'stok' => $stok]);
            flash('success', 'Stok diperbarui.');
            break;
        case 'toggle':
            db()->prepare('UPDATE produk SET aktif = 1 - aktif WHERE id = ?')->execute([$id]);
            flash('success', 'Status tampil produk diubah.');
            break;
        case 'hapus':
            $c = db()->prepare('SELECT COUNT(*) FROM pesanan_item WHERE produk_id = ?');
            $c->execute([$id]);
            if ($c->fetchColumn() > 0) {
                db()->prepare('UPDATE produk SET aktif = 0 WHERE id = ?')->execute([$id]);
                flash('warning', 'Produk sudah pernah dipesan, sehingga hanya disembunyikan (nonaktif).');
            } else {
                $g = db()->prepare('SELECT gambar FROM produk WHERE id = ?');
                $g->execute([$id]);
                if ($f = $g->fetchColumn()) @unlink(UPLOAD_DIR . $f);
                db()->prepare('DELETE FROM produk WHERE id = ?')->execute([$id]);
                flash('success', 'Produk dihapus.');
            }
            break;
    }
    redirect('admin/produk.php');
}

$q = trim($_GET['q'] ?? '');
$where = ['1=1'];
$params = [];
if ($q !== '') { $where[] = 'p.nama LIKE ?'; $params[] = "%$q%"; }
if (($_GET['stok'] ?? '') === 'tipis') $where[] = 'p.stok <= 5';
$s = db()->prepare('SELECT p.*, k.nama kategori FROM produk p JOIN kategori k ON k.id = p.kategori_id WHERE ' . implode(' AND ', $where) . ' ORDER BY p.aktif DESC, p.nama');
$s->execute($params);
$produk = $s->fetchAll();

$pageTitle = 'Produk & Stok';
$layout = 'admin';
$activeMenu = 'produk';
require __DIR__ . '/../includes/header.php';
?>
<div class="card toolbar">
    <form method="get" class="inline-form">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari nama produk…">
        <button class="btn btn-outline">Cari</button>
        <a class="btn btn-ghost" href="?stok=tipis">Stok ≤ 5</a>
    </form>
    <a class="btn btn-primary" href="<?= url('admin/produk_form.php') ?>">+ Tambah Produk</a>
</div>

<div class="card">
    <div class="table-wrap"><table class="table">
        <thead><tr><th></th><th>Produk</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($produk as $p): ?>
            <tr class="<?= $p['aktif'] ? '' : 'row-muted' ?>">
                <td><img class="thumb" src="<?= e(produk_img($p)) ?>" alt=""></td>
                <td><strong><?= e($p['nama']) ?></strong></td>
                <td><?= e($p['kategori']) ?></td>
                <td><?= rupiah((int) $p['harga']) ?></td>
                <td>
                    <form method="post" class="stock-form js-stock-form">
                        <?= csrf_field() ?><input type="hidden" name="aksi" value="stok"><input type="hidden" name="id" value="<?= $p['id'] ?>">
                        <input type="number" name="stok" min="0" value="<?= (int) $p['stok'] ?>" class="<?= $p['stok'] <= 5 ? 'low' : '' ?>">
                        <button class="btn btn-sm btn-outline" title="Simpan stok">✓</button>
                    </form>
                </td>
                <td><?= $p['aktif'] ? '<span class="badge st-selesai">Tampil</span>' : '<span class="badge st-dibatalkan">Disembunyikan</span>' ?></td>
                <td class="nowrap">
                    <a class="btn btn-sm btn-outline" href="<?= url('admin/produk_form.php?id=' . $p['id']) ?>">Edit</a>
                    <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="aksi" value="toggle"><input type="hidden" name="id" value="<?= $p['id'] ?>">
                        <button class="btn btn-sm btn-ghost"><?= $p['aktif'] ? 'Sembunyikan' : 'Tampilkan' ?></button></form>
                    <form method="post" class="inline" data-confirm="Hapus <?= e($p['nama']) ?>?"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= $p['id'] ?>">
                        <button class="btn btn-sm btn-danger">Hapus</button></form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
