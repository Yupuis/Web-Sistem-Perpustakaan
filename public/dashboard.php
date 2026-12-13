<?php
require_once __DIR__ . '/../includes/auth.php';

$petugas = require_login();
$pdo     = getPDO();

// Perbarui otomatis status peminjaman yang sudah melewati jatuh tempo
sinkronkan_status_terlambat($pdo);

// Statistik ringkasan dashboard
$stats = $pdo->query("
    SELECT
        (SELECT COUNT(*) FROM buku) AS total_judul,
        (SELECT COALESCE(SUM(jumlah_tersedia), 0) FROM buku) AS total_eksemplar,
        (SELECT COUNT(*) FROM peminjam) AS total_peminjam,
        (SELECT COUNT(*) FROM peminjaman WHERE status IN ('dipinjam', 'terlambat')) AS peminjaman_aktif,
        (SELECT COUNT(*) FROM peminjaman WHERE status = 'terlambat') AS total_terlambat
")->fetch();

// 6 Peminjaman terbaru
$peminjamanTerbaru = $pdo->query("
    SELECT p.id_peminjaman, p.tgl_pinjam, p.tgl_jatuh_tempo, p.status, pm.nama AS nama_peminjam
    FROM peminjaman p
    JOIN peminjam pm ON pm.id_peminjam = p.id_peminjam
    ORDER BY p.tgl_pinjam DESC, p.id_peminjaman DESC
    LIMIT 6
")->fetchAll();

// Daftar peminjaman terlambat
$daftarTerlambat = $pdo->query("
    SELECT p.id_peminjaman, p.tgl_jatuh_tempo, pm.nama AS nama_peminjam, pm.no_telepon,
           DATEDIFF(CURDATE(), p.tgl_jatuh_tempo) AS hari_terlambat
    FROM peminjaman p
    JOIN peminjam pm ON pm.id_peminjam = p.id_peminjam
    WHERE p.status = 'terlambat'
    ORDER BY p.tgl_jatuh_tempo ASC
    LIMIT 6
")->fetchAll();

// Daftar stok buku menipis (jumlah_tersedia <= 2)
$stokMenipis = $pdo->query("
    SELECT b.id_buku, b.judul, b.jumlah_tersedia, r.kode_rak
    FROM buku b
    JOIN rak r ON r.id_rak = b.id_rak
    WHERE b.jumlah_tersedia <= 2
    ORDER BY b.jumlah_tersedia ASC, b.judul ASC
    LIMIT 6
")->fetchAll();

$pageTitle  = 'Dashboard';
$activeMenu = 'dashboard';
require __DIR__ . '/../includes/layout_header.php';
?>

<!-- Kartu Statistik Utama -->
<section aria-label="Ringkasan statistik perpustakaan" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-4 mb-6">
  <div class="bg-brand text-white rounded-2xl p-5 shadow-sm">
    <p class="text-xs font-semibold uppercase tracking-wide text-blue-100">Judul Buku</p>
    <p class="mt-3 text-3xl font-extrabold"><?= e($stats['total_judul']) ?></p>
    <p class="mt-1 text-xs text-blue-100">Koleksi terdaftar</p>
  </div>

  <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Eksemplar Tersedia</p>
    <p class="mt-3 text-3xl font-extrabold text-slate-900"><?= e($stats['total_eksemplar']) ?></p>
    <p class="mt-1 text-xs text-slate-600">Siap dipinjam</p>
  </div>

  <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Peminjam</p>
    <p class="mt-3 text-3xl font-extrabold text-slate-900"><?= e($stats['total_peminjam']) ?></p>
    <p class="mt-1 text-xs text-slate-600">Anggota terdaftar</p>
  </div>

  <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Peminjaman Aktif</p>
    <p class="mt-3 text-3xl font-extrabold text-brand"><?= e($stats['peminjaman_aktif']) ?></p>
    <p class="mt-1 text-xs text-slate-600">Belum dikembalikan</p>
  </div>

  <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Terlambat</p>
    <p class="mt-3 text-3xl font-extrabold text-[#B42318]"><?= e($stats['total_terlambat']) ?></p>
    <p class="mt-1 text-xs text-slate-600">Melewati jatuh tempo</p>
  </div>
</section>

<!-- Tabel Peminjaman Terbaru -->
<section class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 sm:p-6 mb-6">
  <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
    <h2 class="text-base sm:text-lg font-bold text-slate-900">Peminjaman Terbaru</h2>
    <a href="<?= e(url('peminjaman/index.php')) ?>" class="text-sm font-semibold text-brand hover:text-brand-dark focus-visible:outline-2 focus-visible:outline-brand rounded">
      Lihat semua &rarr;
    </a>
  </div>

  <div class="overflow-x-auto">
    <table class="w-full text-left border-collapse min-w-[640px]">
      <thead>
        <tr class="border-b border-slate-200 text-xs font-bold uppercase tracking-wider text-slate-500">
          <th class="py-3 pr-4">ID</th>
          <th class="py-3 pr-4">Peminjam</th>
          <th class="py-3 pr-4">Tanggal Pinjam</th>
          <th class="py-3 pr-4">Jatuh Tempo</th>
          <th class="py-3 pr-4">Status</th>
          <th class="py-3 text-right">Aksi</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100 text-sm">
        <?php if (empty($peminjamanTerbaru)): ?>
          <tr>
            <td colspan="6" class="py-6 text-center text-slate-500">Belum ada data peminjaman.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($peminjamanTerbaru as $row): ?>
            <tr class="hover:bg-slate-50/70">
              <td class="py-3.5 pr-4 font-semibold text-slate-900"><?= e($row['id_peminjaman']) ?></td>
              <td class="py-3.5 pr-4 text-slate-800"><?= e($row['nama_peminjam']) ?></td>
              <td class="py-3.5 pr-4 text-slate-600"><?= e(format_tanggal($row['tgl_pinjam'])) ?></td>
              <td class="py-3.5 pr-4 text-slate-600"><?= e(format_tanggal($row['tgl_jatuh_tempo'])) ?></td>
              <td class="py-3.5 pr-4"><?= status_badge($row['status']) ?></td>
              <td class="py-3.5 text-right">
                <a href="<?= e(url('peminjaman/detail.php?id=' . urlencode($row['id_peminjaman']))) ?>" class="inline-flex items-center justify-center min-h-[38px] px-3 text-xs font-semibold text-brand bg-blue-50 hover:bg-blue-100 rounded-lg focus-visible:outline-2 focus-visible:outline-brand">
                  Detail
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<!-- Baris Bawah: Daftar Terlambat & Stok Menipis -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
  <!-- Daftar Terlambat -->
  <section class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 sm:p-6">
    <div class="flex items-center justify-between gap-3 mb-4">
      <h2 class="text-base sm:text-lg font-bold text-slate-900">Peminjaman Terlambat</h2>
      <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-[#FEE4E2] text-[#B42318]"><?= count($daftarTerlambat) ?></span>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-left border-collapse min-w-[460px]">
        <thead>
          <tr class="border-b border-slate-200 text-xs font-bold uppercase tracking-wider text-slate-500">
            <th class="py-2.5 pr-3">ID</th>
            <th class="py-2.5 pr-3">Peminjam</th>
            <th class="py-2.5 pr-3">Jatuh Tempo</th>
            <th class="py-2.5 text-right">Telat</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 text-sm">
          <?php if (empty($daftarTerlambat)): ?>
            <tr>
              <td colspan="4" class="py-6 text-center text-slate-500">Tidak ada peminjaman yang terlambat.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($daftarTerlambat as $t): ?>
              <tr>
                <td class="py-3 pr-3 font-semibold">
                  <a href="<?= e(url('peminjaman/detail.php?id=' . urlencode($t['id_peminjaman']))) ?>" class="text-brand hover:underline"><?= e($t['id_peminjaman']) ?></a>
                </td>
                <td class="py-3 pr-3 text-slate-800">
                  <?= e($t['nama_peminjam']) ?>
                  <?php if (!empty($t['no_telepon'])): ?>
                    <span class="block text-xs text-slate-500"><?= e($t['no_telepon']) ?></span>
                  <?php endif; ?>
                </td>
                <td class="py-3 pr-3 text-slate-600"><?= e(format_tanggal($t['tgl_jatuh_tempo'])) ?></td>
                <td class="py-3 text-right font-bold text-[#B42318]"><?= e($t['hari_terlambat']) ?> hari</td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>

  <!-- Daftar Stok Buku Menipis -->
  <section class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 sm:p-6">
    <div class="flex items-center justify-between gap-3 mb-4">
      <h2 class="text-base sm:text-lg font-bold text-slate-900">Stok Buku Menipis (&le; 2)</h2>
      <a href="<?= e(url('buku/index.php')) ?>" class="text-sm font-semibold text-brand hover:text-brand-dark">Kelola Buku</a>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-left border-collapse min-w-[460px]">
        <thead>
          <tr class="border-b border-slate-200 text-xs font-bold uppercase tracking-wider text-slate-500">
            <th class="py-2.5 pr-3">Kode</th>
            <th class="py-2.5 pr-3">Judul Buku</th>
            <th class="py-2.5 pr-3">Rak</th>
            <th class="py-2.5 text-right">Sisa</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 text-sm">
          <?php if (empty($stokMenipis)): ?>
            <tr>
              <td colspan="4" class="py-6 text-center text-slate-500">Semua stok buku masih aman (&gt; 2 eksemplar).</td>
            </tr>
          <?php else: ?>
            <?php foreach ($stokMenipis as $b): ?>
              <tr>
                <td class="py-3 pr-3 font-semibold text-slate-900"><?= e($b['id_buku']) ?></td>
                <td class="py-3 pr-3 text-slate-800"><?= e($b['judul']) ?></td>
                <td class="py-3 pr-3 text-slate-600"><?= e($b['kode_rak']) ?></td>
                <td class="py-3 text-right font-bold <?= (int) $b['jumlah_tersedia'] === 0 ? 'text-[#B42318]' : 'text-amber-700' ?>">
                  <?= e($b['jumlah_tersedia']) ?>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
</div>

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
