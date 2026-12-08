<?php
/**
 * Autentikasi, otorisasi role (admin / pelanggan), dan proteksi CSRF.
 */

function current_user(): ?array
{
    static $cache = [];
    $id = (int) ($_SESSION['user_id'] ?? 0);
    if ($id === 0) {
        return null;
    }
    if (!array_key_exists($id, $cache)) {
        $stmt = db()->prepare('SELECT id, nama, email, telepon, alamat, role FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $cache[$id] = $stmt->fetch() ?: null;
    }
    return $cache[$id];
}

function attempt_login(string $email, string $password): bool
{
    $stmt = db()->prepare('SELECT id, password FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $row = $stmt->fetch();
    if ($row && password_verify($password, $row['password'])) {
        $oldSession = session_id();
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $row['id'];
        // aktivitas yang dilakukan sebelum login (sebagai tamu) dipindahkan ke akun
        db()->prepare('UPDATE aktivitas SET user_id = ?, session_id = NULL WHERE session_id = ? AND user_id IS NULL')
            ->execute([$row['id'], $oldSession]);
        return true;
    }
    return false;
}

function logout(): void
{
    $cart = $_SESSION['cart'] ?? [];
    $_SESSION = [];
    session_regenerate_id(true);
    $_SESSION['cart'] = $cart; // keranjang tetap dipertahankan
}

function require_login(bool $isApi = false): array
{
    $user = current_user();
    if (!$user) {
        if ($isApi) {
            json_response(['error' => 'Silakan login terlebih dahulu'], 401);
        }
        $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? '';
        flash('warning', 'Silakan masuk terlebih dahulu.');
        redirect('login.php');
    }
    return $user;
}

function require_admin(): array
{
    $user = require_login();
    if ($user['role'] !== 'admin') {
        http_response_code(403);
        exit('403 - Halaman ini khusus admin.');
    }
    return $user;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!hash_equals(csrf_token(), (string) $token)) {
        http_response_code(419);
        exit('Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
    }
}
