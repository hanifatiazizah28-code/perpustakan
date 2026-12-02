<?php
require_once __DIR__ . '/../includes/bootstrap.php';
siapkan_aksi('petugas', 'views/admin/kategori.php');

$id    = (int) ($_POST['id'] ?? 0);
$nama  = trim((string) ($_POST['nama_kategori'] ?? ''));
$rak   = strtoupper(trim((string) ($_POST['kode_rak'] ?? '')));
$warna = strtoupper((string) ($_POST['warna'] ?? ''));

$galat = [];
if ($nama === '' || mb_strlen($nama) > 60) {
    $galat[] = 'Nama kategori wajib diisi (maksimal 60 karakter).';
}
if (!preg_match('/^[A-Z0-9]{1,5}$/', $rak)) {
    $galat[] = 'Kode rak berisi 1 sampai 5 huruf atau angka.';
}
if (!array_key_exists($warna, PALET_SAMPUL)) {
    $galat[] = 'Pilih salah satu warna sampul yang tersedia.';
}
if ($galat) {
    flash('error', implode(' ', $galat));
    redirect('views/admin/kategori.php');
}

try {
    if ($id > 0) {
        $st = $pdo->prepare('UPDATE kategori SET nama_kategori = :nama, kode_rak = :rak, warna = :warna WHERE id = :id');
        $st->execute([':nama' => $nama, ':rak' => $rak, ':warna' => $warna, ':id' => $id]);
        flash('ok', 'Kategori diperbarui.');
    } else {
        $st = $pdo->prepare('INSERT INTO kategori (nama_kategori, kode_rak, warna) VALUES (:nama, :rak, :warna)');
        $st->execute([':nama' => $nama, ':rak' => $rak, ':warna' => $warna]);
        flash('ok', 'Kategori "' . $nama . '" ditambahkan.');
    }
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        flash('error', 'Nama kategori atau kode rak itu sudah dipakai kategori lain.');
    } else {
        error_log('kategori_simpan: ' . $e->getMessage());
        flash('error', 'Kategori belum tersimpan karena terjadi kesalahan pada database.');
    }
}
redirect('views/admin/kategori.php');
