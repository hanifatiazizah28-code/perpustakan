<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
wajib_role('petugas');

$hariIni = hari_ini();

$ringkas = $pdo->query(
    "SELECT
        (SELECT COUNT(*) FROM buku) AS judul,
        (SELECT COALESCE(SUM(stok_total), 0) FROM buku) AS eksemplar,
        (SELECT COUNT(*) FROM anggota WHERE status = 'aktif') AS anggota,
        (SELECT COUNT(*) FROM peminjaman WHERE status = 'dipinjam') AS berjalan"
)->fetch();

$st = $pdo->prepare("SELECT COUNT(*) FROM peminjaman WHERE status = 'dipinjam' AND tgl_jatuh_tempo < :hari_ini");
$st->execute([':hari_ini' => $hariIni]);
$terlambat = (int) $st->fetchColumn();

$perluKembali = daftar_peminjaman($pdo, ['status' => 'dipinjam'], 8);

$terpopuler = $pdo->query(
    "SELECT b.judul, b.penulis, SUM(d.jumlah) AS kali
     FROM detail_peminjaman d
     INNER JOIN buku b ON b.id = d.buku_id
     GROUP BY b.id, b.judul, b.penulis
     ORDER BY kali DESC, b.judul ASC
     LIMIT 5"
)->fetchAll();

$judul = 'Dashboard';
$menuAktif = 'dashboard';
require __DIR__ . '/../../includes/header.php';
?>
<div class="kepala-halaman">
    <div>
        <h1>Dashboard</h1>
        <p class="muted"><?= e(tanggal($hariIni)) ?></p>
    </div>
    <a class="tombol" href="<?= e(url('views/admin/peminjaman_baru.php')) ?>">Catat peminjaman</a>
</div>

<div class="ringkasan">
    <div class="ringkasan-sel">
        <strong><?= (int) $ringkas['judul'] ?></strong>
        <span>judul buku (<?= (int) $ringkas['eksemplar'] ?> eksemplar)</span>
    </div>
    <div class="ringkasan-sel">
        <strong><?= (int) $ringkas['anggota'] ?></strong>
        <span>anggota aktif</span>
    </div>
    <div class="ringkasan-sel">
        <strong><?= (int) $ringkas['berjalan'] ?></strong>
        <span>transaksi sedang berjalan</span>
    </div>
    <div class="ringkasan-sel<?= $terlambat > 0 ? ' ringkasan-peringatan' : '' ?>">
        <strong><?= $terlambat ?></strong>
        <span>transaksi terlambat</span>
    </div>
</div>

<div class="dua-kolom">
    <section class="panel">
        <div class="panel-kepala">
            <h2>Perlu dikembalikan</h2>
            <a href="<?= e(url('views/admin/peminjaman.php')) ?>">Lihat semua</a>
        </div>
        <?php if (!$perluKembali): ?>
            <p class="kosong">Tidak ada buku yang sedang dipinjam.</p>
        <?php else: ?>
            <div class="tabel-gulir">
                <table class="tabel">
                    <thead><tr><th>Anggota</th><th>Buku</th><th>Jatuh tempo</th></tr></thead>
                    <tbody>
                    <?php foreach ($perluKembali as $r): ?>
                        <tr>
                            <td><?= e($r['nama']) ?><div class="sub"><?= e($r['kelas']) ?></div></td>
                            <td><?= e($r['judul_list'][0]) ?><?php if (count($r['judul_list']) > 1): ?><div class="sub">dan <?= count($r['judul_list']) - 1 ?> buku lain</div><?php endif; ?></td>
                            <td>
                                <?= e(tanggal($r['tgl_jatuh_tempo'])) ?>
                                <div class="sub">
                                    <?= $r['hari_telat'] > 0
                                        ? lencana('Terlambat ' . $r['hari_telat'] . ' hari', 'bad')
                                        : lencana('Sesuai jadwal', 'ok') ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="panel">
        <div class="panel-kepala"><h2>Paling sering dipinjam</h2></div>
        <?php if (!$terpopuler): ?>
            <p class="kosong">Belum ada data peminjaman.</p>
        <?php else: ?>
            <ol class="daftar-peringkat">
                <?php foreach ($terpopuler as $b): ?>
                    <li>
                        <span><?= e($b['judul']) ?><span class="sub"><?= e($b['penulis']) ?></span></span>
                        <span class="muted"><?= (int) $b['kali'] ?>x</span>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
