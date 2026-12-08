<?php
/**
 * Checkout: validasi stok, simpan pesanan + item, kurangi stok (dalam 1 transaksi database).
 */
require_once __DIR__ . '/includes/bootstrap.php';
$user = require_login();

$items = cart_items();
if (!$items) {
    flash('warning', 'Keranjang masih kosong.');
    redirect('keranjang.php');
}
$tot = cart_totals($items);
$errors = [];
$old = [
    'nama_penerima' => $user['nama'], 'telepon' => $user['telepon'] ?? '',
    'alamat' => $user['alamat'] ?? '', 'catatan' => '', 'metode_bayar' => 'transfer',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach ($old as $k => $v) $old[$k] = trim($_POST[$k] ?? '');

    if (mb_strlen($old['nama_penerima']) < 3)                 $errors[] = 'Nama penerima minimal 3 karakter.';
    if (!preg_match('/^(\+62|0)8[0-9]{7,12}$/', $old['telepon'])) $errors[] = 'Nomor HP tidak valid (contoh: 081234567890).';
    if (mb_strlen($old['alamat']) < 10)                        $errors[] = 'Alamat lengkap minimal 10 karakter.';
    if (!isset(METODE_BAYAR[$old['metode_bayar']]))            $errors[] = 'Pilih metode pembayaran.';

    if (!$errors) {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            // Kunci baris produk (FOR UPDATE) agar stok tidak "rebutan" saat checkout bersamaan
            $in = implode(',', array_fill(0, count($items), '?'));
            $s = $pdo->prepare("SELECT id, nama, harga, stok FROM produk WHERE id IN ($in) FOR UPDATE");
            $s->execute(array_column($items, 'id'));
            $stokDb = array_column($s->fetchAll(), null, 'id');

            $subtotal = 0;
            foreach ($items as $it) {
                $db = $stokDb[$it['id']] ?? null;
                if (!$db || $db['stok'] < $it['qty']) {
                    throw new RuntimeException("Stok {$it['nama']} tidak mencukupi (tersisa " . ($db['stok'] ?? 0) . ').');
                }
                $subtotal += $db['harga'] * $it['qty'];
            }
            $ongkir = hitung_ongkir($subtotal);
            $metode = $old['metode_bayar'];
            $kodeBayar = match ($metode) {
                'transfer' => '8808' . str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT),
                'qris'     => 'QRIS' . strtoupper(bin2hex(random_bytes(5))),
                'ewallet'  => preg_replace('/^\+62/', '0', $old['telepon']),
                'cod'      => null,
            };

            $pdo->prepare('INSERT INTO pesanan (kode, user_id, nama_penerima, telepon, alamat, catatan, subtotal, ongkir, total, metode_bayar, kode_bayar, status, batas_bayar)
                           VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)')
                ->execute([
                    'TMP' . uniqid(), $user['id'], $old['nama_penerima'], $old['telepon'], $old['alamat'], $old['catatan'] ?: null,
                    $subtotal, $ongkir, $subtotal + $ongkir, $metode, $kodeBayar,
                    $metode === 'cod' ? 'diproses' : 'menunggu_pembayaran',
                    $metode === 'cod' ? null : date('Y-m-d H:i:s', strtotime('+' . BATAS_BAYAR_JAM . ' hours')),
                ]);
            $id = (int) $pdo->lastInsertId();
            $kode = 'PN-' . date('ymd') . '-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
            $pdo->prepare('UPDATE pesanan SET kode = ? WHERE id = ?')->execute([$kode, $id]);

            $insItem = $pdo->prepare('INSERT INTO pesanan_item (pesanan_id, produk_id, nama_produk, harga, qty, subtotal) VALUES (?,?,?,?,?,?)');
            $kurangi = $pdo->prepare('UPDATE produk SET stok = stok - ? WHERE id = ?');
            foreach ($items as $it) {
                $h = (int) $stokDb[$it['id']]['harga'];
                $insItem->execute([$id, $it['id'], $stokDb[$it['id']]['nama'], $h, $it['qty'], $h * $it['qty']]);
                $kurangi->execute([$it['qty'], $it['id']]);       // stok dipesan (reserve)
                log_aktivitas((int) $it['id'], 'beli');          // perilaku "membeli"
            }
            // simpan data kontak terbaru ke profil pelanggan
            $pdo->prepare('UPDATE users SET telepon = ?, alamat = ? WHERE id = ?')->execute([$old['telepon'], $old['alamat'], $user['id']]);
            $pdo->commit();

            cart_clear();
            flash('success', "Pesanan $kode berhasil dibuat.");
            redirect('bayar.php?kode=' . $kode);
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = $ex instanceof RuntimeException ? $ex->getMessage() : 'Terjadi kesalahan, silakan coba lagi.';
        }
    }
}

