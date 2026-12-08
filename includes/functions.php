<?php
/**
 * Fungsi bantu (helper) umum.
 */

const STATUS_PESANAN = [
    'menunggu_pembayaran' => 'Menunggu Pembayaran',
    'dibayar'             => 'Dibayar',
    'diproses'            => 'Diproses',
    'dikirim'             => 'Dikirim',
    'selesai'             => 'Selesai',
    'dibatalkan'          => 'Dibatalkan',
];

/** Alur status yang boleh diubah oleh admin */
const ALUR_PESANAN = [
    'menunggu_pembayaran' => ['dibatalkan'],
    'dibayar'             => ['diproses', 'dibatalkan'],
    'diproses'            => ['dikirim'],
    'dikirim'             => ['selesai'],
    'selesai'             => [],
    'dibatalkan'          => [],
];

const METODE_BAYAR = [
    'transfer' => 'Transfer Bank (Virtual Account)',
    'qris'     => 'QRIS',
    'ewallet'  => 'E-Wallet (OVO/DANA/GoPay)',
    'cod'      => 'Bayar di Tempat (COD)',
];

function e($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $msg];
}

function get_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function json_response(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data);
    exit;
}

function rupiah(int $n): string
{
    return 'Rp' . number_format($n, 0, ',', '.');
}

function tgl(string $dt, bool $jam = true): string
{
    $b = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $t = strtotime($dt);
    return date('j', $t) . ' ' . $b[(int) date('n', $t)] . ' ' . date('Y', $t) . ($jam ? ', ' . date('H:i', $t) : '');
}

function status_badge(string $s): string
{
    return '<span class="badge st-' . e($s) . '">' . e(STATUS_PESANAN[$s] ?? $s) . '</span>';
}

function slugify(string $text): string
{
    $text = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $text), '-'));
    return $text ?: 'produk';
}

/** URL gambar produk: foto yang di-upload admin, atau ilustrasi SVG otomatis. */
function produk_img(array $p): string
{
    if (!empty($p['gambar']) && is_file(UPLOAD_DIR . $p['gambar'])) {
        return url('uploads/produk/' . rawurlencode($p['gambar']));
    }
    return url('img.php?id=' . (int) $p['id']);
}

function hitung_ongkir(int $subtotal): int
{
    return $subtotal >= GRATIS_ONGKIR_MIN || $subtotal === 0 ? 0 : ONGKIR_FLAT;
}

/** Catat perilaku pengguna: lihat / keranjang / beli (bahan rekomendasi). */
function log_aktivitas(int $produkId, string $jenis): void
{
    $user = current_user();
    db()->prepare('INSERT INTO aktivitas (user_id, session_id, produk_id, jenis) VALUES (?, ?, ?, ?)')
        ->execute([$user['id'] ?? null, $user ? null : session_id(), $produkId, $jenis]);
}

/**
 * Pesanan yang tidak dibayar sampai batas waktu dibatalkan otomatis,
 * dan stok produknya dikembalikan.
 */
function expire_pesanan(): void
{
    $pdo = db();
    $ids = $pdo->query("SELECT id FROM pesanan WHERE status = 'menunggu_pembayaran' AND batas_bayar < NOW()")
               ->fetchAll(PDO::FETCH_COLUMN);
    foreach ($ids as $id) {
        batalkan_pesanan((int) $id);
    }
}

function batalkan_pesanan(int $id): void
{
    $pdo = db();
    $pdo->beginTransaction();
    $upd = $pdo->prepare("UPDATE pesanan SET status = 'dibatalkan' WHERE id = ? AND status IN ('menunggu_pembayaran','dibayar')");
    $upd->execute([$id]);
    if ($upd->rowCount() > 0) { // kembalikan stok hanya sekali
        $pdo->prepare('UPDATE produk p JOIN pesanan_item i ON i.produk_id = p.id SET p.stok = p.stok + i.qty WHERE i.pesanan_id = ?')
            ->execute([$id]);
    }
    $pdo->commit();
}

function find_pesanan(string $kode): ?array
{
    $s = db()->prepare('SELECT p.*, u.email FROM pesanan p JOIN users u ON u.id = p.user_id WHERE p.kode = ?');
    $s->execute([$kode]);
    $p = $s->fetch();
    if (!$p) return null;
    $s = db()->prepare('SELECT i.*, pr.slug, pr.gambar, pr.id AS pid FROM pesanan_item i LEFT JOIN produk pr ON pr.id = i.produk_id WHERE i.pesanan_id = ?');
    $s->execute([$p['id']]);
    $p['items'] = $s->fetchAll();
    return $p;
}

/** Kartu produk (dipakai di banyak halaman). $alasan = teks kecil penjelas rekomendasi. */
function kartu_produk(array $p, ?string $alasan = null): string
{
    $habis = (int) $p['stok'] <= 0;
    ob_start(); ?>
    <article class="product-card<?= $habis ? ' soldout' : '' ?>">
        <a href="<?= url('detail.php?slug=' . urlencode($p['slug'])) ?>" class="pc-img">
            <img src="<?= e(produk_img($p)) ?>" alt="<?= e($p['nama']) ?>" loading="lazy">
            <?php if ($habis): ?><span class="pc-flag">Habis</span><?php elseif ($p['stok'] <= 5): ?><span class="pc-flag warn">Sisa <?= (int) $p['stok'] ?></span><?php endif; ?>
        </a>
        <div class="pc-body">
            <?php if ($alasan): ?><small class="pc-reason"><?= e($alasan) ?></small><?php endif; ?>
            <a href="<?= url('detail.php?slug=' . urlencode($p['slug'])) ?>" class="pc-name"><?= e($p['nama']) ?></a>
            <div class="pc-price"><?= rupiah((int) $p['harga']) ?></div>
            <?php if (isset($p['terjual'])): ?><small class="muted"><?= (int) $p['terjual'] ?> terjual</small><?php endif; ?>
            <button class="btn btn-primary btn-sm btn-block js-add-cart" data-id="<?= (int) $p['id'] ?>" <?= $habis ? 'disabled' : '' ?>>
                <?= $habis ? 'Stok habis' : '+ Keranjang' ?>
            </button>
        </div>
    </article>
    <?php
    return ob_get_clean();
}
