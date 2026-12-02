<?php
require_once __DIR__ . '/../includes/bootstrap.php';
wajib_login();

$kategori = $pdo->query('SELECT id, nama_kategori, kode_rak FROM kategori ORDER BY nama_kategori')->fetchAll();

$judul = 'Katalog buku';
$menuAktif = 'katalog';
$skrip = ['katalog.js'];
require __DIR__ . '/../includes/header.php';
?>
<div class="kepala-halaman">
    <div>
        <h1>Katalog buku</h1>
        <p class="muted">Cari judul, penulis, atau ISBN. Hasil berubah saat Anda mengetik.</p>
    </div>
</div>

<div class="alat-cari">
    <div class="field field-cari">
        <label for="cari" class="sr-only">Cari buku</label>
        <input type="search" id="cari" placeholder="Contoh: Laskar Pelangi, Tohari, 978-602" autocomplete="off">
    </div>
    <label class="centang">
        <input type="checkbox" id="hanya-tersedia"> Hanya yang tersedia
    </label>
</div>

<div class="chip-kategori" role="group" aria-label="Filter kategori">
    <button type="button" class="chip aktif" data-kategori="0">Semua</button>
    <?php foreach ($kategori as $k): ?>
        <button type="button" class="chip" data-kategori="<?= (int) $k['id'] ?>">
            <?= e($k['nama_kategori']) ?> <span class="chip-rak">Rak <?= e($k['kode_rak']) ?></span>
        </button>
    <?php endforeach; ?>
</div>

<p class="info-hasil" id="info-hasil" aria-live="polite"></p>
<noscript><p class="pesan pesan-error">Katalog membutuhkan JavaScript. Aktifkan JavaScript di browser Anda.</p></noscript>

<div class="grid-buku" id="grid-buku" data-api="<?= e(url('actions/api_buku.php')) ?>"></div>
<div class="muat-lagi"><button type="button" class="tombol tombol-garis" id="muat-lagi" hidden>Tampilkan lebih banyak</button></div>

<dialog id="dlg-buku" class="dialog dialog-detail">
    <div class="dialog-isi detail-buku">
        <div id="detail-sampul"></div>
        <div class="detail-info">
            <h2 id="detail-judul"></h2>
            <p class="detail-penulis" id="detail-penulis"></p>
            <p id="detail-stok"></p>
            <dl class="rincian" id="detail-rincian"></dl>
            <p id="detail-deskripsi"></p>
            <?php if (pengguna()['role'] === 'anggota'): ?>
                <form method="post" action="<?= e(url('actions/permintaan_pinjam.php')) ?>" class="aksi-form" id="form-ajukan-pinjam">
                    <?= csrf_field() ?>
                    <input type="hidden" name="buku_id" id="ajukan-buku-id" value="">
                    <label class="field" for="lama-pinjam">Lama pinjam (hari)</label>
                    <input type="number" id="lama-pinjam" name="lama" min="1" max="<?= (int) LAMA_PINJAM_MAKS ?>" value="<?= (int) LAMA_PINJAM_DEFAULT ?>" required>
                    <button type="submit" class="tombol" id="btn-pinjam">Ajukan Peminjaman</button>
                    <p class="bantuan">Pengajuan akan diperiksa dan disetujui oleh Petugas.</p>
                </form>
            <?php endif; ?>
        </div>
        <button type="button" class="tombol tombol-garis detail-tutup" data-modal-tutup>Tutup</button>
    </div>
</dialog>
<?php require __DIR__ . '/../includes/footer.php'; ?>
