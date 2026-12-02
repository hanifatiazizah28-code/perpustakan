<?php
require_once __DIR__ . '/../includes/bootstrap.php';
siapkan_aksi('petugas', 'views/admin/peminjaman.php');
$id = (int) ($_POST['id'] ?? 0);
$st = $pdo->prepare("UPDATE permintaan_pinjam SET status = 'ditolak', diproses_pada = NOW(), petugas_id = :petugas WHERE id = :id AND status = 'menunggu'");
$st->execute([':petugas' => pengguna()['id'], ':id' => $id]);
flash($st->rowCount() ? 'ok' : 'info', $st->rowCount() ? 'Pengajuan berhasil ditolak.' : 'Pengajuan tidak ditemukan atau sudah diproses.');
redirect('views/admin/peminjaman.php');
