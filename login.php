<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (current_user()) redirect('index.php');

$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim($_POST['email'] ?? '');
    $_SESSION['login_fail'] = $_SESSION['login_fail'] ?? ['n' => 0, 't' => 0];
    if ($_SESSION['login_fail']['n'] >= 5 && time() - $_SESSION['login_fail']['t'] < 60) {
        $error = 'Terlalu banyak percobaan. Coba lagi dalam 1 menit.';
    } elseif (attempt_login($email, $_POST['password'] ?? '')) {
        unset($_SESSION['login_fail']);
        $user = current_user();
        flash('success', 'Selamat datang, ' . $user['nama'] . '!');
        $tujuan = $_SESSION['after_login'] ?? '';
        unset($_SESSION['after_login']);
        if ($user['role'] === 'admin' && $tujuan === '') redirect('admin/index.php');
        // hanya izinkan redirect internal
        if ($tujuan !== '' && str_starts_with($tujuan, BASE_URL . '/') && !str_starts_with($tujuan, '//')) {
            header('Location: ' . $tujuan);
            exit;
        }
        redirect('index.php');
    } else {
        $_SESSION['login_fail'] = ['n' => $_SESSION['login_fail']['n'] + 1, 't' => time()];
        $error = 'Email atau password salah.';
    }
}

$pageTitle = 'Masuk';
require __DIR__ . '/includes/header.php';
?>
<div class="auth-box card">
    <h1 class="h2">Masuk</h1>
    <p class="muted">Belum punya akun? <a href="<?= url('register.php') ?>">Daftar gratis</a></p>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
        <?= csrf_field() ?>
        <label>Email <input type="email" name="email" required autofocus value="<?= e($email) ?>"></label>
        <label>Password <input type="password" name="password" required></label>
        <button class="btn btn-primary btn-block btn-lg">Masuk</button>
    </form>
    <details class="demo">
        <summary>Akun demo</summary>
        <p>Admin: <code>admin@umkm.id</code> / <code>admin123</code><br>
           Pelanggan: <code>andi@mail.com</code> / <code>user123</code></p>
    </details>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
