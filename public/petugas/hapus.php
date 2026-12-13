<?php
require_once __DIR__ . '/../../includes/auth.php';

$petugas = require_login();
verify_csrf_or_abort();

$id = trim((string) ($_POST['id_petugas'] ?? ''));
if ($id === '') {
    set_flash('error', 'ID petugas tidak valid.');
    redirect('petugas/index.php');
}

// Petugas tidak boleh menghapus akunnya sendiri
if ($id === $petugas['id_petugas']) {
    set_flash('error', 'Anda tidak dapat menghapus akun petugas yang sedang digunakan untuk masuk.');
    redirect('petugas/index.php');
}

$pdo = getPDO();

try {
    $stmt = $pdo->prepare('DELETE FROM petugas WHERE id_petugas = :id');
    $stmt->execute(['id' => $id]);

    if ($stmt->rowCount() > 0) {
        set_flash('success', 'Data petugas berhasil dihapus.');
    } else {
        set_flash('error', 'Data petugas tidak ditemukan.');
    }
} catch (PDOException $e) {
    if (is_foreign_key_error($e)) {
        set_flash('error', 'Petugas tidak dapat dihapus karena masih tercatat pada transaksi peminjaman.');
    } else {
        set_flash('error', 'Terjadi kesalahan saat menghapus data petugas.');
    }
}

redirect('petugas/index.php');
