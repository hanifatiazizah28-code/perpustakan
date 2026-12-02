<?php
require_once __DIR__ . '/../includes/bootstrap.php';
siapkan_aksi('petugas', 'views/admin/anggota.php');

$id = (int) ($_POST['id'] ?? 0);
$formUrl = 'views/admin/anggota_form.php' . ($id ? '?id=' . $id : '');

$nama     = trim((string) ($_POST['nama'] ?? ''));
$nis      = trim((string) ($_POST['nis'] ?? ''));
$kelas    = trim((string) ($_POST['kelas'] ?? ''));
$noHp     = trim((string) ($_POST['no_hp'] ?? ''));
$status   = (string) ($_POST['status'] ?? 'aktif');
$username = trim((string) ($_POST['username'] ?? ''));
$password = (string) ($_POST['password'] ?? '');

$galat = [];
if ($nama === '' || mb_strlen($nama) > 100) {
    $galat[] = 'Nama wajib diisi (maksimal 100 karakter).';
}
if (!preg_match('/^[0-9]{4,20}$/', $nis)) {
    $galat[] = 'NIS berisi 4 sampai 20 angka.';
}
if ($kelas === '' || mb_strlen($kelas) > 30) {
    $galat[] = 'Kelas wajib diisi (maksimal 30 karakter).';
}
if ($noHp !== '' && !preg_match('/^[0-9+\- ]{6,20}$/', $noHp)) {
    $galat[] = 'Nomor HP tidak valid.';
}
if (!in_array($status, ['aktif', 'nonaktif'], true)) {
    $galat[] = 'Status keanggotaan tidak valid.';
}
if (!preg_match('/^[A-Za-z0-9_.]{3,50}$/', $username)) {
    $galat[] = 'Username berisi 3 sampai 50 huruf, angka, titik, atau garis bawah.';
}
if ($id === 0 && strlen($password) < 6) {
    $galat[] = 'Kata sandi minimal 6 karakter.';
}
if ($id > 0 && $password !== '' && strlen($password) < 6) {
    $galat[] = 'Kata sandi baru minimal 6 karakter.';
}
if ($galat) {
    simpan_input_lama($_POST);
    flash('error', implode(' ', $galat));
    redirect($formUrl);
}

$noHp = $noHp === '' ? null : $noHp;

try {
    $pdo->beginTransaction();
    if ($id > 0) {
        $st = $pdo->prepare('SELECT user_id FROM anggota WHERE id = :id FOR UPDATE');
        $st->execute([':id' => $id]);
        $userId = $st->fetchColumn();
        if ($userId === false) {
            $pdo->rollBack();
            flash('error', 'Anggota tidak ditemukan.');
            redirect('views/admin/anggota.php');
        }
        if ($password !== '') {
            $st = $pdo->prepare('UPDATE users SET nama = :nama, username = :username, password = :password WHERE id = :uid');
            $st->execute([':nama' => $nama, ':username' => $username, ':password' => password_hash($password, PASSWORD_DEFAULT), ':uid' => $userId]);
        } else {
            $st = $pdo->prepare('UPDATE users SET nama = :nama, username = :username WHERE id = :uid');
            $st->execute([':nama' => $nama, ':username' => $username, ':uid' => $userId]);
        }
        $st = $pdo->prepare('UPDATE anggota SET nis = :nis, kelas = :kelas, no_hp = :hp, status = :status WHERE id = :id');
        $st->execute([':nis' => $nis, ':kelas' => $kelas, ':hp' => $noHp, ':status' => $status, ':id' => $id]);
        $pesan = 'Data anggota diperbarui.';
    } else {
        $st = $pdo->prepare("INSERT INTO users (nama, username, password, role) VALUES (:nama, :username, :password, 'anggota')");
        $st->execute([':nama' => $nama, ':username' => $username, ':password' => password_hash($password, PASSWORD_DEFAULT)]);
        $userId = (int) $pdo->lastInsertId();
        $st = $pdo->prepare('INSERT INTO anggota (user_id, nis, kelas, no_hp, status) VALUES (:uid, :nis, :kelas, :hp, :status)');
        $st->execute([':uid' => $userId, ':nis' => $nis, ':kelas' => $kelas, ':hp' => $noHp, ':status' => $status]);
        $pesan = 'Anggota "' . $nama . '" ditambahkan.';
    }
    $pdo->commit();
    flash('ok', $pesan);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    simpan_input_lama($_POST);
    if ($e->getCode() === '23000') {
        flash('error', 'Username atau NIS itu sudah terdaftar. Gunakan yang lain.');
    } else {
        error_log('anggota_simpan: ' . $e->getMessage());
        flash('error', 'Data belum tersimpan karena terjadi kesalahan pada database.');
    }
    redirect($formUrl);
}
redirect('views/admin/anggota.php');
