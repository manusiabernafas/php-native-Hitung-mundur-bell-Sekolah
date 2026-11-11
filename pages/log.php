<?php
$dari = (string) ($_GET['dari'] ?? date('Y-m-d', strtotime('-6 day')));
$sampai = (string) ($_GET['sampai'] ?? date('Y-m-d'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dari)) $dari = date('Y-m-d', strtotime('-6 day'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampai)) $sampai = date('Y-m-d');
$sumber = in_array($_GET['sumber'] ?? '', ['otomatis', 'manual', 'pengumuman', 'uji'], true) ? $_GET['sumber'] : '';
$w = 'WHERE l.tanggal BETWEEN ? AND ?' . ($sumber ? ' AND l.sumber = ?' : '');
$p = $sumber ? [$dari, $sampai, $sumber] : [$dari, $sampai];
$sql = "SELECT l.*, u.nama AS oleh FROM log_bunyi l LEFT JOIN pengguna u ON u.id = l.user_id $w ORDER BY l.waktu DESC";
if (($_GET['unduh'] ?? '') === 'csv') {
    $out = [['waktu', 'nama', 'sumber', 'oleh']];
    foreach (q($sql, $p)->fetchAll() as $r) $out[] = [$r['waktu'], $r['nama'], $r['sumber'], $r['oleh'] ?? ''];
    kirim_csv("riwayat-bel-$dari-$sampai.csv", $out);
}
$rows = q($sql . ' LIMIT 500', $p)->fetchAll();
$rekap = q("SELECT l.sumber, COUNT(*) n FROM log_bunyi l $w GROUP BY l.sumber", $p)->fetchAll(PDO::FETCH_KEY_PAIR);
$title = 'Riwayat bel';
$sub = 'Catatan setiap bel otomatis, bel manual, pengumuman, dan uji bunyi.';
$actions = '<a class="btn" href="' . url('log', ['dari' => $dari, 'sampai' => $sampai, 'sumber' => $sumber, 'unduh' => 'csv']) . '">' . icon('unduh') . 'Unduh CSV</a>';
require __DIR__ . '/../includes/header.php';
$LABEL = ['otomatis' => ['Otomatis', 'amber'], 'manual' => ['Manual', 'biru'], 'pengumuman' => ['Pengumuman', 'hijau'], 'uji' => ['Uji', 'abu']];
?>
<form class="panel-alat filter" method="get">
  <input type="hidden" name="page" value="log">
  <label class="f"><span>Dari</span><input type="date" name="dari" value="<?= e($dari) ?>"></label>
  <label class="f"><span>Sampai</span><input type="date" name="sampai" value="<?= e($sampai) ?>"></label>
  <label class="f"><span>Sumber</span><select name="sumber"><option value="">Semua</option><?php foreach ($LABEL as $k => [$l]): ?><option value="<?= $k ?>" <?= $sumber === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></label>
  <button class="btn"><?= icon('cari', 18) ?>Tampilkan</button>
</form>
<div class="rekap">
  <?php foreach ($LABEL as $k => [$l, $w2]): ?><div class="panel-alat"><span class="label-alat"><?= $l ?></span><b class="angka-led"><?= (int) ($rekap[$k] ?? 0) ?></b></div><?php endforeach; ?>
</div>
<section class="panel-alat rata">
  <div class="tabel-wrap">
  <table class="tabel">
    <thead><tr><th>Waktu</th><th>Bel / pengumuman</th><th>Sumber</th><th>Oleh</th></tr></thead>
    <tbody>
    <?php $tglLalu = null; foreach ($rows as $r): if ($r['tanggal'] !== $tglLalu): $tglLalu = $r['tanggal']; ?>
      <tr class="baris-tgl"><td colspan="4"><?= e(hari_tgl($r['tanggal'])) ?></td></tr>
    <?php endif; ?>
      <tr><td><span class="jam-tabel"><?= date('H:i:s', strtotime($r['waktu'])) ?></span></td><td><?= e($r['nama']) ?></td><td><?= chip_warna($LABEL[$r['sumber']][1], $LABEL[$r['sumber']][0]) ?></td><td class="kecil muted"><?= e($r['oleh'] ?? '-') ?></td></tr>
    <?php endforeach; if (!$rows): ?><tr><td colspan="4" class="kosong">Belum ada catatan di rentang ini.</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
