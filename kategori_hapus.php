<?php
require_once __DIR__ . '/../includes/bootstrap.php';
siapkan_aksi('petugas', 'views/admin/kategori.php');

$id = (int) ($_POST['id'] ?? 0);

$st = $pdo->prepare('SELECT COUNT(*) FROM buku WHERE kategori_id = :id');
$st->execute([':id' => $id]);
if ((int) $st->fetchColumn() > 0) {
    flash('error', 'Kategori ini masih berisi buku. Pindahkan bukunya ke kategori lain dulu.');
    redirect('views/admin/kategori.php');
}

try {
    $st = $pdo->prepare('DELETE FROM kategori WHERE id = :id');
    $st->execute([':id' => $id]);
    flash($st->rowCount() ? 'ok' : 'error', $st->rowCount() ? 'Kategori dihapus.' : 'Kategori tidak ditemukan.');
} catch (PDOException $e) {
    error_log('kategori_hapus: ' . $e->getMessage());
    flash('error', 'Kategori tidak bisa dihapus saat ini.');
}
redirect('views/admin/kategori.php');
