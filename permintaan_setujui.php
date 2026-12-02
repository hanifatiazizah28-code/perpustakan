<?php
require_once __DIR__ . '/../includes/bootstrap.php';
siapkan_aksi('petugas', 'views/admin/peminjaman.php');
$id = (int) ($_POST['id'] ?? 0);
try {
    $pdo->beginTransaction();
    $st = $pdo->prepare("SELECT pp.*, a.status AS status_anggota FROM permintaan_pinjam pp INNER JOIN anggota a ON a.id = pp.anggota_id WHERE pp.id = :id AND pp.status = 'menunggu' FOR UPDATE");
    $st->execute([':id' => $id]);
    $req = $st->fetch();
    if (!$req || $req['status_anggota'] !== 'aktif') {
        throw new RuntimeException('Pengajuan tidak ditemukan atau anggota tidak aktif.');
    }
    if (pinjaman_terlambat_anggota($pdo, (int) $req['anggota_id']) > 0) {
        throw new RuntimeException('Anggota masih memiliki pinjaman terlambat.');
    }
    $sedang = buku_sedang_dipinjam($pdo, (int) $req['anggota_id']);
    if ($sedang >= MAKS_BUKU_PER_ANGGOTA) {
        throw new RuntimeException('Batas jumlah buku yang dipinjam anggota sudah tercapai.');
    }
    $st = $pdo->prepare('UPDATE buku SET stok_tersedia = stok_tersedia - 1 WHERE id = :id AND stok_tersedia > 0');
    $st->execute([':id' => $req['buku_id']]);
    if ($st->rowCount() !== 1) throw new RuntimeException('Stok buku sudah habis.');
    $tgl = hari_ini();
    $tempo = date('Y-m-d', strtotime($tgl . ' +' . (int) $req['lama'] . ' days'));
    $st = $pdo->prepare("INSERT INTO peminjaman (anggota_id, petugas_id, tgl_pinjam, tgl_jatuh_tempo, status, denda) VALUES (:a, :p, :tgl, :tempo, 'dipinjam', 0)");
    $st->execute([':a' => $req['anggota_id'], ':p' => pengguna()['id'], ':tgl' => $tgl, ':tempo' => $tempo]);
    $pinjamId = (int) $pdo->lastInsertId();
    $st = $pdo->prepare('INSERT INTO detail_peminjaman (peminjaman_id, buku_id, jumlah) VALUES (:p, :b, 1)');
    $st->execute([':p' => $pinjamId, ':b' => $req['buku_id']]);
    $st = $pdo->prepare("UPDATE permintaan_pinjam SET status = 'disetujui', diproses_pada = NOW(), petugas_id = :petugas WHERE id = :id");
    $st->execute([':petugas' => pengguna()['id'], ':id' => $id]);
    $pdo->commit();
    flash('ok', 'Pengajuan disetujui dan peminjaman resmi sudah dicatat.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash('error', $e->getMessage());
}
redirect('views/admin/peminjaman.php');
