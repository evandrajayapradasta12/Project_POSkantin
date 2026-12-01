<?php
require 'header.php';
$jml_menu   = $db->query("SELECT COUNT(*) c FROM menu")->fetch_assoc()['c'];
$jml_kat    = $db->query("SELECT COUNT(*) c FROM kategori")->fetch_assoc()['c'];
$total_stok = $db->query("SELECT COALESCE(SUM(stok),0) c FROM menu")->fetch_assoc()['c'];
$habis      = $db->query("SELECT COUNT(*) c FROM menu WHERE stok <= 0")->fetch_assoc()['c'];
?>
<h1>Dashboard</h1>
<div class="sub">Ringkasan data menu kantin</div>
<div class="ringkas">
  <div class="k1"><b><?= $jml_menu ?></b>Jumlah Menu</div>
  <div class="k2"><b><?= $jml_kat ?></b>Jumlah Kategori</div>
  <div class="k3"><b><?= $total_stok ?></b>Total Stok</div>
  <div class="k4"><b><?= $habis ?></b>Menu Stok Habis</div>
</div>
<div class="panel">
  <table>
    <tr><th>Nama</th><td><?= e($_SESSION['admin']['nama']) ?></td></tr>
    <tr><th>Level</th><td>Admin</td></tr>
  </table>
</div>
<?php require 'footer.php'; ?>