<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
wajib_role('petugas');

$q = trim((string) ($_GET['q'] ?? ''));
$status = (string) ($_GET['status'] ?? '');

$where = ['1 = 1'];
$params = [];
if ($q !== '') {
    $where[] = '(u.nama LIKE :q1 OR a.nis LIKE :q2 OR a.kelas LIKE :q3)';
    $like = '%' . $q . '%';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
}
if (in_array($status, ['aktif', 'nonaktif'], true)) {
    $where[] = 'a.status = :status';
    $params[':status'] = $status;
}
$w = implode(' AND ', $where);

$st = $pdo->prepare("SELECT COUNT(*) FROM anggota a INNER JOIN users u ON u.id = a.user_id WHERE $w");
$st->execute($params);
$total = (int) $st->fetchColumn();
[$hal, $totalHal, $offset] = atur_halaman($total);

$st = $pdo->prepare(
    "SELECT a.id, a.nis, a.kelas, a.no_hp, a.status, u.nama, u.username,
            (SELECT COALESCE(SUM(d.jumlah), 0)
             FROM peminjaman p
             INNER JOIN detail_peminjaman d ON d.peminjaman_id = p.id
             WHERE p.anggota_id = a.id AND p.status = 'dipinjam') AS sedang_pinjam
     FROM anggota a
     INNER JOIN users u ON u.id = a.user_id
     WHERE $w
     ORDER BY u.nama ASC
     LIMIT " . DATA_PER_HALAMAN . ' OFFSET ' . (int) $offset
);
$st->execute($params);
$daftar = $st->fetchAll();

$judul = 'Anggota';
$menuAktif = 'anggota';
require __DIR__ . '/../../includes/header.php';
?>
<div class="kepala-halaman">
    <div>
        <h1>Anggota</h1>
        <p class="muted"><?= $total ?> anggota ditemukan</p>
    </div>
    <a class="tombol" href="<?= e(url('views/admin/anggota_form.php')) ?>">Tambah anggota</a>
</div>

<form class="bilah-filter" method="get">
    <div class="field">
        <label for="q">Cari</label>
        <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Nama, NIS, atau kelas">
    </div>
    <div class="field">
        <label for="status">Status</label>
        <select id="status" name="status">
            <option value="">Semua</option>
            <option value="aktif"<?= $status === 'aktif' ? ' selected' : '' ?>>Aktif</option>
            <option value="nonaktif"<?= $status === 'nonaktif' ? ' selected' : '' ?>>Nonaktif</option>
        </select>
    </div>
    <button type="submit" class="tombol tombol-garis">Terapkan</button>
</form>

<section class="panel">
    <?php if (!$daftar): ?>
        <p class="kosong">Tidak ada anggota yang cocok dengan pencarian ini.</p>
    <?php else: ?>
        <div class="tabel-gulir">
            <table class="tabel">
                <thead>
                    <tr><th>Nama</th><th>NIS</th><th>Kelas</th><th class="angka">Sedang dipinjam</th><th>Status</th><th><span class="sr-only">Aksi</span></th></tr>
                </thead>
                <tbody>
                <?php foreach ($daftar as $a): ?>
                    <tr>
                        <td><strong><?= e($a['nama']) ?></strong><div class="sub">@<?= e($a['username']) ?></div></td>
                        <td><?= e($a['nis']) ?></td>
                        <td><?= e($a['kelas']) ?></td>
                        <td class="angka"><?= (int) $a['sedang_pinjam'] ?> buku</td>
                        <td><?= $a['status'] === 'aktif' ? lencana('Aktif', 'ok') : lencana('Nonaktif', 'netral') ?></td>
                        <td class="aksi-baris">
                            <a class="tombol tombol-garis tombol-kecil" href="<?= e(url('views/admin/anggota_form.php?id=' . (int) $a['id'])) ?>">Ubah</a>
                            <form method="post" action="<?= e(url('actions/anggota_hapus.php')) ?>"
                                  data-konfirmasi="Hapus anggota &ldquo;<?= e($a['nama']) ?>&rdquo;? Anggota yang punya riwayat peminjaman tidak bisa dihapus, nonaktifkan saja.">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                                <button type="submit" class="tombol tombol-teks-bahaya tombol-kecil">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= render_paginasi($hal, $totalHal) ?>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
