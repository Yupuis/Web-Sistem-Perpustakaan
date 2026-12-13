<?php
require_once __DIR__ . '/../../includes/auth.php';

$petugas = require_login();
$pdo     = getPDO();

$search = trim((string) ($_GET['q'] ?? ''));
$page   = max(1, (int) ($_GET['page'] ?? 1));

$where  = '';
$params = [];
if ($search !== '') {
    $where = 'WHERE b.id_buku LIKE :q1 OR b.judul LIKE :q2 OR b.kategori LIKE :q3 OR b.isbn LIKE :q4 OR p.nama_penerbit LIKE :q5 OR r.kode_rak LIKE :q6';
    $like  = '%' . $search . '%';
    $params = ['q1' => $like, 'q2' => $like, 'q3' => $like, 'q4' => $like, 'q5' => $like, 'q6' => $like];
}

$countStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM buku b
    JOIN penerbit p ON p.id_penerbit = b.id_penerbit
    JOIN rak r ON r.id_rak = b.id_rak
    {$where}
");
$countStmt->execute($params);
$pg = hitung_pagination((int) $countStmt->fetchColumn(), $page);

$sql = "
    SELECT b.*, p.nama_penerbit, r.kode_rak
    FROM buku b
    JOIN penerbit p ON p.id_penerbit = b.id_penerbit
    JOIN rak r ON r.id_rak = b.id_rak
    {$where}
    ORDER BY b.id_buku ASC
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

$pageTitle  = 'Data Buku';
$activeMenu = 'buku';
require __DIR__ . '/../../includes/layout_header.php';
?>

<div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 sm:p-6">
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-5">
    <form method="get" action="<?= e(url('buku/index.php')) ?>" class="flex items-center gap-2 w-full sm:max-w-md">
      <label for="search-buku" class="sr-only">Cari buku</label>
      <input
        id="search-buku"
        type="search"
        name="q"
        value="<?= e($search) ?>"
        placeholder="Cari ID, judul, ISBN, kategori, penerbit, atau rak..."
        class="w-full min-h-[44px] px-4 text-sm bg-slate-50 border border-slate-300 rounded-xl focus:outline-none focus:border-brand focus:ring-4 focus:ring-brand/20"
      >
      <button type="submit" class="min-h-[44px] px-4 text-sm font-semibold text-white bg-brand hover:bg-brand-dark rounded-xl cursor-pointer shrink-0 focus-visible:outline-2 focus-visible:outline-brand">
        Cari
      </button>
      <?php if ($search !== ''): ?>
        <a href="<?= e(url('buku/index.php')) ?>" class="inline-flex items-center justify-center min-h-[44px] px-3 text-sm font-medium text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl shrink-0">
          Reset
        </a>
      <?php endif; ?>
    </form>

    <a href="<?= e(url('buku/tambah.php')) ?>" class="inline-flex items-center justify-center min-h-[44px] px-5 text-sm font-bold text-white bg-brand hover:bg-brand-dark rounded-xl shadow-sm shrink-0 focus-visible:outline-2 focus-visible:outline-brand">
      + Tambah Buku
    </a>
  </div>

  <div class="overflow-x-auto">
    <table class="w-full text-left border-collapse min-w-[820px]">
      <thead>
        <tr class="border-b border-slate-200 text-xs font-bold uppercase tracking-wider text-slate-500">
          <th class="py-3 pr-4">ID Buku</th>
          <th class="py-3 pr-4">Judul &amp; ISBN</th>
          <th class="py-3 pr-4">Kategori</th>
          <th class="py-3 pr-4">Penerbit</th>
          <th class="py-3 pr-4">Rak</th>
          <th class="py-3 pr-4">Tahun</th>
          <th class="py-3 pr-4 text-right">Tersedia</th>
          <th class="py-3 text-right">Aksi</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100 text-sm">
        <?php if (empty($rows)): ?>
          <tr>
            <td colspan="8" class="py-8 text-center text-slate-500">Data buku tidak ditemukan.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($rows as $row): ?>
            <tr class="hover:bg-slate-50/70">
              <td class="py-3.5 pr-4 font-semibold text-slate-900 whitespace-nowrap"><?= e($row['id_buku']) ?></td>
              <td class="py-3.5 pr-4">
                <p class="font-semibold text-slate-900"><?= e($row['judul']) ?></p>
                <p class="text-xs text-slate-500">
                  ISBN: <?= e($row['isbn'] ?: '-') ?> &bull; <?= e($row['bahasa']) ?>
                  <?= $row['edisi'] ? ' &bull; ' . e($row['edisi']) : '' ?>
                </p>
              </td>
              <td class="py-3.5 pr-4 text-slate-700"><?= e($row['kategori']) ?></td>
              <td class="py-3.5 pr-4 text-slate-700"><?= e($row['nama_penerbit']) ?></td>
              <td class="py-3.5 pr-4 text-slate-700 whitespace-nowrap"><?= e($row['kode_rak']) ?></td>
              <td class="py-3.5 pr-4 text-slate-600"><?= e($row['tahun_terbit'] ?? '-') ?></td>
              <td class="py-3.5 pr-4 text-right font-bold <?= (int) $row['jumlah_tersedia'] <= 2 ? 'text-[#B42318]' : 'text-slate-900' ?>">
                <?= e($row['jumlah_tersedia']) ?>
              </td>
              <td class="py-3.5 text-right whitespace-nowrap">
                <div class="inline-flex items-center gap-2">
                  <a href="<?= e(url('buku/ubah.php?id=' . urlencode($row['id_buku']))) ?>" class="inline-flex items-center justify-center min-h-[44px] px-3.5 text-xs font-semibold text-brand bg-blue-50 hover:bg-blue-100 rounded-xl focus-visible:outline-2 focus-visible:outline-brand">
                    Ubah
                  </a>
                  <form method="post" action="<?= e(url('buku/hapus.php')) ?>" data-confirm="Hapus buku <?= e($row['judul']) ?>?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id_buku" value="<?= e($row['id_buku']) ?>">
                    <button type="submit" class="inline-flex items-center justify-center min-h-[44px] px-3.5 text-xs font-semibold text-[#B42318] bg-[#FEE4E2] hover:bg-red-200 rounded-xl cursor-pointer focus-visible:outline-2 focus-visible:outline-[#B42318]">
                      Hapus
                    </button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?= render_pagination($pg, 'buku/index.php', $search) ?>
</div>

<?php require __DIR__ . '/../../includes/layout_footer.php'; ?>
