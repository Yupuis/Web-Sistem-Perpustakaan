<?php
/**
 * Pengelolaan token CSRF untuk melindungi seluruh form POST.
 */

/**
 * Mengambil atau membuat token CSRF pada sesi aktif.
 */
function csrf_token(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Menghasilkan input hidden HTML berisi token CSRF.
 */
function csrf_field(): string
{
    $token = htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8');
    return '<input type="hidden" name="csrf_token" value="' . $token . '">';
}

/**
 * Memvalidasi token CSRF dari request POST; menghentikan proses jika tidak valid.
 */
function verify_csrf_or_abort(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('Metode tidak diizinkan.');
    }

    $submitted = $_POST['csrf_token'] ?? '';
    $expected  = csrf_token();

    if (!is_string($submitted) || !hash_equals($expected, $submitted)) {
        http_response_code(403);
        exit('Permintaan ditolak karena token keamanan (CSRF) tidak valid. Silakan muat ulang halaman.');
    }
}
