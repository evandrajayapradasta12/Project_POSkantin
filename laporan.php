<?php
$boleh = ['manager', 'admin'];
require 'header.php';

function tgl_valid($t, $default) { return preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$t) ? $t : $default; }
$dari   = tgl_valid($_GET['dari'] ?? '', date('Y-m-01'));
$sampai = tgl_valid($_GET['sampai'] ?? '', date('Y-m-d'));
$a = "$dari 00:00:00";
$b = "$sampai 23:59:59";

function ambil($db, $sql, $a, $b) {
    $s = $db->prepare($sql);
    $s->bind_param('ss', $a, $b);
    $s->execute();
    return $s->get_result()->fetch_all(MYSQLI_ASSOC);
}

$r1 = ambil($db, "SELECT COUNT(*) n, COALESCE(SUM(total),0) omzet FROM transaksi WHERE created_at BETWEEN ? AND ?", $a, $b)[0];
$r2 = ambil($db, "SELECT COALESCE(SUM(d.qty),0) item, COALESCE(SUM((d.harga - d.harga_beli) * d.qty),0) laba
                  FROM transaksi_detail d JOIN transaksi t ON t.id = d.transaksi_id
                  WHERE t.created_at BETWEEN ? AND ?", $a, $b)[0];
$harian = ambil($db, "SELECT DATE(created_at) tgl, COUNT(*) n, SUM(total) total FROM transaksi
                      WHERE created_at BETWEEN ? AND ? GROUP BY DATE(created_at) ORDER BY tgl", $a, $b);
$terlaris = ambil($db, "SELECT d.nama, SUM(d.qty) qty, SUM(d.subtotal) total
                        FROM transaksi_detail d JOIN transaksi t ON t.id = d.transaksi_id
                        WHERE t.created_at BETWEEN ? AND ? GROUP BY d.menu_id, d.nama ORDER BY qty DESC LIMIT 5", $a, $b);
$daftar = ambil($db, "SELECT t.*, a.nama AS kasir FROM transaksi t LEFT JOIN admin a ON a.id = t.kasir_id
                      WHERE t.created_at BETWEEN ? AND ? ORDER BY t.id DESC LIMIT 100", $a, $b);
$maks = max(array_merge([1], array_map('intval', array_column($harian, 'total'))));
?>
<style>
.filter{display:flex;gap:10px;align-items:end;flex-wrap:wrap;margin-bottom:18px}
.filter label{display:block;font-size:13px;font-weight:600;margin-bottom:4px}
.filter input{padding:9px 10px;border:1px solid #d8cabd;border-radius:8px;font-size:14px}
.batang{display:grid;grid-template-columns:90px 1fr 110px;gap:10px;align-items:center;font-size:13px;margin:6px 0}
.batang .isi{background:#f1e7dd;border-radius:6px;height:18px}
.batang .isi div{background:var(--merah);height:100%;border-radius:6px}
.dua-kolom{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:24px}
@media(max-width:900px){.dua-kolom{grid-template-columns:1fr}}
.panel h2{margin:0 0 10px;font-size:17px}
</style>

<h1>Laporan Penjualan</h1>
<div class="sub">Periode <?= e(date('d/m/Y', strtotime($dari))) ?> sampai <?= e(date('d/m/Y', strtotime($sampai))) ?></div>

<form method="get" class="filter">
  <div><label for="dari">Dari</label><input type="date" id="dari" name="dari" value="<?= e($dari) ?>"></div>
  <div><label for="sampai">Sampai</label><input type="date" id="sampai" name="sampai" value="<?= e($sampai) ?>"></div>
  <button class="btn">Tampilkan</button>
</form>

<div class="ringkas">
  <div class="k1"><b><?= (int)$r1['n'] ?></b>Jumlah Transaksi</div>
  <div class="k2"><b style="font-size:24px"><?= rupiah($r1['omzet']) ?></b>Total Penjualan</div>
  <div class="k3"><b><?= (int)$r2['item'] ?></b>Item Terjual</div>
  <div class="k4"><b style="font-size:24px"><?= rupiah($r2['laba']) ?></b>Estimasi Laba</div>
</div>

<div class="dua-kolom">
  <div class="panel">
    <h2>Grafik penjualan per hari</h2>
    <?php if (!$harian): ?><p style="color:#8a817b">Belum ada transaksi pada periode ini.</p><?php endif; ?>
    <?php foreach ($harian as $h): ?>
    <div class="batang">
      <span><?= e(date('d/m/Y', strtotime($h['tgl']))) ?></span>
      <div class="isi"><div style="width:<?= max(2, round($h['total'] / $maks * 100)) ?>%"></div></div>
      <b><?= rupiah($h['total']) ?></b>
    </div>
    <?php endforeach; ?>
  </div>

  <div class="panel">
    <h2>Menu terlaris</h2>
    <table>
      <tr><th>Menu</th><th>Terjual</th><th>Penjualan</th></tr>
      <?php if (!$terlaris): ?><tr><td colspan="3">Belum ada data.</td></tr><?php endif; ?>
      <?php foreach ($terlaris as $r): ?>
      <tr><td><?= e($r['nama']) ?></td><td><?= (int)$r['qty'] ?></td><td><?= rupiah($r['total']) ?></td></tr>
      <?php endforeach; ?>
    </table>
  </div>
</div>

<div class="panel">
  <h2>Daftar transaksi</h2>
  <table>
    <tr><th>Kode</th><th>Waktu</th><th>Kasir</th><th>Total</th><th>Struk</th></tr>
    <?php if (!$daftar): ?><tr><td colspan="5">Belum ada transaksi pada periode ini.</td></tr><?php endif; ?>
    <?php foreach ($daftar as $t): ?>
    <tr>
      <td><?= e($t['kode']) ?></td>
      <td><?= e(date('d/m/Y H:i', strtotime($t['created_at']))) ?></td>
      <td><?= e($t['kasir'] ?? '-') ?></td>
      <td><?= rupiah($t['total']) ?></td>
      <td><a class="btn kecil abu" href="struk.php?id=<?= $t['id'] ?>">Lihat</a></td>
    </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php require 'footer.php'; ?>