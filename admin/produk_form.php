<?php
/**
 * Form tambah / edit produk + upload foto.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$p = ['id' => 0, 'kategori_id' => '', 'nama' => '', 'deskripsi' => '', 'harga' => '', 'stok' => '', 'berat_gram' => 250, 'gambar' => null, 'aktif' => 1];
if ($id) {
    $s = db()->prepare('SELECT * FROM produk WHERE id = ?');
    $s->execute([$id]);
    $p = $s->fetch();
    if (!$p) redirect('admin/produk.php');
}
$kategori = db()->query('SELECT id, nama FROM kategori ORDER BY nama')->fetchAll();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $p = array_merge($p, [
        'kategori_id' => (int) ($_POST['kategori_id'] ?? 0),
        'nama'        => trim($_POST['nama'] ?? ''),
        'deskripsi'   => trim($_POST['deskripsi'] ?? ''),
        'harga'       => (int) ($_POST['harga'] ?? 0),
        'stok'        => (int) ($_POST['stok'] ?? 0),
        'berat_gram'  => (int) ($_POST['berat_gram'] ?? 0),
        'aktif'       => isset($_POST['aktif']) ? 1 : 0,
    ]);
    if (!in_array($p['kategori_id'], array_map('intval', array_column($kategori, 'id')), true)) $errors[] = 'Pilih kategori.';
    if (mb_strlen($p['nama']) < 3)   $errors[] = 'Nama produk minimal 3 karakter.';
    if (mb_strlen($p['deskripsi']) < 10) $errors[] = 'Deskripsi minimal 10 karakter.';
    if ($p['harga'] < 500)           $errors[] = 'Harga minimal Rp500.';
    if ($p['stok'] < 0)              $errors[] = 'Stok tidak boleh negatif.';
    if ($p['berat_gram'] < 1)        $errors[] = 'Berat wajib diisi.';

    // Upload foto (opsional)
    $fotoBaru = null;
    if (!empty($_FILES['gambar']['name'])) {
        $f = $_FILES['gambar'];
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $mime = $f['error'] === UPLOAD_ERR_OK ? (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']) : '';
        if ($f['error'] !== UPLOAD_ERR_OK)        $errors[] = 'Upload foto gagal.';
        elseif ($f['size'] > MAX_UPLOAD_BYTES)    $errors[] = 'Ukuran foto maksimal 2 MB.';
        elseif (!isset($allowed[$mime]))          $errors[] = 'Foto harus JPG, PNG, atau WEBP.';
        else $fotoBaru = slugify($p['nama']) . '-' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
    }

    if (!$errors) {
        // slug unik untuk URL produk
        $slug = slugify($p['nama']);
        $c = db()->prepare('SELECT COUNT(*) FROM produk WHERE slug = ? AND id <> ?');
        $c->execute([$slug, $id]);
        if ($c->fetchColumn()) $slug .= '-' . substr(bin2hex(random_bytes(2)), 0, 4);

        if ($fotoBaru && move_uploaded_file($_FILES['gambar']['tmp_name'], UPLOAD_DIR . $fotoBaru)) {
            if ($p['gambar']) @unlink(UPLOAD_DIR . $p['gambar']);
            $p['gambar'] = $fotoBaru;
        }
        $data = [$p['kategori_id'], $p['nama'], $slug, $p['deskripsi'], $p['harga'], $p['stok'], $p['berat_gram'], $p['gambar'], $p['aktif']];
        if ($id) {
            db()->prepare('UPDATE produk SET kategori_id=?, nama=?, slug=?, deskripsi=?, harga=?, stok=?, berat_gram=?, gambar=?, aktif=? WHERE id=?')
                ->execute([...$data, $id]);
            flash('success', 'Produk diperbarui.');
        } else {
            db()->prepare('INSERT INTO produk (kategori_id, nama, slug, deskripsi, harga, stok, berat_gram, gambar, aktif) VALUES (?,?,?,?,?,?,?,?,?)')
                ->execute($data);
            flash('success', 'Produk ditambahkan.');
        }
        redirect('admin/produk.php');
    }
}

$pageTitle = $id ? 'Edit Produk' : 'Tambah Produk';
$layout = 'admin';
$activeMenu = 'produk';
require __DIR__ . '/../includes/header.php';
?>
<form class="card form-narrow" method="post" enctype="multipart/form-data">
    <?php if ($errors): ?><div class="alert alert-danger"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
    <div class="form-grid">
        <label>Nama produk <input name="nama" required value="<?= e($p['nama']) ?>"></label>
        <label>Kategori
            <select name="kategori_id" required>
                <option value="">— pilih —</option>
                <?php foreach ($kategori as $k): ?><option value="<?= $k['id'] ?>" <?= (int) $p['kategori_id'] === (int) $k['id'] ? 'selected' : '' ?>><?= e($k['nama']) ?></option><?php endforeach; ?>
            </select>
        </label>
        <label>Harga (Rp) <input type="number" name="harga" min="500" step="500" required value="<?= e($p['harga']) ?>"></label>
        <label>Stok <input type="number" name="stok" min="0" required value="<?= e($p['stok']) ?>"></label>
        <label>Berat (gram) <input type="number" name="berat_gram" min="1" required value="<?= e($p['berat_gram']) ?>"></label>
        <label class="check"><input type="checkbox" name="aktif" <?= $p['aktif'] ? 'checked' : '' ?>> Tampilkan di toko</label>
    </div>
    <label>Deskripsi <textarea name="deskripsi" rows="5" required><?= e($p['deskripsi']) ?></textarea></label>
    <div class="img-field">
        <img id="imgPreview" src="<?= $p['id'] ? e(produk_img($p)) : '' ?>" alt="" <?= $p['id'] ? '' : 'hidden' ?>>
        <label>Foto produk (JPG/PNG/WEBP, maks. 2 MB) <input type="file" name="gambar" accept="image/jpeg,image/png,image/webp" id="imgInput"></label>
    </div>
    <div class="actions">
        <a class="btn btn-ghost" href="<?= url('admin/produk.php') ?>">Batal</a>
        <button class="btn btn-primary">Simpan Produk</button>
    </div>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
