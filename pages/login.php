<?php
if (user()) redirect('konsol');
$err = null;
$username = strtolower(trim((string) ($_POST['username'] ?? '')));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kunci = 'login:' . ip();
    if (coba_terkunci($kunci, 5, 600)) {
        $err = 'Terlalu banyak percobaan masuk. Coba lagi 10 menit lagi.';
    } else {
        $u = q('SELECT * FROM pengguna WHERE username = ?', [$username])->fetch();
        if (!$u || !password_verify((string) ($_POST['password'] ?? ''), $u['password'])) {
            coba_gagal($kunci, 600);
            $err = 'Username atau kata sandi salah.';
        } elseif (!$u['aktif']) {
            $err = 'Akun ini dinonaktifkan.';
        } else {
            coba_reset($kunci);
            session_regenerate_id(true);
            $_SESSION['user'] = ['id' => (int) $u['id'], 'nama' => $u['nama'], 'username' => $u['username'], 'role' => $u['role']];
            redirect('konsol');
        }
    }
}
$f = flash();
$s = setelan();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex">
<title>Masuk · Bel Sekolah <?= e($s['nama_sekolah']) ?></title>
<link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Rajdhani:wght@500;600;700&family=Share+Tech+Mono&family=Mulish:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css?v=1">
</head>
<body class="hal-masuk">
<form method="post" class="masuk panel-alat">
  <div class="sekrup" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
  <?= csrf_field() ?>
  <div class="merek"><span class="logo"><?= icon('bel', 22) ?><i class="led nyala"></i></span><span><b>Bel Sekolah</b><small><?= e($s['nama_sekolah']) ?></small></span></div>
  <div class="jam-led kecil" id="jam-masuk"><?= date('H:i') ?></div>
  <?php if ($f): ?><p class="pesan <?= e($f['type']) ?>"><?= icon($f['type'] === 'error' ? 'awas' : 'centang') ?><span><?= e($f['msg']) ?></span></p><?php endif; ?>
  <?php if ($err): ?><p class="pesan error" role="alert"><?= icon('awas') ?><span><?= e($err) ?></span></p><?php endif; ?>
  <label class="f"><span>Username</span><input name="username" value="<?= e($username) ?>" autocomplete="username" required autofocus></label>
  <label class="f"><span>Kata sandi</span><input name="password" type="password" autocomplete="current-password" required></label>
  <button class="btn amber besar blok"><?= icon('daya', 18) ?>Masuk ke konsol</button>
</form>
</body>
</html>
