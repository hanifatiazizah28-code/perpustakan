<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
wajib_role('petugas');

$q = trim((string) ($_GET['q'] ?? ''));
$tampil = (string) ($_GET['tampil'] ?? '');

$filter = ['q' => $q];
if ($tampil === 'dipinjam') {
    $filter['status'] = 'dipinjam';
} elseif ($tampil === 'terlambat') {
    $filter['terlambat'] = true;
} elseif ($tampil === 'dikembalikan') {
    $filter['status'] = 'dikembalikan';
}

$total = jumlah_peminjaman($pdo, $filter);
[$hal, $totalHal, $offset] = atur_halaman($total);
$daftar = daftar_peminjaman($pdo, $filter, DATA_PER_HALAMAN, $offset);

$permintaan = $pdo->query("SELECT pp.id, pp.lama, pp.created_at, u.nama, a.nis, a.kelas, b.judul
    FROM permintaan_pinjam pp
    INNER JOIN anggota a ON a.id = pp.anggota_id
    INNER JOIN users u ON u.id = a.user_id
    INNER JOIN buku b ON b.id = pp.buku_id
    WHERE pp.status = 'menunggu' ORDER BY pp.created_at ASC")->fetchAll();

$judul = 'Peminjaman';
$menuAktif = 'peminjaman';
$skrip = ['peminjaman.js'];
require __DIR__ . '/../../includes/header.php';
?>
<div class="kepala-halaman">
    <div>
        <h1>Peminjaman</h1>
        <p class="muted"><?= $total ?> transaksi ditemukan</p>
    </div>
    <a class="tombol" href="<?= e(url('views/admin/peminjaman_baru.php')) ?>">Catat peminjaman</a>
</div>

<form class="bilah-filter" method="get">
    <div class="field">
        <label for="q">Cari anggota</label>
        <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Nama atau NIS">
    </div>
    <div class="field">
        <label for="tampil">Tampilkan</label>
        <select id="tampil" name="tampil">
            <option value="">Semua transaksi</option>
            <option value="dipinjam"<?= $tampil === 'dipinjam' ? ' selected' : '' ?>>Sedang dipinjam</option>
            <option value="terlambat"<?= $tampil === 'terlambat' ? ' selected' : '' ?>>Terlambat</option>
            <option value="dikembalikan"<?= $tampil === 'dikembalikan' ? ' selected' : '' ?>>Sudah dikembalikan</option>
        </select>
    </div>
    <button type="submit" class="tombol tombol-garis">Terapkan</button>
</form>

<?php if ($permintaan): ?>
<section class="panel">
    <h2>Pengajuan dari Anggota</h2>
    <p class="muted">Periksa pengajuan berikut. Peminjaman dan pengurangan stok baru dilakukan setelah disetujui.</p>
    <div class="tabel-gulir"><table class="tabel">
        <thead><tr><th>Anggota</th><th>Buku</th><th>Lama</th><th>Diajukan</th><th>Aksi</th></tr></thead>
        <tbody><?php foreach ($permintaan as $p): ?><tr>
            <td><strong><?= e($p['nama']) ?></strong><div class="sub"><?= e($p['nis']) ?>, <?= e($p['kelas']) ?></div></td>
            <td><?= e($p['judul']) ?></td><td><?= (int) $p['lama'] ?> hari</td><td><?= e($p['created_at']) ?></td>
            <td class="aksi-baris">
                <form method="post" action="<?= e(url('actions/permintaan_setujui.php')) ?>" onsubmit="return confirm('Setujui pengajuan ini?');">
                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><button class="tombol tombol-kecil" type="submit">Setujui</button>
                </form>
                <form method="post" action="<?= e(url('actions/permintaan_tolak.php')) ?>" onsubmit="return confirm('Tolak pengajuan ini?');">
                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><button class="tombol tombol-garis tombol-kecil" type="submit">Tolak</button>
                </form>
            </td>
        </tr><?php endforeach; ?></tbody>
    </table></div>
</section>
<?php endif; ?>

<section class="panel">
    <?php if (!$daftar): ?>
        <p class="kosong">Belum ada transaksi yang cocok. Ubah filter, atau <a href="<?= e(url('views/admin/peminjaman_baru.php')) ?>">catat peminjaman baru</a>.</p>
    <?php else: ?>
        <div class="tabel-gulir">
            <table class="tabel">
                <thead>
                    <tr><th>Kode</th><th>Anggota</th><th>Buku</th><th>Dipinjam</th><th>Jatuh tempo</th><th>Status</th><th class="angka">Denda</th><th><span class="sr-only">Aksi</span></th></tr>
                </thead>
                <tbody>
                <?php foreach ($daftar as $r): ?>
                    <tr>
                        <td><?= e(kode_peminjaman((int) $r['id'])) ?></td>
                        <td><strong><?= e($r['nama']) ?></strong><div class="sub"><?= e($r['nis']) ?>, <?= e($r['kelas']) ?></div></td>
                        <td>
                            <ul class="daftar-polos">
                                <?php foreach ($r['judul_list'] as $jb): ?><li><?= e($jb) ?></li><?php endforeach; ?>
                            </ul>
                        </td>
                        <td><?= e(tanggal($r['tgl_pinjam'])) ?></td>
                        <td><?= e(tanggal($r['tgl_jatuh_tempo'])) ?></td>
                        <td>
                            <?php if ($r['status'] === 'dikembalikan'): ?>
                                <?= lencana('Dikembalikan', 'ok') ?>
                                <div class="sub"><?= e(tanggal($r['tgl_kembali'])) ?></div>
                            <?php elseif ($r['hari_telat'] > 0): ?>
                                <?= lencana('Terlambat ' . $r['hari_telat'] . ' hari', 'bad') ?>
                            <?php else: ?>
                                <?= lencana('Dipinjam', 'warn') ?>
                            <?php endif; ?>
                        </td>
                        <td class="angka"><?= $r['denda_tampil'] > 0 ? e(rupiah($r['denda_tampil'])) : '-' ?></td>
                        <td class="aksi-baris">
                            <?php if ($r['status'] === 'dipinjam'): ?>
                                <button type="button" class="tombol tombol-kecil" data-kembali
                                        data-id="<?= (int) $r['id'] ?>"
                                        data-kode="<?= e(kode_peminjaman((int) $r['id'])) ?>"
                                        data-nama="<?= e($r['nama']) ?>"
                                        data-buku="<?= e(implode('; ', $r['judul_list'])) ?>"
                                        data-jumlah="<?= (int) $r['jumlah_buku'] ?>"
                                        data-jatuh-tempo="<?= e($r['tgl_jatuh_tempo']) ?>">Catat kembali</button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= render_paginasi($hal, $totalHal) ?>
    <?php endif; ?>
</section>

<dialog id="dlg-kembali" class="dialog" data-hari-ini="<?= e(hari_ini()) ?>" data-tarif="<?= (int) TARIF_DENDA_PER_HARI ?>">
    <form class="dialog-isi" method="post" action="<?= e(url('actions/kembali_proses.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="id" id="kembali-id" value="">
        <h2>Catat pengembalian</h2>
        <dl class="rincian">
            <dt>Kode</dt><dd id="kembali-kode"></dd>
            <dt>Anggota</dt><dd id="kembali-nama"></dd>
            <dt>Buku</dt><dd id="kembali-buku"></dd>
            <dt>Jatuh tempo</dt><dd id="kembali-jt"></dd>
            <dt>Dikembalikan</dt><dd id="kembali-hari"></dd>
            <dt>Keterlambatan</dt><dd id="kembali-telat"></dd>
            <dt>Denda</dt><dd id="kembali-denda" class="tebal"></dd>
        </dl>
        <p class="bantuan">Denda <?= e(rupiah(TARIF_DENDA_PER_HARI)) ?> per buku per hari. Stok buku akan bertambah otomatis.</p>
        <div class="dialog-aksi">
            <button type="button" class="tombol tombol-garis" data-modal-tutup>Batal</button>
            <button type="submit" class="tombol">Catat pengembalian</button>
        </div>
    </form>
</dialog>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
