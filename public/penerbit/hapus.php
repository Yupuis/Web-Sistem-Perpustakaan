<?php
require_once __DIR__ . '/../../includes/auth.php';

require_login();
verify_csrf_or_abort();

$id = trim((string) ($_POST['id_penerbit'] ?? ''));
if ($id === '') {
    set_flash('error', 'ID penerbit tidak valid.');
    redirect('penerbit/index.php');
}

$pdo = getPDO();

try {
    $stmt = $pdo->prepare('DELETE FROM penerbit WHERE id_penerbit = :id');
    $stmt->execute(['id' => $id]);

    if ($stmt->rowCount() > 0) {
        set_flash('success', 'Data penerbit berhasil dihapus.');
    } else {
        set_flash('error', 'Data penerbit tidak ditemukan.');
    }
} catch (PDOException $e) {
    if (is_foreign_key_error($e)) {
        set_flash('error', 'Penerbit tidak dapat dihapus karena masih dipakai oleh data buku.');
    } else {
        set_flash('error', 'Terjadi kesalahan saat menghapus data penerbit.');
    }
}

redirect('penerbit/index.php');
