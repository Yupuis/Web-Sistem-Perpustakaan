<?php
require_once __DIR__ . '/../../includes/auth.php';

$petugas = require_login();
$pdo     = getPDO();

// Perbarui otomatis status peminjaman yang melewati jatuh tempo
sinkronkan_status_terlambat($pdo);

$search = trim((string) ($_GET['q'] ?? ''));
$page   = max(1, (int) ($_GET['page'] ?? 1));

$where  = '';
$params = [];
if ($search !== '') {
    $where  = 'WHERE p.id_peminjaman LIKE :q1 OR pm.nama LIKE :q2 OR pt.nama LIKE :q3 OR p.status LIKE :q4';
    $like   = '%' . $search . '%';
    $params = ['q1' => $like, 'q2' => $like, 'q3' => $like, 'q4' => $like];
}

$countStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM peminjaman p
    JOIN peminjam pm ON pm.id_peminjam = p.id_peminjam
    JOIN petugas pt ON pt.id_petugas = p.id_petugas
    {$where}
");
$countStmt->execute($params);
$pg = hitung_pagination((int) $countStmt->fetchColumn(), $page);

$sql = "
    SELECT p.*,
           pm.nama AS nama_peminjam,
           pt.nama AS nama_petugas,
           COALESCE(SUM(d.jumlah), 0) AS total_buku,
           COALESCE(SUM(d.denda), 0) AS total_denda
    FROM peminjaman p
    JOIN peminjam pm ON pm.id_peminjam = p.id_peminjam
    JOIN petugas pt ON pt.id_petugas = p.id_petugas
    LEFT JOIN detail_peminjaman d ON d.id_peminjaman = p.id_peminjaman
    {$where}
    GROUP BY p.id_peminjaman
    ORDER BY p.tgl_pinjam DESC, p.id_peminjaman DESC
    LIMIT :limit OFFSET :offset
";
$stmt = $pdo->prepare($sql);
foreach ($params as $k => $v) {
    $stmt->bindValue(':' . $k, $v, PDO::PARAM_STR);
}
$stmt->bindValue(':limit', $pg['per_page'], PDO::PARAM_INT);
$stmt->bindValue(':offset', $pg['offset'], PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll();

$pageTitle  = 'Data Peminjaman';
$activeMenu = 'peminjaman';
require __DIR__ . '/../../includes/layout_header.php';
?>

<div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 sm:p-6">
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-5">
    <form method="get" action="<?= e(url('peminjaman/index.php')) ?>" class="flex items-center gap-2 w-full sm:max-w-md">
      <label for="search-peminjaman" class="sr-only">Cari peminjaman</label>
      <input id="search-peminjaman" type="search" name="q" value="<?= e($search) ?>" placeholder="Cari ID, peminjam, petugas, atau status..."
        class="w-full min-h-[44px] px-4 text-sm bg-slate-50 border border-slate-300 rounded-xl focus:outline-none focus:border-brand focus:ring-4 focus:ring-brand/20">
      <button type="submit" class="min-h-[44px] px-4 text-sm font-semibold text-white bg-brand hover:bg-brand-dark rounded-xl cursor-pointer shrink-0">Cari</button>
      <?php if ($search !== ''): ?>
        <a href="<?= e(url('peminjaman/index.php')) ?>" class="inline-flex items-center justify-center min-h-[44px] px-3 text-sm font-medium text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl shrink-0">Reset</a>
      <?php endif; ?>
    </form>

    <a href="<?= e(url('peminjaman/tambah.php')) ?>" class="inline-flex items-center justify-center min-h-[44px] px-5 text-sm font-bold text-white bg-brand hover:bg-brand-dark rounded-xl shadow-sm shrink-0">
      + Buat Peminjaman
    </a>
  </div>

  <div class="overflow-x-auto">
    <table class="w-full text-left border-collapse min-w-[860px]">
      <thead>
        <tr class="border-b border-slate-200 text-xs font-bold uppercase tracking-wider text-slate-500">
          <th class="py-3 pr-4">ID</th>
          <th class="py-3 pr-4">Peminjam</th>
          <th class="py-3 pr-4">Petugas</th>
          <th class="py-3 pr-4">Tgl Pinjam</th>
          <th class="py-3 pr-4">Jatuh Tempo</th>
          <th class="py-3 pr-4">Tgl Kembali</th>
          <th class="py-3 pr-4 text-right">Buku</th>
          <th class="py-3 pr-4 text-right">Denda</th>
          <th class="py-3 pr-4">Status</th>
          <th class="py-3 text-right">Aksi</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100 text-sm">
        <?php if (empty($rows)): ?>
          <tr><td colspan="10" class="py-8 text-center text-slate-500">Data peminjaman tidak ditemukan.</td></tr>
        <?php else: ?>
          <?php foreach ($rows as $row): ?>
            <tr class="hover:bg-slate-50/70">
              <td class="py-3.5 pr-4 font-semibold text-slate-900 whitespace-nowrap"><?= e($row['id_peminjaman']) ?></td>
              <td class="py-3.5 pr-4 font-medium text-slate-900"><?= e($row['nama_peminjam']) ?></td>
              <td class="py-3.5 pr-4 text-slate-600"><?= e($row['nama_petugas']) ?></td>
              <td class="py-3.5 pr-4 text-slate-600 whitespace-nowrap"><?= e(format_tanggal($row['tgl_pinjam'])) ?></td>
              <td class="py-3.5 pr-4 text-slate-600 whitespace-nowrap"><?= e(format_tanggal($row['tgl_jatuh_tempo'])) ?></td>
              <td class="py-3.5 pr-4 text-slate-600 whitespace-nowrap"><?= e(format_tanggal($row['tgl_kembali'])) ?></td>
              <td class="py-3.5 pr-4 text-right font-semibold text-slate-900"><?= e($row['total_buku']) ?></td>
              <td class="py-3.5 pr-4 text-right font-semibold <?= (float) $row['total_denda'] > 0 ? 'text-[#B42318]' : 'text-slate-600' ?>">
                <?= e(format_rupiah($row['total_denda'])) ?>
              </td>
              <td class="py-3.5 pr-4"><?= status_badge($row['status']) ?></td>
              <td class="py-3.5 text-right whitespace-nowrap">
                <a href="<?= e(url('peminjaman/detail.php?id=' . urlencode($row['id_peminjaman']))) ?>"
                  class="inline-flex items-center justify-center min-h-[44px] px-4 text-xs font-semibold text-brand bg-blue-50 hover:bg-blue-100 rounded-xl">
                  <?= $row['status'] !== 'dikembalikan' ? 'Detail / Kembalikan' : 'Detail' ?>
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?= render_pagination($pg, 'peminjaman/index.php', $search) ?>
</div>

<?php require __DIR__ . '/../../includes/layout_footer.php'; ?>
