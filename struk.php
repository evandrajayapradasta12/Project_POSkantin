<?php
$boleh = ['kasir', 'admin', 'manager'];
require 'header.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = $db->prepare("SELECT t.*, a.nama AS kasir FROM transaksi t LEFT JOIN admin a ON a.id = t.kasir_id WHERE t.id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$t = $stmt->get_result()->fetch_assoc();
if (!$t) { header('Location: ' . halaman_awal($role)); exit; }

$stmt = $db->prepare("SELECT * FROM transaksi_detail WHERE transaksi_id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$detail = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<style>
@media print{.sisi,.noprint{display:none!important}.konten{padding:0}.panel{border:0}}
.struk{max-width:380px}
.struk .tengah{text-align:center;margin-bottom:12px}
.struk td:last-child,.struk th:last-child{text-align:right}
.struk .jml td{border:0;padding:4px 12px}
</style>

<h1 class="noprint">Transaksi berhasil</h1>
<div class="sub noprint">Struk pembayaran</div>

<div class="panel struk">
  <div class="tengah"><b>POS Kantin</b><br><?= e($t['kode']) ?><br>
    <small><?= e(date('d/m/Y H:i', strtotime($t['created_at']))) ?> &middot; Kasir: <?= e($t['kasir'] ?? '-') ?></small></div>
  <table>
    <tr><th>Menu</th><th>Qty</th><th>Subtotal</th></tr>
    <?php foreach ($detail as $d): ?>
    <tr><td><?= e($d['nama']) ?><br><small><?= rupiah($d['harga']) ?></small></td><td><?= (int)$d['qty'] ?></td><td><?= rupiah($d['subtotal']) ?></td></tr>
    <?php endforeach; ?>
    <tr class="jml"><td colspan="2"><b>Total</b></td><td><b><?= rupiah($t['total']) ?></b></td></tr>
    <tr class="jml"><td colspan="2">Bayar</td><td><?= rupiah($t['bayar']) ?></td></tr>
    <tr class="jml"><td colspan="2">Kembali</td><td><?= rupiah($t['kembali']) ?></td></tr>
  </table>
  <p class="tengah" style="margin-top:14px">Terima kasih!</p>
</div>

<p class="noprint">
  <button class="btn" onclick="window.print()">Cetak struk</button>
  <?php if ($role !== 'manager'): ?><a class="btn abu" href="kasir.php">Transaksi baru</a><?php endif; ?>
  <?php if ($role !== 'kasir'): ?><a class="btn abu" href="laporan.php">Kembali ke laporan</a><?php endif; ?>
</p>
<?php require 'footer.php'; ?>