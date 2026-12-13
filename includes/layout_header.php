<?php
/**
 * Header layout bersama untuk seluruh halaman terproteksi setelah login.
 * Variabel yang diharapkan:
 * - $pageTitle (string)
 * - $activeMenu (string)
 * - $petugas (array, dari require_login())
 */

$pageTitle  = $pageTitle ?? APP_NAME;
$activeMenu = $activeMenu ?? 'dashboard';
$flash      = get_flash();
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> - <?= e(APP_NAME) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
  <link rel="stylesheet" href="<?= e(url('assets/css/output.css')) ?>">
</head>
<body class="min-h-screen bg-[#F5F7FC] font-sans text-slate-900 antialiased">

  <?php require __DIR__ . '/sidebar.php'; ?>

  <!-- Konten Utama -->
  <div class="lg:pl-64 min-h-screen flex flex-col">
    <!-- Header Atas -->
    <header class="sticky top-0 z-20 bg-white/95 backdrop-blur border-b border-slate-200 px-4 sm:px-6 lg:px-8 py-3.5 flex items-center justify-between gap-4">
      <div class="flex items-center gap-3 min-w-0">
        <button
          id="sidebar-open"
          type="button"
          aria-label="Buka menu navigasi"
          aria-controls="app-sidebar"
          aria-expanded="false"
          class="lg:hidden flex items-center justify-center w-11 h-11 rounded-xl border border-slate-300 text-slate-700 hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-brand cursor-pointer shrink-0"
        >
          <img src="<?= e(url('assets/icons/menu-outline.svg')) ?>" alt="" class="w-6 h-6">
        </button>
        <h1 class="text-lg sm:text-xl font-extrabold text-slate-900 truncate"><?= e($pageTitle) ?></h1>
      </div>

      <div class="text-right shrink-0">
        <p class="text-sm font-bold text-slate-900 leading-tight"><?= e($petugas['nama'] ?? 'Petugas') ?></p>
        <p class="text-xs font-medium text-slate-600"><?= e($petugas['jabatan'] ?? 'Petugas Perpustakaan') ?></p>
      </div>
    </header>

    <main class="flex-1 px-4 sm:px-6 lg:px-8 py-6 max-w-7xl w-full mx-auto">
      <?php if ($flash): ?>
        <?php
        $flashClasses = match ($flash['type']) {
            'success' => 'bg-emerald-50 text-emerald-900 border-emerald-200',
            'error'   => 'bg-[#FEE4E2] text-[#B42318] border-red-200',
            default   => 'bg-amber-50 text-amber-900 border-amber-200',
        };
        ?>
        <div role="alert" class="mb-6 rounded-2xl border px-4 py-3.5 text-sm font-medium <?= $flashClasses ?>">
          <?= e($flash['message']) ?>
        </div>
      <?php endif; ?>
