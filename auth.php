<?php
/** Session, login guard (middleware), dan pembatasan role. */

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

function pengguna(): ?array
{
    return $_SESSION['user'] ?? null;
}

function beranda_role(string $role): string
{
    return $role === 'petugas' ? 'views/admin/dashboard.php' : 'views/katalog.php';
}

/** Halaman internal: wajib sudah login, kalau belum diarahkan ke login.php. */
function wajib_login(): void
{
    if (!pengguna()) {
        flash('info', 'Masuk dulu untuk membuka halaman itu.');
        redirect('login.php');
    }
}

/** Halaman khusus satu role. */
function wajib_role(string $role): void
{
    wajib_login();
    if (pengguna()['role'] !== $role) {
        flash('error', 'Halaman itu tidak tersedia untuk akun Anda.');
        redirect(beranda_role(pengguna()['role']));
    }
}

/**
 * Pembuka setiap file di folder actions/: cek role, metode POST, dan token CSRF.
 * $kembali = halaman tujuan bila pemeriksaan gagal.
 */
function siapkan_aksi(string $role, string $kembali): void
{
    wajib_role($role);
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect($kembali);
    }
    if (!csrf_valid()) {
        flash('error', 'Sesi formulir sudah kedaluwarsa. Muat ulang halaman, lalu coba lagi.');
        redirect($kembali);
    }
}
