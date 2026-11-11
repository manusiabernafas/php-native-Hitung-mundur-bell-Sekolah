<?php
require_admin();
$err = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $d = [
        'nama_sekolah' => trim((string) ($_POST['nama_sekolah'] ?? '')),
        'aktif' => empty($_POST['aktif']) ? '0' : '1',
        'volume' => (string) max(0, min(100, (int) ($_POST['volume'] ?? 80))),
        'tts_suara' => preg_match('/^[a-z]{2}(-[A-Z]{2})?$/', (string) ($_POST['tts_suara'] ?? '')) ? $_POST['tts_suara'] : 'id-ID',
        'tts_kecepatan' => (string) max(0.5, min(1.5, round((float) str_replace(',', '.', (string) ($_POST['tts_kecepatan'] ?? '0.9')), 2))),
        'tts_ulang' => (string) max(1, min(3, (int) ($_POST['tts_ulang'] ?? 2))),
        'nada_pembuka' => isset(NADA[$_POST['nada_pembuka'] ?? '']) ? $_POST['nada_pembuka'] : 'dingdong',
    ];
    if ($d['nama_sekolah'] === '' || mb_strlen($d['nama_sekolah']) > 120) $err = 'Nama sekolah wajib diisi (maks. 120 huruf).';
    else {
        simpan_setelan($d);
        flash('Pengaturan disimpan. Konsol yang terbuka memakai pengaturan baru dalam 5 menit, atau muat ulang halamannya.');
        redirect('pengaturan');
    }
}
$s = setelan();
$title = 'Pengaturan';
require __DIR__ . '/../includes/header.php';
?>
<?php if ($err): ?><div class="pesan error"><?= icon('awas') ?><span><?= e($err) ?></span></div><?php endif; ?>
<form method="post" class="grid dua">
  <?= csrf_field() ?>
  <section class="panel-alat">
    <h3>Umum</h3>
    <label class="f"><span>Nama sekolah</span><input name="nama_sekolah" value="<?= e($s['nama_sekolah']) ?>" required maxlength="120"></label>
    <label class="cek"><input type="checkbox" name="aktif" value="1" <?= $s['aktif'] === '1' ? 'checked' : '' ?>> Bel otomatis menyala</label>
    <label class="f"><span>Volume awal konsol (%)</span><input type="number" name="volume" min="0" max="100" value="<?= (int) $s['volume'] ?>"><small>Tiap konsol bisa mengatur volumenya sendiri; atur juga volume ampli.</small></label>
  </section>
  <section class="panel-alat">
    <h3>Pengumuman suara</h3>
    <label class="f"><span>Nada pembuka</span><select name="nada_pembuka"><?php foreach (NADA as $k => $l): ?><option value="<?= $k ?>" <?= $s['nada_pembuka'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
    <div class="baris-f">
      <label class="f"><span>Kecepatan baca</span><input name="tts_kecepatan" value="<?= e($s['tts_kecepatan']) ?>" inputmode="decimal"><small>0.5 lambat - 1.5 cepat</small></label>
      <label class="f"><span>Dibacakan</span><select name="tts_ulang"><?php for ($i = 1; $i <= 3; $i++): ?><option value="<?= $i ?>" <?= (int) $s['tts_ulang'] === $i ? 'selected' : '' ?>><?= $i ?> kali</option><?php endfor; ?></select></label>
    </div>
    <label class="f"><span>Bahasa suara</span><input name="tts_suara" value="<?= e($s['tts_suara']) ?>" maxlength="5"><small><code>id-ID</code> untuk Bahasa Indonesia. Suara tersedia di Chrome/Edge Windows dan Android.</small></label>
  </section>
  <div class="aksi-bawah"><button class="btn amber besar"><?= icon('centang', 18) ?>Simpan pengaturan</button></div>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
