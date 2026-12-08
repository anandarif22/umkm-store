<?php
/**
 * Detail pesanan + SIMULASI PEMBAYARAN.
 * Meniru alur payment gateway: kode bayar -> batas waktu -> konfirmasi -> status "Dibayar".
 */
require_once __DIR__ . '/includes/bootstrap.php';
$user = require_login();

$p = find_pesanan($_GET['kode'] ?? $_POST['kode'] ?? '');
if (!$p || ((int) $p['user_id'] !== (int) $user['id'] && $user['role'] !== 'admin')) {
    flash('danger', 'Pesanan tidak ditemukan.');
    redirect('pesanan.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $aksi = $_POST['aksi'] ?? '';
    if ($aksi === 'bayar' && $p['status'] === 'menunggu_pembayaran') {
        db()->prepare("UPDATE pesanan SET status = 'dibayar', dibayar_at = NOW() WHERE id = ? AND status = 'menunggu_pembayaran'")
            ->execute([$p['id']]);
        flash('success', 'Pembayaran berhasil! Pesanan Anda akan segera diproses penjual.');
    } elseif ($aksi === 'batal' && $p['status'] === 'menunggu_pembayaran') {
        batalkan_pesanan((int) $p['id']);
        flash('warning', 'Pesanan dibatalkan dan stok dikembalikan.');
    } elseif ($aksi === 'terima' && $p['status'] === 'dikirim') {
        db()->prepare("UPDATE pesanan SET status = 'selesai' WHERE id = ?")->execute([$p['id']]);
        flash('success', 'Terima kasih! Pesanan telah selesai.');
    }
    redirect('bayar.php?kode=' . $p['kode']);
}

$alur = ['menunggu_pembayaran', 'dibayar', 'diproses', 'dikirim', 'selesai'];
$posisi = array_search($p['status'], $alur, true);

// Pola "QR" simulasi yang konsisten untuk kode tertentu (bukan QR sungguhan)
function qr_simulasi(string $seed): string
{
    $n = 21; $cell = 8; $hash = hash('sha256', $seed);
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . ($n * $cell) . ' ' . ($n * $cell) . '" class="qr">';
    $svg .= '<rect width="100%" height="100%" fill="#fff"/>';
    for ($y = 0; $y < $n; $y++) {
        for ($x = 0; $x < $n; $x++) {
            $finder = ($x < 7 && $y < 7) || ($x > 13 && $y < 7) || ($x < 7 && $y > 13);
            if ($finder) {
                $lx = $x > 13 ? $x - 14 : $x; $ly = $y > 13 ? $y - 14 : $y;
                $on = $lx == 0 || $lx == 6 || $ly == 0 || $ly == 6 || ($lx >= 2 && $lx <= 4 && $ly >= 2 && $ly <= 4);
            } else {
                $on = hexdec($hash[($x * 3 + $y * 7) % 64]) % 2 === 0;
            }
            if ($on) $svg .= '<rect x="' . ($x * $cell) . '" y="' . ($y * $cell) . '" width="' . $cell . '" height="' . $cell . '"/>';
        }
    }
    return $svg . '</svg>';
}

$pageTitle = 'Pesanan ' . $p['kode'];
require __DIR__ . '/includes/header.php';
?>
<div class="order-head">
    <div>
        <h1 class="h2">Pesanan <?= e($p['kode']) ?></h1>
        <p class="muted">Dibuat <?= e(tgl($p['created_at'])) ?> · <?= e(METODE_BAYAR[$p['metode_bayar']]) ?></p>
    </div>
    <?= status_badge($p['status']) ?>
</div>

<?php if ($p['status'] !== 'dibatalkan'): ?>
<ol class="steps">
    <?php foreach ($alur as $i => $st): ?>
        <li class="<?= $posisi !== false && $i < $posisi ? 'done' : ($i === $posisi ? 'current' : '') ?>"><?= STATUS_PESANAN[$st] ?></li>
    <?php endforeach; ?>
</ol>
<?php endif; ?>

<div class="cart-layout">
    <div>
        <?php if ($p['status'] === 'menunggu_pembayaran'): ?>
        <div class="card pay-box">
            <h3>Selesaikan Pembayaran</h3>
            <p>Sisa waktu pembayaran:</p>
            <div class="countdown" id="countdown" data-deadline="<?= e(date('c', strtotime($p['batas_bayar']))) ?>">--:--:--</div>
            <p class="muted small">Batas: <?= e(tgl($p['batas_bayar'])) ?>. Lewat dari itu pesanan otomatis dibatalkan.</p>

            <?php if ($p['metode_bayar'] === 'transfer'): ?>
                <p>Transfer ke nomor <strong>Virtual Account</strong> berikut:</p>
                <div class="va"><span id="vaNumber"><?= e(chunk_split($p['kode_bayar'], 4, ' ')) ?></span>
                    <button class="btn btn-outline btn-sm js-copy" data-copy="<?= e($p['kode_bayar']) ?>">Salin</button></div>
            <?php elseif ($p['metode_bayar'] === 'qris'): ?>
                <p>Pindai QR berikut dengan aplikasi bank / e-wallet:</p>
                <div class="qr-wrap"><?= qr_simulasi($p['kode_bayar']) ?><small class="muted"><?= e($p['kode_bayar']) ?> (simulasi)</small></div>
            <?php else: ?>
                <p>Notifikasi pembayaran dikirim ke e-wallet nomor <strong><?= e($p['kode_bayar']) ?></strong>.</p>
            <?php endif; ?>

            <div class="pay-total">Total: <strong><?= rupiah((int) $p['total']) ?></strong>
                <button class="btn btn-outline btn-sm js-copy" data-copy="<?= (int) $p['total'] ?>">Salin nominal</button></div>

            <form method="post" id="payForm">
                <?= csrf_field() ?>
                <input type="hidden" name="kode" value="<?= e($p['kode']) ?>">
                <input type="hidden" name="aksi" value="bayar">
                <button class="btn btn-primary btn-block btn-lg" type="submit">✔ Simulasikan Pembayaran Berhasil</button>
            </form>
            <form method="post" data-confirm="Batalkan pesanan ini?">
                <?= csrf_field() ?>
                <input type="hidden" name="kode" value="<?= e($p['kode']) ?>">
                <input type="hidden" name="aksi" value="batal">
                <button class="btn btn-ghost btn-block" type="submit">Batalkan pesanan</button>
            </form>
        </div>
        <?php elseif ($p['status'] === 'dikirim' && (int) $p['user_id'] === (int) $user['id']): ?>
        <div class="card">
            <h3>Pesanan sedang dikirim 🚚</h3>
            <p>Sudah menerima paket? Konfirmasi agar pesanan selesai.</p>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="kode" value="<?= e($p['kode']) ?>"><input type="hidden" name="aksi" value="terima">
                <button class="btn btn-primary">Pesanan Diterima</button></form>
        </div>
        <?php endif; ?>

        <div class="card">
            <h3>Rincian Produk</h3>
            <?php foreach ($p['items'] as $it): ?>
                <div class="cart-item compact">
                    <img src="<?= e($it['pid'] ? produk_img(['id' => $it['pid'], 'gambar' => $it['gambar']]) : url('img.php?id=0')) ?>" alt="">
                    <div class="ci-info">
                        <?php if ($it['slug']): ?><a href="<?= url('detail.php?slug=' . urlencode($it['slug'])) ?>"><?= e($it['nama_produk']) ?></a><?php else: ?><?= e($it['nama_produk']) ?><?php endif; ?>
                        <span class="muted"><?= (int) $it['qty'] ?> × <?= rupiah((int) $it['harga']) ?></span>
                    </div>
                    <strong><?= rupiah((int) $it['subtotal']) ?></strong>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <aside class="card summary">
        <h3>Pengiriman</h3>
        <p><strong><?= e($p['nama_penerima']) ?></strong><br><?= e($p['telepon']) ?><br><span class="pre"><?= e($p['alamat']) ?></span></p>
        <?php if ($p['catatan']): ?><p class="muted">Catatan: <?= e($p['catatan']) ?></p><?php endif; ?>
        <dl>
            <dt>Subtotal</dt><dd><?= rupiah((int) $p['subtotal']) ?></dd>
            <dt>Ongkir</dt><dd><?= $p['ongkir'] ? rupiah((int) $p['ongkir']) : 'Gratis' ?></dd>
            <dt class="total">Total</dt><dd class="total"><?= rupiah((int) $p['total']) ?></dd>
        </dl>
        <?php if ($p['dibayar_at']): ?><p class="muted small">Dibayar <?= e(tgl($p['dibayar_at'])) ?></p><?php endif; ?>
        <a class="btn btn-ghost btn-block" href="<?= url('pesanan.php') ?>">← Semua pesanan</a>
    </aside>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
