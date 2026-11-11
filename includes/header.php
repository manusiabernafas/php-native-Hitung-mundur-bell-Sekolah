<?php
$_s = setelan();
$_menu = [['konsol', 'Konsol bel', 'bel'], ['jadwal', 'Jadwal', 'daftar'], ['profil', 'Profil & hari', 'lapis'], ['kalender', 'Kalender', 'kalender'],
          ['suara', 'Suara', 'musik'], ['templat', 'Pengumuman', 'mic'], ['log', 'Riwayat', 'jam']];
if (is_admin()) array_push($_menu, ['pengaturan', 'Pengaturan', 'setel'], ['pengguna', 'Pengguna', 'users']);
$_menu[] = ['akun', 'Akun', 'user'];
$_cur = explode('.', $_GET['page'] ?? 'konsol')[0];
$_flash = flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex">
<title><?= e($title ?? 'Konsol bel') ?> · <?= e($_s['nama_sekolah']) ?></title>
<link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Rajdhani:wght@500;600;700&family=Share+Tech+Mono&family=Mulish:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css?v=1">
</head>
<body class="<?= e($bodyClass ?? '') ?>">
<div class="rak">
  <aside class="samping" id="samping">
    <a class="merek" href="<?= url('konsol') ?>">
      <span class="logo"><?= icon('bel', 22) ?><i class="led <?= $_s['aktif'] === '1' ? 'nyala' : '' ?>"></i></span>
      <span><b>Bel Sekolah</b><small><?= e($_s['nama_sekolah']) ?></small></span>
    </a>
    <nav class="nav">
      <?php foreach ($_menu as [$_k, $_l, $_i]): ?>
        <a href="<?= url($_k) ?>" class="<?= $_cur === $_k ? 'aktif' : '' ?>"><?= icon($_i, 18) ?><span><?= e($_l) ?></span></a>
      <?php endforeach; ?>
    </nav>
    <div class="saya">
      <span class="av"><?= e(mb_strtoupper(mb_substr(user()['nama'], 0, 1))) ?></span>
      <span class="grow"><b><?= e(explode(',', user()['nama'])[0]) ?></b><small><?= e(LABEL_ROLE[user()['role']]) ?></small></span>
      <form method="post" action="<?= url('logout') ?>"><?= csrf_field() ?><button class="ibtn" title="Keluar" aria-label="Keluar"><?= icon('keluar', 18) ?></button></form>
    </div>
  </aside>
  <main class="utama">
    <div class="atas-hp"><button class="ibtn" type="button" id="buka-menu" aria-label="Buka menu"><?= icon('menu') ?></button><b>Bel Sekolah</b></div>
    <?php if (empty($tanpaJudul)): ?>
    <div class="judul-hal">
      <div>
        <h1><?= e($title ?? '') ?></h1>
        <?php if (!empty($sub)): ?><p><?= $sub ?></p><?php endif; ?>
      </div>
      <?php if (!empty($actions)): ?><div class="aksi"><?= $actions ?></div><?php endif; ?>
    </div>
    <?php endif; ?>
    <?php if ($_flash): ?><div class="pesan <?= e($_flash['type']) ?>" role="status"><?= icon($_flash['type'] === 'error' ? 'awas' : ($_flash['type'] === 'info' ? 'info' : 'centang')) ?> <span><?= e($_flash['msg']) ?></span></div><?php endif; ?>
