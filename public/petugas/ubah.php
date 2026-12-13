<?php
require_once __DIR__ . '/../../includes/auth.php';

$petugasLogin = require_login();
$pdo          = getPDO();

$id   = trim((string) ($_GET['id'] ?? $_POST['id_petugas_asal'] ?? ''));
$stmt = $pdo->prepare('SELECT id_petugas, nama, email, no_telepon, jabatan FROM petugas WHERE id_petugas = :id LIMIT 1');
$stmt->execute(['id' => $id]);
$row = $stmt->fetch();

if (!$row) {
    set_flash('error', 'Data petugas tidak ditemukan.');
    redirect('petugas/index.php');
}

$data = [
    'id_petugas' => $row['id_petugas'],
    'nama'       => $row['nama'],
    'email'      => $row['email'],
    'no_telepon' => $row['no_telepon'] ?? '',
    'jabatan'    => $row['jabatan'] ?? '',
    'password'   => '',
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_abort();

    foreach ($data as $key => $_) {
        if ($key === 'id_petugas') continue;
        $data[$key] = $key === 'password'
            ? (string) ($_POST[$key] ?? '')
            : trim((string) ($_POST[$key] ?? ''));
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
    if ($data['password'] !== '' && strlen($data['password']) < 6) {
        $errors['password'] = 'Kata sandi baru minimal 6 karakter.';
    }

    if (empty($errors)) {
        try {
            if ($data['password'] !== '') {
                $update = $pdo->prepare('
                    UPDATE petugas
                    SET nama = :nama, email = :email, no_telepon = :no_telepon, jabatan = :jabatan, password_hash = :password_hash
                    WHERE id_petugas = :id_petugas
                ');
                $update->execute([
                    'nama'          => $data['nama'],
                    'email'         => $data['email'],
                    'no_telepon'    => $data['no_telepon'] !== '' ? $data['no_telepon'] : null,
                    'jabatan'       => $data['jabatan'] !== '' ? $data['jabatan'] : null,
                    'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
                    'id_petugas'    => $row['id_petugas'],
                ]);
            } else {
                $update = $pdo->prepare('
                    UPDATE petugas
                    SET nama = :nama, email = :email, no_telepon = :no_telepon, jabatan = :jabatan
                    WHERE id_petugas = :id_petugas
                ');
                $update->execute([
                    'nama'       => $data['nama'],
                    'email'      => $data['email'],
                    'no_telepon' => $data['no_telepon'] !== '' ? $data['no_telepon'] : null,
                    'jabatan'    => $data['jabatan'] !== '' ? $data['jabatan'] : null,
                    'id_petugas' => $row['id_petugas'],
                ]);
            }

            // Sinkronkan sesi jika petugas mengubah datanya sendiri
            if ($row['id_petugas'] === $petugasLogin['id_petugas']) {
                $_SESSION['petugas']['nama']    = $data['nama'];
                $_SESSION['petugas']['email']   = $data['email'];
                $_SESSION['petugas']['jabatan'] = $data['jabatan'] !== '' ? $data['jabatan'] : 'Petugas Perpustakaan';
            }

            set_flash('success', 'Data petugas "' . $data['nama'] . '" berhasil diperbarui.');
            redirect('petugas/index.php');
        } catch (PDOException $e) {
            if (is_duplicate_error($e)) {
                $errors['email'] = 'Email tersebut sudah digunakan petugas lain.';
            } else {
                $errors['general'] = 'Gagal memperbarui data petugas.';
            }
        }
    }
}

$pageTitle  = 'Ubah Petugas';
$activeMenu = 'petugas';
$petugas    = $petugasLogin;
require __DIR__ . '/../../includes/layout_header.php';
?>

<div class="max-w-2xl bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8">
  <div class="flex items-center justify-between gap-4 mb-6">
    <div>
      <h2 class="text-lg font-bold text-slate-900">Ubah Data Petugas (<?= e($row['id_petugas']) ?>)</h2>
      <p class="text-sm text-slate-600">Perbarui informasi akun petugas.</p>
    </div>
    <a href="<?= e(url('petugas/index.php')) ?>" class="inline-flex items-center justify-center min-h-[44px] px-4 text-sm font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl">Kembali</a>
  </div>

  <?php if (isset($errors['general'])): ?>
    <div role="alert" class="mb-5 rounded-xl px-4 py-3 text-sm font-medium bg-[#FEE4E2] text-[#B42318] border border-red-200"><?= e($errors['general']) ?></div>
  <?php endif; ?>

  <form method="post" action="<?= e(url('petugas/ubah.php?id=' . urlencode($row['id_petugas']))) ?>" novalidate class="space-y-5">
    <?= csrf_field() ?>
    <input type="hidden" name="id_petugas_asal" value="<?= e($row['id_petugas']) ?>">

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
      <div>
        <label for="id_petugas" class="block text-sm font-semibold text-slate-800 mb-1.5">ID Petugas</label>
        <input id="id_petugas" type="text" readonly value="<?= e($data['id_petugas']) ?>"
          class="w-full min-h-[44px] px-3.5 text-sm bg-slate-100 text-slate-600 border border-slate-300 rounded-xl">
      </div>

      <div>
        <label for="jabatan" class="block text-sm font-semibold text-slate-800 mb-1.5">Jabatan</label>
        <input id="jabatan" name="jabatan" type="text" maxlength="75" value="<?= e($data['jabatan']) ?>"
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
      <label for="password" class="block text-sm font-semibold text-slate-800 mb-1.5">Kata Sandi Baru (Opsional)</label>
      <input id="password" name="password" type="password" minlength="6" autocomplete="new-password"
        placeholder="Kosongkan jika tidak ingin mengubah kata sandi"
        class="w-full min-h-[44px] px-3.5 text-sm bg-slate-50 border <?= isset($errors['password']) ? 'border-[#B42318]' : 'border-slate-300' ?> rounded-xl focus:outline-none focus:border-brand focus:ring-4 focus:ring-brand/20">
      <?php if (isset($errors['password'])): ?><p class="mt-1 text-xs text-[#B42318]"><?= e($errors['password']) ?></p><?php endif; ?>
    </div>

    <div class="pt-2 flex items-center gap-3">
      <button type="submit" class="min-h-[44px] px-6 text-sm font-bold text-white bg-brand hover:bg-brand-dark rounded-xl cursor-pointer">Simpan Perubahan</button>
      <a href="<?= e(url('petugas/index.php')) ?>" class="inline-flex items-center justify-center min-h-[44px] px-5 text-sm font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl">Batal</a>
    </div>
  </form>
</div>

<?php require __DIR__ . '/../../includes/layout_footer.php'; ?>
