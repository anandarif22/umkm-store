<?php
/**
 * Konfigurasi aplikasi Pasar Nusantara (E-Commerce UMKM).
 * Ubah nilai DB_* sesuai server lokal (XAMPP) atau hosting Anda.
 */

define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'umkm_store');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');

define('APP_NAME', 'Pasar Nusantara');
define('APP_TAGLINE', 'Belanja produk UMKM lokal Jawa Timur');
define('APP_ROOT', dirname(__DIR__));
define('UPLOAD_DIR', APP_ROOT . '/uploads/produk/');
define('MAX_UPLOAD_BYTES', 2 * 1024 * 1024);

// Aturan ongkos kirim sederhana (simulasi)
define('ONGKIR_FLAT', 10000);
define('GRATIS_ONGKIR_MIN', 150000);
// Batas waktu pembayaran (jam)
define('BATAS_BAYAR_JAM', 24);

date_default_timezone_set('Asia/Jakarta');

/*
 * BASE_URL = path aplikasi relatif terhadap domain.
 * XAMPP: '/umkm-store'  |  Hosting di root domain: ''
 * Dideteksi otomatis; untuk hosting sebaiknya isi manual: define('BASE_URL', '');
 */
if (!defined('BASE_URL')) {
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    $base = '';
    if ($docRoot) {
        $docRoot = str_replace('\\', '/', $docRoot);
        $appRoot = str_replace('\\', '/', realpath(APP_ROOT));
        if (strpos($appRoot, $docRoot) === 0) {
            $base = substr($appRoot, strlen($docRoot));
        }
    }
    define('BASE_URL', rtrim($base, '/'));
}
