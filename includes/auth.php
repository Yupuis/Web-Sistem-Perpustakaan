<?php
/**
 * Manajemen sesi, autentikasi petugas, dan pembatasan percobaan login.
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/functions.php';

/**
 * Memulai sesi PHP dengan pengaturan cookie yang aman.
 */
function start_app_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Mengambil data petugas yang sedang login, atau null jika belum login.
 */
function current_petugas(): ?array
{
    start_app_session();
    return $_SESSION['petugas'] ?? null;
}

/**
 * Memastikan halaman hanya dapat diakses oleh petugas yang sudah login.
 */
function require_login(): array
{
    $petugas = current_petugas();
    if ($petugas === null) {
        set_flash('warning', 'Silakan masuk terlebih dahulu untuk mengakses sistem.');
        redirect('login.php');
    }
    return $petugas;
}

/**
 * Memeriksa apakah percobaan login sedang terkunci sementara akibat gagal berulang.
 */
function cek_lockout_login(): int
{
    start_app_session();
    $lockedUntil = $_SESSION['login_locked_until'] ?? 0;
    $remaining   = $lockedUntil - time();

    if ($remaining > 0) {
        return $remaining;
    }

    if ($lockedUntil > 0) {
        unset($_SESSION['login_locked_until'], $_SESSION['login_attempts']);
    }

    return 0;
}

/**
 * Mencatat kegagalan login dan mengaktifkan kunci sementara jika mencapai batas.
 */
function catat_kegagalan_login(): int
{
    start_app_session();
    $attempts = (int) ($_SESSION['login_attempts'] ?? 0) + 1;
    $_SESSION['login_attempts'] = $attempts;

    if ($attempts >= LOGIN_MAX_ATTEMPTS) {
        $_SESSION['login_locked_until'] = time() + LOGIN_LOCKOUT_SECONDS;
        return LOGIN_LOCKOUT_SECONDS;
    }

    return 0;
}

/**
 * Memproses login petugas dengan verifikasi password_verify() dan regenerasi ID sesi.
 */
function proses_login(PDO $pdo, string $email, string $password): array
{
    start_app_session();

    $sisaKunci = cek_lockout_login();
    if ($sisaKunci > 0) {
        $menit = (int) ceil($sisaKunci / 60);
        return [
            'ok'      => false,
            'message' => "Terlalu banyak percobaan masuk yang gagal. Silakan tunggu sekitar {$menit} menit.",
        ];
    }

    $stmt = $pdo->prepare('SELECT id_petugas, nama, email, jabatan, password_hash FROM petugas WHERE email = :email LIMIT 1');
    $stmt->execute(['email' => $email]);
    $petugas = $stmt->fetch();

    if (!$petugas || !password_verify($password, $petugas['password_hash'])) {
        $dikunci = catat_kegagalan_login();
        if ($dikunci > 0) {
            return [
                'ok'      => false,
                'message' => 'Percobaan masuk gagal mencapai batas maksimum. Silakan tunggu 5 menit sebelum mencoba lagi.',
            ];
        }

        // Pesan generik: tidak membocorkan apakah email atau kata sandi yang salah
        return [
            'ok'      => false,
            'message' => 'Email atau kata sandi salah.',
        ];
    }

    // Login berhasil: reset penghitung gagal dan regenerasi ID sesi
    unset($_SESSION['login_attempts'], $_SESSION['login_locked_until']);
    session_regenerate_id(true);

    $_SESSION['petugas'] = [
        'id_petugas' => $petugas['id_petugas'],
        'nama'       => $petugas['nama'],
        'email'      => $petugas['email'],
        'jabatan'    => $petugas['jabatan'] ?? 'Petugas Perpustakaan',
    ];

    return ['ok' => true, 'message' => 'Berhasil masuk.'];
}

/**
 * Mengakhiri sesi petugas saat logout.
 */
function logout_petugas(): void
{
    start_app_session();
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
}
