<?php
/** @var string $pageTitle  @var string $layout ('store' | 'admin')  @var string $activeMenu */
$user = current_user();
$layout = $layout ?? 'store';
$activeMenu = $activeMenu ?? '';
$kategoriNav = db()->query('SELECT nama, slug, ikon FROM kategori ORDER BY id')->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= csrf_token() ?>">
    <meta name="description" content="<?= e(APP_TAGLINE) ?>">
    <title><?= e(($pageTitle ?? '') . ' | ' . APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body class="layout-<?= e($layout) ?>" data-base="<?= e(BASE_URL) ?>" data-login="<?= $user ? '1' : '0' ?>">

<?php if ($layout === 'admin'): ?>
<div class="admin-wrap">
    <aside class="admin-side" id="adminSide">
        <a class="logo" href="<?= url('admin/index.php') ?>"><span class="logo-mark">PN</span> Admin Toko</a>
        <nav>
            <?php foreach ([
                ['index', 'Dashboard', '▦', 'admin/index.php'],
                ['produk', 'Produk & Stok', '▤', 'admin/produk.php'],
                ['kategori', 'Kategori', '◈', 'admin/kategori.php'],
                ['pesanan', 'Pesanan', '⇄', 'admin/pesanan.php'],
            ] as [$key, $label, $ico, $href]): ?>
                <a href="<?= url($href) ?>" class="<?= $activeMenu === $key ? 'active' : '' ?>"><span><?= $ico ?></span><?= $label ?></a>
            <?php endforeach; ?>
            <a href="<?= url('index.php') ?>" target="_blank"><span>↗</span>Lihat Toko</a>
        </nav>
        <form method="post" action="<?= url('logout.php') ?>"><?= csrf_field() ?><button>Keluar</button></form>
    </aside>
    <div class="admin-main">
        <header class="admin-top">
            <button class="icon-btn only-mobile" id="adminToggle" aria-label="Menu">☰</button>
            <h1><?= e($pageTitle ?? '') ?></h1>
            <span class="muted"><?= e($user['nama']) ?></span>
        </header>
        <main class="admin-content">
<?php else: ?>
<header class="site-header">
    <div class="container header-row">
        <a class="logo" href="<?= url('index.php') ?>"><span class="logo-mark">PN</span><span class="logo-text"><?= e(APP_NAME) ?></span></a>

        <form class="search" action="<?= url('produk.php') ?>" method="get" role="search" autocomplete="off">
            <input type="search" name="q" id="searchInput" placeholder="Cari keripik, kopi, batik…" value="<?= e($_GET['q'] ?? '') ?>" aria-label="Cari produk">
            <button aria-label="Cari">🔍</button>
            <ul class="suggest" id="suggestBox" hidden></ul>
        </form>

        <nav class="header-actions">
            <a href="<?= url('keranjang.php') ?>" class="cart-link" aria-label="Keranjang">
                🛒<span class="cart-count" id="cartCount" <?= cart_count() ? '' : 'hidden' ?>><?= cart_count() ?></span>
            </a>
            <?php if ($user): ?>
                <details class="user-menu">
                    <summary><span class="avatar"><?= e(mb_strtoupper(mb_substr($user['nama'], 0, 1))) ?></span><span class="hide-sm"><?= e(explode(' ', $user['nama'])[0]) ?></span></summary>
                    <div class="menu-pop">
                        <?php if ($user['role'] === 'admin'): ?><a href="<?= url('admin/index.php') ?>">Panel Admin</a><?php endif; ?>
                        <a href="<?= url('pesanan.php') ?>">Pesanan Saya</a>
                        <form method="post" action="<?= url('logout.php') ?>"><?= csrf_field() ?><button>Keluar</button></form>
                    </div>
                </details>
            <?php else: ?>
                <a class="btn btn-outline btn-sm" href="<?= url('login.php') ?>">Masuk</a>
                <a class="btn btn-primary btn-sm hide-sm" href="<?= url('register.php') ?>">Daftar</a>
            <?php endif; ?>
        </nav>
    </div>
    <nav class="cat-nav">
        <div class="container">
            <a href="<?= url('produk.php') ?>">Semua Produk</a>
            <?php foreach ($kategoriNav as $k): ?>
                <a href="<?= url('produk.php?kategori=' . $k['slug']) ?>"><?= $k['ikon'] ?> <?= e($k['nama']) ?></a>
            <?php endforeach; ?>
        </div>
    </nav>
</header>
<main class="container page">
<?php endif; ?>
    <?php foreach (get_flashes() as $flashMsg): ?>
        <div class="alert alert-<?= e($flashMsg['type']) ?>"><?= e($flashMsg['message']) ?></div>
    <?php endforeach; ?>
