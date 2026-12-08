<?php
/**
 * API saran pencarian (autocomplete) untuk kotak search.
 *  GET api/search.php?q=kopi
 */
require_once __DIR__ . '/../includes/bootstrap.php';

$q = trim($_GET['q'] ?? '');
if (mb_strlen($q) < 2) {
    json_response(['items' => []]);
}
$s = db()->prepare(produk_query('(p.nama LIKE ? OR k.nama LIKE ?)', 'p.stok > 0 DESC, terjual DESC', 6));
$s->execute(["%$q%", "%$q%"]);

json_response(['items' => array_map(fn($p) => [
    'nama'     => $p['nama'],
    'kategori' => $p['kategori'],
    'harga'    => rupiah((int) $p['harga']),
    'img'      => produk_img($p),
    'url'      => url('detail.php?slug=' . urlencode($p['slug'])),
], $s->fetchAll())]);
