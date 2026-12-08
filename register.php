<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (current_user()) redirect('index.php');

$errors = [];
$old = ['nama' => '', 'email' => '', 'telepon' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach ($old as $k => $v) $old[$k] = trim($_POST[$k] ?? '');
    $pass = $_POST['password'] ?? '';

    if (mb_strlen($old['nama']) < 3)                         $errors[] = 'Nama minimal 3 karakter.';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL))   $errors[] = 'Format email tidak valid.';
    if ($old['telepon'] !== '' && !preg_match('/^(\+62|0)8[0-9]{7,12}$/', $old['telepon'])) $errors[] = 'Nomor HP tidak valid.';
    if (strlen($pass) < 8)                                   $errors[] = 'Password minimal 8 karakter.';
    if ($pass !== ($_POST['konfirmasi'] ?? ''))              $errors[] = 'Konfirmasi password tidak cocok.';

    if (!$errors) {
        $c = db()->prepare('SELECT 1 FROM users WHERE email = ?');
        $c->execute([$old['email']]);
        if ($c->fetch()) $errors[] = 'Email sudah terdaftar, silakan masuk.';
    }
    if (!$errors) {
        db()->prepare('INSERT INTO users (nama, email, telepon, password) VALUES (?, ?, ?, ?)')
            ->execute([$old['nama'], $old['email'], $old['telepon'] ?: null, password_hash($pass, PASSWORD_DEFAULT)]);
        attempt_login($old['email'], $pass);
        flash('success', 'Pendaftaran berhasil. Selamat berbelanja!');
        redirect(cart_count() ? 'keranjang.php' : 'index.php');
    }
}

$pageTitle = 'Daftar';
require __DIR__ . '/includes/header.php';
?>
<div class="auth-box card">
    <h1 class="h2">Buat Akun</h1>
    <p class="muted">Sudah punya akun? <a href="<?= url('login.php') ?>">Masuk</a></p>
    <?php if ($errors): ?><div class="alert alert-danger"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post">
        <?= csrf_field() ?>
        <label>Nama lengkap <input name="nama" required minlength="3" value="<?= e($old['nama']) ?>"></label>
        <label>Email <input type="email" name="email" required value="<?= e($old['email']) ?>"></label>
        <label>No. HP (opsional) <input name="telepon" inputmode="tel" value="<?= e($old['telepon']) ?>" placeholder="081234567890"></label>
        <label>Password <input type="password" name="password" required minlength="8" id="pwd"></label>
        <div class="pwd-meter"><span id="pwdBar"></span></div>
        <label>Ulangi password <input type="password" name="konfirmasi" required minlength="8"></label>
        <button class="btn btn-primary btn-block btn-lg">Daftar</button>
    </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
