<?php
$profilList = q('SELECT p.*, (SELECT COUNT(*) FROM jadwal j WHERE j.profil_id = p.id) n FROM profil p ORDER BY p.id')->fetchAll();
$pid = (int) ($_GET['profil'] ?? ($profilList[0]['id'] ?? 0));
$profil = null;
foreach ($profilList as $p) if ((int) $p['id'] === $pid) $profil = $p;
if (!$profil && $profilList) { $profil = $profilList[0]; $pid = (int) $profil['id']; }
$suara = q('SELECT * FROM suara ORDER BY jenis DESC, id')->fetchAll();
$err = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $profil) {
    $aksi = (string) ($_POST['aksi'] ?? 'simpan');
    $id = (int) ($_POST['id'] ?? 0);
    if ($aksi === 'hapus') {
        q('DELETE FROM jadwal WHERE id = ? AND profil_id = ?', [$id, $pid]);
        flash('Bel dihapus dari profil ' . $profil['nama'] . '.');
        redirect('jadwal', ['profil' => $pid]);
    }
    if ($aksi === 'geser') {
        // Geser semua bel di profil ini maju/mundur sekian menit (mis. upacara molor 15 menit)
        $m = max(-180, min(180, (int) ($_POST['menit'] ?? 0)));
        $baris = q('SELECT id, jam FROM jadwal WHERE profil_id = ?', [$pid])->fetchAll();
        $baru = array_map(fn($r) => strtotime('2000-01-01 ' . $r['jam']) + $m * 60, $baris);
        if (!$m) $err = 'Isi jumlah menit, misalnya 10 atau -5.';
        elseif ($baru && (min($baru) < strtotime('2000-01-01 00:00') || max($baru) >= strtotime('2000-01-02 00:00'))) $err = 'Hasil geser melewati tengah malam.';
        else {
            db()->beginTransaction();
            // Kolom TIME MySQL boleh melebihi 24 jam: pindahkan dulu semua ke +100 jam agar kunci unik
            // (profil, jam) tidak bentrok saat bel digeser satu per satu, lalu tulis jam barunya.
            q("UPDATE jadwal SET jam = ADDTIME(jam, '100:00:00') WHERE profil_id = ?", [$pid]);
            foreach ($baris as $i => $r) q('UPDATE jadwal SET jam = ? WHERE id = ?', [date('H:i:s', $baru[$i]), $r['id']]);
            db()->commit();
            flash('Semua bel profil ' . $profil['nama'] . ' digeser ' . ($m > 0 ? '+' : '') . $m . ' menit.');
            redirect('jadwal', ['profil' => $pid]);
        }
    }
    if ($aksi === 'simpan') {
        $jamIn = (string) ($_POST['jam'] ?? '');
        $nama = trim((string) ($_POST['nama'] ?? ''));
        $sid = (int) ($_POST['suara_id'] ?? 0);
        $ulang = max(1, min(5, (int) ($_POST['ulang'] ?? 1)));
        $teks = mb_substr(trim((string) ($_POST['teks'] ?? '')), 0, 500);
        $aktif = empty($_POST['aktif']) ? 0 : 1;
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $jamIn)) $err = 'Jam harus format JJ:MM, misalnya 07:00.';
        elseif ($nama === '' || mb_strlen($nama) > 80) $err = 'Nama bel wajib diisi (maks. 80 huruf).';
        elseif ($sid && !q('SELECT id FROM suara WHERE id = ?', [$sid])->fetch()) $err = 'Suara tidak ditemukan.';
        elseif (q('SELECT id FROM jadwal WHERE profil_id = ? AND jam = ? AND id <> ?', [$pid, $jamIn . ':00', $id])->fetch()) $err = 'Sudah ada bel pukul ' . $jamIn . ' di profil ini.';
        else {
            $v = [$jamIn . ':00', $nama, $sid ?: null, $ulang, $teks, $aktif];
            $id ? q('UPDATE jadwal SET jam = ?, nama = ?, suara_id = ?, ulang = ?, teks = ?, aktif = ? WHERE id = ? AND profil_id = ?', [...$v, $id, $pid])
                : q('INSERT INTO jadwal (jam, nama, suara_id, ulang, teks, aktif, profil_id) VALUES (?, ?, ?, ?, ?, ?, ?)', [...$v, $pid]);
            flash('Bel ' . $jamIn . ' ' . $nama . ' disimpan.');
            redirect('jadwal', ['profil' => $pid]);
        }
    }
}
$rows = $profil ? jadwal_profil($pid) : [];
$ubah = null;
if (isset($_GET['ubah'])) foreach ($rows as $r) if ((int) $r['id'] === (int) $_GET['ubah']) $ubah = $r;
$d = $err && ($_POST['aksi'] ?? '') === 'simpan' ? $_POST + ['id' => 0, 'jam' => '', 'nama' => '', 'suara_id' => 0, 'ulang' => 1, 'teks' => '', 'aktif' => 0] : ($ubah ? ['id' => $ubah['id'], 'jam' => jam($ubah['jam']), 'nama' => $ubah['nama'], 'suara_id' => $ubah['suara_id'], 'ulang' => $ubah['ulang'], 'teks' => $ubah['teks'], 'aktif' => $ubah['aktif']]
     : ['id' => 0, 'jam' => '', 'nama' => '', 'suara_id' => $suara[0]['id'] ?? 0, 'ulang' => 1, 'teks' => '', 'aktif' => 1]);
