<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
wajib_role('petugas');

$id = (int) ($_GET['id'] ?? 0);
$a = ['nama' => '', 'username' => '', 'nis' => '', 'kelas' => '', 'no_hp' => '', 'status' => 'aktif'];
if ($id > 0) {
    $st = $pdo->prepare(
        'SELECT a.id, a.nis, a.kelas, a.no_hp, a.status, u.nama, u.username
         FROM anggota a INNER JOIN users u ON u.id = a.user_id WHERE a.id = :id'
    );
    $st->execute([':id' => $id]);
    $ada = $st->fetch();
    if (!$ada) {
        flash('error', 'Anggota tidak ditemukan.');
        redirect('views/admin/anggota.php');
    }
    $a = $ada;
}

$judul = $id ? 'Ubah anggota' : 'Tambah anggota';
$menuAktif = 'anggota';
require __DIR__ . '/../../includes/header.php';
?>
<div class="kepala-halaman">
    <div>
        <h1><?= e($judul) ?></h1>
        <p class="muted"><a href="<?= e(url('views/admin/anggota.php')) ?>">Kembali ke daftar anggota</a></p>
    </div>
</div>

<form class="formulir panel" method="post" action="<?= e(url('actions/anggota_simpan.php')) ?>" data-validasi autocomplete="off">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $id ?>">

    <div class="field">
        <label for="nama">Nama lengkap</label>
        <input type="text" id="nama" name="nama" maxlength="100" required value="<?= e(lama('nama', $a['nama'])) ?>">
    </div>
    <div class="baris-dua">
        <div class="field">
            <label for="nis">NIS</label>
            <input type="text" id="nis" name="nis" maxlength="20" required pattern="[0-9]{4,20}"
                   data-pesan-pola="NIS berisi 4 sampai 20 angka." value="<?= e(lama('nis', $a['nis'])) ?>">
        </div>
        <div class="field">
            <label for="kelas">Kelas</label>
            <input type="text" id="kelas" name="kelas" maxlength="30" required placeholder="Contoh: XI PPLG 1" value="<?= e(lama('kelas', $a['kelas'])) ?>">
        </div>
    </div>
    <div class="baris-dua">
        <div class="field">
            <label for="no_hp">Nomor HP</label>
            <input type="text" id="no_hp" name="no_hp" maxlength="20" inputmode="tel" pattern="[0-9+\- ]*"
                   data-pesan-pola="Nomor HP hanya boleh berisi angka, spasi, tanda + dan -." value="<?= e(lama('no_hp', $a['no_hp'])) ?>">
        </div>
        <div class="field">
            <label for="status">Status keanggotaan</label>
            <select id="status" name="status">
                <?php foreach (['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif'] as $v => $t): ?>
                    <option value="<?= e($v) ?>"<?= lama('status', $a['status']) === $v ? ' selected' : '' ?>><?= e($t) ?></option>
                <?php endforeach; ?>
            </select>
            <small class="bantuan">Anggota nonaktif tidak bisa masuk dan tidak bisa meminjam.</small>
        </div>
    </div>
    <div class="baris-dua">
        <div class="field">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" maxlength="50" required pattern="[A-Za-z0-9_.]{3,50}"
                   data-pesan-pola="Username berisi 3 sampai 50 huruf, angka, titik, atau garis bawah." value="<?= e(lama('username', $a['username'])) ?>">
        </div>
        <div class="field">
            <label for="password"><?= $id ? 'Kata sandi baru' : 'Kata sandi' ?></label>
            <input type="password" id="password" name="password" minlength="6" autocomplete="new-password"<?= $id ? '' : ' required' ?>>
            <small class="bantuan"><?= $id ? 'Kosongkan jika tidak ingin mengubah. ' : '' ?>Minimal 6 karakter.</small>
        </div>
    </div>
    <div class="aksi-form">
        <button type="submit" class="tombol">Simpan anggota</button>
        <a class="tombol tombol-garis" href="<?= e(url('views/admin/anggota.php')) ?>">Batal</a>
    </div>
</form>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
