<?php
require_once __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valid()) {
    unset($_SESSION['user']);
    session_regenerate_id(true);
    flash('info', 'Anda sudah keluar.');
}
redirect('login.php');
