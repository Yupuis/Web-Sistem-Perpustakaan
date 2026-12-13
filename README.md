# Web-Sistem-Perpustakaan

# Sistem Manajemen Perpustakaan Universitas Sriwijaya

Aplikasi web manajemen perpustakaan khusus **Petugas Perpustakaan** berbasis **PHP Native (PDO)**, **MariaDB/MySQL (XAMPP)**, **HTML**, dan **Tailwind CSS v4**.

---

## 1. Menyalakan Apache dan MySQL di XAMPP

1. Buka **XAMPP Control Panel**.
2. Klik tombol **Start** pada baris **Apache**.
3. Klik tombol **Start** pada baris **MySQL** (MariaDB).
4. Pastikan keduanya berstatus **Running** (berwarna hijau).

---

## 2. Menaruh Folder Proyek di `htdocs`

1. Salin folder `perpustakaan` ke dalam direktori `htdocs` XAMPP, misalnya:
   ```text
   C:\xampp\htdocs\perpustakaan\
   ```
2. Akses aplikasi melalui browser di:
   ```text
   http://localhost/perpustakaan/
   ```
   File `perpustakaan/index.php` akan otomatis mengarahkan ke `public/dashboard.php` (atau `public/login.php` jika belum masuk).

---

## 3. Membuat & Mengimpor Database Lewat phpMyAdmin

1. Buka `http://localhost/phpmyadmin/` di browser.
2. Klik **New** (Basis data baru), beri nama **`perpustakaan_unsri`** dengan collation `utf8mb4_general_ci`, lalu klik **Create**.
3. Pilih database `perpustakaan_unsri`, buka tab **Import**:
   - Pertama, impor file struktur **`perpustakaan_unsri.sql`**.
   - Kedua, impor file data contoh **`database/seed.sql`**.

### Membuat User Khusus Aplikasi (Direkomendasikan)

Aplikasi ini dikonfigurasi untuk memakai user khusus `perpus_app` (bukan `root`) di `config/database.php`. Jalankan query berikut di tab **SQL** phpMyAdmin pada server lokal:

```sql
CREATE USER IF NOT EXISTS 'perpus_app'@'localhost' IDENTIFIED BY 'PerpusUnsri2026!';
CREATE USER IF NOT EXISTS 'perpus_app'@'127.0.0.1' IDENTIFIED BY 'PerpusUnsri2026!';
GRANT SELECT, INSERT, UPDATE, DELETE ON `perpustakaan_unsri`.* TO 'perpus_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON `perpustakaan_unsri`.* TO 'perpus_app'@'127.0.0.1';
FLUSH PRIVILEGES;
```

> **Catatan:** Jika Anda ingin memakai kredensial lain (misalnya saat pengujian lokal), sesuaikan `DB_USER` dan `DB_PASS` di `config/database.php`.

---

## 4. Menjalankan Tailwind CSS v4 (NPM)

Pastikan **Node.js** sudah terpasang, lalu jalankan perintah berikut di dalam folder `perpustakaan/`:

```bash
npm install
```

- Mode pengembangan (memantau perubahan file PHP secara otomatis):
  ```bash
  npm run dev
  ```
- Mode produksi (minify hasil CSS ke `public/assets/css/output.css`):
  ```bash
  npm run build
  ```

---

## 5. Akun Contoh untuk Login

Setelah mengimpor `database/seed.sql`, gunakan salah satu akun petugas berikut di halaman login:

| Email | Kata Sandi | Jabatan |
| --- | --- | --- |
| `admin@unsri.ac.id` | `admin123` | Kepala Perpustakaan |
| `petugas@unsri.ac.id` | `petugas123` | Petugas Sirkulasi |
| `pustakawan@unsri.ac.id` | `pustakawan123` | Pustakawan Madya |

---

## 6. Daftar Fitur

- **Autentikasi Petugas**: Login dengan `password_verify()`, `session_regenerate_id()`, pembatasan 5 kali gagal login (kunci 5 menit), proteksi seluruh halaman terautentikasi, dan logout via POST + CSRF.
- **Dashboard Ringkas**: Statistik judul buku, total eksemplar tersedia, jumlah peminjam, peminjaman aktif, dan jumlah terlambat; disertai tabel peminjaman terbaru, daftar peminjaman terlambat, dan daftar stok buku menipis (`<= 2`).
- **CRUD Lengkap + Pencarian + Pagination (10 data/halaman)**:
  - **Buku** (`public/buku/`)
  - **Rak** (`public/rak/`)
  - **Penerbit** (`public/penerbit/`)
  - **Peminjam** (`public/peminjam/`)
  - **Petugas** (`public/petugas/`, dengan proteksi agar petugas tidak dapat menghapus akunnya sendiri dan `password_hash` tidak pernah ditampilkan).
- **Peminjaman & Pengembalian (`public/peminjaman/`)**:
  - Peminjaman multi-buku menggunakan **transaksi database** (`FOR UPDATE` + pengurangan stok atomik; otomatis batal jika stok kurang).
  - Sinkronisasi otomatis status `terlambat` jika melewati `tgl_jatuh_tempo`.
  - Pengembalian menggunakan **transaksi database** untuk mengisi `tgl_kembali`, mengubah status menjadi `dikembalikan`, mengembalikan stok buku, dan menghitung denda (`DENDA_PER_HARI` di `config/app.php`, default Rp1.000/hari/eksemplar).
- **Keamanan**: PDO Prepared Statements (`ERRMODE_EXCEPTION`), escaping output dengan `htmlspecialchars()`, token CSRF pada seluruh form POST, hapus data melalui POST, dan penanganan error foreign key yang ramah.
