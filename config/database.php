<?php
/**
 * Konfigurasi koneksi database MariaDB/MySQL menggunakan PDO.
 * Gunakan user khusus aplikasi (bukan root) pada lingkungan produksi/XAMPP.
 * Lihat README.md untuk langkah membuat user `perpus_app` di phpMyAdmin.
 */

define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'perpustakaan_unsri');
// define('DB_USER', 'perpus_app');
// define('DB_PASS', 'PerpusUnsri2026!');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Mengembalikan instance PDO tunggal (singleton) per request.
 */
function getPDO(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        // Jangan tampilkan detail kredensial atau pesan internal ke pengguna
        http_response_code(500);
        exit('Koneksi ke basis data gagal. Periksa konfigurasi database di config/database.php dan pastikan MariaDB di XAMPP aktif.');
    }

    return $pdo;
}
