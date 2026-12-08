<?php
/**
 * Keranjang belanja disimpan di SESSION: $_SESSION['cart'] = [produk_id => qty]
 * Keuntungan: tamu bisa belanja tanpa login; login baru diwajibkan saat checkout.
 */

function cart_raw(): array
{
    return $_SESSION['cart'] ?? [];
}

function cart_count(): int
{
    return array_sum(cart_raw());
}

/** Tambah produk; qty dibatasi oleh stok. Mengembalikan qty akhir di keranjang. */
function cart_add(int $produkId, int $qty = 1): int
{
    $p = db()->prepare('SELECT stok FROM produk WHERE id = ? AND aktif = 1');
    $p->execute([$produkId]);
    $stok = $p->fetchColumn();
    if ($stok === false) {
        throw new InvalidArgumentException('Produk tidak ditemukan');
    }
    $baru = min((int) $stok, (cart_raw()[$produkId] ?? 0) + max(1, $qty));
    if ($baru <= 0) {
        throw new RuntimeException('Stok produk habis');
    }
    $_SESSION['cart'][$produkId] = $baru;
    return $baru;
}

function cart_set(int $produkId, int $qty): void
{
    if ($qty <= 0) {
        unset($_SESSION['cart'][$produkId]);
        return;
    }
    $p = db()->prepare('SELECT stok FROM produk WHERE id = ?');
    $p->execute([$produkId]);
    $_SESSION['cart'][$produkId] = min($qty, (int) $p->fetchColumn());
    if ($_SESSION['cart'][$produkId] <= 0) unset($_SESSION['cart'][$produkId]);
}

function cart_clear(): void
{
    $_SESSION['cart'] = [];
}

/** Isi keranjang lengkap dengan data produk terbaru dari database. */
function cart_items(): array
{
    $raw = cart_raw();
    if (!$raw) return [];
    $in = implode(',', array_fill(0, count($raw), '?'));
    $s = db()->prepare("SELECT id, nama, slug, harga, stok, gambar, berat_gram FROM produk WHERE aktif = 1 AND id IN ($in)");
    $s->execute(array_keys($raw));
    $items = [];
    foreach ($s->fetchAll() as $p) {
        $p['qty'] = min($raw[$p['id']], (int) $p['stok']);
        if ($p['qty'] <= 0) continue;          // stok habis -> tidak ikut dihitung
        $p['subtotal'] = $p['qty'] * (int) $p['harga'];
        $items[] = $p;
    }
    return $items;
}

function cart_totals(array $items): array
{
    $sub = array_sum(array_column($items, 'subtotal'));
    $ongkir = hitung_ongkir($sub);
    return ['subtotal' => $sub, 'ongkir' => $ongkir, 'total' => $sub + $ongkir, 'jumlah' => array_sum(array_column($items, 'qty'))];
}
