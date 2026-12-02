lama<?php
require_once __DIR__ . '/../includes/bootstrap.php';
siapkan_aksi('anggota', 'views/katalog.php');
$anggotaId = (int) (pengguna()['anggota_id'] ?? 0);
$bukuId = (int) ($_POST['buku_id'] ?? 0);
$lama = (int) ($_POST['lama'] ?? LAMA_PINJAM_DEFAULT);

if ($anggotaId < 1 || $bukuId < 1 || $lama < 1 || $lama > LAMA_PINJAM_MAKS) {
    flash('error', 'Data pengajuan tidak valid. Silakan coba lagi.');
    redirect('views/katalog.php');
}
$st = $pdo->prepare('SELECT id, judul, stok_tersedia FROM buku WHERE id = :id');
$st->execute([':id' => $bukuId]);
$buku = $st->fetch();
if (!$buku || (int) $buku['stok_tersedia'] < 1) {
    flash('error', 'Maaf, buku tersebut sedang tidak tersedia.');
    redirect('views/katalog.php');
}
$st = $pdo->prepare("SELECT COUNT(*) FROM permintaan_pinjam WHERE anggota_id = :a AND buku_id = :b AND status = 'menunggu'");
$st->execute([':a' => $anggotaId, ':b' => $bukuId]);
if ((int) $st->fetchColumn() > 0) {
    flash('info', 'Kamu sudah mengajukan buku ini dan masih menunggu pemeriksaan Petugas.');
} else {
    $st = $pdo->prepare("INSERT INTO permintaan_pinjam (anggota_id, buku_id, lama) VALUES (:a, :b, :lama)");
    $st->execute([':a' => $anggotaId, ':b' => $bukuId, ':lama' => $lama]);
    flash('ok', 'Pengajuan untuk buku “' . $buku['judul'] . '” berhasil dikirim. Tunggu persetujuan Petugas.');
}
redirect('views/katalog.php');
