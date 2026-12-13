<?php
require_once __DIR__ . '/../../includes/auth.php';

$petugas = require_login();
$pdo     = getPDO();

$search = trim((string) ($_GET['q'] ?? ''));
$page   = max(1, (int) ($_GET['page'] ?? 1));

$where  = '';
$params = [];
if ($search !== '') {
    $where  = 'WHERE id_petugas LIKE :q1 OR nama LIKE :q2 OR email LIKE :q3 OR jabatan LIKE :q4';
    $like   = '%' . $search . '%';
    $params = ['q1' => $like, 'q2' => $like, 'q3' => $like, 'q4' => $like];
}

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM petugas {$where}");
$countStmt->execute($params);
$pg = hitung_pagination((int) $countStmt->fetchColumn(), $page);

// Jangan pernah mengambil atau menampilkan kolom password_hash
$stmt = $pdo->prepare("
    SELECT id_petugas, nama, email, no_telepon, jabatan
    FROM petugas
    {$where}
    ORDER BY id_petugas ASC
    LIMIT :limit OFFSET :offset
");
foreach ($params as $k => $v) {
    $stmt->bindValue(':' . $k, $v, PDO::PARAM_STR);
}
$stmt->bindValue(':limit', $pg['per_page'], PDO::PARAM_INT);
$stmt->bindValue(':offset', $pg['offset'], PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll();

$pageTitle  = 'Data Petugas';
$activeMenu = 'petugas';
require __DIR__ . '/../../includes/layout_header.php';
?>

<div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 sm:p-6">
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-5">
    <form method="get" action="<?= e(url('petugas/index.php')) ?>" class="flex items-center gap-2 w-full sm:max-w-md">
      <label for="search-petugas" class="sr-only">Cari petugas</label>
      <input id="search-petugas" type="search" name="q" value="<?= e($search) ?>" placeholder="Cari ID, nama, email, atau jabatan..."
        class="w-full min-h-[44px] px-4 text-sm bg-slate-50 border border-slate-300 rounded-xl focus:outline-none focus:border-brand focus:ring-4 focus:ring-brand/20">
      <button type="submit" class="min-h-[44px] px-4 text-sm font-semibold text-white bg-brand hover:bg-brand-dark rounded-xl cursor-pointer shrink-0">Cari</button>
      <?php if ($search !== ''): ?>
        <a href="<?= e(url('petugas/index.php')) ?>" class="inline-flex items-center justify-center min-h-[44px] px-3 text-sm font-medium text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl shrink-0">Reset</a>
      <?php endif; ?>
    </form>

    <a href="<?= e(url('petugas/tambah.php')) ?>" class="inline-flex items-center justify-center min-h-[44px] px-5 text-sm font-bold text-white bg-brand hover:bg-brand-dark rounded-xl shadow-sm shrink-0">
      + Tambah Petugas
    </a>
  </div>

  <div class="overflow-x-auto">
    <table class="w-full text-left border-collapse min-w-[700px]">
      <thead>
        <tr class="border-b border-slate-200 text-xs font-bold uppercase tracking-wider text-slate-500">
          <th class="py-3 pr-4">ID Petugas</th>
          <th class="py-3 pr-4">Nama</th>
          <th class="py-3 pr-4">Email</th>
          <th class="py-3 pr-4">Jabatan</th>
          <th class="py-3 pr-4">No. Telepon</th>
          <th class="py-3 text-right">Aksi</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100 text-sm">
        <?php if (empty($rows)): ?>
          <tr><td colspan="6" class="py-8 text-center text-slate-500">Data petugas tidak ditemukan.</td></tr>
        <?php else: ?>
          <?php foreach ($rows as $row): ?>
            <?php $isSelf = $row['id_petugas'] === $petugas['id_petugas']; ?>
            <tr class="hover:bg-slate-50/70">
              <td class="py-3.5 pr-4 font-semibold text-slate-900 whitespace-nowrap"><?= e($row['id_petugas']) ?></td>
              <td class="py-3.5 pr-4 font-semibold text-slate-900">
                <?= e($row['nama']) ?>
                <?php if ($isSelf): ?>
                  <span class="ml-1.5 px-2 py-0.5 text-[11px] font-bold bg-blue-50 text-brand rounded-full">Anda</span>
                <?php endif; ?>
              </td>
              <td class="py-3.5 pr-4 text-slate-700"><?= e($row['email']) ?></td>
              <td class="py-3.5 pr-4 text-slate-700"><?= e($row['jabatan'] ?: '-') ?></td>
              <td class="py-3.5 pr-4 text-slate-600 whitespace-nowrap"><?= e($row['no_telepon'] ?: '-') ?></td>
              <td class="py-3.5 text-right whitespace-nowrap">
                <div class="inline-flex items-center gap-2">
                  <a href="<?= e(url('petugas/ubah.php?id=' . urlencode($row['id_petugas']))) ?>" class="inline-flex items-center justify-center min-h-[44px] px-3.5 text-xs font-semibold text-brand bg-blue-50 hover:bg-blue-100 rounded-xl">Ubah</a>
                  <?php if (!$isSelf): ?>
                    <form method="post" action="<?= e(url('petugas/hapus.php')) ?>" data-confirm="Hapus akun petugas <?= e($row['nama']) ?>?">
                      <?= csrf_field() ?>
                      <input type="hidden" name="id_petugas" value="<?= e($row['id_petugas']) ?>">
                      <button type="submit" class="inline-flex items-center justify-center min-h-[44px] px-3.5 text-xs font-semibold text-[#B42318] bg-[#FEE4E2] hover:bg-red-200 rounded-xl cursor-pointer">Hapus</button>
                    </form>
                  <?php else: ?>
                    <span class="inline-flex items-center justify-center min-h-[44px] px-3.5 text-xs font-medium text-slate-400 bg-slate-100 rounded-xl cursor-not-allowed" title="Tidak dapat menghapus akun sendiri">Hapus</span>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?= render_pagination($pg, 'petugas/index.php', $search) ?>
</div>

<?php require __DIR__ . '/../../includes/layout_footer.php'; ?>
