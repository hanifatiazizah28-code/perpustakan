<?php
require_once __DIR__ . '/../includes/bootstrap.php';
siapkan_aksi('petugas', 'views/admin/buku.php');

$id = (int) ($_POST['id'] ?? 0);
$formUrl = 'views/admin/buku_form.php' . ($id ? '?id=' . $id : '');

$d = [
    'judul'       => trim((string) ($_POST['judul'] ?? '')),
    'penulis'     => trim((string) ($_POST['penulis'] ?? '')),
    'penerbit'    => trim((string) ($_POST['penerbit'] ?? '')),
    'tahun'       => trim((string) ($_POST['tahun'] ?? '')),
    'isbn'        => trim((string) ($_POST['isbn'] ?? '')),
    'kategori_id' => (int) ($_POST['kategori_id'] ?? 0),
    'stok_total'  => (int) ($_POST['stok_total'] ?? 0),
    'deskripsi'   => trim((string) ($_POST['deskripsi'] ?? '')),
];

$galat = [];
if ($d['judul'] === '' || mb_strlen($d['judul']) > 200) {
    $galat[] = 'Judul wajib diisi (maksimal 200 karakter).';
}
if ($d['penulis'] === '' || mb_strlen($d['penulis']) > 120) {
    $galat[] = 'Penulis wajib diisi (maksimal 120 karakter).';
}
if ($d['tahun'] !== '' && (!ctype_digit($d['tahun']) || (int) $d['tahun'] < 1800 || (int) $d['tahun'] > (int) date('Y') + 1)) {
    $galat[] = 'Tahun terbit tidak valid.';
}
if ($d['isbn'] !== '' && !preg_match('/^[0-9Xx\-]{1,20}$/', $d['isbn'])) {
    $galat[] = 'ISBN hanya boleh berisi angka, tanda hubung, dan huruf X.';
}
if ($d['stok_total'] < 1 || $d['stok_total'] > 999) {
    $galat[] = 'Jumlah eksemplar harus antara 1 dan 999.';
}
$st = $pdo->prepare('SELECT COUNT(*) FROM kategori WHERE id = :id');
$st->execute([':id' => $d['kategori_id']]);
if ((int) $st->fetchColumn() === 0) {
    $galat[] = 'Pilih kategori yang tersedia.';
}

if ($galat) {
    simpan_input_lama($_POST);
    flash('error', implode(' ', $galat));
    redirect($formUrl);
}

$tahun = $d['tahun'] === '' ? null : (int) $d['tahun'];
$isbn = $d['isbn'] === '' ? null : $d['isbn'];
$penerbit = $d['penerbit'] === '' ? null : $d['penerbit'];

try {
    if ($id > 0) {
        $pdo->beginTransaction();
        $st = $pdo->prepare('SELECT stok_total, stok_tersedia FROM buku WHERE id = :id FOR UPDATE');
        $st->execute([':id' => $id]);
        $lama = $st->fetch();
        if (!$lama) {
            $pdo->rollBack();
            flash('error', 'Buku tidak ditemukan.');
            redirect('views/admin/buku.php');
        }
        $dipinjam = (int) $lama['stok_total'] - (int) $lama['stok_tersedia'];
        if ($d['stok_total'] < $dipinjam) {
            $pdo->rollBack();
            simpan_input_lama($_POST);
            flash('error', "Jumlah eksemplar tidak boleh di bawah $dipinjam karena sebanyak itu sedang dipinjam.");
            redirect($formUrl);
        }
        $st = $pdo->prepare(
            'UPDATE buku SET kategori_id = :kategori_id, judul = :judul, penulis = :penulis, penerbit = :penerbit,
                    tahun = :tahun, isbn = :isbn, deskripsi = :deskripsi,
                    stok_total = :stok_total, stok_tersedia = :stok_tersedia
             WHERE id = :id'
        );
        $st->execute([
            ':kategori_id'   => $d['kategori_id'],
            ':judul'         => $d['judul'],
            ':penulis'       => $d['penulis'],
            ':penerbit'      => $penerbit,
            ':tahun'         => $tahun,
            ':isbn'          => $isbn,
            ':deskripsi'     => $d['deskripsi'],
            ':stok_total'    => $d['stok_total'],
            ':stok_tersedia' => $d['stok_total'] - $dipinjam,
            ':id'            => $id,
        ]);
        $pdo->commit();
        flash('ok', 'Perubahan buku disimpan.');
    } else {
        $st = $pdo->prepare(
            'INSERT INTO buku (kategori_id, judul, penulis, penerbit, tahun, isbn, deskripsi, stok_total, stok_tersedia)
             VALUES (:kategori_id, :judul, :penulis, :penerbit, :tahun, :isbn, :deskripsi, :stok_total, :stok_tersedia)'
        );
        $st->execute([
            ':kategori_id'   => $d['kategori_id'],
            ':judul'         => $d['judul'],
            ':penulis'       => $d['penulis'],
            ':penerbit'      => $penerbit,
            ':tahun'         => $tahun,
            ':isbn'          => $isbn,
            ':deskripsi'     => $d['deskripsi'],
            ':stok_total'    => $d['stok_total'],
            ':stok_tersedia' => $d['stok_total'],
        ]);
        flash('ok', 'Buku "' . $d['judul'] . '" ditambahkan.');
    }
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('buku_simpan: ' . $e->getMessage());
    simpan_input_lama($_POST);
    flash('error', 'Buku belum tersimpan karena terjadi kesalahan pada database. Coba lagi.');
    redirect($formUrl);
}
redirect('views/admin/buku.php');
