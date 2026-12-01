<?php
require 'header.php';

$id = (int)($_GET['id'] ?? 0);
$m = ['kategori_id' => '', 'nama' => '', 'deskripsi' => '', 'harga_beli' => '', 'harga_jual' => '', 'stok' => 0, 'gambar' => ''];
if ($id) {
    $stmt = $db->prepare("SELECT * FROM menu WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $m = $stmt->get_result()->fetch_assoc();
    if (!$m) { header('Location: menu.php'); exit; }
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kategori_id = (int)$_POST['kategori_id'];
    $nama        = trim($_POST['nama']);
    $deskripsi   = trim($_POST['deskripsi']);
    $harga_beli  = max(0, (int)$_POST['harga_beli']);
    $harga_jual  = max(0, (int)$_POST['harga_jual']);
    $stok        = max(0, (int)$_POST['stok']);
    $gambar      = trim($_POST['gambar'] ?? '');

    if ($nama === '' || !$kategori_id) {
        $error = 'Nama menu dan kategori wajib diisi.';
    } elseif ($gambar !== '' && !preg_match('#^https?://#i', $gambar)) {
        $error = 'Link gambar harus diawali http:// atau https://';
    }

    if (!$error) {
        if ($id) {
            $stmt = $db->prepare("UPDATE menu SET kategori_id=?, nama=?, deskripsi=?, harga_beli=?, harga_jual=?, stok=?, gambar=? WHERE id=?");
            $stmt->bind_param('issiiisi', $kategori_id, $nama, $deskripsi, $harga_beli, $harga_jual, $stok, $gambar, $id);
        } else {
            $stmt = $db->prepare("INSERT INTO menu (kategori_id, nama, deskripsi, harga_beli, harga_jual, stok, gambar) VALUES (?,?,?,?,?,?,?)");
            $stmt->bind_param('issiiis', $kategori_id, $nama, $deskripsi, $harga_beli, $harga_jual, $stok, $gambar);
        }
        $stmt->execute();
        header('Location: menu.php?ok=' . urlencode($id ? 'Menu diperbarui.' : 'Menu ditambahkan.'));
        exit;
    }
    $m = array_merge($m, $_POST);
}
$kategori = $db->query("SELECT * FROM kategori ORDER BY nama")->fetch_all(MYSQLI_ASSOC);
?>
<h1><?= $id ? 'Edit menu' : 'Tambah menu' ?></h1>
<div class="sub">Isi data menu lalu simpan</div>
<?php if ($error): ?><div class="pesan err"><?= e($error) ?></div><?php endif; ?>

<div class="panel" style="max-width:620px">
<form method="post" class="form">
  <label for="nama">Nama menu</label>
  <input id="nama" name="nama" value="<?= e($m['nama']) ?>" required>

  <label for="kategori_id">Kategori</label>
  <select id="kategori_id" name="kategori_id" required>
    <option value="">Pilih kategori</option>
    <?php foreach ($kategori as $k): ?>
      <option value="<?= $k['id'] ?>" <?= $m['kategori_id'] == $k['id'] ? 'selected' : '' ?>><?= e($k['nama']) ?></option>
    <?php endforeach; ?>
  </select>

  <label for="deskripsi">Deskripsi</label>
  <textarea id="deskripsi" name="deskripsi" rows="3"><?= e($m['deskripsi']) ?></textarea>

  <div class="dua">
    <div><label for="hb">Harga beli (Rp)</label><input id="hb" type="number" min="0" name="harga_beli" value="<?= e($m['harga_beli']) ?>" required></div>
    <div><label for="hj">Harga jual (Rp)</label><input id="hj" type="number" min="0" name="harga_jual" value="<?= e($m['harga_jual']) ?>" required></div>
  </div>

  <label for="stok">Stok</label>
  <input id="stok" type="number" min="0" name="stok" value="<?= e($m['stok']) ?>" required>

  <label for="gambar">Link gambar</label>
  <?php if (!empty($m['gambar'])): ?><img src="<?= e($m['gambar']) ?>" alt="" referrerpolicy="no-referrer" style="width:90px;height:90px;object-fit:cover;border-radius:8px;display:block;margin-bottom:8px"><?php endif; ?>
  <input id="gambar" type="text" name="gambar" value="<?= e($m['gambar']) ?>" placeholder="https://contoh.com/foto-nasi-goreng.jpg">
  <small style="color:#8a817b">Tempel link langsung ke gambar. Boleh dikosongkan.</small>

  <p style="margin-top:20px"><button class="btn">Simpan menu</button> <a class="btn abu" href="menu.php">Batal</a></p>
</form>
</div>
<?php require 'footer.php'; ?>