<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    if (($_POST['aksi'] ?? '') === 'hapus') {
        q('DELETE FROM templat WHERE id = ?', [$id]);
        flash('Templat dihapus.');
        redirect('templat');
    }
    $judul = trim((string) ($_POST['judul'] ?? ''));
    $teks = trim((string) ($_POST['teks'] ?? ''));
    if ($judul === '' || $teks === '' || mb_strlen($judul) > 80 || mb_strlen($teks) > 500) {
        flash('Isi judul (maks. 80) dan teks pengumuman (maks. 500 huruf).', 'error');
    } else {
        $id ? q('UPDATE templat SET judul = ?, teks = ? WHERE id = ?', [$judul, $teks, $id]) : q('INSERT INTO templat (judul, teks) VALUES (?, ?)', [$judul, $teks]);
        flash('Templat ' . $judul . ' disimpan.');
    }
    redirect('templat');
}
$rows = q('SELECT * FROM templat ORDER BY judul')->fetchAll();
$ubah = isset($_GET['ubah']) ? q('SELECT * FROM templat WHERE id = ?', [(int) $_GET['ubah']])->fetch() : null;
$title = 'Templat pengumuman';
$sub = 'Kalimat yang sering dibacakan. Pilih di konsol, lalu tekan Siarkan.';
require __DIR__ . '/../includes/header.php';
?>
<div class="grid dua lebar-kiri">
  <section class="daftar-templat">
    <?php foreach ($rows as $t): ?>
      <article class="panel-alat">
        <div class="kepala-alat"><h3><?= e($t['judul']) ?></h3>
          <span class="aksi-kecil"><a class="ibtn" href="<?= url('templat', ['ubah' => $t['id']]) ?>" aria-label="Ubah <?= e($t['judul']) ?>"><?= icon('pena', 16) ?></a>
          <form method="post" class="inline" data-yakin="Hapus templat ini?"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= (int) $t['id'] ?>"><button class="ibtn" aria-label="Hapus <?= e($t['judul']) ?>"><?= icon('sampah', 16) ?></button></form></span>
        </div>
        <p><?= e($t['teks']) ?></p>
      </article>
    <?php endforeach; if (!$rows): ?><p class="muted">Belum ada templat.</p><?php endif; ?>
  </section>
  <form method="post" class="panel-alat">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) ($ubah['id'] ?? 0) ?>">
    <h3><?= $ubah ? 'Ubah templat' : 'Templat baru' ?></h3>
    <label class="f"><span>Judul</span><input name="judul" maxlength="80" required value="<?= e($ubah['judul'] ?? '') ?>"></label>
    <label class="f"><span>Teks yang dibacakan</span><textarea name="teks" rows="5" maxlength="500" required><?= e($ubah['teks'] ?? '') ?></textarea><small>Tulis angka dan singkatan dengan huruf agar dibaca jelas, mis. "delapan A" bukan "8A".</small></label>
    <button class="btn amber"><?= icon('centang', 18) ?>Simpan</button>
    <?php if ($ubah): ?><a class="btn" href="<?= url('templat') ?>">Batal</a><?php endif; ?>
  </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
