<?php
require_once __DIR__ . '/../../includes/auth.php';

require_login();
verify_csrf_or_abort();

$id         = trim((string) ($_POST['id_peminjaman'] ?? ''));
$tglKembali = trim((string) ($_POST['tgl_kembali'] ?? ''));

if ($id === '') {
    set_flash('error', 'ID peminjaman tidak valid.');
    redirect('peminjaman/index.php');
}

$dtKembali = DateTime::createFromFormat('Y-m-d', $tglKembali);
if (!$dtKembali || $dtKembali->format('Y-m-d') !== $tglKembali) {
    set_flash('error', 'Format tanggal kembali tidak valid.');
    redirect('peminjaman/detail.php?id=' . urlencode($id));
}

$pdo = getPDO();

try {
    $pdo->beginTransaction();

    $lockPinjam = $pdo->prepare('SELECT * FROM peminjaman WHERE id_peminjaman = :id FOR UPDATE');
    $lockPinjam->execute(['id' => $id]);
    $pinjam = $lockPinjam->fetch();

    if (!$pinjam) {
        throw new RuntimeException('Data peminjaman tidak ditemukan.');
    }
    if ($pinjam['status'] === 'dikembalikan') {
        throw new RuntimeException('Peminjaman ini sudah dikembalikan sebelumnya.');
    }
    if ($tglKembali < $pinjam['tgl_pinjam']) {
        throw new RuntimeException('Tanggal kembali tidak boleh lebih awal dari tanggal pinjam.');
    }

    // Hitung hari keterlambatan dari tanggal jatuh tempo ke tanggal kembali
    $dtJatuhTempo  = new DateTime($pinjam['tgl_jatuh_tempo']);
    $selisihHari   = (int) $dtJatuhTempo->diff($dtKembali)->format('%r%a');
    $hariTerlambat = max(0, $selisihHari);

    $detailStmt = $pdo->prepare('SELECT id_buku, jumlah FROM detail_peminjaman WHERE id_peminjaman = :id FOR UPDATE');
    $detailStmt->execute(['id' => $id]);
    $details = $detailStmt->fetchAll();

    $updateDetail = $pdo->prepare('
        UPDATE detail_peminjaman
        SET denda = :denda
        WHERE id_peminjaman = :id_peminjaman AND id_buku = :id_buku
    ');
    $tambahStok = $pdo->prepare('
        UPDATE buku SET jumlah_tersedia = jumlah_tersedia + :jumlah WHERE id_buku = :id_buku
    ');

    $totalDenda = 0;
    foreach ($details as $d) {
        $dendaItem   = $hariTerlambat * DENDA_PER_HARI * (int) $d['jumlah'];
        $totalDenda += $dendaItem;

        $updateDetail->execute([
            'denda'         => $dendaItem,
            'id_peminjaman' => $id,
            'id_buku'       => $d['id_buku'],
        ]);

        $tambahStok->execute([
            'jumlah'  => (int) $d['jumlah'],
            'id_buku' => $d['id_buku'],
        ]);
    }

    $updatePinjam = $pdo->prepare("
        UPDATE peminjaman
        SET tgl_kembali = :tgl_kembali,
            status = 'dikembalikan'
        WHERE id_peminjaman = :id
    ");
    $updatePinjam->execute([
        'tgl_kembali' => $tglKembali,
        'id'          => $id,
    ]);

    $pdo->commit();

    $pesan = 'Pengembalian buku berhasil diproses dan stok telah dikembalikan.';
    if ($totalDenda > 0) {
        $pesan .= ' Terlambat ' . $hariTerlambat . ' hari, total denda: ' . format_rupiah($totalDenda) . '.';
    }
    set_flash('success', $pesan);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    set_flash('error', $e->getMessage());
}

redirect('peminjaman/detail.php?id=' . urlencode($id));
