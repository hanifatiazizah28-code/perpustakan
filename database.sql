-- =====================================================================
--  Pustaka Sekolah - Sistem Manajemen Perpustakaan & E-Catalog
--  Database  : perpustakaan_sekolah (MySQL 5.7+ / MariaDB 10.3+)
--  Cara pakai: impor file ini lewat phpMyAdmin (tab Import), atau
--              mysql -u root -p < database.sql
--
--  Akun contoh
--    Petugas : petugas1 / petugas123      petugas2 / petugas123
--    Anggota : aditya, binar, citra, dimas, eka, fajar, gita, hafiz,
--              intan, joko  (semua kata sandi: siswa123)
--  Data buku, anggota, dan ISBN hanya contoh untuk keperluan demo.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS perpustakaan_sekolah
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE perpustakaan_sekolah;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS detail_peminjaman;
DROP TABLE IF EXISTS peminjaman;
DROP TABLE IF EXISTS buku;
DROP TABLE IF EXISTS kategori;
DROP TABLE IF EXISTS anggota;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- 1. users : akun login untuk semua role
-- ---------------------------------------------------------------------
CREATE TABLE users (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama        VARCHAR(100) NOT NULL,
  username    VARCHAR(50)  NOT NULL,
  password    VARCHAR(255) NOT NULL COMMENT 'hasil password_hash()',
  role        ENUM('petugas','anggota') NOT NULL,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 2. anggota : profil siswa yang menjadi anggota perpustakaan
-- ---------------------------------------------------------------------
CREATE TABLE anggota (
  id      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  nis     VARCHAR(20)  NOT NULL,
  kelas   VARCHAR(30)  NOT NULL,
  no_hp   VARCHAR(20)  DEFAULT NULL,
  status  ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  PRIMARY KEY (id),
  UNIQUE KEY uq_anggota_user (user_id),
  UNIQUE KEY uq_anggota_nis (nis),
  CONSTRAINT fk_anggota_user FOREIGN KEY (user_id)
    REFERENCES users (id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3. kategori : pengelompokan buku sekaligus penanda rak
-- ---------------------------------------------------------------------
CREATE TABLE kategori (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama_kategori VARCHAR(60) NOT NULL,
  kode_rak      VARCHAR(5)  NOT NULL,
  warna         CHAR(7)     NOT NULL DEFAULT '#565F69' COMMENT 'warna sampul di katalog',
  PRIMARY KEY (id),
  UNIQUE KEY uq_kategori_nama (nama_kategori),
  UNIQUE KEY uq_kategori_rak (kode_rak)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 4. buku : koleksi perpustakaan beserta stok
-- ---------------------------------------------------------------------
CREATE TABLE buku (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kategori_id    INT UNSIGNED NOT NULL,
  judul          VARCHAR(200) NOT NULL,
  penulis        VARCHAR(120) NOT NULL,
  penerbit       VARCHAR(120) DEFAULT NULL,
  tahun          SMALLINT UNSIGNED DEFAULT NULL,
  isbn           VARCHAR(20)  DEFAULT NULL,
  deskripsi      TEXT,
  stok_total     SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  stok_tersedia  SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  KEY idx_buku_judul (judul),
  CONSTRAINT fk_buku_kategori FOREIGN KEY (kategori_id)
    REFERENCES kategori (id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT ck_buku_stok CHECK (stok_tersedia <= stok_total)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 5. peminjaman : satu baris per transaksi (header)
-- ---------------------------------------------------------------------
CREATE TABLE peminjaman (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  anggota_id       INT UNSIGNED NOT NULL,
  petugas_id       INT UNSIGNED NOT NULL COMMENT 'users.id petugas yang mencatat',
  tgl_pinjam       DATE NOT NULL,
  tgl_jatuh_tempo  DATE NOT NULL,
  tgl_kembali      DATE DEFAULT NULL,
  status           ENUM('dipinjam','dikembalikan') NOT NULL DEFAULT 'dipinjam',
  denda            INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_peminjaman_status (status, tgl_jatuh_tempo),
  KEY idx_peminjaman_tgl (tgl_pinjam),
  CONSTRAINT fk_peminjaman_anggota FOREIGN KEY (anggota_id)
    REFERENCES anggota (id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_peminjaman_petugas FOREIGN KEY (petugas_id)
    REFERENCES users (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 6. detail_peminjaman : buku apa saja dalam satu transaksi
-- ---------------------------------------------------------------------
CREATE TABLE detail_peminjaman (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  peminjaman_id  INT UNSIGNED NOT NULL,
  buku_id        INT UNSIGNED NOT NULL,
  jumlah         SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_detail (peminjaman_id, buku_id),
  CONSTRAINT fk_detail_peminjaman FOREIGN KEY (peminjaman_id)
    REFERENCES peminjaman (id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_detail_buku FOREIGN KEY (buku_id)
    REFERENCES buku (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
--  DATA CONTOH
-- =====================================================================

INSERT INTO users (id, nama, username, password, role) VALUES
(1,  'Sri Wahyuni',         'petugas1', '$2y$12$QkbPMoHVCM1So8vyma1iyumOpK2.UEL95hUEEAZxDoKatYQOgfIQO', 'petugas'),
(2,  'Darmawan Hidayat',    'petugas2', '$2y$12$QkbPMoHVCM1So8vyma1iyumOpK2.UEL95hUEEAZxDoKatYQOgfIQO', 'petugas'),
(3,  'Aditya Pratama',      'aditya',   '$2y$12$o2tYMbwy.Fbsm0MyBeLZze4LiSBUDamtwsmxFDxwumAD2/duMFx/a', 'anggota'),
(4,  'Binar Kusuma',        'binar',    '$2y$12$o2tYMbwy.Fbsm0MyBeLZze4LiSBUDamtwsmxFDxwumAD2/duMFx/a', 'anggota'),
(5,  'Citra Lestari',       'citra',    '$2y$12$o2tYMbwy.Fbsm0MyBeLZze4LiSBUDamtwsmxFDxwumAD2/duMFx/a', 'anggota'),
(6,  'Dimas Saputra',       'dimas',    '$2y$12$o2tYMbwy.Fbsm0MyBeLZze4LiSBUDamtwsmxFDxwumAD2/duMFx/a', 'anggota'),
(7,  'Eka Putri Ramadhani', 'eka',      '$2y$12$o2tYMbwy.Fbsm0MyBeLZze4LiSBUDamtwsmxFDxwumAD2/duMFx/a', 'anggota'),
(8,  'Fajar Nugroho',       'fajar',    '$2y$12$o2tYMbwy.Fbsm0MyBeLZze4LiSBUDamtwsmxFDxwumAD2/duMFx/a', 'anggota'),
(9,  'Gita Maharani',       'gita',     '$2y$12$o2tYMbwy.Fbsm0MyBeLZze4LiSBUDamtwsmxFDxwumAD2/duMFx/a', 'anggota'),
(10, 'Hafiz Alamsyah',      'hafiz',    '$2y$12$o2tYMbwy.Fbsm0MyBeLZze4LiSBUDamtwsmxFDxwumAD2/duMFx/a', 'anggota'),
(11, 'Intan Permata',       'intan',    '$2y$12$o2tYMbwy.Fbsm0MyBeLZze4LiSBUDamtwsmxFDxwumAD2/duMFx/a', 'anggota'),
(12, 'Joko Susilo',         'joko',     '$2y$12$o2tYMbwy.Fbsm0MyBeLZze4LiSBUDamtwsmxFDxwumAD2/duMFx/a', 'anggota');

INSERT INTO anggota (id, user_id, nis, kelas, no_hp, status) VALUES
(1,  3,  '2526001', 'XI PPLG 1',  '081255500101', 'aktif'),
(2,  4,  '2526002', 'XI PPLG 1',  '081255500102', 'aktif'),
(3,  5,  '2526003', 'XI PPLG 2',  '081255500103', 'aktif'),
(4,  6,  '2526004', 'X PPLG 1',   '081255500104', 'aktif'),
(5,  7,  '2526005', 'X TJKT 1',   '081255500105', 'aktif'),
(6,  8,  '2526006', 'XI AKL 1',   '081255500106', 'aktif'),
(7,  9,  '2526007', 'XII PPLG 1', '081255500107', 'aktif'),
(8,  10, '2526008', 'X PPLG 2',   '081255500108', 'aktif'),
(9,  11, '2526009', 'XI TJKT 2',  '081255500109', 'aktif'),
(10, 12, '2526010', 'XII AKL 1',  NULL,           'nonaktif');

INSERT INTO kategori (id, nama_kategori, kode_rak, warna) VALUES
(1, 'Fiksi & Sastra',         'A', '#8C3B3B'),
(2, 'Komputer & Pemrograman', 'B', '#1F5F6B'),
(3, 'Sains',                  'C', '#3D4F8A'),
(4, 'Sejarah',                'D', '#7A5A2B'),
(5, 'Biografi',               'E', '#5B3A6E'),
(6, 'Pengembangan Diri',      'F', '#2F6B4F'),
(7, 'Bahasa & Referensi',     'G', '#565F69');

INSERT INTO buku (id, kategori_id, judul, penulis, penerbit, tahun, isbn, deskripsi, stok_total, stok_tersedia) VALUES
(1, 1, 'Laskar Pelangi', 'Andrea Hirata', 'Bentang Pustaka', 2005, '978-602-9000-01-1',
 'Kisah sepuluh anak dari keluarga sederhana di Belitung yang bersekolah di SD Muhammadiyah dengan fasilitas serba terbatas.', 4, 4),
(2, 1, 'Bumi Manusia', 'Pramoedya Ananta Toer', 'Lentera Dipantara', 1980, '978-602-9000-02-8',
 'Novel pertama Tetralogi Buru tentang Minke, pribumi terpelajar pada masa kolonial Hindia Belanda.', 3, 3),
(3, 1, 'Negeri 5 Menara', 'A. Fuadi', 'Gramedia Pustaka Utama', 2009, '978-602-9000-03-5',
 'Enam santri dari berbagai daerah menimba ilmu di pesantren dan belajar arti man jadda wajada.', 3, 3),
(4, 1, 'Laut Bercerita', 'Leila S. Chudori', 'Kepustakaan Populer Gramedia', 2017, '978-602-9000-04-2',
 'Novel tentang penghilangan paksa aktivis mahasiswa pada 1998 dan keluarga yang menunggu mereka pulang.', 2, 1),
(5, 1, 'Perahu Kertas', 'Dee Lestari', 'Bentang Pustaka', 2009, '978-602-9000-05-9',
 'Kugy dan Keenan mengejar mimpi masing-masing sambil mencari jalan yang saling mempertemukan.', 3, 3),
(6, 1, 'Ronggeng Dukuh Paruk', 'Ahmad Tohari', 'Gramedia Pustaka Utama', 1982, '978-602-9000-06-6',
 'Srintil menjadi ronggeng di sebuah dukuh kecil, di tengah gejolak politik pertengahan 1960-an.', 2, 2),
(7, 1, 'Pulang', 'Leila S. Chudori', 'Kepustakaan Populer Gramedia', 2012, '978-602-9000-07-3',
 'Dimas Suryo, eksil politik di Paris, dan perjalanan batinnya yang bersinggungan dengan peristiwa 1965 dan 1998.', 2, 2),
(8, 2, 'Clean Code', 'Robert C. Martin', 'Prentice Hall', 2008, '978-602-9000-08-0',
 'Panduan menulis kode yang mudah dibaca dan dirawat, lengkap dengan contoh refaktoring.', 3, 3),
(9, 2, 'Eloquent JavaScript', 'Marijn Haverbeke', 'No Starch Press', 2018, '978-602-9000-09-7',
 'Pengantar JavaScript modern, dari dasar bahasa sampai pemrograman di browser dan Node.js.', 2, 2),
(10, 2, 'The Pragmatic Programmer', 'Andrew Hunt & David Thomas', 'Addison-Wesley', 1999, '978-602-9000-10-3',
 'Kumpulan kebiasaan dan teknik praktis untuk menjadi pengembang perangkat lunak yang lebih baik.', 2, 1),
(11, 2, 'Learning PHP, MySQL & JavaScript', 'Robin Nixon', 'O''Reilly Media', 2018, '978-602-9000-11-0',
 'Membangun situs web dinamis dengan PHP, MySQL, JavaScript, dan CSS secara bertahap.', 2, 2),
(12, 2, 'Don''t Make Me Think', 'Steve Krug', 'New Riders', 2014, '978-602-9000-12-7',
 'Prinsip dasar kegunaan situs web agar pengguna tidak perlu berpikir ketika memakainya.', 2, 2),
(13, 3, 'Sejarah Singkat Waktu', 'Stephen Hawking', 'Bantam Books', 1988, '978-602-9000-13-4',
 'Pengantar kosmologi untuk pembaca umum: ruang-waktu, lubang hitam, dan asal-usul alam semesta.', 3, 2),
(14, 3, 'Cosmos', 'Carl Sagan', 'Random House', 1980, '978-602-9000-14-1',
 'Perjalanan lintas sains dan sejarah untuk memahami tempat manusia di alam semesta.', 2, 1),
(15, 3, 'Astrophysics for People in a Hurry', 'Neil deGrasse Tyson', 'W. W. Norton', 2017, '978-602-9000-15-8',
 'Ringkasan astrofisika modern dalam bab-bab pendek untuk pembaca yang sibuk.', 2, 2),
(16, 4, 'Sapiens', 'Yuval Noah Harari', 'Kepustakaan Populer Gramedia', 2017, '978-602-9000-16-5',
 'Riwayat singkat umat manusia, dari kemunculan Homo sapiens sampai dunia modern.', 3, 3),
(17, 4, 'Sejarah Indonesia Modern 1200–2008', 'M. C. Ricklefs', 'Serambi', 2008, '978-602-9000-17-2',
 'Gambaran menyeluruh sejarah Indonesia sejak masuknya Islam hingga era reformasi.', 2, 1),
(18, 4, 'Catatan Seorang Demonstran', 'Soe Hok Gie', 'LP3ES', 1983, '978-602-9000-18-9',
 'Catatan harian Soe Hok Gie tentang kehidupan mahasiswa, politik, dan pergulatan batinnya pada 1960-an.', 2, 2),
(19, 5, 'Habibie & Ainun', 'B. J. Habibie', 'THC Mandiri', 2010, '978-602-9000-19-6',
 'Kisah cinta B. J. Habibie dan Hasri Ainun Besari yang ditulis sendiri oleh Habibie.', 2, 2),
(20, 5, 'Habis Gelap Terbitlah Terang', 'R. A. Kartini', 'Balai Pustaka', 1922, '978-602-9000-20-2',
 'Kumpulan surat R. A. Kartini kepada sahabat-sahabatnya tentang pendidikan dan kedudukan perempuan.', 2, 1),
(21, 6, 'Filosofi Teras', 'Henry Manampiring', 'Kompas', 2018, '978-602-9000-21-9',
 'Pengantar filsafat Stoa untuk mengelola emosi dan menjalani hidup dengan lebih tenang.', 4, 4),
(22, 6, 'Atomic Habits', 'James Clear', 'Gramedia Pustaka Utama', 2019, '978-602-9000-22-6',
 'Cara membangun kebiasaan baik dan meninggalkan yang buruk lewat perubahan kecil yang konsisten.', 4, 4),
(23, 6, 'Sebuah Seni untuk Bersikap Bodo Amat', 'Mark Manson', 'Grasindo', 2018, '978-602-9000-23-3',
 'Pendekatan blak-blakan tentang memilih hal yang benar-benar layak diperjuangkan dalam hidup.', 3, 3),
(24, 7, 'Kamus Besar Bahasa Indonesia Edisi V', 'Badan Pengembangan dan Pembinaan Bahasa', 'Badan Bahasa', 2016, '978-602-9000-24-0',
 'Rujukan resmi kosakata bahasa Indonesia terbitan Badan Bahasa.', 1, 1),
(25, 7, 'Pedoman Umum Ejaan Bahasa Indonesia', 'Badan Pengembangan dan Pembinaan Bahasa', 'Badan Bahasa', 2016, '978-602-9000-25-7',
 'Pedoman penulisan huruf, kata, tanda baca, dan unsur serapan dalam bahasa Indonesia.', 2, 2);

-- Denda = hari terlambat x Rp500 x jumlah buku
INSERT INTO peminjaman (id, anggota_id, petugas_id, tgl_pinjam, tgl_jatuh_tempo, tgl_kembali, status, denda) VALUES
(1,  1,  1, '2026-08-17', '2026-08-24', '2026-08-23', 'dikembalikan', 0),
(2,  2,  1, '2026-08-18', '2026-08-25', '2026-08-30', 'dikembalikan', 2500),
(3,  3,  2, '2026-08-24', '2026-08-31', '2026-08-31', 'dikembalikan', 0),
(4,  4,  1, '2026-09-01', '2026-09-08', '2026-09-12', 'dikembalikan', 2000),
(5,  5,  2, '2026-09-03', '2026-09-10', '2026-09-10', 'dikembalikan', 0),
(6,  6,  1, '2026-09-07', '2026-09-14', '2026-09-20', 'dikembalikan', 3000),
(7,  7,  2, '2026-09-14', '2026-09-21', '2026-09-19', 'dikembalikan', 0),
(8,  8,  1, '2026-09-21', '2026-09-28', '2026-10-03', 'dikembalikan', 2500),
(9,  9,  2, '2026-09-28', '2026-10-05', '2026-10-05', 'dikembalikan', 0),
(10, 10, 1, '2026-10-05', '2026-10-12', '2026-10-14', 'dikembalikan', 1000),
(11, 1,  1, '2026-10-20', '2026-10-27', NULL, 'dipinjam', 0),
(12, 3,  2, '2026-10-22', '2026-10-29', NULL, 'dipinjam', 0),
(13, 5,  1, '2026-10-26', '2026-11-02', NULL, 'dipinjam', 0),
(14, 7,  2, '2026-10-28', '2026-11-04', NULL, 'dipinjam', 0),
(15, 9,  1, '2026-10-29', '2026-11-05', NULL, 'dipinjam', 0);

INSERT INTO detail_peminjaman (peminjaman_id, buku_id, jumlah) VALUES
(1, 1, 1),
(2, 2, 1),
(3, 8, 1), (3, 9, 1),
(4, 12, 1),
(5, 21, 1),
(6, 16, 1),
(7, 5, 1), (7, 6, 1),
(8, 19, 1),
(9, 22, 1),
(10, 3, 1),
(11, 4, 1),
(12, 10, 1),
(13, 13, 1), (13, 14, 1),
(14, 20, 1),
(15, 17, 1);
