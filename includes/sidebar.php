<?php
/**
 * Sidebar navigasi utama di sisi kiri.
 * Variabel $activeMenu dan $petugas disediakan oleh layout_header.php.
 */

$menuItems = [
    'dashboard'  => ['label' => 'Dashboard',  'href' => 'dashboard.php'],
    'buku'       => ['label' => 'Buku',       'href' => 'buku/index.php'],
    'rak'        => ['label' => 'Rak',        'href' => 'rak/index.php'],
    'penerbit'   => ['label' => 'Penerbit',   'href' => 'penerbit/index.php'],
    'peminjam'   => ['label' => 'Peminjam',   'href' => 'peminjam/index.php'],
    'peminjaman' => ['label' => 'Peminjaman', 'href' => 'peminjaman/index.php'],
    'petugas'    => ['label' => 'Petugas',    'href' => 'petugas/index.php'],
];
?>
<!-- Lapisan gelap saat sidebar dibuka di layar ponsel -->
<div id="sidebar-backdrop" class="fixed inset-0 z-30 bg-slate-900/50 hidden lg:hidden" aria-hidden="true"></div>

<aside
  id="app-sidebar"
  aria-label="Navigasi utama"
  class="fixed inset-y-0 left-0 z-40 w-64 bg-brand text-white flex flex-col justify-between transform -translate-x-full lg:translate-x-0 transition-transform duration-200 ease-out shadow-xl lg:shadow-none"
>
  <div>
    <!-- Identitas Perpustakaan + tombol tutup di ponsel -->
    <div class="flex items-center justify-between gap-3 px-5 py-5 border-b border-white/15">
      <a href="<?= e(url('dashboard.php')) ?>" class="flex items-center gap-3 focus-visible:outline-2 focus-visible:outline-white rounded-lg">
        <img src="<?= e(url('assets/img/logo-unsri.png')) ?>" alt="Logo UNSRI" class="w-10 h-10 object-contain shrink-0">
        <div class="leading-tight">
          <span class="block text-xs font-semibold text-blue-100">Perpustakaan</span>
          <span class="block text-sm font-extrabold">Universitas Sriwijaya</span>
        </div>
      </a>
      <button
        id="sidebar-close"
        type="button"
        aria-label="Tutup menu navigasi"
        class="lg:hidden flex items-center justify-center w-11 h-11 rounded-lg hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-white cursor-pointer"
      >
        <img src="<?= e(url('assets/icons/close-outline.svg')) ?>" alt="" class="w-6 h-6 invert">
      </button>
    </div>

    <!-- Daftar Menu -->
    <nav class="px-3 py-5 space-y-1.5">
      <?php foreach ($menuItems as $key => $item): ?>
        <?php $isActive = ($activeMenu ?? '') === $key; ?>
        <a
          href="<?= e(url($item['href'])) ?>"
          <?= $isActive ? 'aria-current="page"' : '' ?>
          class="flex items-center min-h-[44px] px-4 rounded-xl text-sm font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-white <?= $isActive ? 'bg-white text-brand shadow-sm' : 'text-blue-50 hover:bg-brand-dark' ?>"
        >
          <?= e($item['label']) ?>
        </a>
      <?php endforeach; ?>
    </nav>
  </div>

  <!-- Bagian bawah: info singkat petugas & tombol Keluar via POST -->
  <div class="p-4 border-t border-white/15 space-y-3">
    <div class="px-2">
      <p class="text-xs text-blue-200 truncate"><?= e($petugas['email'] ?? '') ?></p>
      <p class="text-sm font-bold truncate"><?= e($petugas['nama'] ?? '') ?></p>
    </div>
    <form method="post" action="<?= e(url('logout.php')) ?>">
      <?= csrf_field() ?>
      <button
        type="submit"
        class="w-full min-h-[44px] px-4 rounded-xl text-sm font-semibold text-left text-white bg-brand-dark/80 hover:bg-brand-dark focus-visible:outline-2 focus-visible:outline-white cursor-pointer transition-colors"
      >
        Keluar
      </button>
    </form>
  </div>
</aside>
