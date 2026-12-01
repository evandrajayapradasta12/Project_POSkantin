<?php
$boleh = ['kasir', 'admin'];
require 'header.php';

$error = '';
$awal = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $items = json_decode($_POST['keranjang'] ?? '[]', true);
    $bayar = (int)($_POST['bayar'] ?? 0);

    if (is_array($items)) {
        foreach ($items as $it) {
            if ((int)($it['id'] ?? 0) > 0 && (int)($it['qty'] ?? 0) > 0) {
                $awal[(int)$it['id']] = (int)$it['qty'];
            }
        }
    }

    if (!$awal) {
        $error = 'Keranjang masih kosong.';
    } else {
        $db->begin_transaction();
        try {
            $total = 0;
            $baris = [];
            foreach ($awal as $mid => $qty) {
                $s = $db->prepare("SELECT id, nama, harga_jual, harga_beli, stok FROM menu WHERE id = ? FOR UPDATE");
                $s->bind_param('i', $mid);
                $s->execute();
                $mn = $s->get_result()->fetch_assoc();
                if (!$mn) throw new Exception('Ada menu yang sudah tidak tersedia.');
                if ($mn['stok'] < $qty) throw new Exception("Stok {$mn['nama']} tidak cukup (sisa {$mn['stok']}).");
                $sub = $mn['harga_jual'] * $qty;
                $total += $sub;
                $baris[] = [$mn, $qty, $sub];
            }
            if ($bayar < $total) throw new Exception('Uang bayar kurang dari total ' . rupiah($total) . '.');

            $kembali = $bayar - $total;
            $kode = 'TRX' . date('ymdHis') . rand(10, 99);
            $kasir_id = (int)$_SESSION['admin']['id'];

            $t = $db->prepare("INSERT INTO transaksi (kode, kasir_id, total, bayar, kembali) VALUES (?,?,?,?,?)");
            $t->bind_param('siiii', $kode, $kasir_id, $total, $bayar, $kembali);
            $t->execute();
            $tid = $db->insert_id;

            foreach ($baris as [$mn, $qty, $sub]) {
                $d = $db->prepare("INSERT INTO transaksi_detail (transaksi_id, menu_id, nama, harga, harga_beli, qty, subtotal) VALUES (?,?,?,?,?,?,?)");
                $d->bind_param('iisiiii', $tid, $mn['id'], $mn['nama'], $mn['harga_jual'], $mn['harga_beli'], $qty, $sub);
                $d->execute();
                $u = $db->prepare("UPDATE menu SET stok = stok - ?, terjual = terjual + ? WHERE id = ?");
                $u->bind_param('iii', $qty, $qty, $mn['id']);
                $u->execute();
            }

            $db->commit();
            header('Location: struk.php?id=' . $tid);
            exit;
        } catch (Exception $ex) {
            $db->rollback();
            $error = $ex->getMessage();
        }
    }
}

