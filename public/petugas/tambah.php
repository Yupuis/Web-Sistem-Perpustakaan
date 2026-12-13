<?php
require_once __DIR__ . '/../../includes/auth.php';

$petugas = require_login();
$pdo     = getPDO();

$data = [
    'id_petugas' => generate_next_id($pdo, 'petugas', 'id_petugas', 'PTG'),
    'nama'       => '',
    'email'      => '',
    'no_telepon' => '',
    'jabatan'    => '',
    'password'   => '',
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_abort();

    foreach ($data as $key => $_) {
        $data[$key] = $key === 'password'
            ? (string) ($_POST[$key] ?? '')
            : trim((string) ($_POST[$key] ?? ''));
    }

    if ($data['id_petugas'] === '' || strlen($data['id_petugas']) > 10) {
        $errors['id_petugas'] = 'ID petugas wajib diisi (maksimal 10 karakter).';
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
    if (strlen($data['jabatan']) > 75) {
        $errors['jabatan'] = 'Jabatan maksimal 75 karakter.';
    }
    if (strlen($data['password']) < 6) {
        $errors['password'] = 'Kata sandi wajib diisi minimal 6 karakter.';
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare('
                INSERT INTO petugas (id_petugas, nama, email, no_telepon, jabatan, password_hash)
                VALUES (:id_petugas, :nama, :email, :no_telepon, :jabatan, :password_hash)
            ');
            $stmt->execute([
                'id_petugas'    => $data['id_petugas'],
                'nama'          => $data['nama'],
                'email'         => $data['email'],
                'no_telepon'    => $data['no_telepon'] !== '' ? $data['no_telepon'] : null,
                'jabatan'       => $data['jabatan'] !== '' ? $data['jabatan'] : null,
                'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
            ]);

            set_flash('success', 'Petugas "' . $data['nama'] . '" berhasil ditambahkan.');
            redirect('petugas/index.php');
        } catch (PDOException $e) {
            if (is_duplicate_error($e)) {
                $errors['general'] = 'ID Petugas atau Email sudah terdaftar.';
            } else {
                $errors['general'] = 'Gagal menyimpan data petugas.';
            }
        }
    }
}

$pageTitle  = 'Tambah Petugas';
$activeMenu = 'petugas';
require __DIR__ . '/../../includes/layout_header.php';
?>

<div class="max-w-2xl bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8">
  <div class="flex items-center justify-between gap-4 mb-6">
    <div>
      <h2 class="text-lg font-bold text-slate-900">Formulir Tambah Petugas</h2>
      <p class="text-sm text-slate-600">Tambahkan akun petugas perpustakaan baru.</p>
    </div>
    <a href="<?= e(url('petugas/index.php')) ?>" class="inline-flex items-center justify-center min-h-[44px] px-4 text-sm font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl">Kembali</a>
  </div>

  <?php if (isset($errors['general'])): ?>
    <div role="alert" class="mb-5 rounded-xl px-4 py-3 text-sm font-medium bg-[#FEE4E2] text-[#B42318] border border-red-200"><?= e($errors['general']) ?></div>
  <?php endif; ?>

  <form method="post" action="<?= e(url('petugas/tambah.php')) ?>" novalidate class="space-y-5">
    <?= csrf_field() ?>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
      <div>
        <label for="id_petugas" class="block text-sm font-semibold text-slate-800 mb-1.5">ID Petugas <span class="text-[#B42318]">*</span></label>
        <input id="id_petugas" name="id_petugas" type="text" maxlength="10" required value="<?= e($data['id_petugas']) ?>"
          class="w-full min-h-[44px] px-3.5 text-sm bg-slate-50 border <?= isset($errors['id_petugas']) ? 'border-[#B42318]' : 'border-slate-300' ?> rounded-xl focus:outline-none focus:border-brand focus:ring-4 focus:ring-brand/20">
        <?php if (isset($errors['id_petugas'])): ?><p class="mt-1 text-xs text-[#B42318]"><?= e($errors['id_petugas']) ?></p><?php endif; ?>
      </div>

      <div>
        <label for="jabatan" class="block text-sm font-semibold text-slate-800 mb-1.5">Jabatan</label>
        <input id="jabatan" name="jabatan" type="text" maxlength="75" value="<?= e($data['jabatan']) ?>" placeholder="Petugas Sirkulasi"
          class="w-full min-h-[44px] px-3.5 text-sm bg-slate-50 border <?= isset($errors['jabatan']) ? 'border-[#B42318]' : 'border-slate-300' ?> rounded-xl focus:outline-none focus:border-brand focus:ring-4 focus:ring-brand/20">
        <?php if (isset($errors['jabatan'])): ?><p class="mt-1 text-xs text-[#B42318]"><?= e($errors['jabatan']) ?></p><?php endif; ?>
      </div>
    </div>

    <div>
      <label for="nama" class="block text-sm font-semibold text-slate-800 mb-1.5">Nama Lengkap <span class="text-[#B42318]">*</span></label>
      <input id="nama" name="nama" type="text" maxlength="100" required value="<?= e($data['nama']) ?>"
        class="w-full min-h-[44px] px-3.5 text-sm bg-slate-50 border <?= isset($errors['nama']) ? 'border-[#B42318]' : 'border-slate-300' ?> rounded-xl focus:outline-none focus:border-brand focus:ring-4 focus:ring-brand/20">
      <?php if (isset($errors['nama'])): ?><p class="mt-1 text-xs text-[#B42318]"><?= e($errors['nama']) ?></p><?php endif; ?>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
      <div>
        <label for="email" class="block text-sm font-semibold text-slate-800 mb-1.5">Email <span class="text-[#B42318]">*</span></label>
        <input id="email" name="email" type="email" maxlength="100" required value="<?= e($data['email']) ?>"
          class="w-full min-h-[44px] px-3.5 text-sm bg-slate-50 border <?= isset($errors['email']) ? 'border-[#B42318]' : 'border-slate-300' ?> rounded-xl focus:outline-none focus:border-brand focus:ring-4 focus:ring-brand/20">
        <?php if (isset($errors['email'])): ?><p class="mt-1 text-xs text-[#B42318]"><?= e($errors['email']) ?></p><?php endif; ?>
      </div>

      <div>
        <label for="no_telepon" class="block text-sm font-semibold text-slate-800 mb-1.5">No. Telepon</label>
        <input id="no_telepon" name="no_telepon" type="text" maxlength="15" value="<?= e($data['no_telepon']) ?>"
          class="w-full min-h-[44px] px-3.5 text-sm bg-slate-50 border <?= isset($errors['no_telepon']) ? 'border-[#B42318]' : 'border-slate-300' ?> rounded-xl focus:outline-none focus:border-brand focus:ring-4 focus:ring-brand/20">
        <?php if (isset($errors['no_telepon'])): ?><p class="mt-1 text-xs text-[#B42318]"><?= e($errors['no_telepon']) ?></p><?php endif; ?>
      </div>
    </div>

    <div>
      <label for="password" class="block text-sm font-semibold text-slate-800 mb-1.5">Kata Sandi <span class="text-[#B42318]">*</span></label>
      <input id="password" name="password" type="password" minlength="6" required autocomplete="new-password"
        placeholder="Minimal 6 karakter"
        class="w-full min-h-[44px] px-3.5 text-sm bg-slate-50 border <?= isset($errors['password']) ? 'border-[#B42318]' : 'border-slate-300' ?> rounded-xl focus:outline-none focus:border-brand focus:ring-4 focus:ring-brand/20">
      <?php if (isset($errors['password'])): ?><p class="mt-1 text-xs text-[#B42318]"><?= e($errors['password']) ?></p><?php endif; ?>
    </div>

    <div class="pt-2 flex items-center gap-3">
      <button type="submit" class="min-h-[44px] px-6 text-sm font-bold text-white bg-brand hover:bg-brand-dark rounded-xl cursor-pointer">Simpan Petugas</button>
      <a href="<?= e(url('petugas/index.php')) ?>" class="inline-flex items-center justify-center min-h-[44px] px-5 text-sm font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl">Batal</a>
    </div>
  </form>
</div>

<?php require __DIR__ . '/../../includes/layout_footer.php'; ?>
