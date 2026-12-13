<?php
require_once __DIR__ . '/../includes/auth.php';

start_app_session();

// Jika sudah login, langsung arahkan ke dashboard
if (current_petugas() !== null) {
    redirect('dashboard.php');
}

$errors   = [];
$email    = '';
$authError = '';
$flash    = get_flash();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_abort();

    $email    = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '') {
        $errors['email'] = 'Email wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Format email tidak valid.';
    }

    if ($password === '') {
        $errors['password'] = 'Kata sandi wajib diisi.';
    }

    if (empty($errors)) {
        $pdo   = getPDO();
        $hasil = proses_login($pdo, $email, $password);
        if ($hasil['ok']) {
            set_flash('success', 'Selamat datang kembali, ' . $_SESSION['petugas']['nama'] . '.');
            redirect('dashboard.php');
        } else {
            $authError = $hasil['message'];
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Masuk Petugas - <?= e(APP_NAME) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
  <link rel="stylesheet" href="<?= e(url('assets/css/output.css')) ?>">
</head>
<body class="min-h-screen font-sans text-slate-900 antialiased bg-gradient-to-br from-[#1B2D6B] via-brand to-[#3858BD] relative overflow-x-hidden flex items-center justify-center p-4 sm:p-6 md:p-10">

  <!-- Lingkaran dekoratif latar belakang -->
  <div aria-hidden="true" class="pointer-events-none fixed -top-24 -left-24 w-80 h-80 rounded-full bg-white/10"></div>
  <div aria-hidden="true" class="pointer-events-none fixed -bottom-32 -right-20 w-[420px] h-[420px] rounded-full bg-white/10"></div>
  <div aria-hidden="true" class="pointer-events-none fixed top-1/3 right-10 w-36 h-36 rounded-full bg-sky-300/10 hidden lg:block"></div>

  <main class="relative z-10 w-full max-w-4xl bg-white rounded-3xl shadow-2xl overflow-hidden grid grid-cols-1 md:grid-cols-12">

    <!-- Panel Kiri: Sambutan + Foto Perpustakaan -->
    <section class="relative md:col-span-5 bg-gradient-to-br from-brand-dark to-brand text-white p-8 md:p-10 flex flex-col justify-between overflow-hidden min-h-[220px]">
      <img src="<?= e(url('assets/img/perpus-depan.jpg')) ?>" alt="" class="absolute inset-0 w-full h-full object-cover opacity-20 mix-blend-luminosity">
      <div aria-hidden="true" class="absolute -bottom-16 -left-16 w-48 h-48 rounded-full bg-white/10"></div>
      <div aria-hidden="true" class="absolute -top-12 -right-12 w-36 h-36 rounded-full bg-white/10"></div>

      <div class="relative z-10">
        <span class="inline-block px-3 py-1 text-xs font-semibold tracking-wide uppercase bg-white/15 rounded-full">Portal Petugas</span>
        <h1 class="mt-5 text-2xl sm:text-3xl font-extrabold leading-tight">Selamat Datang Kembali</h1>
        <p class="mt-3 text-sm text-blue-100 leading-relaxed">
          Kelola koleksi buku, rak, penerbit, data peminjam, dan sirkulasi peminjaman Perpustakaan Universitas Sriwijaya secara terpadu.
        </p>
      </div>

      <p class="relative z-10 mt-8 text-xs text-blue-100/90">
        Akses terbatas hanya untuk petugas perpustakaan yang terdaftar.
      </p>
    </section>

    <!-- Panel Kanan: Form Login -->
    <section class="md:col-span-7 p-7 sm:p-10 flex flex-col justify-center">
      <div class="flex items-center gap-3 mb-6">
        <img src="<?= e(url('assets/img/logo-unsri.png')) ?>" alt="Logo Universitas Sriwijaya" class="w-11 h-11 object-contain shrink-0">
        <div>
          <p class="text-sm font-bold text-brand leading-tight">Perpustakaan</p>
          <p class="text-base font-extrabold text-slate-900 leading-tight">Universitas Sriwijaya</p>
        </div>
      </div>

      <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900">Masuk sebagai Petugas</h2>
      <p class="mt-1 text-sm text-slate-600">Masukkan email dan kata sandi akun petugas Anda.</p>

      <?php if ($flash): ?>
        <div role="alert" class="mt-4 rounded-xl px-4 py-3 text-sm font-medium <?= $flash['type'] === 'success' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-amber-50 text-amber-900 border border-amber-200' ?>">
          <?= e($flash['message']) ?>
        </div>
      <?php endif; ?>

      <?php if ($authError !== ''): ?>
        <div role="alert" class="mt-4 rounded-xl px-4 py-3 text-sm font-medium bg-[#FEE4E2] text-[#B42318] border border-red-200">
          <?= e($authError) ?>
        </div>
      <?php endif; ?>

      <form method="post" action="<?= e(url('login.php')) ?>" novalidate class="mt-6 space-y-5">
        <?= csrf_field() ?>

        <div>
          <label for="email" class="block text-sm font-semibold text-slate-800 mb-1.5">Email Petugas</label>
          <input
            id="email"
            name="email"
            type="email"
            required
            autocomplete="username"
            value="<?= e($email) ?>"
            placeholder="nama@unsri.ac.id"
            class="w-full h-12 px-4 text-sm bg-slate-50 border <?= isset($errors['email']) ? 'border-[#B42318]' : 'border-slate-300' ?> rounded-xl focus:outline-none focus:border-brand focus:ring-4 focus:ring-brand/20"
          >
          <?php if (isset($errors['email'])): ?>
            <p class="mt-1.5 text-xs font-medium text-[#B42318]"><?= e($errors['email']) ?></p>
          <?php endif; ?>
        </div>

        <div>
          <label for="password" class="block text-sm font-semibold text-slate-800 mb-1.5">Kata Sandi</label>
          <div class="relative">
            <input
              id="password"
              name="password"
              type="password"
              required
              autocomplete="current-password"
              placeholder="Masukkan kata sandi"
              class="w-full h-12 pl-4 pr-12 text-sm bg-slate-50 border <?= isset($errors['password']) ? 'border-[#B42318]' : 'border-slate-300' ?> rounded-xl focus:outline-none focus:border-brand focus:ring-4 focus:ring-brand/20"
            >
            <button
              id="toggle-password"
              type="button"
              aria-label="Tampilkan kata sandi"
              aria-pressed="false"
              class="absolute right-1 top-1/2 -translate-y-1/2 flex items-center justify-center w-11 h-11 rounded-lg text-slate-600 hover:text-brand focus-visible:outline-2 focus-visible:outline-brand cursor-pointer"
            >
              <img id="icon-eye-off" src="<?= e(url('assets/icons/eye-off-outline.svg')) ?>" alt="" class="w-5 h-5">
              <img id="icon-eye-on" src="<?= e(url('assets/icons/eye-outline.svg')) ?>" alt="" class="w-5 h-5 hidden">
            </button>
          </div>
          <?php if (isset($errors['password'])): ?>
            <p class="mt-1.5 text-xs font-medium text-[#B42318]"><?= e($errors['password']) ?></p>
          <?php endif; ?>
        </div>

        <button
          type="submit"
          class="w-full min-h-[48px] px-5 font-bold text-sm text-white rounded-xl bg-gradient-to-r from-brand to-brand-dark hover:from-brand-dark hover:to-[#192859] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand shadow-md cursor-pointer transition-colors"
        >
          Masuk
        </button>
      </form>
    </section>
  </main>

  <script>
    (function () {
      const btn = document.getElementById('toggle-password');
      const input = document.getElementById('password');
      const eyeOff = document.getElementById('icon-eye-off');
      const eyeOn = document.getElementById('icon-eye-on');

      if (!btn || !input) return;

      btn.addEventListener('click', function () {
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.setAttribute('aria-pressed', show ? 'true' : 'false');
        btn.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        eyeOff.classList.toggle('hidden', show);
        eyeOn.classList.toggle('hidden', !show);
      });
    })();
  </script>
</body>
</html>
