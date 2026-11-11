<?php
// API kecil untuk konsol bel (JSON). Semua POST wajib membawa _csrf.
header('Content-Type: application/json');
header('Cache-Control: no-store');
$aksi = (string) ($_GET['aksi'] ?? $_POST['aksi'] ?? '');
$hariIni = date('Y-m-d');
function jawab(array $d, int $kode = 200): never
{
    http_response_code($kode);
    exit(json_encode($d + ['server' => round(microtime(true) * 1000)]));
}

/** Toleransi keterlambatan: bel yang lewat lebih dari 2 menit (mis. komputer baru menyala) tidak dibunyikan lagi. */
const TELAT_MAKS = 120;

if ($aksi === 'hari') {
    $p = profil_tanggal($hariIni);
    $s = setelan();
    $jadwal = [];
    if ($p['profil_id']) {
        foreach (jadwal_profil($p['profil_id'], true) as $j) {
            $jadwal[] = ['id' => (int) $j['id'], 'jam' => jam($j['jam']), 'at' => strtotime("$hariIni {$j['jam']}") * 1000, 'nama' => $j['nama'],
                         'suara' => suara_js($j) + ['nama' => $j['suara_nama'] ?? 'Bel listrik klasik'], 'ulang' => (int) $j['ulang'], 'teks' => $j['teks']];
        }
    }
    $sudah = q("SELECT jadwal_id FROM log_bunyi WHERE tanggal = ? AND jadwal_id IS NOT NULL", [$hariIni])->fetchAll(PDO::FETCH_COLUMN);
    // Bel pertama hari sekolah berikutnya, untuk ditampilkan saat jadwal hari ini sudah habis
    $berikut = null;
    for ($i = 1; $i <= 14 && !$berikut; $i++) {
        $t = date('Y-m-d', strtotime("+$i day"));
        $pb = profil_tanggal($t);
        if ($pb['profil_id'] && ($j = jadwal_profil($pb['profil_id'], true))) $berikut = ['tanggal' => hari_tgl($t), 'jam' => jam($j[0]['jam']), 'nama' => $j[0]['nama'], 'profil' => $pb['nama']];
    }
    jawab([
        'tanggal' => $hariIni, 'judul_tanggal' => hari_tgl($hariIni), 'zona' => (int) date('Z') * 1000,
        'profil' => $p, 'aktif' => $s['aktif'] === '1', 'volume' => (int) $s['volume'],
        'tts' => ['lang' => $s['tts_suara'], 'rate' => (float) $s['tts_kecepatan'], 'ulang' => max(1, min(3, (int) $s['tts_ulang']))],
        'pembuka' => $s['nada_pembuka'], 'jadwal' => $jadwal, 'sudah' => array_map('intval', $sudah), 'berikut' => $berikut,
    ]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jawab(['error' => 'metode'], 405);

if ($aksi === 'klaim') {
    // Beberapa konsol boleh terbuka bersamaan; hanya yang berhasil mencatat lebih dulu yang membunyikan bel.
    $id = (int) ($_POST['jadwal_id'] ?? 0);
    $p = profil_tanggal($hariIni);
    $j = $p['profil_id'] ? q('SELECT * FROM jadwal WHERE id = ? AND profil_id = ? AND aktif = 1', [$id, $p['profil_id']])->fetch() : null;
    if (!$j) jawab(['bunyi' => false, 'alasan' => 'bukan jadwal hari ini']);
    if (setelan('aktif') !== '1') jawab(['bunyi' => false, 'alasan' => 'bel dimatikan']);
    $selisih = time() - strtotime("$hariIni {$j['jam']}");
    if ($selisih < -5 || $selisih > TELAT_MAKS) jawab(['bunyi' => false, 'alasan' => 'di luar waktu']);
    $st = q("INSERT IGNORE INTO log_bunyi (tanggal, jadwal_id, waktu, nama, sumber, user_id) VALUES (?, ?, NOW(), ?, 'otomatis', ?)",
            [$hariIni, $id, $j['nama'], user()['id']]);
    jawab(['bunyi' => $st->rowCount() === 1]);
}

if ($aksi === 'catat') {
    $sumber = in_array($_POST['sumber'] ?? '', ['manual', 'pengumuman', 'uji'], true) ? $_POST['sumber'] : 'manual';
    $nama = mb_substr(trim((string) ($_POST['nama'] ?? '')), 0, 120);
    if ($nama === '') jawab(['ok' => false], 422);
    q('INSERT INTO log_bunyi (tanggal, waktu, nama, sumber, user_id) VALUES (CURDATE(), NOW(), ?, ?, ?)', [$nama, $sumber, user()['id']]);
    jawab(['ok' => true]);
}

if ($aksi === 'saklar') {
    $on = ($_POST['aktif'] ?? '') === '1' ? '1' : '0';
    simpan_setelan(['aktif' => $on]);
    q("INSERT INTO log_bunyi (tanggal, waktu, nama, sumber, user_id) VALUES (CURDATE(), NOW(), ?, 'manual', ?)",
      [$on === '1' ? 'Bel otomatis dinyalakan' : 'Bel otomatis dimatikan', user()['id']]);
    jawab(['aktif' => $on === '1']);
}

jawab(['error' => 'aksi tidak dikenal'], 400);
