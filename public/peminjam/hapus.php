<?php
require_once __DIR__ . '/../../includes/auth.php';

require_login();
verify_csrf_or_abort();

$id = trim((string) ($_POST['id_peminjam'] ?? ''));
if ($id === '') {
    set_flash('error', 'ID peminjam tidak valid.');
    redirect('peminjam/index.php');
}

$pdo = getPDO();

try {
    $stmt = $pdo->prepare('DELETE FROM peminjam WHERE id_peminjam = :id');
    $stmt->execute(['id' => $id]);

    if ($stmt->rowCount() > 0) {
        set_flash('success', 'Data peminjam berhasil dihapus.');
    } else {
        set_flash('error', 'Data peminjam tidak ditemukan.');
    }
} catch (PDOException $e) {
    if (is_foreign_key_error($e)) {
        set_flash('error', 'Peminjam tidak dapat dihapus karena masih memiliki riwayat peminjaman.');
    } else {
        set_flash('error', 'Terjadi kesalahan saat menghapus data peminjam.');
    }
}

redirect('peminjam/index.php');
