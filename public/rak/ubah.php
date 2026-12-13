<?php
require_once __DIR__ . '/../../includes/auth.php';

require_login();
$pdo = getPDO();

$id   = trim((string) ($_GET['id'] ?? $_POST['id_rak_asal'] ?? ''));
$stmt = $pdo->prepare('SELECT * FROM rak WHERE id_rak = :id LIMIT 1');
$stmt->execute(['id' => $id]);
$rak = $stmt->fetch();

if (!$rak) {
    set_flash('error', 'Data rak tidak ditemukan.');
    redirect('rak/index.php');
}

$data = [
    'id_rak'       => $rak['id_rak'],
    'kode_rak'     => $rak['kode_rak'],
    'lokasi'       => $rak['lokasi'] ?? '',
    'kategori_rak' => $rak['kategori_rak'] ?? '',
    'kapasitas'    => (string) $rak['kapasitas'],
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_abort();

    foreach ($data as $key => $_) {
        if ($key === 'id_rak') continue;
        $data[$key] = trim((string) ($_POST[$key] ?? ''));
    }

    if ($data['kode_rak'] === '' || strlen($data['kode_rak']) > 10) {
        $errors['kode_rak'] = 'Kode rak wajib diisi (maksimal 10 karakter).';
    }
    if (strlen($data['lokasi']) > 50) {
        $errors['lokasi'] = 'Lokasi maksimal 50 karakter.';
    }
    if (strlen($data['kategori_rak']) > 50) {
        $errors['kategori_rak'] = 'Kategori rak maksimal 50 karakter.';
    }
    if ($data['kapasitas'] === '' || !ctype_digit($data['kapasitas']) || (int) $data['kapasitas'] <= 0) {
        $errors['kapasitas'] = 'Kapasitas rak harus berupa angka > 0.';
    }

    if (empty($errors)) {
        try {
            $update = $pdo->prepare('
                UPDATE rak
                SET kode_rak = :kode_rak,
                    lokasi = :lokasi,
                    kategori_rak = :kategori_rak,
                    kapasitas = :kapasitas
                WHERE id_rak = :id_rak
            ');
            $update->execute([
                'kode_rak'     => $data['kode_rak'],
                'lokasi'       => $data['lokasi'] !== '' ? $data['lokasi'] : null,
                'kategori_rak' => $data['kategori_rak'] !== '' ? $data['kategori_rak'] : null,
                'kapasitas'    => (int) $data['kapasitas'],
                'id_rak'       => $rak['id_rak'],
            ]);

            set_flash('success', 'Data rak "' . $data['kode_rak'] . '" berhasil diperbarui.');
            redirect('rak/index.php');
        } catch (PDOException $e) {
            if (is_duplicate_error($e)) {
                $errors['kode_rak'] = 'Kode rak sudah digunakan.';
            } else {
                $errors['general'] = 'Gagal memperbarui data rak.';
            }
        }
    }
}

$pageTitle  = 'Ubah Rak';
$activeMenu = 'rak';
$petugas    = current_petugas();
require __DIR__ . '/../../includes/layout_header.php';
?>

<div class="max-w-2xl bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8">
  <div class="flex items-center justify-between gap-4 mb-6">
    <div>
      <h2 class="text-lg font-bold text-slate-900">Ubah Data Rak (<?= e($rak['id_rak']) ?>)</h2>
      <p class="text-sm text-slate-600">Perbarui informasi rak penyimpanan.</p>
    </div>
    <a href="<?= e(url('rak/index.php')) ?>" class="inline-flex items-center justify-center min-h-[44px] px-4 text-sm font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl">Kembali</a>
  </div>

  <?php if (isset($errors['general'])): ?>
    <div role="alert" class="mb-5 rounded-xl px-4 py-3 text-sm font-medium bg-[#FEE4E2] text-[#B42318] border border-red-200"><?= e($errors['general']) ?></div>
  <?php endif; ?>

  <form method="post" action="<?= e(url('rak/ubah.php?id=' . urlencode($rak['id_rak']))) ?>" novalidate class="space-y-5">
    <?= csrf_field() ?>
    <input type="hidden" name="id_rak_asal" value="<?= e($rak['id_rak']) ?>">

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
      <div>
        <label for="id_rak" class="block text-sm font-semibold text-slate-800 mb-1.5">ID Rak</label>
        <input id="id_rak" type="text" readonly value="<?= e($data['id_rak']) ?>"
          class="w-full min-h-[44px] px-3.5 text-sm bg-slate-100 text-slate-600 border border-slate-300 rounded-xl">
      </div>

      <div>
        <label for="kode_rak" class="block text-sm font-semibold text-slate-800 mb-1.5">Kode Rak <span class="text-[#B42318]">*</span></label>
        <input id="kode_rak" name="kode_rak" type="text" maxlength="10" required value="<?= e($data['kode_rak']) ?>"
          class="w-full min-h-[44px] px-3.5 text-sm bg-slate-50 border <?= isset($errors['kode_rak']) ? 'border-[#B42318]' : 'border-slate-300' ?> rounded-xl focus:outline-none focus:border-brand focus:ring-4 focus:ring-brand/20">
        <?php if (isset($errors['kode_rak'])): ?><p class="mt-1 text-xs text-[#B42318]"><?= e($errors['kode_rak']) ?></p><?php endif; ?>
      </div>
    </div>

    <div>
      <label for="lokasi" class="block text-sm font-semibold text-slate-800 mb-1.5">Lokasi</label>
      <input id="lokasi" name="lokasi" type="text" maxlength="50" value="<?= e($data['lokasi']) ?>"
        class="w-full min-h-[44px] px-3.5 text-sm bg-slate-50 border <?= isset($errors['lokasi']) ? 'border-[#B42318]' : 'border-slate-300' ?> rounded-xl focus:outline-none focus:border-brand focus:ring-4 focus:ring-brand/20">
      <?php if (isset($errors['lokasi'])): ?><p class="mt-1 text-xs text-[#B42318]"><?= e($errors['lokasi']) ?></p><?php endif; ?>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
      <div>
        <label for="kategori_rak" class="block text-sm font-semibold text-slate-800 mb-1.5">Kategori Rak</label>
        <input id="kategori_rak" name="kategori_rak" type="text" maxlength="50" value="<?= e($data['kategori_rak']) ?>"
          class="w-full min-h-[44px] px-3.5 text-sm bg-slate-50 border <?= isset($errors['kategori_rak']) ? 'border-[#B42318]' : 'border-slate-300' ?> rounded-xl focus:outline-none focus:border-brand focus:ring-4 focus:ring-brand/20">
        <?php if (isset($errors['kategori_rak'])): ?><p class="mt-1 text-xs text-[#B42318]"><?= e($errors['kategori_rak']) ?></p><?php endif; ?>
      </div>

      <div>
        <label for="kapasitas" class="block text-sm font-semibold text-slate-800 mb-1.5">Kapasitas <span class="text-[#B42318]">*</span></label>
        <input id="kapasitas" name="kapasitas" type="number" min="1" required value="<?= e($data['kapasitas']) ?>"
          class="w-full min-h-[44px] px-3.5 text-sm bg-slate-50 border <?= isset($errors['kapasitas']) ? 'border-[#B42318]' : 'border-slate-300' ?> rounded-xl focus:outline-none focus:border-brand focus:ring-4 focus:ring-brand/20">
        <?php if (isset($errors['kapasitas'])): ?><p class="mt-1 text-xs text-[#B42318]"><?= e($errors['kapasitas']) ?></p><?php endif; ?>
      </div>
    </div>

    <div class="pt-2 flex items-center gap-3">
      <button type="submit" class="min-h-[44px] px-6 text-sm font-bold text-white bg-brand hover:bg-brand-dark rounded-xl cursor-pointer">Simpan Perubahan</button>
      <a href="<?= e(url('rak/index.php')) ?>" class="inline-flex items-center justify-center min-h-[44px] px-5 text-sm font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl">Batal</a>
    </div>
  </form>
</div>

<?php require __DIR__ . '/../../includes/layout_footer.php'; ?>
