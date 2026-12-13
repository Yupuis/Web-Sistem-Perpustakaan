<?php
require_once __DIR__ . '/../../includes/auth.php';

require_login();
verify_csrf_or_abort();

$id = trim((string) ($_POST['id_buku'] ?? ''));
if ($id === '') {
    set_flash('error', 'ID buku tidak valid.');
    redirect('buku/index.php');
}

$pdo = getPDO();

try {
    $stmt = $pdo->prepare('DELETE FROM buku WHERE id_buku = :id');
    $stmt->execute(['id' => $id]);

    if ($stmt->rowCount() > 0) {
        set_flash('success', 'Data buku berhasil dihapus.');
    } else {
        set_flash('error', 'Data buku tidak ditemukan.');
    }
} catch (PDOException $e) {
    if (is_foreign_key_error($e)) {
        set_flash('error', 'Buku tidak dapat dihapus karena masih tercatat dalam riwayat peminjaman.');
    } else {
        set_flash('error', 'Terjadi kesalahan saat menghapus data buku.');
    }
}

redirect('buku/index.php');