$menu = $db->query("SELECT m.id, m.nama, m.harga_jual AS harga, m.stok, m.gambar FROM menu m WHERE m.stok > 0 ORDER BY m.terjual DESC")->fetch_all(MYSQLI_ASSOC);
?>
<style>
.kasir{display:grid;grid-template-columns:1fr 340px;gap:16px;align-items:start}
@media(max-width:980px){.kasir{grid-template-columns:1fr}}
.cari-kasir{width:100%;padding:11px 14px;border:2px solid var(--merah);border-radius:8px;font-size:15px}
.daftar-menu{display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));gap:10px;margin-top:12px}
.item-menu{background:#fff;border:1px solid var(--garis);border-radius:10px;padding:0 0 10px;cursor:pointer;text-align:left;font:inherit;color:inherit;display:flex;flex-direction:column;overflow:hidden}
.item-menu:hover{border-color:var(--merah)}
.item-menu:focus-visible,.qty button:focus-visible{outline:3px solid #ffb199;outline-offset:2px}
.item-menu img,.foto-kosong{width:100%;aspect-ratio:1;object-fit:cover;background:#f1e7dd}
.foto-kosong{display:flex;align-items:center;justify-content:center;font-size:12px;color:var(--abu)}
.item-menu .nm{padding:8px 10px 0;font-size:14px}
.item-menu .hg{padding:2px 10px 0;color:var(--merah);font-weight:700}
.item-menu .st{padding:0 10px;font-size:12px;color:var(--abu)}
.keranjang{position:sticky;top:16px}
.keranjang h2{margin:0 0 10px;font-size:18px}
.baris-item{display:grid;grid-template-columns:1fr auto auto;gap:10px;align-items:center;padding:8px 0;border-bottom:1px solid var(--garis);font-size:14px}
.baris-item small{display:block;color:var(--abu)}
.qty{display:flex;align-items:center;gap:6px}
.qty button{width:28px;height:28px;border:1px solid var(--garis);background:#fff;border-radius:6px;cursor:pointer;font-size:16px}
.baris{display:flex;justify-content:space-between;padding:10px 0;font-size:15px}
.baris.total{font-size:18px}
.kosong-k{color:var(--abu);font-size:14px}
</style>

<h1>Kasir</h1>
<div class="sub">Pilih menu, atur jumlah, lalu proses pembayaran</div>
<?php if ($error): ?><div class="pesan err"><?= e($error) ?></div><?php endif; ?>

<div class="kasir">
  <div>
    <input type="search" id="cari" class="cari-kasir" placeholder="Cari menu...">
    <div class="daftar-menu" id="daftar"></div>
  </div>

  <form method="post" class="panel keranjang form" id="form-bayar">
    <h2>Keranjang</h2>
    <div id="isi"></div>
    <div class="baris total"><span>Total</span><b id="total">Rp0</b></div>
    <label for="bayar">Uang bayar (Rp)</label>
    <input type="number" id="bayar" name="bayar" min="0" inputmode="numeric">
    <p style="margin:8px 0"><button type="button" class="btn abu kecil" id="pas">Uang pas</button></p>
    <div class="baris"><span>Kembali</span><b id="kembali">Rp0</b></div>
    <input type="hidden" name="keranjang" id="keranjang">
    <button class="btn" id="btn-bayar" style="width:100%" disabled>Bayar</button>
  </form>
</div>

<script>
const MENU = <?= json_encode($menu, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const peta = {};
MENU.forEach(m => peta[m.id] = m);
let keranjang = <?= json_encode((object)$awal) ?>;
Object.keys(keranjang).forEach(id => { if (!peta[id]) delete keranjang[id]; });

const rp = n => 'Rp' + Number(n).toLocaleString('id-ID');
const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

function fotoHtml(m) {
  return m.gambar && /^https?:\/\//i.test(m.gambar)
    ? `<img src="${esc(m.gambar)}" alt="" referrerpolicy="no-referrer">`
    : '<div class="foto-kosong">Tanpa foto</div>';
}

function tampilMenu() {
  const kata = document.getElementById('cari').value.toLowerCase();
  const hasil = MENU.filter(m => m.nama.toLowerCase().includes(kata));
  document.getElementById('daftar').innerHTML = hasil.map(m =>
    `<button type="button" class="item-menu" data-id="${m.id}">${fotoHtml(m)}
      <span class="nm">${esc(m.nama)}</span>
      <span class="hg">${rp(m.harga)}</span>
      <span class="st">Stok ${Number(m.stok)}</span></button>`
  ).join('') || '<p class="kosong-k">Menu tidak ditemukan.</p>';
}

function render() {
  let total = 0;
  const ids = Object.keys(keranjang);
  document.getElementById('isi').innerHTML = ids.length ? ids.map(id => {
    const m = peta[id], q = keranjang[id], sub = Number(m.harga) * q;
    total += sub;
    return `<div class="baris-item">
      <div>${esc(m.nama)}<small>${rp(m.harga)}</small></div>
      <div class="qty">
        <button type="button" data-aksi="kurang" data-id="${id}" aria-label="Kurangi">-</button>
        <span>${q}</span>
        <button type="button" data-aksi="tambah" data-id="${id}" aria-label="Tambah">+</button>
      </div>
      <b>${rp(sub)}</b></div>`;
  }).join('') : '<p class="kosong-k">Belum ada pesanan. Klik menu di sebelah kiri.</p>';

  const bayar = Number(document.getElementById('bayar').value) || 0;
  document.getElementById('total').textContent = rp(total);
  document.getElementById('kembali').textContent = rp(Math.max(0, bayar - total));
  document.getElementById('btn-bayar').disabled = !(total > 0 && bayar >= total);
  window.totalSekarang = total;
}

function tambah(id) {
  const q = keranjang[id] || 0;
  if (q < Number(peta[id].stok)) keranjang[id] = q + 1;
  render();
}
function kurang(id) {
  if (!keranjang[id]) return;
  keranjang[id]--;
  if (keranjang[id] <= 0) delete keranjang[id];
  render();
}

document.getElementById('daftar').addEventListener('click', ev => {
  const tombol = ev.target.closest('.item-menu');
  if (tombol) tambah(tombol.dataset.id);
});
document.getElementById('isi').addEventListener('click', ev => {
  const t = ev.target.closest('button[data-aksi]');
  if (!t) return;
  t.dataset.aksi === 'tambah' ? tambah(t.dataset.id) : kurang(t.dataset.id);
});
document.getElementById('cari').addEventListener('input', tampilMenu);
document.getElementById('bayar').addEventListener('input', render);
document.getElementById('pas').addEventListener('click', () => {
  document.getElementById('bayar').value = window.totalSekarang || 0;
  render();
});
document.getElementById('form-bayar').addEventListener('submit', () => {
  const data = Object.keys(keranjang).map(id => ({ id: Number(id), qty: keranjang[id] }));
  document.getElementById('keranjang').value = JSON.stringify(data);
});

tampilMenu();
render();
</script>
<?php require 'footer.php'; ?>