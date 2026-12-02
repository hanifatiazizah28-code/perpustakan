<?php
require_once __DIR__ . '/../includes/bootstrap.php';
siapkan_aksi('petugas', 'views/admin/anggota.php');

$id = (int) ($_POST['id'] ?? 0);

$st = $pdo->prepare('SELECT user_id FROM anggota WHERE id = :id');
$st->execute([':id' => $id]);
$userId = $st->fetchColumn();
if ($userId === false) {
    flash('error', 'Anggota tidak ditemukan.');
    redirect('views/admin/anggota.php');
}

$st = $pdo->prepare('SELECT COUNT(*) FROM peminjaman WHERE anggota_id = :id');
$st->execute([':id' => $id]);
if ((int) $st->fetchColumn() > 0) {
    flash('error', 'Anggota ini punya riwayat peminjaman, jadi tidak bisa dihapus. Ubah statusnya menjadi nonaktif.');
    redirect('views/admin/anggota.php');
}

try {
    // Menghapus akun users otomatis menghapus baris anggota (ON DELETE CASCADE).
    $st = $pdo->prepare("DELETE FROM users WHERE id = :uid AND role = 'anggota'");
    $st->execute([':uid' => $userId]);
    flash('ok', 'Anggota dihapus.');
} catch (PDOException $e) {
    error_log('anggota_hapus: ' . $e->getMessage());
    flash('error', 'Anggota tidak bisa dihapus saat ini.');
}
redirect('views/admin/anggota.php');
