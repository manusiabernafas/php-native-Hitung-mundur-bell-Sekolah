<?php
$err = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = (string) ($_POST['aksi'] ?? '');
    if ($aksi === 'hari') {
        db()->beginTransaction();
        foreach (HARI as $h => $_) {
            $pid = (int) ($_POST['hari'][$h] ?? 0);
            $pid = $pid && q('SELECT id FROM profil WHERE id = ?', [$pid])->fetch() ? $pid : null;
            q('INSERT INTO hari_profil (hari, profil_id) VALUES (?, ?) ON DUPLICATE KEY UPDATE profil_id = VALUES(profil_id)', [$h, $pid]);
        }
        db()->commit();
        flash('Pembagian profil per hari disimpan.');
        redirect('profil');
    }
    if ($aksi === 'hapus') {
        require_admin();
        $p = q('SELECT nama FROM profil WHERE id = ?', [(int) $_POST['id']])->fetch();
        if ($p) {
            q('DELETE FROM profil WHERE id = ?', [(int) $_POST['id']]);
            flash('Profil ' . $p['nama'] . ' dihapus beserta jadwalnya. Hari yang memakainya kini tanpa bel.');
        }
        redirect('profil');
    }
    $id = (int) ($_POST['id'] ?? 0);
    $nama = trim((string) ($_POST['nama'] ?? ''));
    $warna = isset(WARNA[$_POST['warna'] ?? '']) ? $_POST['warna'] : 'amber';
    $ket = mb_substr(trim((string) ($_POST['keterangan'] ?? '')), 0, 200);
    $salin = (int) ($_POST['salin_dari'] ?? 0);
    if ($nama === '' || mb_strlen($nama) > 60) $err = 'Nama profil wajib diisi (maks. 60 huruf).';
    elseif (q('SELECT id FROM profil WHERE nama = ? AND id <> ?', [$nama, $id])->fetch()) $err = 'Nama profil sudah dipakai.';
    else {
        db()->beginTransaction();
        if ($id) {
            q('UPDATE profil SET nama = ?, warna = ?, keterangan = ? WHERE id = ?', [$nama, $warna, $ket, $id]);
        } else {
            q('INSERT INTO profil (nama, warna, keterangan) VALUES (?, ?, ?)', [$nama, $warna, $ket]);
            $id = (int) db()->lastInsertId();
            // Salin jadwal dari profil lain sebagai titik awal (mis. Ramadhan dari Reguler)
            if ($salin) q('INSERT INTO jadwal (profil_id, jam, nama, suara_id, ulang, teks, aktif) SELECT ?, jam, nama, suara_id, ulang, teks, aktif FROM jadwal WHERE profil_id = ?', [$id, $salin]);
        }
        db()->commit();
        flash('Profil ' . $nama . ' disimpan.');
        redirect('jadwal', ['profil' => $id]);
    }
}
$profil = q('SELECT p.*, (SELECT COUNT(*) FROM jadwal j WHERE j.profil_id = p.id) n, (SELECT MIN(jam) FROM jadwal j WHERE j.profil_id = p.id) awal,
             (SELECT MAX(jam) FROM jadwal j WHERE j.profil_id = p.id) akhir FROM profil p ORDER BY p.id')->fetchAll();
$hari = q('SELECT hari, profil_id FROM hari_profil')->fetchAll(PDO::FETCH_KEY_PAIR);
$ubah = isset($_GET['ubah']) ? q('SELECT * FROM profil WHERE id = ?', [(int) $_GET['ubah']])->fetch() : null;
$title = 'Profil & hari';
$sub = 'Profil adalah satu set jadwal bel. Atur profil mana yang dipakai tiap hari; tanggal khusus (ujian, libur) diatur di Kalender.';
require __DIR__ . '/../includes/header.php';
?>
<?php if ($err): ?><div class="pesan error"><?= icon('awas') ?><span><?= e($err) ?></span></div><?php endif; ?>
<form method="post" class="panel-alat">
  <?= csrf_field() ?><input type="hidden" name="aksi" value="hari">
  <div class="kepala-alat"><h2>Profil per hari</h2><button class="btn amber kecil"><?= icon('centang', 16) ?>Simpan</button></div>
  <div class="minggu">
    <?php foreach (HARI as $h => $nm): ?>
      <label class="hari-kotak"><span><?= e($nm) ?></span>
        <select name="hari[<?= $h ?>]"><option value="">Tanpa bel</option><?php foreach ($profil as $p): ?><option value="<?= (int) $p['id'] ?>" <?= (int) ($hari[$h] ?? 0) === (int) $p['id'] ? 'selected' : '' ?>><?= e($p['nama']) ?></option><?php endforeach; ?></select>
      </label>
    <?php endforeach; ?>
  </div>
</form>
<div class="grid dua lebar-kiri">
  <section class="kartu-profil">
    <?php foreach ($profil as $p): ?>
      <article class="panel-alat profil-item w-<?= e($p['warna']) ?>">
        <div><h3><?= e($p['nama']) ?></h3><p class="kecil muted"><?= e($p['keterangan']) ?></p>
          <p class="kecil"><?= (int) $p['n'] ?> bel<?= $p['n'] ? ' · ' . e(jam($p['awal'])) . ' - ' . e(jam($p['akhir'])) : '' ?></p></div>
        <div class="aksi-kecil">
          <a class="btn kecil" href="<?= url('jadwal', ['profil' => $p['id']]) ?>">Jadwal</a>
          <a class="ibtn" href="<?= url('profil', ['ubah' => $p['id']]) ?>" aria-label="Ubah <?= e($p['nama']) ?>"><?= icon('pena', 16) ?></a>
          <?php if (is_admin()): ?><form method="post" class="inline" data-yakin="Hapus profil <?= e($p['nama']) ?> beserta semua jadwalnya?"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><button class="ibtn" aria-label="Hapus <?= e($p['nama']) ?>"><?= icon('sampah', 16) ?></button></form><?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>
  </section>
  <form method="post" class="panel-alat">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) ($ubah['id'] ?? 0) ?>">
    <h3><?= $ubah ? 'Ubah profil' : 'Profil baru' ?></h3>
    <label class="f"><span>Nama</span><input name="nama" value="<?= e($ubah['nama'] ?? '') ?>" required maxlength="60" placeholder="Ramadhan"></label>
    <label class="f"><span>Keterangan</span><input name="keterangan" value="<?= e($ubah['keterangan'] ?? '') ?>" maxlength="200"></label>
    <label class="f"><span>Warna penanda</span><select name="warna"><?php foreach (WARNA as $k => $l): ?><option value="<?= $k ?>" <?= ($ubah['warna'] ?? '') === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
    <?php if (!$ubah): ?><label class="f"><span>Salin jadwal dari</span><select name="salin_dari"><option value="">- mulai kosong -</option><?php foreach ($profil as $p): ?><option value="<?= (int) $p['id'] ?>"><?= e($p['nama']) ?> (<?= (int) $p['n'] ?> bel)</option><?php endforeach; ?></select></label><?php endif; ?>
    <button class="btn amber"><?= icon('centang', 18) ?>Simpan</button>
    <?php if ($ubah): ?><a class="btn" href="<?= url('profil') ?>">Batal</a><?php endif; ?>
  </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
