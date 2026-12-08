<?php
/**
 * API Keranjang (dipanggil JavaScript tanpa reload halaman)
 *  POST action=add    id, qty   -> tambah ke keranjang
 *  POST action=set    id, qty   -> ubah jumlah
 *  POST action=remove id        -> hapus item
 *  GET                          -> ringkasan keranjang
 */
require_once __DIR__ . '/../includes/bootstrap.php';

function ringkasan(): array
{
    $items = cart_items();
    $t = cart_totals($items);
    return [
        'count'    => cart_count(),
        'subtotal' => $t['subtotal'], 'ongkir' => $t['ongkir'], 'total' => $t['total'], 'jumlah' => $t['jumlah'],
        'fmt'      => ['subtotal' => rupiah($t['subtotal']), 'ongkir' => $t['ongkir'] ? rupiah($t['ongkir']) : 'Gratis', 'total' => rupiah($t['total'])],
        'items'    => array_map(fn($i) => ['id' => (int) $i['id'], 'qty' => $i['qty'], 'subtotal' => rupiah($i['subtotal'])], $items),
        'gratis_ongkir_min' => GRATIS_ONGKIR_MIN,
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    $qty = (int) ($_POST['qty'] ?? 1);
    try {
        switch ($_POST['action'] ?? '') {
            case 'add':
                $jadi = cart_add($id, $qty);
                log_aktivitas($id, 'keranjang');   // perilaku "memasukkan ke keranjang"
                $nama = db()->prepare('SELECT nama FROM produk WHERE id = ?');
                $nama->execute([$id]);
                json_response(['ok' => true, 'message' => $nama->fetchColumn() . " ditambahkan ($jadi di keranjang)"] + ringkasan());
            case 'set':
                cart_set($id, $qty);
                json_response(['ok' => true] + ringkasan());
            case 'remove':
                cart_set($id, 0);
                json_response(['ok' => true] + ringkasan());
            default:
                json_response(['ok' => false, 'message' => 'Aksi tidak dikenal'], 400);
        }
    } catch (Throwable $e) {
        json_response(['ok' => false, 'message' => $e->getMessage()] + ringkasan(), 422);
    }
}

json_response(['ok' => true] + ringkasan());
