<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
wajib_role('petugas');

$anggota = $pdo->query(
    "SELECT a.id, a.nis, a.kelas, u.nama
     FROM anggota a INNER JOIN users u ON u.id = a.user_id
     WHERE a.status = 'aktif'
     ORDER BY u.nama ASC"
)->fetchAll();

$judul = 'Catat peminjaman';
$menuAktif = 'peminjaman';
$skrip = ['peminjaman.js'];
require __DIR__ . '/../../includes/header.php';
?>
<div class="kepala-halaman">
    <div>
        <h1>Catat peminjaman</h1>
        <p class="muted"><a href="<?= e(url('views/admin/peminjaman.php')) ?>">Kembali ke daftar peminjaman</a></p>
    </div>
</div>

<form class="formulir panel" method="post" action="<?= e(url('actions/pinjam_simpan.php')) ?>" id="form-pinjam" data-validasi
      data-api="<?= e(url('actions/api_buku.php')) ?>"
      data-maks="<?= (int) MAKS_BUKU_PER_ANGGOTA ?>"
      data-hari-ini="<?= e(hari_ini()) ?>">
    <?= csrf_field() ?>

    <div class="baris-dua">
        <div class="field">
            <label for="anggota_id">Anggota peminjam</label>
            <select id="anggota_id" name="anggota_id" required>
                <option value="">Pilih anggota</option>
                <?php foreach ($anggota as $a): ?>
                    <option value="<?= (int) $a['id'] ?>"<?= (string) lama('anggota_id') === (string) $a['id'] ? ' selected' : '' ?>>
                        <?= e($a['nama']) ?> - <?= e($a['nis']) ?> (<?= e($a['kelas']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field field-sempit">
            <label for="lama">Lama pinjam (hari)</label>
            <input type="number" id="lama" name="lama" min="1" max="<?= (int) LAMA_PINJAM_MAKS ?>" required
                   value="<?= (int) lama('lama', LAMA_PINJAM_DEFAULT) ?>">
            <small class="bantuan" id="info-jatuh-tempo"></small>
        </div>
    </div>

    <div class="pemilih-buku">
        <div class="field">
            <label for="cari-buku">Cari buku yang tersedia</label>
            <input type="search" id="cari-buku" placeholder="Ketik judul, penulis, atau ISBN" autocomplete="off">
        </div>
        <ul class="hasil-buku" id="hasil-buku" aria-live="polite"></ul>

        <h2 class="judul-kecil">Buku yang dipinjam <span class="muted" id="hitung-buku">(0 dari <?= (int) MAKS_BUKU_PER_ANGGOTA ?>)</span></h2>
        <ul class="terpilih-buku" id="terpilih-buku"></ul>
        <p class="galat" id="galat-buku" role="alert"></p>
    </div>

    <p class="bantuan">
        Maksimal <?= (int) MAKS_BUKU_PER_ANGGOTA ?> buku per anggota pada saat yang sama. Anggota yang masih punya pinjaman terlambat belum bisa meminjam lagi.
        Denda <?= e(rupiah(TARIF_DENDA_PER_HARI)) ?> per buku per hari keterlambatan.
    </p>
    <div class="aksi-form">
        <button type="submit" class="tombol">Simpan peminjaman</button>
        <a class="tombol tombol-garis" href="<?= e(url('views/admin/peminjaman.php')) ?>">Batal</a>
    </div>
</form>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
