<?php
require_once __DIR__ . '/../../includes/auth.php';

$petugas = require_login();
$pdo     = getPDO();

$data = [
    'id_peminjam' => generate_next_id($pdo, 'peminjam', 'id_peminjam', 'PMJ'),
    'nama'        => '',
    'email'       => '',
    'no_telepon'  => '',
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_abort();

    foreach ($data as $key => $_) {
        $data[$key] = trim((string) ($_POST[$key] ?? ''));
    }

    if ($data['id_peminjam'] === '' || strlen($data['id_peminjam']) > 10) {
        $errors['id_peminjam'] = 'ID peminjam wajib diisi (maksimal 10 karakter).';
    }
    if ($data['nama'] === '' || strlen($data['nama']) > 100) {
        $errors['nama'] = 'Nama wajib diisi (maksimal 100 karakter).';
    }
    if ($data['email'] === '' || strlen($data['email']) > 100 || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Email wajib valid (maksimal 100 karakter).';
    }
    if (strlen($data['no_telepon']) > 15) {
        $errors['no_telepon'] = 'Nomor telepon maksimal 15 karakter.';
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare('
                INSERT INTO peminjam (id_peminjam, nama, no_telepon, email)
                VALUES (:id_peminjam, :nama, :no_telepon, :email)
            ');
            $stmt->execute([
                'id_peminjam' => $data['id_peminjam'],
                'nama'        => $data['nama'],
                'no_telepon'  => $data['no_telepon'] !== '' ? $data['no_telepon'] : null,
                'email'       => $data['email'],
            ]);

            set_flash('success', 'Peminjam "' . $data['nama'] . '" berhasil ditambahkan.');
            redirect('peminjam/index.php');
        } catch (PDOException $e) {
            if (is_duplicate_error($e)) {
                $errors['general'] = 'ID Peminjam atau Email sudah terdaftar.';
            } else {
                $errors['general'] = 'Gagal menyimpan data peminjam.';
            }
        }
    }
}

$pageTitle  = 'Tambah Peminjam';
$activeMenu = 'peminjam';
require __DIR__ . '/../../includes/layout_header.php';
?>

<div class="max-w-2xl bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8">
  <div class="flex items-center justify-between gap-4 mb-6">
    <div>
      <h2 class="text-lg font-bold text-slate-900">Formulir Tambah Peminjam</h2>
      <p class="text-sm text-slate-600">Daftarkan anggota peminjam perpustakaan.</p>
    </div>
    <a href="<?= e(url('peminjam/index.php')) ?>" class="inline-flex items-center justify-center min-h-[44px] px-4 text-sm font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl">Kembali</a>
  </div>

  <?php if (isset($errors['general'])): ?>
    <div role="alert" class="mb-5 rounded-xl px-4 py-3 text-sm font-medium bg-[#FEE4E2] text-[#B42318] border border-red-200"><?= e($errors['general']) ?></div>
  <?php endif; ?>

  <form method="post" action="<?= e(url('peminjam/tambah.php')) ?>" novalidate class="space-y-5">
    <?= csrf_field() ?>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
      <div>
        <label for="id_peminjam" class="block text-sm font-semibold text-slate-800 mb-1.5">ID Peminjam <span class="text-[#B42318]">*</span></label>
        <input id="id_peminjam" name="id_peminjam" type="text" maxlength="10" required value="<?= e($data['id_peminjam']) ?>"
          class="w-full min-h-[44px] px-3.5 text-sm bg-slate-50 border <?= isset($errors['id_peminjam']) ? 'border-[#B42318]' : 'border-slate-300' ?> rounded-xl focus:outline-none focus:border-brand focus:ring-4 focus:ring-brand/20">
        <?php if (isset($errors['id_peminjam'])): ?><p class="mt-1 text-xs text-[#B42318]"><?= e($errors['id_peminjam']) ?></p><?php endif; ?>
      </div>

      <div>
        <label for="no_telepon" class="block text-sm font-semibold text-slate-800 mb-1.5">No. Telepon</label>
        <input id="no_telepon" name="no_telepon" type="text" maxlength="15" value="<?= e($data['no_telepon']) ?>"
          class="w-full min-h-[44px] px-3.5 text-sm bg-slate-50 border <?= isset($errors['no_telepon']) ? 'border-[#B42318]' : 'border-slate-300' ?> rounded-xl focus:outline-none focus:border-brand focus:ring-4 focus:ring-brand/20">
        <?php if (isset($errors['no_telepon'])): ?><p class="mt-1 text-xs text-[#B42318]"><?= e($errors['no_telepon']) ?></p><?php endif; ?>
      </div>
    </div>

    <div>
      <label for="nama" class="block text-sm font-semibold text-slate-800 mb-1.5">Nama Lengkap <span class="text-[#B42318]">*</span></label>
      <input id="nama" name="nama" type="text" maxlength="100" required value="<?= e($data['nama']) ?>"
        class="w-full min-h-[44px] px-3.5 text-sm bg-slate-50 border <?= isset($errors['nama']) ? 'border-[#B42318]' : 'border-slate-300' ?> rounded-xl focus:outline-none focus:border-brand focus:ring-4 focus:ring-brand/20">
      <?php if (isset($errors['nama'])): ?><p class="mt-1 text-xs text-[#B42318]"><?= e($errors['nama']) ?></p><?php endif; ?>
    </div>

    <div>
      <label for="email" class="block text-sm font-semibold text-slate-800 mb-1.5">Email <span class="text-[#B42318]">*</span></label>
      <input id="email" name="email" type="email" maxlength="100" required value="<?= e($data['email']) ?>"
        class="w-full min-h-[44px] px-3.5 text-sm bg-slate-50 border <?= isset($errors['email']) ? 'border-[#B42318]' : 'border-slate-300' ?> rounded-xl focus:outline-none focus:border-brand focus:ring-4 focus:ring-brand/20">
      <?php if (isset($errors['email'])): ?><p class="mt-1 text-xs text-[#B42318]"><?= e($errors['email']) ?></p><?php endif; ?>
    </div>

    <div class="pt-2 flex items-center gap-3">
      <button type="submit" class="min-h-[44px] px-6 text-sm font-bold text-white bg-brand hover:bg-brand-dark rounded-xl cursor-pointer">Simpan Peminjam</button>
      <a href="<?= e(url('peminjam/index.php')) ?>" class="inline-flex items-center justify-center min-h-[44px] px-5 text-sm font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl">Batal</a>
    </div>
  </form>
</div>

<?php require __DIR__ . '/../../includes/layout_footer.php'; ?>
