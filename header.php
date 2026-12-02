<?php
/**
 * Kerangka halaman (kepala + menu samping).
 * Variabel yang disiapkan halaman: $judul, $menuAktif
 */
$user = pengguna();
$menuAktif = $menuAktif ?? '';

$menu = $user['role'] === 'petugas'
    ? [
        [['dashboard', 'Dashboard', 'views/admin/dashboard.php'],
         ['katalog', 'Katalog', 'views/katalog.php']],
        [['buku', 'Data buku', 'views/admin/buku.php'],
         ['kategori', 'Kategori dan rak', 'views/admin/kategori.php'],
         ['anggota', 'Anggota', 'views/admin/anggota.php']],
        [['peminjaman', 'Peminjaman', 'views/admin/peminjaman.php'],
         ['laporan', 'Laporan', 'views/admin/laporan.php']],
    ]
    : [
        [['katalog', 'Katalog', 'views/katalog.php'],
         ['riwayat', 'Pinjaman saya', 'views/anggota/riwayat.php']],
    ];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul ?? 'Beranda') ?> - <?= e(NAMA_APLIKASI) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Atkinson+Hyperlegible:ital,wght@0,400;0,700;1,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body class="aplikasi">
<header class="bilah-atas">
    <button type="button" class="tombol-menu" id="tombol-menu" aria-controls="sisi" aria-expanded="false">Menu</button>
    <span class="nama-app"><?= e(NAMA_APLIKASI) ?></span>
</header>

<aside class="sisi" id="sisi">
    <a class="merek" href="<?= e(url(beranda_role($user['role']))) ?>">
        <span class="merek-nama"><?= e(NAMA_APLIKASI) ?></span>
        <span class="merek-sekolah"><?= e(NAMA_SEKOLAH) ?></span>
    </a>
    <nav class="menu" aria-label="Menu utama">
        <?php foreach ($menu as $kelompok): ?>
            <ul>
                <?php foreach ($kelompok as [$kunci, $nama, $tujuan]): ?>
                    <li>
                        <a href="<?= e(url($tujuan)) ?>"<?= $menuAktif === $kunci ? ' class="aktif" aria-current="page"' : '' ?>>
                            <?= e($nama) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endforeach; ?>
    </nav>
    <div class="akun">
        <div class="akun-nama"><?= e($user['nama']) ?></div>
        <div class="akun-peran"><?= $user['role'] === 'petugas' ? 'Petugas perpustakaan' : 'Anggota' ?></div>
        <form method="post" action="<?= e(url('logout.php')) ?>">
            <?= csrf_field() ?>
            <button type="submit" class="tombol tombol-garis tombol-kecil">Keluar</button>
        </form>
    </div>
</aside>

<main class="isi" id="isi">
    <?php foreach (ambil_flash() as $f): ?>
        <div class="pesan pesan-<?= e($f['tipe']) ?>" role="status"><?= e($f['pesan']) ?></div>
    <?php endforeach; ?>
