<?php
$profil = q('SELECT * FROM profil ORDER BY id')->fetchAll();
$err = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['aksi'] ?? '') === 'hapus') {
        q('DELETE FROM tanggal_khusus WHERE tanggal = ?', [(string) $_POST['tanggal']]);
        flash('Tanggal khusus dihapus, hari itu kembali memakai profil harian.');
        redirect('kalender');
    }
    $dari = (string) ($_POST['dari'] ?? '');
    $sampai = (string) ($_POST['sampai'] ?? '') ?: $dari;
    $pid = (int) ($_POST['profil_id'] ?? 0);
    $ket = mb_substr(trim((string) ($_POST['keterangan'] ?? '')), 0, 120);
    $lewatiLibur = !empty($_POST['lewati_libur']);
    $valid = fn($t) => ($d = DateTime::createFromFormat('!Y-m-d', $t)) && $d->format('Y-m-d') === $t;
    if (!$valid($dari) || !$valid($sampai) || $sampai < $dari) $err = 'Periksa tanggal mulai dan selesai.';
    elseif ((strtotime($sampai) - strtotime($dari)) / 86400 > 60) $err = 'Rentang maksimal 60 hari sekali simpan.';
    elseif ($pid && !q('SELECT id FROM profil WHERE id = ?', [$pid])->fetch()) $err = 'Profil tidak ditemukan.';
    elseif ($ket === '') $err = 'Isi keterangan, mis. "PAS Ganjil" atau "Libur Natal".';
    else {
        $n = 0;
        db()->beginTransaction();
        for ($t = strtotime($dari); $t <= strtotime($sampai); $t += 86400) {
            $tgl = date('Y-m-d', $t);
            // Saat menjadwalkan ujian, hari yang biasanya tanpa bel (Sabtu/Minggu) dilewati
            if ($pid && $lewatiLibur && !profil_tanggal_harian($tgl)) continue;
            q('INSERT INTO tanggal_khusus (tanggal, profil_id, keterangan) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE profil_id = VALUES(profil_id), keterangan = VALUES(keterangan)', [$tgl, $pid ?: null, $ket]);
            $n++;
        }
        db()->commit();
        flash($n . ' tanggal disimpan sebagai ' . ($pid ? 'profil khusus' : 'libur') . ': ' . $ket . '.');
        redirect('kalender');
    }
}
$semua = !empty($_GET['semua']);
$rows = q('SELECT k.*, p.nama, p.warna FROM tanggal_khusus k LEFT JOIN profil p ON p.id = k.profil_id ' . ($semua ? '' : 'WHERE k.tanggal >= CURDATE() ') . 'ORDER BY k.tanggal' . ($semua ? ' DESC' : '') . ' LIMIT 200')->fetchAll();
$title = 'Kalender';
$sub = 'Tanggal khusus mengalahkan profil harian: minggu ujian, libur nasional, class meeting, dan sebagainya.';
require __DIR__ . '/../includes/header.php';
?>
<section class="panel-alat">
  <div class="kepala-alat"><h2>14 hari ke depan</h2></div>
  <div class="dua-minggu">
    <?php for ($i = 0; $i < 14; $i++): $t = date('Y-m-d', strtotime("+$i day")); $p = profil_tanggal($t); ?>
      <div class="hari-mini w-<?= e($p['warna']) ?> <?= $p['libur'] ? 'libur' : '' ?> <?= $i === 0 ? 'hari-ini' : '' ?>" title="<?= e($p['ket']) ?>">
        <small><?= e(substr(HARI[(int) date('N', strtotime($t))], 0, 3)) ?></small><b><?= date('j', strtotime($t)) ?></b><span><?= e($p['libur'] ? 'Libur' : $p['nama']) ?></span><?= $p['sumber'] === 'kalender' ? '<i title="tanggal khusus"></i>' : '' ?>
      </div>
    <?php endfor; ?>
  </div>
</section>
<?php if ($err): ?><div class="pesan error"><?= icon('awas') ?><span><?= e($err) ?></span></div><?php endif; ?>
<div class="grid dua lebar-kiri">
  <section class="panel-alat rata">
    <div class="kepala-alat padat"><h2><?= $semua ? 'Semua tanggal khusus' : 'Tanggal khusus mendatang' ?></h2><a class="kecil" href="<?= url('kalender', $semua ? [] : ['semua' => 1]) ?>"><?= $semua ? 'Hanya mendatang' : 'Tampilkan yang lalu' ?></a></div>
    <div class="tabel-wrap">
    <table class="tabel">
      <thead><tr><th>Tanggal</th><th>Berlaku</th><th>Keterangan</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr><td class="nowrap"><?= e(hari_tgl($r['tanggal'])) ?></td><td><?= $r['profil_id'] ? chip_warna($r['warna'], $r['nama']) : chip_warna('abu', 'Libur, tanpa bel') ?></td><td><?= e($r['keterangan']) ?></td>
          <td class="kanan"><form method="post" class="inline" data-yakin="Hapus tanggal khusus ini?"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="tanggal" value="<?= e($r['tanggal']) ?>"><button class="ibtn" aria-label="Hapus"><?= icon('sampah', 16) ?></button></form></td></tr>
      <?php endforeach; if (!$rows): ?><tr><td colspan="4" class="kosong">Belum ada tanggal khusus.</td></tr><?php endif; ?>
      </tbody>
    </table>
    </div>
  </section>
  <form method="post" class="panel-alat">
    <?= csrf_field() ?>
    <h3>Tambah tanggal khusus</h3>
    <div class="baris-f">
      <label class="f"><span>Dari</span><input type="date" name="dari" required value="<?= e($_POST['dari'] ?? '') ?>"></label>
      <label class="f"><span>Sampai</span><input type="date" name="sampai" value="<?= e($_POST['sampai'] ?? '') ?>"><small>Kosongkan bila satu hari.</small></label>
    </div>
    <label class="f"><span>Bel memakai</span><select name="profil_id"><option value="">Libur (bel tidak berbunyi)</option><?php foreach ($profil as $p): ?><option value="<?= (int) $p['id'] ?>" <?= (int) ($_POST['profil_id'] ?? 0) === (int) $p['id'] ? 'selected' : '' ?>>Profil <?= e($p['nama']) ?></option><?php endforeach; ?></select></label>
    <label class="f"><span>Keterangan</span><input name="keterangan" maxlength="120" required placeholder="PAS Ganjil / Libur Natal" value="<?= e($_POST['keterangan'] ?? '') ?>"></label>
    <label class="cek"><input type="checkbox" name="lewati_libur" value="1" checked> Lewati hari yang biasanya tanpa bel (Sabtu/Minggu)</label>
    <button class="btn amber"><?= icon('centang', 18) ?>Simpan</button>
  </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
