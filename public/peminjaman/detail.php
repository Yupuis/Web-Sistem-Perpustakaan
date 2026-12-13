<?php
require_once __DIR__ . '/../../includes/auth.php';

$petugas = require_login();
$pdo     = getPDO();

sinkronkan_status_terlambat($pdo);

$id   = trim((string) ($_GET['id'] ?? ''));
$stmt = $pdo->prepare('
    SELECT p.*,
           pm.nama AS nama_peminjam, pm.email AS email_peminjam, pm.no_telepon AS telp_peminjam,
           pt.nama AS nama_petugas, pt.jabatan AS jabatan_petugas
    FROM peminjaman p
    JOIN peminjam pm ON pm.id_peminjam = p.id_peminjam
    JOIN petugas pt ON pt.id_petugas = p.id_petugas
    WHERE p.id_peminjaman = :id
    LIMIT 1
');
$stmt->execute(['id' => $id]);
$pinjam = $stmt->fetch();

if (!$pinjam) {
    set_flash('error', 'Data peminjaman tidak ditemukan.');
    redirect('peminjaman/index.php');
}

$detailStmt = $pdo->prepare('
    SELECT d.*, b.judul, b.isbn, r.kode_rak
    FROM detail_peminjaman d
    JOIN buku b ON b.id_buku = d.id_buku
    JOIN rak r ON r.id_rak = b.id_rak
    WHERE d.id_peminjaman = :id
    ORDER BY b.judul ASC
');
$detailStmt->execute(['id' => $id]);
$details = $detailStmt->fetchAll();

$totalEksemplar = 0;
$totalDenda     = 0.0;
foreach ($details as $d) {
    $totalEksemplar += (int) $d['jumlah'];
    $totalDenda     += (float) $d['denda'];
}

$pageTitle  = 'Detail Peminjaman ' . $pinjam['id_peminjaman'];
$activeMenu = 'peminjaman';
require __DIR__ . '/../../includes/layout_header.php';
?>

<div class="space-y-6">
  <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
    <div class="flex flex-wrap items-center justify-between gap-4 mb-5">
      <div class="flex items-center gap-3">
        <h2 class="text-lg font-bold text-slate-900">Transaksi <?= e($pinjam['id_peminjaman']) ?></h2>
        <?= status_badge($pinjam['status']) ?>
      </div>
      <a href="<?= e(url('peminjaman/index.php')) ?>" class="inline-flex items-center justify-center min-h-[44px] px-4 text-sm font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl">
        Kembali ke Daftar
      </a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 text-sm">
      <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
        <p class="text-xs font-semibold uppercase text-slate-500">Peminjam</p>
        <p class="mt-1 font-bold text-slate-900"><?= e($pinjam['nama_peminjam']) ?></p>
        <p class="text-xs text-slate-600"><?= e($pinjam['email_peminjam']) ?></p>
        <?php if (!empty($pinjam['telp_peminjam'])): ?>
          <p class="text-xs text-slate-600"><?= e($pinjam['telp_peminjam']) ?></p>
        <?php endif; ?>
      </div>

      <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
        <p class="text-xs font-semibold uppercase text-slate-500">Tanggal Sirkulasi</p>
        <p class="mt-1 text-slate-800">Pinjam: <span class="font-semibold"><?= e(format_tanggal($pinjam['tgl_pinjam'])) ?></span></p>
        <p class="text-slate-800">Jatuh Tempo: <span class="font-semibold"><?= e(format_tanggal($pinjam['tgl_jatuh_tempo'])) ?></span></p>
        <p class="text-slate-800">Kembali: <span class="font-semibold"><?= e(format_tanggal($pinjam['tgl_kembali'])) ?></span></p>
      </div>

      <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
        <p class="text-xs font-semibold uppercase text-slate-500">Petugas &amp; Denda</p>
        <p class="mt-1 font-bold text-slate-900"><?= e($pinjam['nama_petugas']) ?></p>
        <p class="text-xs text-slate-600"><?= e($pinjam['jabatan_petugas'] ?? 'Petugas') ?></p>
        <p class="mt-2 text-slate-800">Total Denda: <span class="font-bold <?= $totalDenda > 0 ? 'text-[#B42318]' : 'text-slate-900' ?>"><?= e(format_rupiah($totalDenda)) ?></span></p>
      </div>
    </div>
  </div>

  <!-- Daftar Buku -->
  <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
    <h3 class="text-base font-bold text-slate-900 mb-4">Buku yang Dipinjam (<?= e($totalEksemplar) ?> eksemplar)</h3>
    <div class="overflow-x-auto">
      <table class="w-full text-left border-collapse min-w-[600px]">
        <thead>
          <tr class="border-b border-slate-200 text-xs font-bold uppercase tracking-wider text-slate-500">
            <th class="py-3 pr-4">Kode Buku</th>
            <th class="py-3 pr-4">Judul</th>
            <th class="py-3 pr-4">Rak</th>
            <th class="py-3 pr-4 text-right">Jumlah</th>
            <th class="py-3 text-right">Denda</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 text-sm">
          <?php foreach ($details as $d): ?>
            <tr>
              <td class="py-3.5 pr-4 font-semibold text-slate-900"><?= e($d['id_buku']) ?></td>
              <td class="py-3.5 pr-4">
                <p class="font-semibold text-slate-900"><?= e($d['judul']) ?></p>
                <?php if (!empty($d['isbn'])): ?>
                  <p class="text-xs text-slate-500">ISBN: <?= e($d['isbn']) ?></p>
                <?php endif; ?>
              </td>
              <td class="py-3.5 pr-4 text-slate-600"><?= e($d['kode_rak']) ?></td>
              <td class="py-3.5 pr-4 text-right font-semibold text-slate-900"><?= e($d['jumlah']) ?></td>
              <td class="py-3.5 text-right font-semibold <?= (float) $d['denda'] > 0 ? 'text-[#B42318]' : 'text-slate-600' ?>">
                <?= e(format_rupiah($d['denda'])) ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <?php if ($pinjam['status'] !== 'dikembalikan'): ?>
    <!-- Form Pengembalian -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
      <h3 class="text-base font-bold text-slate-900">Proses Pengembalian Buku</h3>
      <p class="mt-1 text-sm text-slate-600">
        Tarif denda keterlambatan: <span class="font-semibold text-slate-900"><?= e(format_rupiah(DENDA_PER_HARI)) ?></span> per hari per eksemplar buku.
      </p>

      <form method="post" action="<?= e(url('peminjaman/kembalikan.php')) ?>" class="mt-4 flex flex-col sm:flex-row sm:items-end gap-4">
        <?= csrf_field() ?>
        <input type="hidden" name="id_peminjaman" value="<?= e($pinjam['id_peminjaman']) ?>">

        <div>
          <label for="tgl_kembali" class="block text-sm font-semibold text-slate-800 mb-1.5">Tanggal Kembali <span class="text-[#B42318]">*</span></label>
          <input
            id="tgl_kembali"
            name="tgl_kembali"
            type="date"
            required
            min="<?= e($pinjam['tgl_pinjam']) ?>"
            value="<?= e(date('Y-m-d')) ?>"
            class="min-h-[44px] px-3.5 text-sm bg-slate-50 border border-slate-300 rounded-xl focus:outline-none focus:border-brand focus:ring-4 focus:ring-brand/20"
          >
        </div>

        <button type="submit" class="min-h-[44px] px-6 text-sm font-bold text-white bg-emerald-600 hover:bg-emerald-700 rounded-xl cursor-pointer focus-visible:outline-2 focus-visible:outline-emerald-600">
          Konfirmasi Pengembalian
        </button>
      </form>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../../includes/layout_footer.php'; ?>