$pageTitle = 'Checkout';
require __DIR__ . '/includes/header.php';
?>
<h1 class="h2">Checkout</h1>
<ol class="steps"><li class="done">Keranjang</li><li class="current">Pengiriman &amp; Pembayaran</li><li>Bayar</li></ol>

<form method="post" class="cart-layout" id="checkoutForm" novalidate>
    <?= csrf_field() ?>
    <div>
        <?php if ($errors): ?>
            <div class="alert alert-danger"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        <div class="card">
            <h3>1. Alamat Pengiriman</h3>
            <div class="form-grid">
                <label>Nama penerima <input name="nama_penerima" required minlength="3" value="<?= e($old['nama_penerima']) ?>"></label>
                <label>No. HP / WhatsApp <input name="telepon" required inputmode="tel" pattern="(\+62|0)8[0-9]{7,12}" value="<?= e($old['telepon']) ?>" placeholder="081234567890"></label>
            </div>
            <label>Alamat lengkap <textarea name="alamat" rows="3" required minlength="10" placeholder="Nama jalan, nomor rumah, kelurahan, kecamatan, kota"><?= e($old['alamat']) ?></textarea></label>
            <label>Catatan untuk penjual (opsional) <input name="catatan" maxlength="255" value="<?= e($old['catatan']) ?>" placeholder="Contoh: level pedas sedang"></label>
        </div>
        <div class="card">
            <h3>2. Metode Pembayaran</h3>
            <div class="pay-options">
                <?php foreach (METODE_BAYAR as $k => $v): ?>
                    <label class="pay-opt">
                        <input type="radio" name="metode_bayar" value="<?= $k ?>" <?= $old['metode_bayar'] === $k ? 'checked' : '' ?>>
                        <span><?= ['transfer' => '🏦', 'qris' => '🔳', 'ewallet' => '📱', 'cod' => '💵'][$k] ?> <?= e($v) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <p class="muted small">ℹ️ Pembayaran adalah <strong>simulasi</strong> untuk keperluan tugas, tidak ada uang sungguhan yang ditarik.</p>
        </div>
    </div>

    <aside class="card summary">
        <h3>Pesanan Anda</h3>
        <ul class="mini-items">
            <?php foreach ($items as $it): ?>
                <li><span><?= e($it['nama']) ?> × <?= (int) $it['qty'] ?></span><span><?= rupiah($it['subtotal']) ?></span></li>
            <?php endforeach; ?>
        </ul>
        <dl>
            <dt>Subtotal</dt><dd><?= rupiah($tot['subtotal']) ?></dd>
            <dt>Ongkos kirim</dt><dd><?= $tot['ongkir'] ? rupiah($tot['ongkir']) : 'Gratis' ?></dd>
            <dt class="total">Total bayar</dt><dd class="total"><?= rupiah($tot['total']) ?></dd>
        </dl>
        <button class="btn btn-primary btn-block btn-lg" type="submit">Buat Pesanan</button>
        <a class="btn btn-ghost btn-block" href="<?= url('keranjang.php') ?>">← Kembali ke keranjang</a>
    </aside>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
