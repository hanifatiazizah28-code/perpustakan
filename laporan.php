<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
wajib_role('petugas');

$hariIni = hari_ini();
$dari = (string) ($_GET['dari'] ?? date('Y-m-01'));
$sampai = (string) ($_GET['sampai'] ?? $hariIni);

$galatFilter = '';
if (!tanggal_valid($dari) || !tanggal_valid($sampai)) {
    $galatFilter = 'Format tanggal tidak valid. Tanggal ditampilkan untuk bulan ini.';
    $dari = date('Y-m-01');
    $sampai = $hariIni;
} elseif ($dari > $sampai) {
    $galatFilter = 'Tanggal awal tidak boleh setelah tanggal akhir. Kedua tanggal ditukar.';
    [$dari, $sampai] = [$sampai, $dari];
}
$rentang = [':dari' => $dari, ':sampai' => $sampai];

// Ringkasan keseluruhan periode
$st = $pdo->prepare(
    "SELECT COUNT(*) AS transaksi,
            COALESCE(SUM(x.jml), 0) AS buku,
            COALESCE(SUM(p.status = 'dikembalikan'), 0) AS selesai,
            COALESCE(SUM(p.status = 'dipinjam'), 0) AS berjalan,
            COALESCE(SUM(p.denda), 0) AS denda
     FROM peminjaman p
     INNER JOIN (SELECT peminjaman_id, SUM(jumlah) AS jml FROM detail_peminjaman GROUP BY peminjaman_id) x
             ON x.peminjaman_id = p.id
     WHERE p.tgl_pinjam BETWEEN :dari AND :sampai"
);
$st->execute($rentang);
$ringkas = $st->fetch();

// Rekap per bulan
$st = $pdo->prepare(
    "SELECT DATE_FORMAT(p.tgl_pinjam, '%Y-%m') AS bulan,
            COUNT(*) AS transaksi,
            SUM(x.jml) AS buku,
            SUM(p.denda) AS denda
     FROM peminjaman p
     INNER JOIN (SELECT peminjaman_id, SUM(jumlah) AS jml FROM detail_peminjaman GROUP BY peminjaman_id) x
             ON x.peminjaman_id = p.id
     WHERE p.tgl_pinjam BETWEEN :dari AND :sampai
     GROUP BY DATE_FORMAT(p.tgl_pinjam, '%Y-%m')
     ORDER BY bulan ASC"
);
$st->execute($rentang);
$perBulan = $st->fetchAll();

// Buku paling sering dipinjam
$st = $pdo->prepare(
    "SELECT b.judul, b.penulis, k.nama_kategori, SUM(d.jumlah) AS kali
     FROM detail_peminjaman d
     INNER JOIN peminjaman p ON p.id = d.peminjaman_id
     INNER JOIN buku b ON b.id = d.buku_id
     INNER JOIN kategori k ON k.id = b.kategori_id
     WHERE p.tgl_pinjam BETWEEN :dari AND :sampai
     GROUP BY b.id, b.judul, b.penulis, k.nama_kategori
     ORDER BY kali DESC, b.judul ASC
     LIMIT 5"
);
$st->execute($rentang);
$terpopuler = $st->fetchAll();

// Rincian transaksi
$rincian = daftar_peminjaman($pdo, ['dari' => $dari, 'sampai' => $sampai], 0, 0, 'tanggal');

$judul = 'Laporan';
$menuAktif = 'laporan';
$skrip = ['laporan.js'];
require __DIR__ . '/../../includes/header.php';
?>
<div class="kop-cetak">
    <strong><?= e(NAMA_SEKOLAH) ?></strong>
    <div>Laporan perpustakaan, periode <?= e(tanggal($dari)) ?> sampai <?= e(tanggal($sampai)) ?></div>
    <div>Dicetak <?= e(tanggal($hariIni)) ?></div>
</div>

<div class="kepala-halaman tidak-cetak">
    <div>
        <h1>Laporan</h1>
        <p class="muted">Rekap peminjaman dan denda untuk periode yang dipilih.</p>
    </div>
    <button type="button" class="tombol" id="cetak-laporan">Cetak laporan</button>
</div>

