<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    if (($_POST['aksi'] ?? '') === 'hapus') {
        $c = db()->prepare('SELECT COUNT(*) FROM produk WHERE kategori_id = ?');
        $c->execute([$id]);
        if ($c->fetchColumn() > 0) {
            flash('danger', 'Kategori masih memiliki produk, pindahkan produknya terlebih dahulu.');
        } else {
            db()->prepare('DELETE FROM kategori WHERE id = ?')->execute([$id]);
            flash('success', 'Kategori dihapus.');
        }
    } else {
        $nama = trim($_POST['nama'] ?? '');
        $ikon = trim($_POST['ikon'] ?? '') ?: '🛍️';
        if (mb_strlen($nama) < 3) {
            flash('danger', 'Nama kategori minimal 3 karakter.');
        } else {
            $slug = slugify($nama);
            if ($id) {
                db()->prepare('UPDATE kategori SET nama = ?, slug = ?, ikon = ? WHERE id = ?')->execute([$nama, $slug, $ikon, $id]);
            } else {
                db()->prepare('INSERT INTO kategori (nama, slug, ikon) VALUES (?, ?, ?)')->execute([$nama, $slug, $ikon]);
            }
            flash('success', 'Kategori disimpan.');
        }
    }
    redirect('admin/kategori.php');
}

$list = db()->query('SELECT k.*, COUNT(p.id) jml FROM kategori k LEFT JOIN produk p ON p.kategori_id = k.id GROUP BY k.id ORDER BY k.id')->fetchAll();
$edit = null;
foreach ($list as $k) if ((int) $k['id'] === (int) ($_GET['edit'] ?? 0)) $edit = $k;

$pageTitle = 'Kategori';
$layout = 'admin';
$activeMenu = 'kategori';
require __DIR__ . '/../includes/header.php';
?>
<div class="admin-grid wide-left">
    <div class="card">
        <table class="table">
            <thead><tr><th>Ikon</th><th>Nama</th><th>Slug</th><th>Produk</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($list as $k): ?>
                <tr><td class="big-ico"><?= $k['ikon'] ?></td><td><?= e($k['nama']) ?></td><td><code><?= e($k['slug']) ?></code></td><td><?= (int) $k['jml'] ?></td>
                    <td class="nowrap"><a class="btn btn-sm btn-outline" href="?edit=<?= $k['id'] ?>">Edit</a>
                        <form method="post" class="inline" data-confirm="Hapus kategori <?= e($k['nama']) ?>?"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= $k['id'] ?>"><button class="btn btn-sm btn-danger">Hapus</button></form></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <form class="card" method="post">
        <h3><?= $edit ? 'Edit' : 'Tambah' ?> Kategori</h3>
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
        <label>Nama <input name="nama" required value="<?= e($edit['nama'] ?? '') ?>"></label>
        <label>Ikon (emoji) <input name="ikon" maxlength="4" value="<?= e($edit['ikon'] ?? '') ?>" placeholder="🍘"></label>
        <button class="btn btn-primary btn-block">Simpan</button>
        <?php if ($edit): ?><a class="btn btn-ghost btn-block" href="<?= url('admin/kategori.php') ?>">Batal</a><?php endif; ?>
    </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
