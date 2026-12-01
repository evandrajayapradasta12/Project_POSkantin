<?php
require 'config.php';

// Akun awal dibuat otomatis jika belum ada. Segera ganti password-nya.
$akun_awal = [
    ['Administrator', 'admin',   'admin123',   'admin'],
    ['Kasir',         'kasir',   'kasir123',   'kasir'],
    ['Manager',       'manager', 'manager123', 'manager'],
];
foreach ($akun_awal as [$nm, $un, $pw, $rl]) {
    $cek = $db->prepare("SELECT id FROM admin WHERE username = ?");
    $cek->bind_param('s', $un);
    $cek->execute();
    if (!$cek->get_result()->fetch_assoc()) {
        $hash = password_hash($pw, PASSWORD_DEFAULT);
        $ins = $db->prepare("INSERT INTO admin (nama, username, password, role) VALUES (?,?,?,?)");
        $ins->bind_param('ssss', $nm, $un, $hash, $rl);
        $ins->execute();
    }
}

// Sudah login? langsung ke halaman sesuai peran
if (!empty($_SESSION['admin']['role'])) {
    header('Location: ' . halaman_awal($_SESSION['admin']['role']));
    exit;
}

$error = '';
$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $stmt = $db->prepare("SELECT * FROM admin WHERE username = ?");
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    if ($user && password_verify($_POST['password'] ?? '', $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['admin'] = ['id' => $user['id'], 'nama' => $user['nama'], 'role' => $user['role']];
        header('Location: ' . halaman_awal($user['role']));
        exit;
    }
    $error = 'Username atau password salah. Periksa lagi lalu coba masuk.';
}

$papan = $db->query("SELECT nama, harga_jual FROM menu ORDER BY terjual DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk - POS Kantin</title>
<style>
:root{--cabai:#d93a1f;--cabai-tua:#a82a14;--krem:#fff6ea;--arang:#2a2220;--abu:#7d726b;--garis:#e6d8ca;--kapur:#fff3e2}
*{box-sizing:border-box}
html,body{height:100%}
body{margin:0;font-family:"Segoe UI",system-ui,sans-serif;color:var(--arang);background:var(--krem)}
.halaman{min-height:100%;display:grid;grid-template-columns:1.05fr 1fr}
.papan{background:var(--cabai);background-image:radial-gradient(circle at 15% 10%,rgba(255,255,255,.08) 0 2px,transparent 3px);background-size:26px 26px;color:var(--kapur);padding:56px 56px 40px;display:flex;flex-direction:column;justify-content:space-between}
.merek{font-size:15px;font-weight:600;letter-spacing:.02em}
.papan h2{font-size:clamp(34px,4.6vw,56px);line-height:1.05;margin:0 0 28px;font-weight:800;max-width:11ch}
.daftar{list-style:none;margin:0;padding:0;max-width:420px}
.daftar li{display:flex;align-items:baseline;gap:10px;font-size:18px;padding:9px 0}
.daftar .titik{flex:1;border-bottom:2px dotted rgba(255,243,226,.55);transform:translateY(-4px)}
.daftar b{white-space:nowrap}
.catatan{font-size:13px;opacity:.85;margin:0}
.panel{display:flex;align-items:center;justify-content:center;padding:32px 24px}
.kotak{width:100%;max-width:380px}
.kotak h1{font-size:30px;margin:0 0 6px;font-weight:800}
.kotak .sub{margin:0 0 28px;color:var(--abu)}
label{display:block;font-size:14px;font-weight:600;margin:0 0 6px}
.isian{position:relative;margin-bottom:18px}
input{width:100%;padding:13px 14px;font-size:16px;font-family:inherit;color:var(--arang);background:#fff;border:1.5px solid var(--garis);border-radius:10px}
input:focus-visible,button:focus-visible{outline:3px solid #ffb9a8;outline-offset:2px;border-color:var(--cabai)}
.isian input.sandi{padding-right:96px}
.lihat{position:absolute;right:6px;top:50%;transform:translateY(-50%);background:none;border:0;color:var(--cabai-tua);font-weight:600;font-size:13px;padding:8px 10px;border-radius:8px;cursor:pointer}
.lihat:hover{background:#fdece6}
.masuk{width:100%;margin-top:6px;padding:14px;border:0;border-radius:10px;background:var(--cabai);color:#fff;font-size:16px;font-weight:700;cursor:pointer}
.masuk:hover{background:var(--cabai-tua)}
.galat{background:#fde6e0;color:#8f2412;border-left:4px solid var(--cabai);padding:11px 14px;border-radius:8px;font-size:14px;margin-bottom:20px}
.kaki{margin-top:26px;font-size:13px}
.kaki a{color:var(--cabai-tua);font-weight:600;text-decoration:none}
.kaki a:hover{text-decoration:underline}
@media(max-width:820px){
  .halaman{grid-template-columns:1fr}
  .papan{padding:28px 24px 24px;gap:18px}
  .papan h2{font-size:30px;margin-bottom:14px;max-width:none}
  .daftar li:nth-child(n+4),.catatan{display:none}
  .daftar li{font-size:16px;padding:6px 0}
  .panel{padding:32px 24px 48px;align-items:flex-start}
}
</style>
</head>
<body>
<div class="halaman">

  <section class="papan" aria-label="Menu terlaris">
    <div class="merek">POS Kantin</div>
    <div>
      <h2>Menu hari ini</h2>
      <?php if ($papan): ?>
      <ul class="daftar">
        <?php foreach ($papan as $p): ?>
        <li><span><?= e($p['nama']) ?></span><span class="titik"></span><b><?= rupiah($p['harga_jual']) ?></b></li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </div>
    <p class="catatan">Menu terlaris dari data yang kamu kelola.</p>
  </section>

  <main class="panel">
    <div class="kotak">
      <h1>Masuk</h1>
      <p class="sub">Untuk admin, kasir, dan manager.</p>

      <?php if ($error): ?>
        <div class="galat" role="alert"><?= e($error) ?></div>
      <?php endif; ?>

      <form method="post">
        <div class="isian">
          <label for="username">Username</label>
          <input id="username" name="username" value="<?= e($username) ?>" autocomplete="username" required <?= $error ? '' : 'autofocus' ?>>
        </div>
        <div class="isian">
          <label for="password">Password</label>
          <input id="password" class="sandi" type="password" name="password" autocomplete="current-password" required <?= $error ? 'autofocus' : '' ?>>
          <button type="button" class="lihat" id="lihat" aria-controls="password">Lihat</button>
        </div>
        <button class="masuk">Masuk</button>
      </form>

      <p class="kaki"><a href="index.php">Lihat katalog menu</a></p>
    </div>
  </main>

</div>

<script>
const kolom = document.getElementById('password');
const tombol = document.getElementById('lihat');
tombol.addEventListener('click', () => {
  const tampil = kolom.type === 'password';
  kolom.type = tampil ? 'text' : 'password';
  tombol.textContent = tampil ? 'Sembunyikan' : 'Lihat';
});
</script>
</body>
</html>