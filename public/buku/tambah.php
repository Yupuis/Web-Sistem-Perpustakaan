<?php
require_once __DIR__ . '/../../includes/auth.php';

$petugas = require_login();
$pdo     = getPDO();

$penerbitList = $pdo->query('SELECT id_penerbit, nama_penerbit FROM penerbit ORDER BY nama_penerbit ASC')->fetchAll();
$rakList      = $pdo->query('SELECT id_rak, kode_rak, lokasi FROM rak ORDER BY kode_rak ASC')->fetchAll();

$data = [
    'id_buku'         => generate_next_id($pdo, 'buku', 'id_buku', 'BKU'),
    'isbn'            => '',
    'judul'           => '',
    'kategori'        => '',
    'edisi'           => '',
    'tahun_terbit'    => '',
    'bahasa'          => 'Indonesia',
    'jumlah_tersedia' => '1',
    'id_penerbit'     => '',
    'id_rak'          => '',
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_abort();

    foreach ($data as $key => $_) {
        $data[$key] = trim((string) ($_POST[$key] ?? ''));
    }

    if ($data['id_buku'] === '' || strlen($data['id_buku']) > 10) {
        $errors['id_buku'] = 'ID buku wajib diisi (maksimal 10 karakter).';
    }
    if ($data['isbn'] !== '' && strlen($data['isbn']) > 20) {
        $errors['isbn'] = 'ISBN maksimal 20 karakter.';
    }
    if ($data['judul'] === '' || strlen($data['judul']) > 150) {
        $errors['judul'] = 'Judul buku wajib diisi (maksimal 150 karakter).';
    }
    if ($data['kategori'] === '' || strlen($data['kategori']) > 50) {
        $errors['kategori'] = 'Kategori wajib diisi (maksimal 50 karakter).';
    }
    if ($data['edisi'] !== '' && strlen($data['edisi']) > 20) {
        $errors['edisi'] = 'Edisi maksimal 20 karakter.';
    }
    if ($data['tahun_terbit'] !== '') {
        if (!ctype_digit($data['tahun_terbit']) || (int) $data['tahun_terbit'] < 1900 || (int) $data['tahun_terbit'] > ((int) date('Y') + 1)) {
            $errors['tahun_terbit'] = 'Tahun terbit minimal 1900 dan valid.';
        }
    }
    if ($data['bahasa'] === '' || strlen($data['bahasa']) > 30) {
        $errors['bahasa'] = 'Bahasa wajib diisi (maksimal 30 karakter).';
    }
    if ($data['jumlah_tersedia'] === '' || !ctype_digit($data['jumlah_tersedia']) || (int) $data['jumlah_tersedia'] < 0) {
        $errors['jumlah_tersedia'] = 'Jumlah tersedia harus berupa bilangan bulat >= 0.';
    }
    if ($data['id_penerbit'] === '') {
        $errors['id_penerbit'] = 'Penerbit wajib dipilih.';
    }
    if ($data['id_rak'] === '') {
        $errors['id_rak'] = 'Rak wajib dipilih.';
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare('
                INSERT INTO buku (id_buku, isbn, judul, kategori, edisi, tahun_terbit, bahasa, jumlah_tersedia, id_penerbit, id_rak)
                VALUES (:id_buku, :isbn, :judul, :kategori, :edisi, :tahun_terbit, :bahasa, :jumlah_tersedia, :id_penerbit, :id_rak)
            ');
            $stmt->execute([
                'id_buku'         => $data['id_buku'],
                'isbn'            => $data['isbn'] !== '' ? $data['isbn'] : null,
                'judul'           => $data['judul'],
                'kategori'        => $data['kategori'],
                'edisi'           => $data['edisi'] !== '' ? $data['edisi'] : null,
                'tahun_terbit'    => $data['tahun_terbit'] !== '' ? (int) $data['tahun_terbit'] : null,
                'bahasa'          => $data['bahasa'],
                'jumlah_tersedia' => (int) $data['jumlah_tersedia'],
                'id_penerbit'     => $data['id_penerbit'],
                'id_rak'          => $data['id_rak'],
            ]);

            set_flash('success', 'Buku "' . $data['judul'] . '" berhasil ditambahkan.');
            redirect('buku/index.php');
        } catch (PDOException $e) {
            if (is_duplicate_error($e)) {
                $errors['general'] = 'ID Buku atau ISBN sudah terdaftar. Gunakan nilai yang berbeda.';
            } else {
                $errors['general'] = 'Gagal menyimpan data buku. Periksa kembali isian Anda.';
            }
        }
    }
}

$pageTitle  = 'Tambah Buku';
$activeMenu = 'buku';
require __DIR__ . '/../../includes/layout_header.php';
?>

