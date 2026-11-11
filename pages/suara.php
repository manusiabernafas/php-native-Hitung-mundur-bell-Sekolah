<?php
$err = null;
$DIR = __DIR__ . '/../uploads/audio/';

/** Kenali jenis berkas dari isinya (bukan dari nama / ekstensi kiriman browser). */
function jenis_audio(string $path): ?string
{
    $h = (string) file_get_contents($path, false, null, 0, 12);
    if (str_starts_with($h, 'ID3') || (strlen($h) > 1 && ord($h[0]) === 0xFF && (ord($h[1]) & 0xE0) === 0xE0)) return 'mp3';
    if (str_starts_with($h, 'RIFF') && substr($h, 8, 4) === 'WAVE') return 'wav';
    if (str_starts_with($h, 'OggS')) return 'ogg';
    return null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = (string) ($_POST['aksi'] ?? '');
    if ($aksi === 'hapus') {
        $s = q("SELECT * FROM suara WHERE id = ? AND jenis = 'file'", [(int) $_POST['id']])->fetch();
        if ($s) {
            $dipakai = (int) q('SELECT COUNT(*) FROM jadwal WHERE suara_id = ?', [$s['id']])->fetchColumn();
            q('DELETE FROM suara WHERE id = ?', [$s['id']]);
            if (preg_match('/^[a-f0-9]{16}\.(mp3|wav|ogg)$/', $s['file'])) @unlink($DIR . $s['file']);
            flash('Suara ' . $s['nama'] . ' dihapus.' . ($dipakai ? " $dipakai bel yang memakainya kini berbunyi dengan bel listrik bawaan." : ''));
        }
        redirect('suara');
    }
    if ($aksi === 'ubah') {
        $nama = trim((string) ($_POST['nama'] ?? ''));
        if ($nama !== '' && mb_strlen($nama) <= 80) {
            q('UPDATE suara SET nama = ? WHERE id = ?', [$nama, (int) $_POST['id']]);
            flash('Nama suara diperbarui.');
        }
        redirect('suara');
    }
    // unggah
    $f = $_FILES['berkas'] ?? null;
    $nama = trim((string) ($_POST['nama'] ?? ''));
    if (!$f || $f['error'] !== UPLOAD_ERR_OK) $err = 'Pilih berkas suara.' . ($f && in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) ? ' Berkas terlalu besar untuk pengaturan PHP (upload_max_filesize).' : '');
    elseif ($f['size'] > 5_000_000) $err = 'Ukuran berkas maksimal 5 MB. Potong lagu / rekaman agar lebih pendek.';
    elseif (!($ext = jenis_audio($f['tmp_name']))) $err = 'Berkas harus MP3, WAV, atau OGG.';
    elseif ($nama === '' || mb_strlen($nama) > 80) $err = 'Beri nama suara (maks. 80 huruf).';
    else {
        $file = bin2hex(random_bytes(8)) . '.' . $ext;
        if (!move_uploaded_file($f['tmp_name'], $DIR . $file)) $err = 'Gagal menyimpan berkas. Pastikan folder uploads/audio bisa ditulis.';
        else {
            q("INSERT INTO suara (nama, jenis, file, ukuran) VALUES (?, 'file', ?, ?)", [$nama, $file, (int) $f['size']]);
            flash('Suara ' . $nama . ' ditambahkan. Pilih di jadwal atau tekan di konsol.');
            redirect('suara');
        }
    }
}
$rows = q('SELECT s.*, (SELECT COUNT(*) FROM jadwal j WHERE j.suara_id = s.id) dipakai FROM suara s ORDER BY s.jenis DESC, s.id')->fetchAll();
$title = 'Suara bel';
$sub = 'Nada bawaan dibuat langsung oleh browser. Tambahkan rekaman sendiri: lagu wajib, bel khas sekolah, atau rekaman suara kepala sekolah.';
require __DIR__ . '/../includes/header.php';
?>
<?php if ($err): ?><div class="pesan error"><?= icon('awas') ?><span><?= e($err) ?></span></div><?php endif; ?>
<div class="grid dua lebar-kiri">
  <section class="panel-alat rata">
    <div class="tabel-wrap">
    <table class="tabel">
      <thead><tr><th>Nama</th><th>Jenis</th><th>Dipakai</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $s): ?>
        <tr>
          <td><form method="post" class="ubah-nama"><?= csrf_field() ?><input type="hidden" name="aksi" value="ubah"><input type="hidden" name="id" value="<?= (int) $s['id'] ?>"><input class="input" name="nama" value="<?= e($s['nama']) ?>" maxlength="80" aria-label="Nama suara"><button class="ibtn" aria-label="Simpan nama"><?= icon('centang', 16) ?></button></form>
            <?php if ($s['jenis'] === 'file'): ?><audio controls preload="none" src="uploads/audio/<?= e($s['file']) ?>"></audio><?php endif; ?></td>
          <td class="kecil"><?= $s['jenis'] === 'file' ? 'Berkas ' . strtoupper(pathinfo($s['file'], PATHINFO_EXTENSION)) . ' · ' . number_format($s['ukuran'] / 1024, 0, ',', '.') . ' KB' : 'Nada bawaan<br><span class="muted">' . e(NADA[$s['kode']] ?? $s['kode']) . '</span>' ?></td>
          <td><?= (int) $s['dipakai'] ?> bel</td>
          <td class="kanan"><?php if ($s['jenis'] === 'file'): ?><form method="post" class="inline" data-yakin="Hapus suara <?= e($s['nama']) ?>?"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= (int) $s['id'] ?>"><button class="ibtn" aria-label="Hapus <?= e($s['nama']) ?>"><?= icon('sampah', 16) ?></button></form><?php endif; ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    </div>
  </section>
  <form method="post" enctype="multipart/form-data" class="panel-alat">
    <?= csrf_field() ?>
    <h3>Unggah suara</h3>
    <label class="f"><span>Nama</span><input name="nama" maxlength="80" required placeholder="Indonesia Raya / Bel khas sekolah"></label>
    <label class="f"><span>Berkas MP3 / WAV / OGG</span><input type="file" name="berkas" accept="audio/mpeg,audio/wav,audio/ogg,.mp3,.wav,.ogg" required><small>Maks. 5 MB. Untuk bel, potongan 3-10 detik paling nyaman didengar.</small></label>
    <button class="btn amber"><?= icon('unggah', 18) ?>Unggah</button>
    <p class="kecil muted mt">Berkas diperiksa dari isinya, bukan dari namanya, dan disimpan dengan nama acak. Folder unggahan tidak bisa menjalankan skrip.</p>
  </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