<form class="bilah-filter tidak-cetak" method="get" data-validasi>
    <div class="field">
        <label for="dari">Dari tanggal</label>
        <input type="date" id="dari" name="dari" value="<?= e($dari) ?>" required>
    </div>
    <div class="field">
        <label for="sampai">Sampai tanggal</label>
        <input type="date" id="sampai" name="sampai" value="<?= e($sampai) ?>" required>
    </div>
    <button type="submit" class="tombol tombol-garis">Tampilkan</button>
</form>
<?php if ($galatFilter !== ''): ?>
    <div class="pesan pesan-info tidak-cetak"><?= e($galatFilter) ?></div>
<?php endif; ?>

<div class="ringkasan">
    <div class="ringkasan-sel"><strong><?= (int) $ringkas['transaksi'] ?></strong><span>transaksi</span></div>
    <div class="ringkasan-sel"><strong><?= (int) $ringkas['buku'] ?></strong><span>buku dipinjam</span></div>
    <div class="ringkasan-sel"><strong><?= (int) $ringkas['selesai'] ?> / <?= (int) $ringkas['berjalan'] ?></strong><span>kembali / belum kembali</span></div>
    <div class="ringkasan-sel"><strong><?= e(rupiah($ringkas['denda'])) ?></strong><span>denda tercatat</span></div>
</div>

<div class="dua-kolom">
    <section class="panel">
        <div class="panel-kepala"><h2>Rekap per bulan</h2></div>
        <?php if (!$perBulan): ?>
            <p class="kosong">Tidak ada transaksi pada periode ini.</p>
        <?php else: ?>
            <table class="tabel">
                <thead><tr><th>Bulan</th><th class="angka">Transaksi</th><th class="angka">Buku</th><th class="angka">Denda</th></tr></thead>
                <tbody>
                <?php foreach ($perBulan as $b): ?>
                    <tr>
                        <td><?= e(nama_bulan($b['bulan'])) ?></td>
                        <td class="angka"><?= (int) $b['transaksi'] ?></td>
                        <td class="angka"><?= (int) $b['buku'] ?></td>
                        <td class="angka"><?= e(rupiah($b['denda'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>

    <section class="panel">
        <div class="panel-kepala"><h2>Buku paling sering dipinjam</h2></div>
        <?php if (!$terpopuler): ?>
            <p class="kosong">Belum ada data pada periode ini.</p>
        <?php else: ?>
            <ol class="daftar-peringkat">
                <?php foreach ($terpopuler as $b): ?>
                    <li>
                        <span><?= e($b['judul']) ?><span class="sub"><?= e($b['penulis']) ?>, <?= e($b['nama_kategori']) ?></span></span>
                        <span class="muted"><?= (int) $b['kali'] ?>x</span>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </section>
</div>

<section class="panel">
    <div class="panel-kepala"><h2>Rincian transaksi</h2></div>
    <?php if (!$rincian): ?>
        <p class="kosong">Tidak ada transaksi pada periode ini. Coba perluas rentang tanggal.</p>
    <?php else: ?>
        <div class="tabel-gulir">
            <table class="tabel tabel-rapat">
                <thead>
                    <tr><th>Kode</th><th>Tanggal pinjam</th><th>Anggota</th><th>Buku</th><th>Jatuh tempo</th><th>Kembali</th><th class="angka">Denda</th></tr>
                </thead>
                <tbody>
                <?php foreach ($rincian as $r): ?>
                    <tr>
                        <td><?= e(kode_peminjaman((int) $r['id'])) ?></td>
                        <td><?= e(tanggal($r['tgl_pinjam'])) ?></td>
                        <td><?= e($r['nama']) ?><div class="sub"><?= e($r['kelas']) ?></div></td>
                        <td><?= e(implode(', ', $r['judul_list'])) ?></td>
                        <td><?= e(tanggal($r['tgl_jatuh_tempo'])) ?></td>
                        <td><?= $r['status'] === 'dikembalikan' ? e(tanggal($r['tgl_kembali'])) : 'Belum kembali' ?></td>
                        <td class="angka"><?= $r['denda_tampil'] > 0 ? e(rupiah($r['denda_tampil'])) : '-' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="catatan-kaki">Untuk transaksi yang belum kembali, kolom denda menunjukkan denda sementara sampai hari ini.</p>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
