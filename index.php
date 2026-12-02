<?php
require_once __DIR__ . '/includes/bootstrap.php';

// Pintu masuk: arahkan sesuai status login.
if (pengguna()) {
    redirect(beranda_role(pengguna()['role']));
}
redirect('login.php');
