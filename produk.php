<?php
/**
 * Katalog produk dengan pencarian, filter (kategori, harga, stok) dan pengurutan.
 */
require_once __DIR__ . '/includes/bootstrap.php';

$q        = trim($_GET['q'] ?? '');
$katSlug  = $_GET['kategori'] ?? '';
$min      = max(0, (int) ($_GET['min'] ?? 0));
$max      = max(0, (int) ($_GET['max'] ?? 0));
$tersedia = !empty($_GET['tersedia']);
$urut     = $_GET['urut'] ?? 'relevan';

$where = ['p.aktif = 1'];
$params = [];
if ($q !== '') {
    $where[] = '(p.nama LIKE ? OR p.deskripsi LIKE ? OR k.nama LIKE ?)';
    array_push($params, "%$q%", "%$q%", "%$q%");
}
if ($katSlug !== '') { $where[] = 'k.slug = ?'; $params[] = $katSlug; }
if ($min > 0)        { $where[] = 'p.harga >= ?'; $params[] = $min; }
if ($max > 0)        { $where[] = 'p.harga <= ?'; $params[] = $max; }
if ($tersedia)       { $where[] = 'p.stok > 0'; }

$orderMap = [
    'relevan'  => 'p.stok > 0 DESC, terjual DESC',
    'terbaru'  => 'p.created_at DESC, p.id DESC',
    'termurah' => 'p.harga ASC',
    'termahal' => 'p.harga DESC',
    'terlaris' => 'terjual DESC',
];
$order = $orderMap[$urut] ?? $orderMap['relevan'];

$base = "FROM produk p JOIN kategori k ON k.id = p.kategori_id
         LEFT JOIN (SELECT i.produk_id, SUM(i.qty) terjual FROM pesanan_item i JOIN pesanan ps ON ps.id = i.pesanan_id
                    WHERE ps.status NOT IN ('dibatalkan','menunggu_pembayaran') GROUP BY i.produk_id) t ON t.produk_id = p.id
         WHERE " . implode(' AND ', $where);

$perPage = 12;
$page = max(1, (int) ($_GET['page'] ?? 1));
$c = db()->prepare("SELECT COUNT(*) $base");
$c->execute($params);
$total = (int) $c->fetchColumn();
$pages = max(1, (int) ceil($total / $perPage));
$offset = ($page - 1) * $perPage;

$s = db()->prepare("SELECT p.*, k.nama AS kategori, COALESCE(t.terjual,0) terjual $base ORDER BY $order LIMIT $perPage OFFSET $offset");
$s->execute($params);
$produk = $s->fetchAll();

$kategori = db()->query('SELECT nama, slug, ikon FROM kategori ORDER BY id')->fetchAll();
$katAktif = null;
foreach ($kategori as $k) if ($k['slug'] === $katSlug) $katAktif = $k;

$pageTitle = $q !== '' ? "Hasil pencarian \"$q\"" : ($katAktif['nama'] ?? 'Semua Produk');
require __DIR__ . '/includes/header.php';

$link = fn(array $ubah) => url('produk.php?' . http_build_query(array_filter(array_merge($_GET, $ubah), fn($v) => $v !== '' && $v !== null && $v !== 0)));
?>
<div class="catalog">
    <aside class="filter-panel" id="filterPanel">
        <form method="get" id="filterForm">
            <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
            <h3>Kategori</h3>
            <label class="radio"><input type="radio" name="kategori" value="" <?= $katSlug === '' ? 'checked' : '' ?>> Semua</label>
            <?php foreach ($kategori as $k): ?>
                <label class="radio"><input type="radio" name="kategori" value="<?= e($k['slug']) ?>" <?= $katSlug === $k['slug'] ? 'checked' : '' ?>> <?= $k['ikon'] ?> <?= e($k['nama']) ?></label>
            <?php endforeach; ?>

            <h3>Harga</h3>
            <div class="price-range">
                <input type="number" name="min" min="0" step="1000" placeholder="Min" value="<?= $min ?: '' ?>">
                <span>–</span>
                <input type="number" name="max" min="0" step="1000" placeholder="Maks" value="<?= $max ?: '' ?>">
            </div>
            <div class="chips">
                <button type="button" class="chip js-price" data-min="" data-max="25000">&lt; 25rb</button>
                <button type="button" class="chip js-price" data-min="25000" data-max="100000">25–100rb</button>
                <button type="button" class="chip js-price" data-min="100000" data-max="">&gt; 100rb</button>
            </div>

            <h3>Ketersediaan</h3>
            <label class="radio"><input type="checkbox" name="tersedia" value="1" <?= $tersedia ? 'checked' : '' ?>> Hanya yang ada stok</label>

            <input type="hidden" name="urut" value="<?= e($urut) ?>">
            <button class="btn btn-primary btn-block">Terapkan Filter</button>
            <a class="btn btn-block btn-ghost" href="<?= url('produk.php') ?>">Reset</a>
        </form>
    </aside>

    <section>
        <div class="catalog-bar">
            <div>
                <h1 class="h2"><?= e($pageTitle) ?></h1>
                <p class="muted"><?= $total ?> produk ditemukan</p>
            </div>
            <div class="bar-actions">
                <button class="btn btn-outline btn-sm only-mobile" id="filterToggle">⚙ Filter</button>
                <label class="sort">Urutkan
                    <select id="sortSelect">
                        <?php foreach (['relevan' => 'Paling relevan', 'terlaris' => 'Terlaris', 'terbaru' => 'Terbaru', 'termurah' => 'Harga terendah', 'termahal' => 'Harga tertinggi'] as $k => $v): ?>
                            <option value="<?= $k ?>" <?= $urut === $k ? 'selected' : '' ?>><?= $v ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>
        </div>

        <?php if (!$produk): ?>
            <div class="empty">
                <div class="empty-ico">🔎</div>
                <h3>Produk tidak ditemukan</h3>
                <p class="muted">Coba kata kunci lain atau hapus beberapa filter.</p>
                <a class="btn btn-primary" href="<?= url('produk.php') ?>">Lihat semua produk</a>
            </div>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($produk as $p) echo kartu_produk($p); ?>
            </div>
        <?php endif; ?>

        <?php if ($pages > 1): ?>
            <nav class="pagination">
                <?php for ($i = 1; $i <= $pages; $i++): ?>
                    <a class="<?= $i === $page ? 'active' : '' ?>" href="<?= e($link(['page' => $i])) ?>"><?= $i ?></a>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
