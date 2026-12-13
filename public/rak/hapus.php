<?php
require_once __DIR__ . '/../../includes/auth.php';

require_login();
verify_csrf_or_abort();

$id = trim((string) ($_POST['id_rak'] ?? ''));
if ($id === '') {
    set_flash('error', 'ID rak tidak valid.');
    redirect('rak/index.php');
}

$pdo = getPDO();

try {
    $stmt = $pdo->prepare('DELETE FROM rak WHERE id_rak = :id');
    $stmt->execute(['id' => $id]);

    if ($stmt->rowCount() > 0) {
        set_flash('success', 'Data rak berhasil dihapus.');
    } else {
        set_flash('error', 'Data rak tidak ditemukan.');
    }
} catch (PDOException $e) {
    if (is_foreign_key_error($e)) {
        set_flash('error', 'Rak tidak dapat dihapus karena masih dipakai oleh data buku.');
    } else {
        set_flash('error', 'Terjadi kesalahan saat menghapus data rak.');
    }
}

redirect('rak/index.php');
