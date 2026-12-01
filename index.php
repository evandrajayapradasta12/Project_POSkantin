<?php
require 'config.php';

$cari = trim($_GET['q'] ?? '');
$kat  = (int)($_GET['kategori'] ?? 0);

$sql = "SELECT m.*, k.nama AS kategori FROM menu m JOIN kategori k ON k.id = m.kategori_id WHERE 1=1";
$tipe = ''; $param = [];
if ($cari !== '') { $sql .= " AND m.nama LIKE ?"; $tipe .= 's'; $param[] = "%$cari%"; }
if ($kat > 0)     { $sql .= " AND m.kategori_id = ?"; $tipe .= 'i'; $param[] = $kat; }
$sql .= " ORDER BY m.terjual DESC";

$stmt = $db->prepare($sql);
if ($param) $stmt->bind_param($tipe, ...$param);
$stmt->execute();
$menu = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$daftar_kategori = $db->query("SELECT * FROM kategori ORDER BY id")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Menu Kantin</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<div class="atas">
  <form method="get">
    <?php if ($kat): ?><input type="hidden" name="kategori" value="<?= $kat ?>"><?php endif; ?>
    <input type="search" name="q" value="<?= e($cari) ?>" placeholder="Cari menu, misalnya mie atau es teh">
    <button class="btn">Cari</button>
    <a class="btn abu" href="login.php">Login Admin</a>
  </form>
</div>

<div class="kategori">
  <a href="index.php" class="<?= $kat ? '' : 'aktif' ?>">Semua</a>
  <?php foreach ($daftar_kategori as $k): ?>
    <a href="?kategori=<?= $k['id'] ?>" class="<?= $kat == $k['id'] ? 'aktif' : '' ?>"><?= e($k['nama']) ?></a>
  <?php endforeach; ?>
</div>

<?php if (!$menu): ?>
  <p class="kosong-hasil">Menu tidak ditemukan. Coba kata kunci lain.</p>
<?php else: ?>
<div class="grid">
  <?php foreach ($menu as $m): ?>
  <div class="kartu">
    <?php if ($m['gambar']): ?>
      <img src="<?= e($m['gambar']) ?>" alt="<?= e($m['nama']) ?>" referrerpolicy="no-referrer">
    <?php else: ?>
      <div class="kosong">Belum ada foto</div>
    <?php endif; ?>
    <div class="isi">
      <h3><?= e($m['nama']) ?></h3>
      <div class="harga"><?= rupiah($m['harga_jual']) ?></div>
      <div class="meta"><?= e($m['kategori']) ?> &middot; <?= (int)$m['terjual'] ?> terjual</div>
      <?php if ($m['stok'] <= 0): ?><div class="habis">Stok habis</div><?php endif; ?>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
</body>
</html>