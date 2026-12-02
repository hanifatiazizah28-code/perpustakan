<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
wajib_role('petugas');

$daftar = $pdo->query(
    'SELECT k.id, k.nama_kategori, k.kode_rak, k.warna, COUNT(b.id) AS jumlah_buku
     FROM kategori k
     LEFT JOIN buku b ON b.kategori_id = k.id
     GROUP BY k.id, k.nama_kategori, k.kode_rak, k.warna
     ORDER BY k.kode_rak ASC'
)->fetchAll();

$judul = 'Kategori dan rak';
$menuAktif = 'kategori';
require __DIR__ . '/../../includes/header.php';
?>
<div class="kepala-halaman">
    <div>
        <h1>Kategori dan rak</h1>
        <p class="muted">Setiap kategori punya kode rak dan warna sampul di katalog.</p>
    </div>
    <button type="button" class="tombol" id="tambah-kategori">Tambah kategori</button>
</div>

<section class="panel">
    <div class="tabel-gulir">
        <table class="tabel">
            <thead>
                <tr><th>Rak</th><th>Kategori</th><th class="angka">Judul buku</th><th><span class="sr-only">Aksi</span></th></tr>
            </thead>
            <tbody>
            <?php foreach ($daftar as $k): ?>
                <tr>
                    <td><span class="penanda-rak" style="--warna: <?= e($k['warna']) ?>"><?= e($k['kode_rak']) ?></span></td>
                    <td><?= e($k['nama_kategori']) ?></td>
                    <td class="angka"><?= (int) $k['jumlah_buku'] ?></td>
                    <td class="aksi-baris">
                        <button type="button" class="tombol tombol-garis tombol-kecil"
                                data-ubah-kategori
                                data-id="<?= (int) $k['id'] ?>"
                                data-nama="<?= e($k['nama_kategori']) ?>"
                                data-rak="<?= e($k['kode_rak']) ?>"
                                data-warna="<?= e($k['warna']) ?>">Ubah</button>
                        <form method="post" action="<?= e(url('actions/kategori_hapus.php')) ?>"
                              data-konfirmasi="Hapus kategori &ldquo;<?= e($k['nama_kategori']) ?>&rdquo;? Kategori yang masih berisi buku tidak bisa dihapus.">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $k['id'] ?>">
                            <button type="submit" class="tombol tombol-teks-bahaya tombol-kecil">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<dialog id="dlg-kategori" class="dialog">
    <form class="dialog-isi" method="post" action="<?= e(url('actions/kategori_simpan.php')) ?>" data-validasi>
        <?= csrf_field() ?>
        <input type="hidden" name="id" id="kategori-id" value="0">
        <h2 id="kategori-judul">Tambah kategori</h2>
        <div class="field">
            <label for="kategori-nama">Nama kategori</label>
            <input type="text" id="kategori-nama" name="nama_kategori" maxlength="60" required>
        </div>
        <div class="field field-sempit">
            <label for="kategori-rak">Kode rak</label>
            <input type="text" id="kategori-rak" name="kode_rak" maxlength="5" required
                   pattern="[A-Za-z0-9]{1,5}" data-pesan-pola="Kode rak berisi 1 sampai 5 huruf atau angka.">
        </div>
        <fieldset class="field">
            <legend>Warna sampul</legend>
            <div class="palet">
                <?php foreach (PALET_SAMPUL as $hex => $nama): ?>
                    <label class="swatch" title="<?= e($nama) ?>">
                        <input type="radio" name="warna" value="<?= e($hex) ?>"<?= $hex === '#565F69' ? ' checked' : '' ?>>
                        <span style="background: <?= e($hex) ?>"></span>
                        <span class="sr-only"><?= e($nama) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>
        <div class="dialog-aksi">
            <button type="button" class="tombol tombol-garis" data-modal-tutup>Batal</button>
            <button type="submit" class="tombol">Simpan kategori</button>
        </div>
    </form>
</dialog>
<?php
$skrip = ['kategori.js'];
require __DIR__ . '/../../includes/footer.php';
?>
