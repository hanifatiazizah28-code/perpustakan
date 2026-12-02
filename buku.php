<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
wajib_role('petugas');

$q = trim((string) ($_GET['q'] ?? ''));
$kat = (int) ($_GET['kategori'] ?? 0);

$where = ['1 = 1'];
$params = [];
if ($q !== '') {
    $where[] = '(b.judul LIKE :q1 OR b.penulis LIKE :q2 OR b.isbn LIKE :q3)';
    $like = '%' . $q . '%';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
}
if ($kat > 0) {
    $where[] = 'b.kategori_id = :kat';
    $params[':kat'] = $kat;
}
$w = implode(' AND ', $where);

$st = $pdo->prepare("SELECT COUNT(*) FROM buku b WHERE $w");
$st->execute($params);
$total = (int) $st->fetchColumn();
[$hal, $totalHal, $offset] = atur_halaman($total);

$st = $pdo->prepare(
    "SELECT b.id, b.judul, b.penulis, b.tahun, b.stok_total, b.stok_tersedia,
            k.nama_kategori, k.kode_rak
     FROM buku b
     INNER JOIN kategori k ON k.id = b.kategori_id
     WHERE $w
     ORDER BY b.judul ASC
     LIMIT " . DATA_PER_HALAMAN . " OFFSET " . (int) $offset
);
$st->execute($params);
$daftar = $st->fetchAll();

$kategori = $pdo->query('SELECT id, nama_kategori FROM kategori ORDER BY nama_kategori')->fetchAll();

$judul = 'Data buku';
$menuAktif = 'buku';
require __DIR__ . '/../../includes/header.php';
?>
<div class="kepala-halaman">
    <div>
        <h1>Data buku</h1>
        <p class="muted"><?= $total ?> judul ditemukan</p>
    </div>
    <a class="tombol" href="<?= e(url('views/admin/buku_form.php')) ?>">Tambah buku</a>
</div>

<form class="bilah-filter" method="get">
    <div class="field">
        <label for="q">Cari</label>
        <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Judul, penulis, atau ISBN">
    </div>
    <div class="field">
        <label for="kategori">Kategori</label>
        <select id="kategori" name="kategori">
            <option value="0">Semua kategori</option>
            <?php foreach ($kategori as $k): ?>
                <option value="<?= (int) $k['id'] ?>"<?= $kat === (int) $k['id'] ? ' selected' : '' ?>><?= e($k['nama_kategori']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit" class="tombol tombol-garis">Terapkan</button>
</form>

<section class="panel">
    <?php if (!$daftar): ?>
        <p class="kosong">Tidak ada buku yang cocok. Ubah kata kunci atau <a href="<?= e(url('views/admin/buku_form.php')) ?>">tambah buku baru</a>.</p>
    <?php else: ?>
        <div class="tabel-gulir">
            <table class="tabel">
                <thead>
                    <tr><th>Judul</th><th>Kategori</th><th>Tahun</th><th class="angka">Stok</th><th><span class="sr-only">Aksi</span></th></tr>
                </thead>
                <tbody>
                <?php foreach ($daftar as $b): ?>
                    <tr>
                        <td><strong><?= e($b['judul']) ?></strong><div class="sub"><?= e($b['penulis']) ?></div></td>
                        <td><?= e($b['nama_kategori']) ?><div class="sub">Rak <?= e($b['kode_rak']) ?></div></td>
                        <td><?= e($b['tahun'] ?? '-') ?></td>
                        <td class="angka">
                            <?= (int) $b['stok_tersedia'] ?> dari <?= (int) $b['stok_total'] ?>
                            <?php if ((int) $b['stok_tersedia'] === 0): ?><div class="sub"><?= lencana('Habis', 'bad') ?></div><?php endif; ?>
                        </td>
                        <td class="aksi-baris">
                            <a class="tombol tombol-garis tombol-kecil" href="<?= e(url('views/admin/buku_form.php?id=' . (int) $b['id'])) ?>">Ubah</a>
                            <form method="post" action="<?= e(url('actions/buku_hapus.php')) ?>"
                                  data-konfirmasi="Hapus buku &ldquo;<?= e($b['judul']) ?>&rdquo;? Buku yang sudah punya riwayat peminjaman tidak bisa dihapus.">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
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
