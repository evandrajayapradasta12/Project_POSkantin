<?php
require 'header.php';
$data = $db->query("SELECT m.*, k.nama AS kategori FROM menu m JOIN kategori k ON k.id = m.kategori_id ORDER BY m.id DESC")->fetch_all(MYSQLI_ASSOC);
?>
<h1>Data Menu</h1>
<div class="sub">Kelola makanan dan minuman yang dijual</div>

<?php if (isset($_GET['ok'])): ?><div class="pesan ok"><?= e($_GET['ok']) ?></div><?php endif; ?>

<p><a class="btn" href="menu_form.php">Tambah menu</a></p>
<div class="panel">
<table>
  <tr><th>No.</th><th>Menu</th><th>Kategori</th><th>Harga beli</th><th>Harga jual</th><th>Stok</th><th>Gambar</th><th>Aksi</th></tr>
  <?php if (!$data): ?><tr><td colspan="8">Belum ada menu. Klik "Tambah menu" untuk mulai.</td></tr><?php endif; ?>
  <?php foreach ($data as $i => $m): ?>
  <tr>
    <td><?= $i + 1 ?></td>
    <td><b><?= e($m['nama']) ?></b><br><small><?= e(mb_strimwidth((string)$m['deskripsi'], 0, 45, '...')) ?></small></td>
    <td><?= e($m['kategori']) ?></td>
    <td><?= rupiah($m['harga_beli']) ?></td>
    <td><?= rupiah($m['harga_jual']) ?></td>
    <td><?= (int)$m['stok'] ?></td>
    <td><?php if ($m['gambar']): ?><img src="<?= e($m['gambar']) ?>" alt="" referrerpolicy="no-referrer"><?php else: ?>-<?php endif; ?></td>
    <td>
      <a class="btn kecil" href="menu_form.php?id=<?= $m['id'] ?>">Edit</a>
      <form method="post" action="menu_hapus.php" style="display:inline" onsubmit="return confirm('Hapus menu ini?')">
        <input type="hidden" name="id" value="<?= $m['id'] ?>">
        <button class="btn kecil abu">Hapus</button>
      </form>
    </td>
  </tr>
  <?php endforeach; ?>
</table>
</div>
<?php require 'footer.php'; ?>