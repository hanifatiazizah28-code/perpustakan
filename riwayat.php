<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
wajib_role('anggota');

$anggotaId = (int) pengguna()['anggota_id'];

$aktif = daftar_peminjaman($pdo, ['anggota_id' => $anggotaId, 'status' => 'dipinjam']);
$total = jumlah_peminjaman($pdo, ['anggota_id' => $anggotaId, 'status' => 'dikembalikan']);
[$hal, $totalHal, $offset] = atur_halaman($total);
$selesai = daftar_peminjaman($pdo, ['anggota_id' => $anggotaId, 'status' => 'dikembalikan'], DATA_PER_HALAMAN, $offset);

$dendaBerjalan = array_sum(array_column($aktif, 'denda_tampil'));

$judul = 'Pinjaman saya';
$menuAktif = 'riwayat';
require __DIR__ . '/../../includes/header.php';
?>
<div class="kepala-halaman">
    <div>
        <h1>Pinjaman saya</h1>
        <p class="muted">Kembalikan buku ke petugas perpustakaan sebelum jatuh tempo. Denda <?= e(rupiah(TARIF_DENDA_PER_HARI)) ?> per buku per hari.</p>
    </div>
</div>

<section class="panel">
    <div class="panel-kepala">
        <h2>Sedang dipinjam</h2>
        <?php if ($dendaBerjalan > 0): ?>
            <span>Denda berjalan <strong><?= e(rupiah($dendaBerjalan)) ?></strong></span>
        <?php endif; ?>
    </div>
    <?php if (!$aktif): ?>
        <p class="kosong">Anda tidak sedang meminjam buku. Lihat <a href="<?= e(url('views/katalog.php')) ?>">katalog</a> untuk mencari bacaan.</p>
    <?php else: ?>
        <div class="tabel-gulir">
            <table class="tabel">
                <thead><tr><th>Buku</th><th>Dipinjam</th><th>Jatuh tempo</th><th>Status</th><th class="angka">Denda berjalan</th></tr></thead>
                <tbody>
                <?php foreach ($aktif as $r): ?>
                    <tr>
                        <td><ul class="daftar-polos"><?php foreach ($r['judul_list'] as $jb): ?><li><?= e($jb) ?></li><?php endforeach; ?></ul></td>
                        <td><?= e(tanggal($r['tgl_pinjam'])) ?></td>
                        <td><?= e(tanggal($r['tgl_jatuh_tempo'])) ?></td>
                        <td><?= $r['hari_telat'] > 0 ? lencana('Terlambat ' . $r['hari_telat'] . ' hari', 'bad') : lencana('Dipinjam', 'warn') ?></td>
                        <td class="angka"><?= $r['denda_tampil'] > 0 ? e(rupiah($r['denda_tampil'])) : '-' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="panel">
    <div class="panel-kepala"><h2>Riwayat pengembalian</h2></div>
    <?php if (!$selesai): ?>
        <p class="kosong">Belum ada buku yang pernah Anda kembalikan.</p>
    <?php else: ?>
        <div class="tabel-gulir">
            <table class="tabel">
                <thead><tr><th>Buku</th><th>Dipinjam</th><th>Dikembalikan</th><th class="angka">Denda</th></tr></thead>
                <tbody>
                <?php foreach ($selesai as $r): ?>
                    <tr>
                        <td><ul class="daftar-polos"><?php foreach ($r['judul_list'] as $jb): ?><li><?= e($jb) ?></li><?php endforeach; ?></ul></td>
                        <td><?= e(tanggal($r['tgl_pinjam'])) ?></td>
                        <td><?= e(tanggal($r['tgl_kembali'])) ?></td>
                        <td class="angka"><?= $r['denda_tampil'] > 0 ? e(rupiah($r['denda_tampil'])) : '-' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= render_paginasi($hal, $totalHal) ?>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
