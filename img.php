<?php
/**
 * Ilustrasi produk otomatis (SVG) bila admin belum meng-upload foto.
 * Warna mengikuti kategori agar katalog tetap rapi dan konsisten.
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/db.php';

$s = db()->prepare('SELECT p.nama, p.kategori_id, k.ikon FROM produk p JOIN kategori k ON k.id = p.kategori_id WHERE p.id = ?');
$s->execute([(int) ($_GET['id'] ?? 0)]);
$p = $s->fetch() ?: ['nama' => 'Produk', 'kategori_id' => 0, 'ikon' => '🛍️'];

$palet = [
    1 => ['#fde68a', '#f59e0b'], 2 => ['#d6c3b0', '#7c4a2d'], 3 => ['#fecaca', '#dc2626'],
    4 => ['#c7d2fe', '#4338ca'], 5 => ['#bbf7d0', '#15803d'],
];
[$c1, $c2] = $palet[$p['kategori_id']] ?? ['#e2e8f0', '#64748b'];

// pecah nama menjadi maksimal 2 baris
$kata = explode(' ', $p['nama']);
$baris = [''];
foreach ($kata as $k) {
    $i = count($baris) - 1;
    if (mb_strlen($baris[$i] . ' ' . $k) > 18 && $baris[$i] !== '' && $i < 1) $baris[] = $k;
    else $baris[$i] = trim($baris[$i] . ' ' . $k);
}
$h = fn($t) => htmlspecialchars($t, ENT_QUOTES | ENT_XML1, 'UTF-8');

header('Content-Type: image/svg+xml; charset=utf-8');
header('Cache-Control: public, max-age=86400');
?>
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 400" width="400" height="400">
  <defs>
    <linearGradient id="g" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0" stop-color="<?= $c1 ?>"/><stop offset="1" stop-color="<?= $c2 ?>"/>
    </linearGradient>
  </defs>
  <rect width="400" height="400" fill="url(#g)"/>
  <circle cx="330" cy="70" r="90" fill="#fff" opacity=".12"/>
  <circle cx="60" cy="360" r="110" fill="#fff" opacity=".10"/>
  <text x="200" y="210" font-size="130" text-anchor="middle"><?= $h($p['ikon']) ?></text>
  <?php foreach ($baris as $i => $b): ?>
  <text x="200" y="<?= 300 + $i * 34 ?>" font-family="Segoe UI, Arial, sans-serif" font-size="28" font-weight="700" fill="#fff" text-anchor="middle"><?= $h($b) ?></text>
  <?php endforeach; ?>
</svg>
