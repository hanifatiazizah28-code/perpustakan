<?php
/**
 * Pengaturan umum aplikasi.
 * Ubah nilai di sini tanpa menyentuh file lain.
 */
date_default_timezone_set('Asia/Jakarta');

const NAMA_APLIKASI = 'ONEDEK Smart Library';
const NAMA_SEKOLAH = 'SMKN 1 Depok';
const TARIF_DENDA_PER_HARI  = 500;  // rupiah per buku per hari terlambat
const LAMA_PINJAM_DEFAULT   = 7;    // hari
const LAMA_PINJAM_MAKS      = 14;   // hari
const MAKS_BUKU_PER_ANGGOTA = 3;    // buku yang boleh dipinjam bersamaan
const DATA_PER_HALAMAN      = 10;   // baris tabel per halaman
const BUKU_PER_MUAT         = 12;   // buku per tarikan di katalog

/**
 * Alamat dasar aplikasi, dihitung otomatis dari lokasi folder proyek
 * terhadap document root (contoh: /perpustakaan). Jika aplikasi dipasang
 * di akar domain nilainya kosong.
 */
$docRoot = rtrim(str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
$appDir  = str_replace('\\', '/', (string) realpath(__DIR__ . '/..'));
define('BASE_URL', ($docRoot !== '' && str_starts_with($appDir, $docRoot)) ? substr($appDir, strlen($docRoot)) : '');
unset($docRoot, $appDir);

/** Pilihan warna sampul untuk kategori (cukup gelap agar teks putih terbaca). */
const PALET_SAMPUL = [
    '#8C3B3B' => 'Merah bata',
    '#7A5A2B' => 'Cokelat',
    '#2F6B4F' => 'Hijau',
    '#1F5F6B' => 'Teal',
    '#3D4F8A' => 'Biru indigo',
    '#5B3A6E' => 'Ungu tua',
    '#565F69' => 'Abu-abu',
    '#2B2F36' => 'Arang',
];
