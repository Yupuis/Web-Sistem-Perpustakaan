-- Data contoh (seed) untuk database perpustakaan_unsri
-- Jalankan setelah struktur tabel dari perpustakaan_unsri.sql dibuat.

USE `perpustakaan_unsri`;

-- 1. Petugas (password_hash dibuat dengan password_hash() PHP)
-- Akun contoh:
--   admin@unsri.ac.id      / admin123
--   petugas@unsri.ac.id    / petugas123
--   pustakawan@unsri.ac.id / pustakawan123
INSERT INTO `petugas` (`id_petugas`, `nama`, `email`, `no_telepon`, `jabatan`, `password_hash`) VALUES
('PTG001', 'Rafa Pratama', 'admin@unsri.ac.id', '081271001001', 'Kepala Perpustakaan', '$2y$10$1sV0KCbU23xdyZIaPjmEze.UuP21YAyznoABDRRDOtSNHw4I9Vk3y'),
('PTG002', 'Siti Rahmawati', 'petugas@unsri.ac.id', '081271001002', 'Petugas Sirkulasi', '$2y$10$EY30hFh2TMLXZ0LMtBZP0eEjgWnfOgt7QwZc7QrYq6.8.dVBrFYKq'),
('PTG003', 'Budi Santoso', 'pustakawan@unsri.ac.id', '081271001003', 'Pustakawan Madya', '$2y$10$w8dMCU5pNOOAuwxkYCw1OObj47ubZUfXF0Sg9MUn29IUVYKCxNVSi');

-- 2. Penerbit
INSERT INTO `penerbit` (`id_penerbit`, `nama_penerbit`, `alamat`, `no_telepon`, `email`) VALUES
('PNB001', 'Penerbit Informatika', 'Jl. Buah Batu No. 112, Bandung', '0227301234', 'redaksi@informatika.co.id'),
('PNB002', 'Erlangga', 'Jl. H. Baping Raya No. 100, Jakarta Timur', '0218717006', 'layanan@erlangga.co.id'),
('PNB003', 'Gramedia Pustaka Utama', 'Jl. Palmerah Barat No. 29, Jakarta', '02153650110', 'info@gramedia.com'),
('PNB004', 'Andi Offset', 'Jl. Beo No. 38-40, Yogyakarta', '0274561881', 'cs@andipublisher.com'),
('PNB005', 'Unsri Press', 'Kampus Unsri Indralaya, Ogan Ilir', '0711580069', 'press@unsri.ac.id');

-- 3. Rak
INSERT INTO `rak` (`id_rak`, `kode_rak`, `lokasi`, `kategori_rak`, `kapasitas`) VALUES
('RAK001', 'A-01', 'Lantai 1 Sayap Barat', 'Ilmu Komputer', 80),
('RAK002', 'A-02', 'Lantai 1 Sayap Barat', 'Basis Data & Jaringan', 60),
('RAK003', 'B-01', 'Lantai 1 Sayap Timur', 'Matematika & Statistika', 70),
('RAK004', 'C-01', 'Lantai 2 Sayap Barat', 'Ekonomi & Manajemen', 75),
('RAK005', 'D-01', 'Lantai 2 Sayap Timur', 'Hukum & Sosial', 65);