<div class="max-w-3xl bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8">
  <div class="flex items-center justify-between gap-4 mb-6">
    <div>
      <h2 class="text-lg font-bold text-slate-900">Formulir Tambah Buku</h2>
      <p class="text-sm text-slate-600">Lengkapi informasi koleksi buku baru.</p>
    </div>
    <a href="<?= e(url('buku/index.php')) ?>" class="inline-flex items-center justify-center min-h-[44px] px-4 text-sm font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl">
      Kembali
    </a>
  </div>

  <?php if (isset($errors['general'])): ?>
    <div role="alert" class="mb-5 rounded-xl px-4 py-3 text-sm font-medium bg-[#FEE4E2] text-[#B42318] border border-red-200">
      <?= e($errors['general']) ?>
    </div>
  <?php endif; ?>

  <form method="post" action="<?= e(url('buku/tambah.php')) ?>" novalidate class="space-y-5">
    <?= csrf_field() ?>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
      <div>
        <label for="id_buku" class="block text-sm font-semibold text-slate-800 mb-1.5">ID Buku <span class="text-[#B42318]">*</span></label>
        <input id="id_buku" name="id_buku" type="text" maxlength="10" required value="<?= e($data['id_buku']) ?>"
          class="w-full min-h-[44px] px-3.5 text-sm bg-slate-50 border <?= isset($errors['id_buku']) ? 'border-[#B42318]' : 'border-slate-300' ?> rounded-xl focus:outline-none focus:border-brand focus:ring-4 focus:ring-brand/20">
        <?php if (isset($errors['id_buku'])): ?><p class="mt-1 text-xs text-[#B42318]"><?= e($errors['id_buku']) ?></p><?php endif; ?>
      </div>

      <div>
        <label for="isbn" class="block text-sm font-semibold text-slate-800 mb-1.5">ISBN (Opsional)</label>
        <input id="isbn" name="isbn" type="text" maxlength="20" value="<?= e($data['isbn']) ?>" placeholder="978-602-..."
          class="w-full min-h-[44px] px-3.5 text-sm bg-slate-50 border <?= isset($errors['isbn']) ? 'border-[#B42318]' : 'border-slate-300' ?> rounded-xl focus:outline-none focus:border-brand focus:ring-4 focus:ring-brand/20">
        <?php if (isset($errors['isbn'])): ?><p class="mt-1 text-xs text-[#B42318]"><?= e($errors['isbn']) ?></p><?php endif; ?>
      </div>
    </div>

    <div>
      <label for="judul" class="block text-sm font-semibold text-slate-800 mb-1.5">Judul Buku <span class="text-[#B42318]">*</span></label>
      <input id="judul" name="judul" type="text" maxlength="150" required value="<?= e($data['judul']) ?>"
        class="w-full min-h-[44px] px-3.5 text-sm bg-slate-50 border <?= isset($errors['judul']) ? 'border-[#B42318]' : 'border-slate-300' ?> rounded-xl focus:outline-none focus:border-brand focus:ring-4 focus:ring-brand/20">
      <?php if (isset($errors['judul'])): ?><p class="mt-1 text-xs text-[#B42318]"><?= e($errors['judul']) ?></p><?php endif; ?>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
      <div>
        <label for="kategori" class="block text-sm font-semibold text-slate-800 mb-1.5">Kategori <span class="text-[#B42318]">*</span></label>
        <input id="kategori" name="kategori" type="text" maxlength="50" required value="<?= e($data['kategori']) ?>"
          class="w-full min-h-[44px] px-3.5 text-sm bg-slate-50 border <?= isset($errors['kategori']) ? 'border-[#B42318]' : 'border-slate-300' ?> rounded-xl focus:outline-none focus:border-brand focus:ring-4 focus:ring-brand/20">
        <?php if (isset($errors['kategori'])): ?><p class="mt-1 text-xs text-[#B42318]"><?= e($errors['kategori']) ?></p><?php endif; ?>
      </div>

      <div>
        <label for="edisi" class="block text-sm font-semibold text-slate-800 mb-1.5">Edisi</label>
        <input id="edisi" name="edisi" type="text" maxlength="20" value="<?= e($data['edisi']) ?>" placeholder="Edisi 1"
          class="w-full min-h-[44px] px-3.5 text-sm bg-slate-50 border <?= isset($errors['edisi']) ? 'border-[#B42318]' : 'border-slate-300' ?> rounded-xl focus:outline-none focus:border-brand focus:ring-4 focus:ring-brand/20">
        <?php if (isset($errors['edisi'])): ?><p class="mt-1 text-xs text-[#B42318]"><?= e($errors['edisi']) ?></p><?php endif; ?>
      </div>

      <div>
        <label for="tahun_terbit" class="block text-sm font-semibold text-slate-800 mb-1.5">Tahun Terbit</label>
        <input id="tahun_terbit" name="tahun_terbit" type="number" min="1900" max="<?= (int) date('Y') + 1 ?>" value="<?= e($data['tahun_terbit']) ?>"
          class="w-full min-h-[44px] px-3.5 text-sm bg-slate-50 border <?= isset($errors['tahun_terbit']) ? 'border-[#B42318]' : 'border-slate-300' ?> rounded-xl focus:outline-none focus:border-brand focus:ring-4 focus:ring-brand/20">
        <?php if (isset($errors['tahun_terbit'])): ?><p class="mt-1 text-xs text-[#B42318]"><?= e($errors['tahun_terbit']) ?></p><?php endif; ?>
      </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
      <div>
        <label for="bahasa" class="block text-sm font-semibold text-slate-800 mb-1.5">Bahasa <span class="text-[#B42318]">*</span></label>
        <input id="bahasa" name="bahasa" type="text" maxlength="30" required value="<?= e($data['bahasa']) ?>"
          class="w-full min-h-[44px] px-3.5 text-sm bg-slate-50 border <?= isset($errors['bahasa']) ? 'border-[#B42318]' : 'border-slate-300' ?> rounded-xl focus:outline-none focus:border-brand focus:ring-4 focus:ring-brand/20">
        <?php if (isset($errors['bahasa'])): ?><p class="mt-1 text-xs text-[#B42318]"><?= e($errors['bahasa']) ?></p><?php endif; ?>
      </div>

      <div>
        <label for="jumlah_tersedia" class="block text-sm font-semibold text-slate-800 mb-1.5">Jumlah Tersedia <span class="text-[#B42318]">*</span></label>
        <input id="jumlah_tersedia" name="jumlah_tersedia" type="number" min="0" required value="<?= e($data['jumlah_tersedia']) ?>"
          class="w-full min-h-[44px] px-3.5 text-sm bg-slate-50 border <?= isset($errors['jumlah_tersedia']) ? 'border-[#B42318]' : 'border-slate-300' ?> rounded-xl focus:outline-none focus:border-brand focus:ring-4 focus:ring-brand/20">
        <?php if (isset($errors['jumlah_tersedia'])): ?><p class="mt-1 text-xs text-[#B42318]"><?= e($errors['jumlah_tersedia']) ?></p><?php endif; ?>
      </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
      <div>
        <label for="id_penerbit" class="block text-sm font-semibold text-slate-800 mb-1.5">Penerbit <span class="text-[#B42318]">*</span></label>
        <select id="id_penerbit" name="id_penerbit" required
          class="w-full min-h-[44px] px-3.5 text-sm bg-slate-50 border <?= isset($errors['id_penerbit']) ? 'border-[#B42318]' : 'border-slate-300' ?> rounded-xl focus:outline-none focus:border-brand focus:ring-4 focus:ring-brand/20">
          <option value="">-- Pilih Penerbit --</option>
          <?php foreach ($penerbitList as $p): ?>
            <option value="<?= e($p['id_penerbit']) ?>" <?= $data['id_penerbit'] === $p['id_penerbit'] ? 'selected' : '' ?>>
              <?= e($p['nama_penerbit']) ?> (<?= e($p['id_penerbit']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
        <?php if (isset($errors['id_penerbit'])): ?><p class="mt-1 text-xs text-[#B42318]"><?= e($errors['id_penerbit']) ?></p><?php endif; ?>
      </div>

      <div>
        <label for="id_rak" class="block text-sm font-semibold text-slate-800 mb-1.5">Rak Penyimpanan <span class="text-[#B42318]">*</span></label>
        <select id="id_rak" name="id_rak" required
          class="w-full min-h-[44px] px-3.5 text-sm bg-slate-50 border <?= isset($errors['id_rak']) ? 'border-[#B42318]' : 'border-slate-300' ?> rounded-xl focus:outline-none focus:border-brand focus:ring-4 focus:ring-brand/20">
          <option value="">-- Pilih Rak --</option>
          <?php foreach ($rakList as $r): ?>
            <option value="<?= e($r['id_rak']) ?>" <?= $data['id_rak'] === $r['id_rak'] ? 'selected' : '' ?>>
              <?= e($r['kode_rak']) ?> - <?= e($r['lokasi'] ?? '-') ?>
            </option>
          <?php endforeach; ?>
        </select>
        <?php if (isset($errors['id_rak'])): ?><p class="mt-1 text-xs text-[#B42318]"><?= e($errors['id_rak']) ?></p><?php endif; ?>
      </div>
    </div>

    <div class="pt-2 flex items-center gap-3">
      <button type="submit" class="min-h-[44px] px-6 text-sm font-bold text-white bg-brand hover:bg-brand-dark rounded-xl cursor-pointer focus-visible:outline-2 focus-visible:outline-brand">
        Simpan Buku
      </button>
      <a href="<?= e(url('buku/index.php')) ?>" class="inline-flex items-center justify-center min-h-[44px] px-5 text-sm font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl">
        Batal
      </a>
    </div>
  </form>
</div>

<?php require __DIR__ . '/../../includes/layout_footer.php'; ?>
