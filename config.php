<?php
ob_start();
session_start();

$db = new mysqli('localhost', 'root', '', 'pos_kantin');
if ($db->connect_error) {
    die('Koneksi database gagal: ' . $db->connect_error);
}
$db->set_charset('utf8mb4');

function rupiah($angka) { return 'Rp' . number_format($angka, 0, ',', '.'); }
function e($teks) { return htmlspecialchars((string)$teks, ENT_QUOTES, 'UTF-8'); }

function halaman_awal($role) {
    $peta = ['admin' => 'dashboard.php', 'kasir' => 'kasir.php', 'manager' => 'laporan.php'];
    return $peta[$role] ?? 'login.php';
}

// Hanya role yang diizinkan yang boleh membuka halaman. Default: admin saja.
function wajib_login($roles = ['admin']) {
    $role = $_SESSION['admin']['role'] ?? null;
    if (!$role) {
        session_destroy();
        header('Location: login.php');
        exit;
    }
    if (!in_array($role, $roles, true)) {
        header('Location: ' . halaman_awal($role));
        exit;
    }
}