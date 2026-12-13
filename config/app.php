<?php
/**
 * Konfigurasi umum aplikasi Perpustakaan Universitas Sriwijaya.
 */

date_default_timezone_set('Asia/Jakarta');

define('APP_NAME', 'Perpustakaan Universitas Sriwijaya');
define('BASE_URL', '/perpustakaan/public');

// Tarif denda keterlambatan per hari per eksemplar buku (dalam Rupiah)
define('DENDA_PER_HARI', 1000);

// Jumlah baris data per halaman untuk pagination
define('ITEMS_PER_PAGE', 10);

// Batas percobaan login gagal sebelum dikunci sementara
define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_SECONDS', 300); // 5 menit
