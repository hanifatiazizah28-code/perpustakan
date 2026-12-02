# Pustaka Sekolah

Sistem Manajemen Perpustakaan & E-Catalog Buku Digital (Capstone PAS Pemrograman Web, Opsi B).
Stack: HTML5, CSS3, JavaScript native (fetch/AJAX), PHP native (PDO), MySQL/MariaDB.

## Cara menjalankan (XAMPP / Laragon)

1. Salin folder `perpustakaan` ke `htdocs` (XAMPP) atau `www` (Laragon).
2. Nyalakan Apache dan MySQL.
3. Buka phpMyAdmin, pilih tab **Import**, impor `database/database.sql`.
   Database `perpustakaan_sekolah` dibuat otomatis beserta data contoh.
4. Jika MySQL Anda memakai kata sandi, ubah `DB_USER` dan `DB_PASS` di `config/koneksi.php`.
5. Buka `http://localhost/perpustakaan/`.

Kebutuhan: PHP 8.0 atau lebih baru, MySQL 5.7+ atau MariaDB 10.3+.
Tanpa XAMPP juga bisa: jalankan `php -S localhost:8000` dari folder proyek.

## Akun contoh

| Role    | Username                                                         | Kata sandi  |
|---------|------------------------------------------------------------------|-------------|
| Petugas | `petugas1`, `petugas2`                                           | `petugas123` |
| Anggota | `aditya`, `binar`, `citra`, `dimas`, `eka`, `fajar`, `gita`, `hafiz`, `intan` | `siswa123`  |

Akun `joko` berstatus nonaktif (untuk menguji penolakan login).
Pada data contoh, `aditya` dan `citra` punya buku terlambat sehingga belum bisa meminjam lagi.

## Pengaturan

Semua ada di `config/app.php`: nama sekolah (tampil di kop laporan), tarif denda per hari,
lama pinjam, batas buku per anggota, dan jumlah data per halaman.

## Struktur folder

```
config/      app.php (pengaturan), koneksi.php (PDO)
includes/    bootstrap, helpers, auth (session + guard), query peminjaman, header, footer
views/       halaman tampilan  (admin/ untuk petugas, anggota/, katalog.php bersama)
actions/     proses form dan endpoint JSON (simpan, hapus, pinjam, kembali, api_buku)
assets/      css/style.css, js/ (app, katalog, peminjaman, kategori, laporan)
database/    database.sql (skema, FK, data contoh)
login.php, logout.php, index.php
```

## Pemenuhan spesifikasi jobsheet

| Spesifikasi                                   | Letaknya |
|-----------------------------------------------|----------|
| Struktur modular config/assets/views/actions  | seluruh folder |
| Login multi-role, `session_start()`, guard    | `includes/auth.php`, `login.php` |
| `password_hash()` / `password_verify()`       | `login.php`, `actions/anggota_simpan.php` |
| Validasi server dan error handling            | semua file di `actions/` (try/catch PDO, validasi input) |
| 4-5 tabel dengan FK                           | `database/database.sql` (6 tabel) |
| INNER JOIN, GROUP BY, WHERE                   | `includes/peminjaman.php`, `views/admin/laporan.php`, `views/admin/dashboard.php` |
| Stok otomatis dan integritas transaksi        | `actions/pinjam_simpan.php`, `actions/kembali_proses.php` (transaksi database) |
| Live search + filter kategori AJAX            | `views/katalog.php`, `assets/js/katalog.js`, `actions/api_buku.php` |
| Validasi form JavaScript native               | `assets/js/app.js` (atribut `data-validasi`) |
| Modal popup dan kalkulasi otomatis            | modal pengembalian dan kategori, `assets/js/peminjaman.js` |
| Laporan dengan filter periode dan cetak       | `views/admin/laporan.php` (Print CSS, tombol Cetak, simpan sebagai PDF dari dialog cetak) |
| UI responsif                                  | `assets/css/style.css` |

Keamanan tambahan: prepared statement di semua query, `htmlspecialchars` untuk semua keluaran,
token CSRF di setiap form POST, penghapusan dan perubahan data hanya lewat POST.

## Aturan bisnis

- Denda = hari terlambat x Rp500 x jumlah buku.
- Maksimal 3 buku per anggota pada saat yang sama.
- Anggota yang masih punya buku terlambat tidak bisa meminjam lagi.
- Anggota nonaktif tidak bisa login dan tidak muncul di form peminjaman.
- Buku atau anggota yang punya riwayat peminjaman tidak bisa dihapus.

## Lembar pengujian Blackbox (isi kolom status setelah Anda mencoba sendiri)

| No | Modul | Skenario | Hasil yang diharapkan | Status |
|----|-------|----------|-----------------------|--------|
| 1  | Login | Password salah | Muncul pesan "Username atau kata sandi salah." | |
| 2  | Login | Login sebagai `joko` (nonaktif) | Ditolak, ada pesan akun nonaktif | |
| 3  | Validasi JS | Klik Simpan pada form buku yang kosong | Submit tertahan, fokus ke kolom kosong pertama | |
| 4  | Logic bisnis | Pinjam buku "Laut Bercerita" (stok tersedia 1) dua kali berturut-turut | Percobaan kedua ditolak karena stok habis | |
| 5  | Logic bisnis | Pilih lebih dari 3 buku untuk satu anggota | Ditolak (JS dan server) | |
| 6  | Logic bisnis | Pinjam atas nama `aditya` (punya buku terlambat) | Ditolak dengan pesan buku terlambat | |
| 7  | Pengembalian | Catat kembali transaksi PJ-0011 | Denda terhitung sesuai hari terlambat, stok bertambah 1 | |
| 8  | Session | Buka `/views/admin/dashboard.php` tanpa login | Diarahkan ke `login.php` | |
| 9  | Hak akses | Login sebagai anggota lalu buka URL halaman petugas | Ditolak dan diarahkan ke katalog | |
| 10 | Katalog | Ketik "tohari" lalu pilih kategori | Daftar berubah tanpa reload halaman | |
| 11 | Laporan | Ubah rentang tanggal lalu klik Tampilkan | Ringkasan, rekap bulanan, dan rincian ikut berubah | |
| 12 | Hapus data | Hapus buku yang sudah pernah dipinjam | Ditolak dengan penjelasan | |

Catatan: judul, penulis, dan penerbit pada data contoh adalah buku sungguhan, tetapi nomor ISBN-nya hanya contoh.