-- 4. Buku
INSERT INTO `buku` (`id_buku`, `isbn`, `judul`, `kategori`, `edisi`, `tahun_terbit`, `bahasa`, `jumlah_tersedia`, `id_penerbit`, `id_rak`) VALUES
('BKU001', '978-602-6232-11-1', 'Sistem Basis Data: Konsep dan Implementasi', 'Basis Data', 'Edisi 3', 2021, 'Indonesia', 8, 'PNB001', 'RAK002'),
('BKU002', '978-979-29-5123-4', 'Algoritma dan Pemrograman dalam Bahasa C++', 'Pemrograman', 'Edisi 2', 2020, 'Indonesia', 5, 'PNB004', 'RAK001'),
('BKU003', '978-602-298-441-2', 'Kalkulus Lanjut untuk Teknik', 'Matematika', 'Edisi 4', 2019, 'Indonesia', 2, 'PNB002', 'RAK003'),
('BKU004', '978-602-06-3122-8', 'Manajemen Strategis Modern', 'Manajemen', 'Edisi 1', 2022, 'Indonesia', 6, 'PNB003', 'RAK004'),
('BKU005', '978-602-5550-01-9', 'Pengantar Hukum Tata Negara Indonesia', 'Hukum', 'Edisi 2', 2021, 'Indonesia', 1, 'PNB005', 'RAK005'),
('BKU006', '978-0-13-468599-1', 'Database System Concepts', 'Basis Data', '7th Ed', 2020, 'Inggris', 4, 'PNB001', 'RAK002'),
('BKU007', '978-602-6232-88-3', 'Rekayasa Perangkat Lunak Terstruktur', 'Rekayasa Perangkat Lunak', 'Edisi 2', 2023, 'Indonesia', 7, 'PNB001', 'RAK001'),
('BKU008', '978-602-298-777-2', 'Statistika Inferensial Terapan', 'Statistika', 'Edisi 1', 2022, 'Indonesia', 2, 'PNB002', 'RAK003'),
('BKU009', '978-602-5550-24-8', 'Ekonomi Pembangunan Regional Sumatera', 'Ekonomi', 'Edisi 1', 2024, 'Indonesia', 10, 'PNB005', 'RAK004'),
('BKU010', '978-979-29-8901-5', 'Jaringan Komputer dan Keamanan Siber', 'Jaringan', 'Edisi 1', 2023, 'Indonesia', 1, 'PNB004', 'RAK002'),
('BKU011', '978-602-06-5401-1', 'Metode Penelitian Kuantitatif', 'Metodologi', 'Edisi 2', 2021, 'Indonesia', 5, 'PNB003', 'RAK005'),
('BKU012', '978-602-6232-95-1', 'Pemrograman Web Modern dengan PHP dan SQL', 'Pemrograman', 'Edisi 1', 2024, 'Indonesia', 9, 'PNB001', 'RAK001');

-- 5. Peminjam
INSERT INTO `peminjam` (`id_peminjam`, `nama`, `no_telepon`, `email`) VALUES
('PMJ001', 'Ahmad Fauzi', '081367001101', 'ahmad.fauzi@student.unsri.ac.id'),
('PMJ002', 'Nadia Putri Lestari', '081367001102', 'nadia.putri@student.unsri.ac.id'),
('PMJ003', 'Dimas Anggara', '081367001103', 'dimas.anggara@student.unsri.ac.id'),
('PMJ004', 'Rina Oktaviani', '081367001104', 'rina.oktaviani@student.unsri.ac.id'),
('PMJ005', 'Muhammad Rizky', '081367001105', 'm.rizky@student.unsri.ac.id'),
('PMJ006', 'Dewi Sartika', '081367001106', 'dewi.sartika@student.unsri.ac.id');

-- 6. Peminjaman
INSERT INTO `peminjaman` (`id_peminjaman`, `tgl_pinjam`, `tgl_jatuh_tempo`, `tgl_kembali`, `status`, `id_peminjam`, `id_petugas`) VALUES
('PJM001', '2026-12-01', '2026-12-08', '2026-12-07', 'dikembalikan', 'PMJ001', 'PTG002'),
('PJM002', '2026-12-02', '2026-12-09', NULL, 'terlambat', 'PMJ002', 'PTG002'),
('PJM003', '2026-12-10', '2026-12-17', NULL, 'dipinjam', 'PMJ003', 'PTG001'),
('PJM004', '2026-12-11', '2026-12-18', NULL, 'dipinjam', 'PMJ004', 'PTG003'),
('PJM005', '2026-11-25', '2026-12-02', '2026-12-05', 'dikembalikan', 'PMJ005', 'PTG002'),
('PJM006', '2026-12-04', '2026-12-11', NULL, 'terlambat', 'PMJ006', 'PTG001');

-- 7. Detail Peminjaman
INSERT INTO `detail_peminjaman` (`id_peminjaman`, `id_buku`, `jumlah`, `denda`) VALUES
('PJM001', 'BKU001', 1, 0.00),
('PJM001', 'BKU002', 1, 0.00),
('PJM002', 'BKU003', 1, 0.00),
('PJM003', 'BKU007', 1, 0.00),
('PJM003', 'BKU012', 1, 0.00),
('PJM004', 'BKU004', 2, 0.00),
('PJM005', 'BKU005', 1, 3000.00),
('PJM006', 'BKU010', 1, 0.00);