$hariPakai = q('SELECT hari FROM hari_profil WHERE profil_id = ?', [$pid])->fetchAll(PDO::FETCH_COLUMN);

$title = 'Jadwal bel';
$sub = $profil ? e($profil['keterangan']) . ($hariPakai ? ' · dipakai hari ' . e(implode(', ', array_map(fn($h) => HARI[$h], $hariPakai))) : ' · belum dipakai hari apa pun') : 'Buat profil dulu.';
$actions = '<a class="btn" href="' . url('profil') . '">' . icon('lapis') . 'Profil & hari</a>';
require __DIR__ . '/../includes/header.php';
?>
<nav class="tab-profil" aria-label="Profil jadwal">
  <?php foreach ($profilList as $p): ?>
    <a href="<?= url('jadwal', ['profil' => $p['id']]) ?>" class="w-<?= e($p['warna']) ?> <?= (int) $p['id'] === $pid ? 'aktif' : '' ?>"><i></i><?= e($p['nama']) ?> <small><?= (int) $p['n'] ?></small></a>
  <?php endforeach; ?>
</nav>
<?php if ($err): ?><div class="pesan error"><?= icon('awas') ?><span><?= e($err) ?></span></div><?php endif; ?>
<?php if ($profil): ?>
<div class="grid dua lebar-kiri">
  <section class="panel-alat rata">
    <div class="tabel-wrap">
    <table class="tabel">
      <thead><tr><th>Jam</th><th>Nama bel</th><th>Suara</th><th>Pengumuman</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr class="<?= $r['aktif'] ? '' : 'redup' ?> <?= $ubah && (int) $ubah['id'] === (int) $r['id'] ? 'dipilih' : '' ?>">
          <td><span class="jam-tabel"><?= e(jam($r['jam'])) ?></span></td>
          <td><b><?= e($r['nama']) ?></b><?= $r['aktif'] ? '' : ' <span class="chip w-abu">nonaktif</span>' ?></td>
          <td class="kecil"><?= e($r['suara_nama'] ?? 'Bel listrik klasik') ?><?= $r['ulang'] > 1 ? ' <span class="muted">x' . (int) $r['ulang'] . '</span>' : '' ?></td>
          <td class="kecil muted potong"><?= $r['teks'] ? e(mb_strimwidth($r['teks'], 0, 70, '...')) : '-' ?></td>
          <td class="kanan nowrap">
            <a class="ibtn" href="<?= url('jadwal', ['profil' => $pid, 'ubah' => $r['id']]) ?>" aria-label="Ubah <?= e($r['nama']) ?>"><?= icon('pena', 16) ?></a>
            <form method="post" class="inline" data-yakin="Hapus bel <?= e(jam($r['jam']) . ' ' . $r['nama']) ?>?"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="ibtn" aria-label="Hapus <?= e($r['nama']) ?>"><?= icon('sampah', 16) ?></button></form>
          </td>
        </tr>
      <?php endforeach; if (!$rows): ?><tr><td colspan="5" class="kosong">Belum ada bel di profil ini. Tambahkan lewat formulir.</td></tr><?php endif; ?>
      </tbody>
    </table>
    </div>
    <form method="post" class="geser" data-yakin="Geser semua bel di profil ini?">
      <?= csrf_field() ?><input type="hidden" name="aksi" value="geser">
      <span class="kecil muted">Geser semua bel</span>
      <input name="menit" type="number" min="-180" max="180" step="1" placeholder="+10" aria-label="Menit">
      <span class="kecil muted">menit</span>
      <button class="btn kecil">Geser</button>
    </form>
  </section>
  <form method="post" class="panel-alat">
    <?= csrf_field() ?>
    <input type="hidden" name="aksi" value="simpan">
    <h3><?= $ubah ? 'Ubah bel' : 'Tambah bel ke ' . e($profil['nama']) ?></h3>
    <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
    <div class="baris-f">
      <label class="f"><span>Jam</span><input type="time" name="jam" value="<?= e($d['jam']) ?>" required></label>
      <label class="f"><span>Diulang</span><select name="ulang"><?php for ($i = 1; $i <= 5; $i++): ?><option <?= (int) $d['ulang'] === $i ? 'selected' : '' ?>><?= $i ?></option><?php endfor; ?></select></label>
    </div>
    <label class="f"><span>Nama bel</span><input name="nama" value="<?= e($d['nama']) ?>" required maxlength="80" placeholder="Jam ke-3"></label>
    <label class="f"><span>Suara</span><select name="suara_id"><?php foreach ($suara as $s): ?><option value="<?= (int) $s['id'] ?>" <?= (int) $d['suara_id'] === (int) $s['id'] ? 'selected' : '' ?>><?= e($s['nama']) ?><?= $s['jenis'] === 'file' ? ' (berkas)' : '' ?></option><?php endforeach; ?></select></label>
    <label class="f"><span>Pengumuman suara (opsional)</span><textarea name="teks" rows="3" maxlength="500" placeholder="Dibacakan setelah bel, mis. Waktu istirahat telah tiba."><?= e($d['teks']) ?></textarea></label>
    <label class="cek"><input type="checkbox" name="aktif" value="1" <?= $d['aktif'] ? 'checked' : '' ?>> Aktif</label>
    <button class="btn amber"><?= icon('centang', 18) ?>Simpan</button>
    <?php if ($ubah): ?><a class="btn" href="<?= url('jadwal', ['profil' => $pid]) ?>">Batal</a><?php endif; ?>
  </form>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
