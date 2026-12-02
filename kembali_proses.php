<?php
/**
 * Proses pengembalian: hitung denda, tambah stok buku, tutup transaksi.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
siapkan_aksi('petugas', 'views/admin/peminjaman.php');

$id = (int) ($_POST['id'] ?? 0);

try {
    $pdo->beginTransaction();

    $st = $pdo->prepare("SELECT id, tgl_jatuh_tempo FROM peminjaman WHERE id = :id AND status = 'dipinjam' FOR UPDATE");
    $st->execute([':id' => $id]);
    $pinjam = $st->fetch();
    if (!$pinjam) {
        $pdo->rollBack();
        flash('error', 'Transaksi tidak ditemukan atau sudah dikembalikan.');
        redirect('views/admin/peminjaman.php');
    }

    $st = $pdo->prepare('SELECT buku_id, jumlah FROM detail_peminjaman WHERE peminjaman_id = :id');
    $st->execute([':id' => $id]);
    $detail = $st->fetchAll();

    $jumlahBuku = 0;
    $tambahStok = $pdo->prepare('UPDATE buku SET stok_tersedia = stok_tersedia + :jumlah WHERE id = :id');
    foreach ($detail as $d) {
        $tambahStok->execute([':jumlah' => (int) $d['jumlah'], ':id' => (int) $d['buku_id']]);
        $jumlahBuku += (int) $d['jumlah'];
    }

    $tglKembali = hari_ini();
    $hit = hitung_denda($pinjam['tgl_jatuh_tempo'], $tglKembali, $jumlahBuku);

    $st = $pdo->prepare(
        "UPDATE peminjaman SET tgl_kembali = :kembali, status = 'dikembalikan', denda = :denda WHERE id = :id"
    );
    $st->execute([':kembali' => $tglKembali, ':denda' => $hit['denda'], ':id' => $id]);

    $pdo->commit();

    $pesan = kode_peminjaman($id) . ' dikembalikan.';
    $pesan .= $hit['denda'] > 0
        ? ' Terlambat ' . $hit['hari'] . ' hari, denda ' . rupiah($hit['denda']) . '.'
        : ' Tepat waktu, tidak ada denda.';
    flash('ok', $pesan);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('kembali_proses: ' . $e->getMessage());
    flash('error', 'Pengembalian belum tersimpan karena terjadi kesalahan pada database. Coba lagi.');
}
redirect('views/admin/peminjaman.php');
