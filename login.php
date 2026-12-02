<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (pengguna()) {
    redirect(beranda_role(pengguna()['role']));
}

$galat = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = (string) ($_POST['password'] ?? '');

    if (!csrf_valid()) {
        $galat = 'Sesi formulir sudah kedaluwarsa. Muat ulang halaman, lalu coba lagi.';
    } elseif ($username === '' || $password === '') {
        $galat = 'Isi username dan kata sandi.';
    } else {
        $st = $pdo->prepare(
            'SELECT u.id, u.nama, u.username, u.password, u.role,
                    a.id AS anggota_id, a.status AS status_anggota
             FROM users u
             LEFT JOIN anggota a ON a.user_id = u.id
             WHERE u.username = :username
             LIMIT 1'
        );
        $st->execute([':username' => $username]);
        $u = $st->fetch();

        if (!$u || !password_verify($password, $u['password'])) {
            $galat = 'Username atau kata sandi salah.';
        } elseif ($u['role'] === 'anggota' && $u['status_anggota'] !== 'aktif') {
            $galat = 'Akun anggota ini sedang nonaktif. Hubungi petugas perpustakaan.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id'         => (int) $u['id'],
                'nama'       => $u['nama'],
                'username'   => $u['username'],
                'role'       => $u['role'],
                'anggota_id' => $u['anggota_id'] !== null ? (int) $u['anggota_id'] : null,
            ];
            redirect(beranda_role($u['role']));
        }
    }
}

// Punggung buku hiasan di sisi kiri: [warna, tinggi %, lebar px]
$punggung = [
    ['#8C3B3B', 78, 34], ['#1F5F6B', 92, 28], ['#3D4F8A', 66, 40], ['#7A5A2B', 85, 30],
    ['#5B3A6E', 72, 36], ['#2F6B4F', 95, 26], ['#565F69', 70, 32], ['#8C3B3B', 88, 38],
    ['#1F5F6B', 74, 30], ['#7A5A2B', 90, 34], ['#3D4F8A', 80, 28],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk - <?= e(NAMA_APLIKASI) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Atkinson+Hyperlegible:ital,wght@0,400;0,700;1,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body class="halaman-masuk">
<div class="masuk">
    <section class="masuk-rak" aria-hidden="true">
        <div class="rak">
            <?php foreach ($punggung as [$warna, $tinggi, $lebar]): ?>
                <span class="punggung" style="--warna: <?= e($warna) ?>; height: <?= (int) $tinggi ?>%; width: <?= (int) $lebar ?>px"></span>
            <?php endforeach; ?>
        </div>
    <p class="rak-sekolah"><?= e(NAMA_SEKOLAH) ?></p>
    </section>

    <section class="masuk-form">
        <h1><?= e(NAMA_APLIKASI) ?></h1>
        <p class="muted">Petugas dan anggota perpustakaan masuk dari sini.</p>

        <?php foreach (ambil_flash() as $f): ?>
            <div class="pesan pesan-<?= e($f['tipe']) ?>" role="status"><?= e($f['pesan']) ?></div>
        <?php endforeach; ?>
        <?php if ($galat !== ''): ?>
            <div class="pesan pesan-error" role="alert"><?= e($galat) ?></div>
        <?php endif; ?>

        <form method="post" action="login.php" data-validasi>
            <?= csrf_field() ?>
            <div class="field">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" value="<?= e($username) ?>"
                       autocomplete="username" required autofocus>
            </div>
            <div class="field">
                <label for="password">Kata sandi</label>
                <input type="password" id="password" name="password" autocomplete="current-password" required>
            </div>
            <button type="submit" class="tombol tombol-penuh">Masuk</button>
        </form>
    </section>
</div>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
