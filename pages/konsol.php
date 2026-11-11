<?php
$suara = q('SELECT * FROM suara ORDER BY jenis DESC, id')->fetchAll();
$templat = q('SELECT * FROM templat ORDER BY judul')->fetchAll();
$title = 'Konsol bel';
$tanpaJudul = true;
$bodyClass = 'hal-konsol';
require __DIR__ . '/../includes/header.php';
?>
<div class="konsol" id="konsol" data-api="<?= e(url('api')) ?>" data-csrf="<?= e(csrf_token()) ?>">
  <section class="layar-utama panel-alat">
    <div class="sekrup" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
    <div class="baris-atas">
      <span class="label-alat">Jam sekolah · WIB</span>
      <span class="label-alat" id="profil-hari">memuat...</span>
    </div>
    <div class="jam-led" id="jam" aria-live="off">--:--<small>:--</small></div>
    <p class="tgl-led" id="tanggal">&nbsp;</p>
    <div class="berikut" id="berikut">
      <span class="label-alat">Bel berikutnya</span>
      <b id="berikut-nama">-</b>
      <span class="hitung-led" id="berikut-hitung">--:--:--</span>
    </div>
    <div class="kontrol">
      <button type="button" class="saklar" id="saklar" aria-pressed="true"><span class="led-saklar"></span><span id="saklar-teks">Otomatis ON</span></button>
      <label class="vol"><?= icon('volume', 18) ?><input type="range" id="volume" min="0" max="100" value="<?= (int) setelan('volume') ?>" aria-label="Volume"><output id="vol-angka"><?= (int) setelan('volume') ?></output></label>
      <button type="button" class="tombol-alat" id="layar-penuh" title="Layar penuh"><?= icon('layar', 18) ?></button>
      <button type="button" class="tombol-alat merah" id="henti" title="Hentikan suara"><?= icon('henti', 18) ?><span>Stop</span></button>
    </div>
    <p class="status-mesin" id="status-mesin" role="status">Konsol belum aktif.</p>
  </section>

  <section class="panel-alat linimasa">
    <div class="kepala-alat"><h2>Jadwal hari ini</h2><a class="kecil" href="<?= url('jadwal') ?>">Atur</a></div>
    <ol id="daftar-jadwal" class="daftar-bel"><li class="kosong">Memuat jadwal...</li></ol>
  </section>

  <section class="panel-alat pad-manual">
    <div class="kepala-alat"><h2>Bel manual</h2><span class="kecil muted">tekan untuk membunyikan sekarang</span></div>
    <div class="pad">
      <?php foreach ($suara as $s): ?>
        <button type="button" class="pad-tombol <?= $s['kode'] === 'sirine' ? 'bahaya' : '' ?>" data-manual='<?= e(json_encode(['jenis' => $s['jenis'], 'kode' => $s['kode'], 'url' => $s['jenis'] === 'file' ? 'uploads/audio/' . $s['file'] : '', 'nama' => $s['nama']])) ?>'>
          <?= icon($s['jenis'] === 'file' ? 'musik' : ($s['kode'] === 'sirine' ? 'awas' : 'bel'), 20) ?><span><?= e($s['nama']) ?></span>
        </button>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="panel-alat siaran">
    <div class="kepala-alat"><h2>Pengumuman suara</h2><a class="kecil" href="<?= url('templat') ?>">Templat</a></div>
    <form id="form-siaran">
      <label class="f"><span>Pilih templat</span>
        <select id="pilih-templat"><option value="">- ketik sendiri -</option><?php foreach ($templat as $t): ?><option value="<?= e($t['teks']) ?>"><?= e($t['judul']) ?></option><?php endforeach; ?></select>
      </label>
      <label class="f"><span>Teks yang dibacakan</span><textarea id="teks-siaran" rows="3" maxlength="500" required placeholder="Mohon perhatian. Ketua kelas delapan A dimohon ke ruang guru."></textarea></label>
      <button class="btn amber"><?= icon('mic', 18) ?>Siarkan</button>
      <small class="muted">Didahului nada pembuka, dibacakan <?= (int) setelan('tts_ulang') ?> kali dengan suara Bahasa Indonesia dari browser.</small>
    </form>
  </section>
</div>

<div class="tirai" id="tirai">
  <div class="tirai-isi panel-alat">
    <span class="logo besar"><?= icon('bel', 34) ?></span>
    <h2>Aktifkan konsol bel</h2>
    <p>Browser hanya boleh memutar suara setelah ada klik. Tekan tombol di bawah sekali setiap membuka halaman ini, lalu biarkan tab tetap terbuka.</p>
    <button type="button" class="btn amber besar" id="aktifkan"><?= icon('daya', 20) ?>Aktifkan sekarang</button>
    <p class="kecil muted">Tips: pakai komputer di ruang TU / piket yang tersambung ke ampli, matikan mode tidur (sleep), dan colokkan kabel audio ke input ampli.</p>
  </div>
</div>
<?php $skrip = '<script src="assets/js/bel.js?v=1"></script>'; require __DIR__ . '/../includes/footer.php'; ?>
