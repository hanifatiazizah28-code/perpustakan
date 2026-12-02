<?php
/**
 * Proses peminjaman. Semua perubahan stok dan pembuatan transaksi
 * dijalankan dalam satu transaksi database agar datanya selalu konsisten.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
siapkan_aksi('petugas', 'views/admin/peminjaman.php');

$formUrl = 'views/admin/peminjaman_baru.php';

$anggotaId = (int) ($_POST['anggota_id'] ?? 0);
$lama      = (int) ($_POST['lama'] ?? 0);
$bukuIds   = array_values(array_unique(array_filter(
    array_map('intval', (array) ($_POST['buku_id'] ?? [])),
    static fn (int $v): bool => $v > 0
)));

function gagal_pinjam(string $pesan): void
{
    simpan_input_lama($_POST);
    flash('error', $pesan);
    redirect('views/admin/peminjaman_baru.php');
}

if ($lama < 1 || $lama > LAMA_PINJAM_MAKS) {
    gagal_pinjam('Lama pinjam harus antara 1 dan ' . LAMA_PINJAM_MAKS . ' hari.');
}
if (!$bukuIds) {
    gagal_pinjam('Pilih minimal satu buku.');
}

$st = $pdo->prepare(
    "SELECT a.id, u.nama FROM anggota a INNER JOIN users u ON u.id = a.user_id
     WHERE a.id = :id AND a.status = 'aktif'"
);
$st->execute([':id' => $anggotaId]);
$anggota = $st->fetch();
if (!$anggota) {
    gagal_pinjam('Anggota tidak ditemukan atau berstatus nonaktif.');
}

if (pinjaman_terlambat_anggota($pdo, $anggotaId) > 0) {
    gagal_pinjam($anggota['nama'] . ' masih punya buku terlambat. Selesaikan pengembaliannya dulu.');
}

$sudahDipinjam = buku_sedang_dipinjam($pdo, $anggotaId);
if ($sudahDipinjam + count($bukuIds) > MAKS_BUKU_PER_ANGGOTA) {
    $sisa = max(0, MAKS_BUKU_PER_ANGGOTA - $sudahDipinjam);
    gagal_pinjam($anggota['nama'] . ' sedang meminjam ' . $sudahDipinjam . ' buku. Batas ' . MAKS_BUKU_PER_ANGGOTA . ' buku, jadi hanya bisa menambah ' . $sisa . ' lagi.');
}

$tglPinjam = hari_ini();
$jatuhTempo = date('Y-m-d', strtotime($tglPinjam . ' +' . $lama . ' days'));

try {
    $pdo->beginTransaction();

    $st = $pdo->prepare(
        "INSERT INTO peminjaman (anggota_id, petugas_id, tgl_pinjam, tgl_jatuh_tempo, status, denda)
         VALUES (:anggota, :petugas, :pinjam, :jatuh_tempo, 'dipinjam', 0)"
    );
    $st->execute([
        ':anggota'     => $anggotaId,
        ':petugas'     => pengguna()['id'],
        ':pinjam'      => $tglPinjam,
        ':jatuh_tempo' => $jatuhTempo,
    ]);
    $peminjamanId = (int) $pdo->lastInsertId();

    $kurangiStok = $pdo->prepare('UPDATE buku SET stok_tersedia = stok_tersedia - 1 WHERE id = :id AND stok_tersedia > 0');
    $tambahDetail = $pdo->prepare('INSERT INTO detail_peminjaman (peminjaman_id, buku_id, jumlah) VALUES (:p, :b, 1)');
    $cariJudul = $pdo->prepare('SELECT judul FROM buku WHERE id = :id');

    foreach ($bukuIds as $bukuId) {
        $kurangiStok->execute([':id' => $bukuId]);
        if ($kurangiStok->rowCount() !== 1) {
            $cariJudul->execute([':id' => $bukuId]);
            $judulBuku = $cariJudul->fetchColumn();
            $pdo->rollBack();
            gagal_pinjam($judulBuku === false
                ? 'Ada buku yang tidak ditemukan di katalog.'
                : 'Stok buku "' . $judulBuku . '" sudah habis. Pilih buku lain.');
        }
        $tambahDetail->execute([':p' => $peminjamanId, ':b' => $bukuId]);
    }

    $pdo->commit();
    flash('ok', 'Peminjaman ' . kode_peminjaman($peminjamanId) . ' atas nama ' . $anggota['nama'] . ' dicatat. Jatuh tempo ' . tanggal($jatuhTempo) . '.');
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('pinjam_simpan: ' . $e->getMessage());
    gagal_pinjam('Peminjaman belum tersimpan karena terjadi kesalahan pada database. Coba lagi.');
}
redirect('views/admin/peminjaman.php');
