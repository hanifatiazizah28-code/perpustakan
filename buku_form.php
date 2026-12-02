<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
wajib_role('petugas');

$id = (int) ($_GET['id'] ?? 0);
$buku = [
    'judul' => '', 'penulis' => '', 'penerbit' => '', 'tahun' => '', 'isbn' => '',
    'kategori_id' => '', 'stok_total' => 1, 'stok_tersedia' => 1, 'deskripsi' => '',
];
if ($id > 0) {
    $st = $pdo->prepare('SELECT * FROM buku WHERE id = :id');
    $st->execute([':id' => $id]);
    $ada = $st->fetch();
    if (!$ada) {
        flash('error', 'Buku tidak ditemukan.');
        redirect('views/admin/buku.php');
    }
    $buku = $ada;
}
$dipinjam = (int) $buku['stok_total'] - (int) $buku['stok_tersedia'];
$kategori = $pdo->query('SELECT id, nama_kategori, kode_rak FROM kategori ORDER BY nama_kategori')->fetchAll();

$judul = $id ? 'Ubah buku' : 'Tambah buku';
$menuAktif = 'buku';
require __DIR__ . '/../../includes/header.php';
?>
<div class="kepala-halaman">
    <div>
        <h1><?= e($judul) ?></h1>
        <p class="muted"><a href="<?= e(url('views/admin/buku.php')) ?>">Kembali ke data buku</a></p>
    </div>
</div>

<form class="formulir panel" method="post" action="<?= e(url('actions/buku_simpan.php')) ?>" data-validasi>
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $id ?>">

    <div class="field">
        <label for="judul">Judul buku</label>
        <input type="text" id="judul" name="judul" maxlength="200" required value="<?= e(lama('judul', $buku['judul'])) ?>">
    </div>
    <div class="baris-dua">
        <div class="field">
            <label for="penulis">Penulis</label>
            <input type="text" id="penulis" name="penulis" maxlength="120" required value="<?= e(lama('penulis', $buku['penulis'])) ?>">
        </div>
        <div class="field">
            <label for="penerbit">Penerbit</label>
            <input type="text" id="penerbit" name="penerbit" maxlength="120" value="<?= e(lama('penerbit', $buku['penerbit'])) ?>">
        </div>
    </div>
    <div class="baris-tiga">
        <div class="field">
            <label for="kategori_id">Kategori</label>
            <select id="kategori_id" name="kategori_id" required>
                <option value="">Pilih kategori</option>
                <?php foreach ($kategori as $k): ?>
                    <option value="<?= (int) $k['id'] ?>"<?= (string) lama('kategori_id', $buku['kategori_id']) === (string) $k['id'] ? ' selected' : '' ?>>
                        <?= e($k['nama_kategori']) ?> (rak <?= e($k['kode_rak']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="tahun">Tahun terbit</label>
            <input type="number" id="tahun" name="tahun" min="1800" max="<?= (int) date('Y') + 1 ?>" value="<?= e(lama('tahun', $buku['tahun'])) ?>">
        </div>
        <div class="field">
            <label for="isbn">ISBN</label>
            <input type="text" id="isbn" name="isbn" maxlength="20" pattern="[0-9Xx\-]*" data-pesan-pola="ISBN hanya boleh berisi angka, tanda hubung, dan huruf X." value="<?= e(lama('isbn', $buku['isbn'])) ?>">
        </div>
    </div>
    <div class="field field-sempit">
        <label for="stok_total">Jumlah eksemplar</label>
        <input type="number" id="stok_total" name="stok_total" min="<?= max(1, $dipinjam) ?>" max="999" required value="<?= e(lama('stok_total', $buku['stok_total'])) ?>">
        <?php if ($dipinjam > 0): ?>
            <small class="bantuan">Minimal <?= $dipinjam ?> karena <?= $dipinjam ?> eksemplar sedang dipinjam.</small>
        <?php endif; ?>
    </div>
    <div class="field">
        <label for="deskripsi">Deskripsi singkat</label>
        <textarea id="deskripsi" name="deskripsi" rows="4"><?= e(lama('deskripsi', $buku['deskripsi'])) ?></textarea>
    </div>
    <div class="aksi-form">
        <button type="submit" class="tombol">Simpan buku</button>
        <a class="tombol tombol-garis" href="<?= e(url('views/admin/buku.php')) ?>">Batal</a>
    </div>
</form>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
