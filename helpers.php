<?php
/** Fungsi bantu umum: escape, URL, format, flash, CSRF, paginasi. */

const NAMA_BULAN = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
    7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];

/** Escape keluaran HTML (pencegah XSS). */
function e($nilai): string
{
    return htmlspecialchars((string) $nilai, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function hari_ini(): string
{
    return date('Y-m-d');
}

function rupiah($angka): string
{
    return 'Rp' . number_format((float) $angka, 0, ',', '.');
}

function tanggal(?string $tgl): string
{
    if (!$tgl) {
        return '-';
    }
    $t = strtotime($tgl);
    return date('j', $t) . ' ' . NAMA_BULAN[(int) date('n', $t)] . ' ' . date('Y', $t);
}

/** Ubah "2026-10" menjadi "Oktober 2026". */
function nama_bulan(string $ym): string
{
    [$tahun, $bulan] = explode('-', $ym);
    return NAMA_BULAN[(int) $bulan] . ' ' . $tahun;
}

function tanggal_valid(?string $tgl): bool
{
    if (!$tgl) {
        return false;
    }
    $d = DateTime::createFromFormat('Y-m-d', $tgl);
    return $d && $d->format('Y-m-d') === $tgl;
}

function kode_peminjaman(int $id): string
{
    return 'PJ-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
}

/**
 * Denda = hari terlambat x tarif x jumlah buku.
 * Mengembalikan ['hari' => int, 'denda' => int].
 */
function hitung_denda(string $jatuhTempo, string $tglKembali, int $jumlahBuku): array
{
    $jt = new DateTime($jatuhTempo);
    $kb = new DateTime($tglKembali);
    $hari = $kb > $jt ? (int) $jt->diff($kb)->days : 0;
    return ['hari' => $hari, 'denda' => $hari * TARIF_DENDA_PER_HARI * $jumlahBuku];
}

/** Lencana status kecil. $jenis: ok | warn | bad | netral */
function lencana(string $teks, string $jenis = 'netral'): string
{
    return '<span class="lencana lencana-' . e($jenis) . '">' . e($teks) . '</span>';
}

/* ---------- Pesan sekali tampil (flash) ---------- */

function flash(string $tipe, string $pesan): void
{
    $_SESSION['flash'][] = ['tipe' => $tipe, 'pesan' => $pesan];
}

function ambil_flash(): array
{
    $daftar = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $daftar;
}

/* ---------- Isian formulir yang dikembalikan saat validasi gagal ---------- */

function simpan_input_lama(array $post): void
{
    unset($post['csrf'], $post['password']);
    $_SESSION['lama'] = $post;
}

function lama(string $kunci, $bawaan = '')
{
    return $_SESSION['lama'][$kunci] ?? $bawaan;
}

/* ---------- CSRF ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string) $_POST['csrf']);
}

/* ---------- Paginasi ---------- */

function halaman_aktif(): int
{
    return max(1, (int) ($_GET['hal'] ?? 1));
}

function link_halaman(int $hal): string
{
    $q = $_GET;
    $q['hal'] = $hal;
    return '?' . http_build_query($q);
}

function render_paginasi(int $hal, int $totalHal): string
{
    if ($totalHal <= 1) {
        return '';
    }
    $tampil = [];
    for ($i = 1; $i <= $totalHal; $i++) {
        if ($i === 1 || $i === $totalHal || abs($i - $hal) <= 1) {
            $tampil[] = $i;
        }
    }
    $html = '<nav class="paginasi" aria-label="Halaman data">';
    $html .= $hal > 1
        ? '<a href="' . e(link_halaman($hal - 1)) . '">Sebelumnya</a>'
        : '<span class="mati">Sebelumnya</span>';
    $sebelum = 0;
    foreach ($tampil as $i) {
        if ($sebelum && $i - $sebelum > 1) {
            $html .= '<span class="titik">…</span>';
        }
        $html .= $i === $hal
            ? '<span class="aktif" aria-current="page">' . $i . '</span>'
            : '<a href="' . e(link_halaman($i)) . '">' . $i . '</a>';
        $sebelum = $i;
    }
    $html .= $hal < $totalHal
        ? '<a href="' . e(link_halaman($hal + 1)) . '">Berikutnya</a>'
        : '<span class="mati">Berikutnya</span>';
    return $html . '</nav>';
}

/** Hitung jumlah halaman dan offset dengan aman. */
function atur_halaman(int $totalData, int $perHalaman = DATA_PER_HALAMAN): array
{
    $totalHal = max(1, (int) ceil($totalData / $perHalaman));
    $hal = min(halaman_aktif(), $totalHal);
    return [$hal, $totalHal, ($hal - 1) * $perHalaman];
}
