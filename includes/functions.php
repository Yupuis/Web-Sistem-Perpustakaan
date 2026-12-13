<?php
/**
 * Kumpulan fungsi bantu bersama untuk tampilan, validasi, pagination, dan database.
 */

/**
 * Meng-escape string untuk output HTML yang aman dari XSS.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Menghasilkan URL lengkap relatif terhadap BASE_URL.
 */
function url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    return BASE_URL . ($clean !== '' ? '/' . $clean : '');
}

/**
 * Mengarahkan browser ke path tertentu di dalam aplikasi lalu menghentikan eksekusi.
 */
function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

/**
 * Menyimpan pesan kilat (flash message) ke dalam sesi.
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type, // 'success' | 'error' | 'warning'
        'message' => $message,
    ];
}

/**
 * Mengambil lalu menghapus pesan kilat dari sesi.
 */
function get_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Memformat tanggal YYYY-MM-DD menjadi format Indonesia ringkas (dd/mm/YYYY).
 */
function format_tanggal(?string $date): string
{
    if ($date === null || trim($date) === '') {
        return '-';
    }
    $dt = DateTime::createFromFormat('Y-m-d', $date);
    return $dt ? $dt->format('d/m/Y') : e($date);
}

/**
 * Memformat angka ke format Rupiah.
 */
function format_rupiah(float|int|string $amount): string
{
    return 'Rp' . number_format((float) $amount, 0, ',', '.');
}

/**
 * Menghasilkan badge status peminjaman sesuai ketentuan warna UI.
 */
function status_badge(string $status): string
{
    return match ($status) {
        'dipinjam'     => '<span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">Dipinjam</span>',
        'dikembalikan' => '<span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">Dikembalikan</span>',
        'terlambat'    => '<span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-[#FEE4E2] text-[#B42318]">Terlambat</span>',
        default        => '<span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">' . e($status) . '</span>',
    };
}

/**
 * Memeriksa apakah PDOException disebabkan oleh pelanggaran foreign key saat hapus/ubah (kode 1451).
 */
function is_foreign_key_error(PDOException $e): bool
{
    return isset($e->errorInfo[1]) && (int) $e->errorInfo[1] === 1451;
}

/**
 * Memeriksa apakah PDOException disebabkan oleh duplikasi data unik (kode 1062).
 */
function is_duplicate_error(PDOException $e): bool
{
    return isset($e->errorInfo[1]) && (int) $e->errorInfo[1] === 1062;
}

/**
 * Memperbarui status peminjaman yang sudah melewati tanggal jatuh tempo menjadi 'terlambat'.
 */
function sinkronkan_status_terlambat(PDO $pdo): void
{
    $sql = "UPDATE peminjaman
            SET status = 'terlambat'
            WHERE status = 'dipinjam'
              AND tgl_kembali IS NULL
              AND tgl_jatuh_tempo < CURDATE()";
    $pdo->exec($sql);
}

/**
 * Membuat ID berikutnya secara otomatis berdasarkan prefix (mis. BKU013, PJM007).
 */
function generate_next_id(PDO $pdo, string $table, string $column, string $prefix, int $pad = 3): string
{
    $stmt = $pdo->prepare("SELECT {$column} FROM {$table} WHERE {$column} LIKE :prefix ORDER BY {$column} DESC LIMIT 1");
    $stmt->execute(['prefix' => $prefix . '%']);
    $lastId = $stmt->fetchColumn();

    $nextNumber = 1;
    if (is_string($lastId) && str_starts_with($lastId, $prefix)) {
        $numPart = substr($lastId, strlen($prefix));
        if (ctype_digit($numPart)) {
            $nextNumber = (int) $numPart + 1;
        }
    }

    return $prefix . str_pad((string) $nextNumber, $pad, '0', STR_PAD_LEFT);
}

/**
 * Menghitung parameter pagination.
 */
function hitung_pagination(int $totalItems, int $requestedPage, int $perPage = ITEMS_PER_PAGE): array
{
    $totalPages = max(1, (int) ceil($totalItems / $perPage));
    $page       = max(1, min($requestedPage, $totalPages));
    $offset     = ($page - 1) * $perPage;

    return [
        'total_items' => $totalItems,
        'total_pages' => $totalPages,
        'page'        => $page,
        'per_page'    => $perPage,
        'offset'      => $offset,
    ];
}

/**
 * Merender komponen pagination Tailwind dengan tetap mempertahankan parameter pencarian.
 */
function render_pagination(array $pg, string $basePath, string $search = ''): string
{
    if ($pg['total_pages'] <= 1) {
        return '';
    }

    $buildUrl = static function (int $targetPage) use ($basePath, $search): string {
        $params = ['page' => $targetPage];
        if ($search !== '') {
            $params['q'] = $search;
        }
        return url($basePath) . '?' . http_build_query($params);
    };

    $html = '<nav aria-label="Navigasi halaman" class="flex flex-wrap items-center justify-between gap-3 mt-5 pt-4 border-t border-slate-200">';
    $startItem = $pg['total_items'] > 0 ? $pg['offset'] + 1 : 0;
    $endItem   = min($pg['offset'] + $pg['per_page'], $pg['total_items']);
    $html .= '<p class="text-sm text-slate-600">Menampilkan <span class="font-semibold text-slate-900">' . $startItem . '-' . $endItem . '</span> dari <span class="font-semibold text-slate-900">' . $pg['total_items'] . '</span> data</p>';

    $html .= '<div class="flex flex-wrap items-center gap-1.5">';

    if ($pg['page'] > 1) {
        $html .= '<a href="' . e($buildUrl($pg['page'] - 1)) . '" class="inline-flex items-center justify-center min-h-[40px] px-3.5 text-sm font-medium text-slate-700 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-brand">Sebelumnya</a>';
    }

    $startPage = max(1, $pg['page'] - 2);
    $endPage   = min($pg['total_pages'], $pg['page'] + 2);

    for ($i = $startPage; $i <= $endPage; $i++) {
        if ($i === $pg['page']) {
            $html .= '<span aria-current="page" class="inline-flex items-center justify-center min-w-[40px] min-h-[40px] px-3 text-sm font-bold text-white bg-brand rounded-lg">' . $i . '</span>';
        } else {
            $html .= '<a href="' . e($buildUrl($i)) . '" class="inline-flex items-center justify-center min-w-[40px] min-h-[40px] px-3 text-sm font-medium text-slate-700 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-brand">' . $i . '</a>';
        }
    }

    if ($pg['page'] < $pg['total_pages']) {
        $html .= '<a href="' . e($buildUrl($pg['page'] + 1)) . '" class="inline-flex items-center justify-center min-h-[40px] px-3.5 text-sm font-medium text-slate-700 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-brand">Berikutnya</a>';
    }

    $html .= '</div></nav>';

    return $html;
}
