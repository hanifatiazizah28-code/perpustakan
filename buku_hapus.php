<?php
require_once __DIR__ . '/../includes/bootstrap.php';
siapkan_aksi('petugas', 'views/admin/buku.php');

$id = (int) ($_POST['id'] ?? 0);

$st = $pdo->prepare('SELECT COUNT(*) FROM detail_peminjaman WHERE buku_id = :id');
$st->execute([':id' => $id]);
if ((int) $st->fetchColumn() > 0) {
    flash('error', 'Buku ini punya riwayat peminjaman, jadi tidak bisa dihapus. Kurangi jumlah eksemplarnya jika sudah tidak dipakai.');
    redirect('views/admin/buku.php');
}

try {
    $st = $pdo->prepare('DELETE FROM buku WHERE id = :id');
    $st->execute([':id' => $id]);
    flash($st->rowCount() ? 'ok' : 'error', $st->rowCount() ? 'Buku dihapus.' : 'Buku tidak ditemukan.');
} catch (PDOException $e) {
    error_log('buku_hapus: ' . $e->getMessage());
    flash('error', 'Buku tidak bisa dihapus saat ini.');
}
redirect('views/admin/buku.php');
