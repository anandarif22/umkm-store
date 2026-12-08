<?php $layout = $layout ?? 'store'; ?>
<?php if ($layout === 'admin'): ?>
        </main>
    </div>
</div>
<?php else: ?>
</main>
<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <strong><?= e(APP_NAME) ?></strong>
            <p class="muted">Marketplace mini untuk produk UMKM lokal Jawa Timur. Setiap pembelian membantu pengrajin dan produsen kecil tetap berkarya.</p>
        </div>
        <div>
            <strong>Belanja</strong>
            <a href="<?= url('produk.php') ?>">Semua produk</a>
            <a href="<?= url('keranjang.php') ?>">Keranjang</a>
            <a href="<?= url('pesanan.php') ?>">Lacak pesanan</a>
        </div>
        <div>
            <strong>Info</strong>
            <span class="muted">Gratis ongkir min. belanja <?= rupiah(GRATIS_ONGKIR_MIN) ?></span>
            <span class="muted">Pembayaran: simulasi (tugas akademik)</span>
        </div>
    </div>
    <p class="container copy">&copy; <?= date('Y') ?> <?= e(APP_NAME) ?> · Tugas Akhir Pemrograman Web Lanjut · UNTAG Surabaya</p>
</footer>
<?php endif; ?>
<div class="toast-wrap" id="toastWrap" aria-live="polite"></div>
<?php if (!empty($useChart)): ?>
<script src="<?= url('assets/js/vendor/chart.umd.min.js') ?>"></script>
<?php endif; ?>
<script src="<?= url('assets/js/app.js') ?>"></script>
</body>
</html>
