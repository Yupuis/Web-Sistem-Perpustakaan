<?php
require_once __DIR__ . '/../../includes/auth.php';

$petugas = require_login();
$pdo     = getPDO();

$id   = trim((string) ($_GET['id'] ?? $_POST['id_penerbit_asal'] ?? ''));
$stmt = $pdo->prepare('SELECT * FROM penerbit WHERE id_penerbit = :id LIMIT 1');
$stmt->execute(['id' => $id]);
$penerbit = $stmt->fetch();

if (!$penerbit) {
    set_flash('error', 'Data penerbit tidak ditemukan.');
    redirect('penerbit/index.php');
}

$data = [
    'id_penerbit'   => $penerbit['id_penerbit'],
    'nama_penerbit' => $penerbit['nama_penerbit'],
    'email'         => $penerbit['email'],
    'no_telepon'    => $penerbit['no_telepon'] ?? '',
    'alamat'        => $penerbit['alamat'] ?? '',
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_abort();

    foreach ($data as $key => $_) {
        if ($key === 'id_penerbit') continue;
        $data[$key] = trim((string) ($_POST[$key] ?? ''));
    }

    if ($data['nama_penerbit'] === '' || strlen($data['nama_penerbit']) > 100) {
        $errors['nama_penerbit'] = 'Nama penerbit wajib diisi (maksimal 100 karakter).';
    }
    if ($data['email'] === '' || strlen($data['email']) > 100 || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Email penerbit wajib valid (maksimal 100 karakter).';
    }
    if (strlen($data['no_telepon']) > 15) {
        $errors['no_telepon'] = 'Nomor telepon maksimal 15 karakter.';
    }
    if (strlen($data['alamat']) > 150) {
        $errors['alamat'] = 'Alamat maksimal 150 karakter.';
    }

    if (empty($errors)) {
        try {
            $update = $pdo->prepare('
                UPDATE penerbit
                SET nama_penerbit = :nama_penerbit,
                    alamat = :alamat,
                    no_telepon = :no_telepon,
                    email = :email
                WHERE id_penerbit = :id_penerbit
            ');
            $update->execute([
                'nama_penerbit' => $data['nama_penerbit'],
                'alamat'        => $data['alamat'] !== '' ? $data['alamat'] : null,
                'no_telepon'    => $data['no_telepon'] !== '' ? $data['no_telepon'] : null,
                'email'         => $data['email'],
                'id_penerbit'   => $penerbit['id_penerbit'],
            ]);

            set_flash('success', 'Data penerbit "' . $data['nama_penerbit'] . '" berhasil diperbarui.');
            redirect('penerbit/index.php');
        } catch (PDOException $e) {
            if (is_duplicate_error($e)) {
                $errors['email'] = 'Email tersebut sudah digunakan penerbit lain.';
            } else {
                $errors['general'] = 'Gagal memperbarui data penerbit.';
            }
        }
    }
}

$pageTitle  = 'Ubah Penerbit';
$activeMenu = 'penerbit';
require __DIR__ . '/../../includes/layout_header.php';
?>

<div class="max-w-2xl bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8">
  <div class="flex items-center justify-between gap-4 mb-6">
    <div>
      <h2 class="text-lg font-bold text-slate-900">Ubah Data Penerbit (<?= e($penerbit['id_penerbit']) ?>)</h2>
      <p class="text-sm text-slate-600">Perbarui informasi penerbit.</p>
    </div>
    <a href="<?= e(url('penerbit/index.php')) ?>" class="inline-flex items-center justify-center min-h-[44px] px-4 text-sm font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl">Kembali</a>
  </div>

  <?php if (isset($errors['general'])): ?>
    <div role="alert" class="mb-5 rounded-xl px-4 py-3 text-sm font-medium bg-[#FEE4E2] text-[#B42318] border border-red-200"><?= e($errors['general']) ?></div>
  <?php endif; ?>

  <form method="post" action="<?= e(url('penerbit/ubah.php?id=' . urlencode($penerbit['id_penerbit']))) ?>" novalidate class="space-y-5">
    <?= csrf_field() ?>
    <input type="hidden" name="id_penerbit_asal" value="<?= e($penerbit['id_penerbit']) ?>">

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
      <div>
        <label for="id_penerbit" class="block text-sm font-semibold text-slate-800 mb-1.5">ID Penerbit</label>
        <input id="id_penerbit" type="text" readonly value="<?= e($data['id_penerbit']) ?>"
          class="w-full min-h-[44px] px-3.5 text-sm bg-slate-100 text-slate-600 border border-slate-300 rounded-xl">
      </div>

      <div>
        <label for="no_telepon" class="block text-sm font-semibold text-slate-800 mb-1.5">No. Telepon</label>
        <input id="no_telepon" name="no_telepon" type="text" maxlength="15" value="<?= e($data['no_telepon']) ?>"
          class="w-full min-h-[44px] px-3.5 text-sm bg-slate-50 border <?= isset($errors['no_telepon']) ? 'border-[#B42318]' : 'border-slate-300' ?> rounded-xl focus:outline-none focus:border-brand focus:ring-4 focus:ring-brand/20">
        <?php if (isset($errors['no_telepon'])): ?><p class="mt-1 text-xs text-[#B42318]"><?= e($errors['no_telepon']) ?></p><?php endif; ?>
      </div>
    </div>

    <div>
      <label for="nama_penerbit" class="block text-sm font-semibold text-slate-800 mb-1.5">Nama Penerbit <span class="text-[#B42318]">*</span></label>
      <input id="nama_penerbit" name="nama_penerbit" type="text" maxlength="100" required value="<?= e($data['nama_penerbit']) ?>"
        class="w-full min-h-[44px] px-3.5 text-sm bg-slate-50 border <?= isset($errors['nama_penerbit']) ? 'border-[#B42318]' : 'border-slate-300' ?> rounded-xl focus:outline-none focus:border-brand focus:ring-4 focus:ring-brand/20">
      <?php if (isset($errors['nama_penerbit'])): ?><p class="mt-1 text-xs text-[#B42318]"><?= e($errors['nama_penerbit']) ?></p><?php endif; ?>
    </div>

    <div>
      <label for="email" class="block text-sm font-semibold text-slate-800 mb-1.5">Email <span class="text-[#B42318]">*</span></label>
      <input id="email" name="email" type="email" maxlength="100" required value="<?= e($data['email']) ?>"
        class="w-full min-h-[44px] px-3.5 text-sm bg-slate-50 border <?= isset($errors['email']) ? 'border-[#B42318]' : 'border-slate-300' ?> rounded-xl focus:outline-none focus:border-brand focus:ring-4 focus:ring-brand/20">
      <?php if (isset($errors['email'])): ?><p class="mt-1 text-xs text-[#B42318]"><?= e($errors['email']) ?></p><?php endif; ?>
    </div>

    <div>
      <label for="alamat" class="block text-sm font-semibold text-slate-800 mb-1.5">Alamat</label>
      <textarea id="alamat" name="alamat" rows="2" maxlength="150"
        class="w-full p-3.5 text-sm bg-slate-50 border <?= isset($errors['alamat']) ? 'border-[#B42318]' : 'border-slate-300' ?> rounded-xl focus:outline-none focus:border-brand focus:ring-4 focus:ring-brand/20"><?= e($data['alamat']) ?></textarea>
      <?php if (isset($errors['alamat'])): ?><p class="mt-1 text-xs text-[#B42318]"><?= e($errors['alamat']) ?></p><?php endif; ?>
    </div>

    <div class="pt-2 flex items-center gap-3">
      <button type="submit" class="min-h-[44px] px-6 text-sm font-bold text-white bg-brand hover:bg-brand-dark rounded-xl cursor-pointer">Simpan Perubahan</button>
      <a href="<?= e(url('penerbit/index.php')) ?>" class="inline-flex items-center justify-center min-h-[44px] px-5 text-sm font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl">Batal</a>
    </div>
  </form>
</div>

<?php require __DIR__ . '/../../includes/layout_footer.php'; ?>
