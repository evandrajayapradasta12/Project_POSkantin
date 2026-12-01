<?php
require_once 'config.php';
wajib_login($boleh ?? ['admin']);

$role = $_SESSION['admin']['role'];
$halaman = basename($_SERVER['PHP_SELF']);

$nav = [
    'admin'   => [['dashboard.php', 'Dashboard'], ['menu.php', 'Data Menu'], ['kasir.php', 'Kasir'], ['laporan.php', 'Laporan Penjualan']],
    'kasir'   => [['kasir.php', 'Kasir']],
    'manager' => [['laporan.php', 'Laporan Penjualan']],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Kantin <?= e(ucfirst($role)) ?></title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<div class="admin">
  <aside class="sisi">
    <div class="logo">Kantin <?= e(ucfirst($role)) ?></div>
    <div class="user"><?= e($_SESSION['admin']['nama']) ?><br><small>Online &middot; <?= e(ucfirst($role)) ?></small></div>
    <nav>
      <?php foreach ($nav[$role] as [$file, $label]):
        $aktif = $halaman === $file
          || ($file === 'menu.php' && $halaman === 'menu_form.php')
          || ($file === 'kasir.php' && $halaman === 'struk.php'); ?>
        <a href="<?= $file ?>" class="<?= $aktif ? 'aktif' : '' ?>"><?= $label ?></a>
      <?php endforeach; ?>
      <a href="index.php" target="_blank">Lihat Katalog</a>
      <a href="logout.php">Logout</a>
    </nav>
  </aside>
  <main class="konten">