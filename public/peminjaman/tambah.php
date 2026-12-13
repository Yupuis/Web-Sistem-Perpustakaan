<?php
require_once __DIR__ . '/../../includes/auth.php';

$petugas = require_login();
$pdo     = getPDO();

$peminjamList = $pdo->query('SELECT id_peminjam, nama, email FROM peminjam ORDER BY nama ASC')->fetchAll();
$bukuList     = $pdo->query('SELECT id_buku, judul, jumlah_tersedia FROM buku WHERE jumlah_tersedia > 0 ORDER BY judul ASC')->fetchAll();

$data = [
    'id_peminjaman'   => generate_next_id($pdo, 'peminjaman', 'id_peminjaman', 'PJM'),
    'id_peminjam'     => '',
    'tgl_pinjam'      => date('Y-m-d'),
    'tgl_jatuh_tempo' => date('Y-m-d', strtotime('+7 days')),
];
$items  = [['id_buku' => '', 'jumlah' => 1]];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_abort();

    $data['id_peminjaman']   = trim((string) ($_POST['id_peminjaman'] ?? ''));
    $data['id_peminjam']     = trim((string) ($_POST['id_peminjam'] ?? ''));
    $data['tgl_pinjam']      = trim((string) ($_POST['tgl_pinjam'] ?? ''));
    $data['tgl_jatuh_tempo'] = trim((string) ($_POST['tgl_jatuh_tempo'] ?? ''));

    $rawBukuIds = $_POST['id_buku'] ?? [];
    $rawJumlah  = $_POST['jumlah'] ?? [];

    $items = [];
    if (is_array($rawBukuIds) && is_array($rawJumlah)) {
        foreach ($rawBukuIds as $idx => $idBuku) {
            $idBuku = trim((string) $idBuku);
            $jml    = (int) ($rawJumlah[$idx] ?? 0);
            if ($idBuku !== '' || $jml > 0) {
                $items[] = ['id_buku' => $idBuku, 'jumlah' => $jml];
            }
        }
    }
    if (empty($items)) {
        $items = [['id_buku' => '', 'jumlah' => 1]];
    }

    if ($data['id_peminjaman'] === '' || strlen($data['id_peminjaman']) > 10) {
        $errors['id_peminjaman'] = 'ID peminjaman wajib diisi (maksimal 10 karakter).';
    }
    if ($data['id_peminjam'] === '') {
        $errors['id_peminjam'] = 'Peminjam wajib dipilih.';
    }
    if ($data['tgl_pinjam'] === '' || !DateTime::createFromFormat('Y-m-d', $data['tgl_pinjam'])) {
        $errors['tgl_pinjam'] = 'Tanggal pinjam tidak valid.';
    }
    if ($data['tgl_jatuh_tempo'] === '' || !DateTime::createFromFormat('Y-m-d', $data['tgl_jatuh_tempo'])) {
        $errors['tgl_jatuh_tempo'] = 'Tanggal jatuh tempo tidak valid.';
    } elseif (!isset($errors['tgl_pinjam']) && $data['tgl_jatuh_tempo'] < $data['tgl_pinjam']) {
        $errors['tgl_jatuh_tempo'] = 'Tanggal jatuh tempo tidak boleh lebih awal dari tanggal pinjam.';
    }

    // Gabungkan buku yang sama agar tidak melanggar PK gabungan (id_peminjaman, id_buku)
    $aggregatedBooks = [];
    foreach ($items as $item) {
        if ($item['id_buku'] === '') {
            $errors['books'] = 'Pilih buku pada setiap baris yang ditambahkan.';
            break;
        }
        if ($item['jumlah'] <= 0) {
            $errors['books'] = 'Jumlah pinjam setiap buku harus lebih dari 0.';
            break;
        }
        $aggregatedBooks[$item['id_buku']] = ($aggregatedBooks[$item['id_buku']] ?? 0) + $item['jumlah'];
    }

    if (empty($aggregatedBooks)) {
        $errors['books'] = 'Minimal pilih satu buku untuk dipinjam.';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $statusAwal = $data['tgl_jatuh_tempo'] < date('Y-m-d') ? 'terlambat' : 'dipinjam';

            $insertPinjam = $pdo->prepare('
                INSERT INTO peminjaman (id_peminjaman, tgl_pinjam, tgl_jatuh_tempo, tgl_kembali, status, id_peminjam, id_petugas)
                VALUES (:id_peminjaman, :tgl_pinjam, :tgl_jatuh_tempo, NULL, :status, :id_peminjam, :id_petugas)
            ');
            $insertPinjam->execute([
                'id_peminjaman'   => $data['id_peminjaman'],
                'tgl_pinjam'      => $data['tgl_pinjam'],
                'tgl_jatuh_tempo' => $data['tgl_jatuh_tempo'],
                'status'          => $statusAwal,
                'id_peminjam'     => $data['id_peminjam'],
                'id_petugas'      => $petugas['id_petugas'],
            ]);

            $lockBuku     = $pdo->prepare('SELECT id_buku, judul, jumlah_tersedia FROM buku WHERE id_buku = :id FOR UPDATE');
            $insertDetail = $pdo->prepare('
                INSERT INTO detail_peminjaman (id_peminjaman, id_buku, jumlah, denda)
                VALUES (:id_peminjaman, :id_buku, :jumlah, 0.00)
            ');
            $kurangiStok  = $pdo->prepare('
                UPDATE buku SET jumlah_tersedia = jumlah_tersedia - :jumlah WHERE id_buku = :id_buku
            ');

            foreach ($aggregatedBooks as $idBuku => $qty) {
                $lockBuku->execute(['id' => $idBuku]);
                $bukuRow = $lockBuku->fetch();

                if (!$bukuRow) {
                    throw new RuntimeException("Buku dengan kode {$idBuku} tidak ditemukan.");
                }
                if ((int) $bukuRow['jumlah_tersedia'] < $qty) {
                    throw new RuntimeException("Stok buku \"{$bukuRow['judul']}\" tidak mencukupi (tersedia: {$bukuRow['jumlah_tersedia']}, diminta: {$qty}).");
                }

                $insertDetail->execute([
                    'id_peminjaman' => $data['id_peminjaman'],
                    'id_buku'       => $idBuku,
                    'jumlah'        => $qty,
                ]);

                $kurangiStok->execute([
                    'jumlah'  => $qty,
                    'id_buku' => $idBuku,
                ]);
            }

            $pdo->commit();
            set_flash('success', 'Peminjaman "' . $data['id_peminjaman'] . '" berhasil dicatat dan stok buku telah diperbarui.');
            redirect('peminjaman/detail.php?id=' . urlencode($data['id_peminjaman']));
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($e instanceof PDOException && is_duplicate_error($e)) {
                $errors['general'] = 'ID Peminjaman sudah terdaftar. Gunakan ID lain.';
            } else {
                $errors['general'] = $e->getMessage();
            }
        }
    }
}

$pageTitle  = 'Buat Peminjaman';
$activeMenu = 'peminjaman';
require __DIR__ . '/../../includes/layout_header.php';
?>

<div class="max-w-3xl bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8">
  <div class="flex items-center justify-between gap-4 mb-6">
    <div>
      <h2 class="text-lg font-bold text-slate-900">Formulir Peminjaman Baru</h2>
      <p class="text-sm text-slate-600">Petugas pencatat: <span class="font-semibold text-slate-900"><?= e($petugas['nama']) ?></span> (<?= e($petugas['id_petugas']) ?>)</p>
    </div>
    <a href="<?= e(url('peminjaman/index.php')) ?>" class="inline-flex items-center justify-center min-h-[44px] px-4 text-sm font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl">Kembali</a>
  </div>

  <?php if (isset($errors['general'])): ?>
    <div role="alert" class="mb-5 rounded-xl px-4 py-3 text-sm font-medium bg-[#FEE4E2] text-[#B42318] border border-red-200">
      <?= e($errors['general']) ?>
    </div>
  <?php endif; ?>

  <form method="post" action="<?= e(url('peminjaman/tambah.php')) ?>" novalidate class="space-y-6">
    <?= csrf_field() ?>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
      <div>
        <label for="id_peminjaman" class="block text-sm font-semibold text-slate-800 mb-1.5">ID Peminjaman <span class="text-[#B42318]">*</span></label>
        <input id="id_peminjaman" name="id_peminjaman" type="text" maxlength="10" required value="<?= e($data['id_peminjaman']) ?>"
          class="w-full min-h-[44px] px-3.5 text-sm bg-slate-50 border <?= isset($errors['id_peminjaman']) ? 'border-[#B42318]' : 'border-slate-300' ?> rounded-xl focus:outline-none focus:border-brand focus:ring-4 focus:ring-brand/20">
        <?php if (isset($errors['id_peminjaman'])): ?><p class="mt-1 text-xs text-[#B42318]"><?= e($errors['id_peminjaman']) ?></p><?php endif; ?>
      </div>

      <div>
        <label for="id_peminjam" class="block text-sm font-semibold text-slate-800 mb-1.5">Peminjam <span class="text-[#B42318]">*</span></label>
        <select id="id_peminjam" name="id_peminjam" required
          class="w-full min-h-[44px] px-3.5 text-sm bg-slate-50 border <?= isset($errors['id_peminjam']) ? 'border-[#B42318]' : 'border-slate-300' ?> rounded-xl focus:outline-none focus:border-brand focus:ring-4 focus:ring-brand/20">
          <option value="">-- Pilih Peminjam --</option>
          <?php foreach ($peminjamList as $pm): ?>
            <option value="<?= e($pm['id_peminjam']) ?>" <?= $data['id_peminjam'] === $pm['id_peminjam'] ? 'selected' : '' ?>>
              <?= e($pm['nama']) ?> (<?= e($pm['id_peminjam']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
        <?php if (isset($errors['id_peminjam'])): ?><p class="mt-1 text-xs text-[#B42318]"><?= e($errors['id_peminjam']) ?></p><?php endif; ?>
      </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
      <div>
        <label for="tgl_pinjam" class="block text-sm font-semibold text-slate-800 mb-1.5">Tanggal Pinjam <span class="text-[#B42318]">*</span></label>
        <input id="tgl_pinjam" name="tgl_pinjam" type="date" required value="<?= e($data['tgl_pinjam']) ?>"
          class="w-full min-h-[44px] px-3.5 text-sm bg-slate-50 border <?= isset($errors['tgl_pinjam']) ? 'border-[#B42318]' : 'border-slate-300' ?> rounded-xl focus:outline-none focus:border-brand focus:ring-4 focus:ring-brand/20">
        <?php if (isset($errors['tgl_pinjam'])): ?><p class="mt-1 text-xs text-[#B42318]"><?= e($errors['tgl_pinjam']) ?></p><?php endif; ?>
      </div>

      <div>
        <label for="tgl_jatuh_tempo" class="block text-sm font-semibold text-slate-800 mb-1.5">Tanggal Jatuh Tempo <span class="text-[#B42318]">*</span></label>
        <input id="tgl_jatuh_tempo" name="tgl_jatuh_tempo" type="date" required value="<?= e($data['tgl_jatuh_tempo']) ?>"
          class="w-full min-h-[44px] px-3.5 text-sm bg-slate-50 border <?= isset($errors['tgl_jatuh_tempo']) ? 'border-[#B42318]' : 'border-slate-300' ?> rounded-xl focus:outline-none focus:border-brand focus:ring-4 focus:ring-brand/20">
        <?php if (isset($errors['tgl_jatuh_tempo'])): ?><p class="mt-1 text-xs text-[#B42318]"><?= e($errors['tgl_jatuh_tempo']) ?></p><?php endif; ?>
      </div>
    </div>

    <div>
      <div class="flex items-center justify-between gap-3 mb-2">
        <label class="block text-sm font-semibold text-slate-800">Daftar Buku yang Dipinjam <span class="text-[#B42318]">*</span></label>
        <button id="add-book-row" type="button" class="min-h-[40px] px-3.5 text-xs font-bold text-brand bg-blue-50 hover:bg-blue-100 rounded-xl cursor-pointer">
          + Tambah Baris Buku
        </button>
      </div>

      <?php if (isset($errors['books'])): ?>
        <p class="mb-2 text-xs font-medium text-[#B42318]"><?= e($errors['books']) ?></p>
      <?php endif; ?>

      <div id="book-rows" class="space-y-3">
        <?php foreach ($items as $item): ?>
          <div class="book-row flex flex-col sm:flex-row gap-3 items-stretch sm:items-center">
            <select name="id_buku[]" required class="flex-1 min-h-[44px] px-3.5 text-sm bg-slate-50 border border-slate-300 rounded-xl focus:outline-none focus:border-brand focus:ring-4 focus:ring-brand/20">
              <option value="">-- Pilih Buku --</option>
              <?php foreach ($bukuList as $b): ?>
                <option value="<?= e($b['id_buku']) ?>" <?= $item['id_buku'] === $b['id_buku'] ? 'selected' : '' ?>>
                  <?= e($b['judul']) ?> (Stok: <?= e($b['jumlah_tersedia']) ?>)
                </option>
              <?php endforeach; ?>
            </select>
            <input name="jumlah[]" type="number" min="1" required value="<?= e($item['jumlah']) ?>" aria-label="Jumlah buku"
              class="w-full sm:w-28 min-h-[44px] px-3.5 text-sm bg-slate-50 border border-slate-300 rounded-xl focus:outline-none focus:border-brand focus:ring-4 focus:ring-brand/20">
            <button type="button" class="remove-book-row min-h-[44px] px-3.5 text-xs font-semibold text-[#B42318] bg-[#FEE4E2] hover:bg-red-200 rounded-xl cursor-pointer shrink-0">
              Hapus
            </button>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="pt-2 flex items-center gap-3">
      <button type="submit" class="min-h-[44px] px-6 text-sm font-bold text-white bg-brand hover:bg-brand-dark rounded-xl cursor-pointer">Simpan Peminjaman</button>
      <a href="<?= e(url('peminjaman/index.php')) ?>" class="inline-flex items-center justify-center min-h-[44px] px-5 text-sm font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl">Batal</a>
    </div>
  </form>
</div>

<script>
  (function () {
    const container = document.getElementById('book-rows');
    const addBtn = document.getElementById('add-book-row');
    if (!container || !addBtn) return;

    function attachRemove(row) {
      const btn = row.querySelector('.remove-book-row');
      if (!btn) return;
      btn.addEventListener('click', function () {
        if (container.querySelectorAll('.book-row').length > 1) {
          row.remove();
        }
      });
    }

    container.querySelectorAll('.book-row').forEach(attachRemove);

    addBtn.addEventListener('click', function () {
      const firstRow = container.querySelector('.book-row');
      if (!firstRow) return;
      const clone = firstRow.cloneNode(true);
      const select = clone.querySelector('select');
      const input = clone.querySelector('input');
      if (select) select.value = '';
      if (input) input.value = '1';
      attachRemove(clone);
      container.appendChild(clone);
    });
  })();
</script>

<?php require __DIR__ . '/../../includes/layout_footer.php'; ?>
