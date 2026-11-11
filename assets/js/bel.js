// Mesin bel sekolah: berjalan di browser komputer yang tersambung ke ampli.
// - Jam mengikuti server (bukan jam komputer) dan selalu ditampilkan dalam WIB.
// - Sebelum membunyikan bel otomatis, konsol "mengklaim" bel itu ke server. Bila konsol lain
//   sudah lebih dulu, klaim ditolak sehingga bel tidak berbunyi dobel.
// - Semua suara masuk antrean: bel otomatis, bel manual, dan pengumuman tidak saling tumpuk.
(function () {
  var root = document.getElementById('konsol');
  if (!root) return;
  var API = root.dataset.api, CSRF = root.dataset.csrf;
  var $ = function (id) { return document.getElementById(id); };
  var data = null, selisih = 0, zona = 7 * 3600e3, aktifAudio = false, diklaim = {}, tglData = '';
  var ctx = null, master = null, antre = Promise.resolve(), sedangMain = [], stopId = 0;

  // ---------------------------------------------------------------- jaringan
  function ambil() {
    var t0 = Date.now();
    return fetch(API + '&aksi=hari', { cache: 'no-store', credentials: 'same-origin' })
      .then(function (r) {
        if (r.status === 401) { status('Sesi habis. Muat ulang halaman lalu masuk lagi.', true); throw new Error('sesi'); }
        return r.json();
      })
      .then(function (j) {
        // Koreksi jam: anggap respons tiba di tengah perjalanan
        selisih = j.server - (t0 + (Date.now() - t0) / 2);
        zona = j.zona; data = j; tglData = j.tanggal;
        j.sudah.forEach(function (id) { diklaim[id] = true; });
        gambarJadwal();
        $('profil-hari').textContent = j.profil.libur ? 'Libur' + (j.profil.ket ? ': ' + j.profil.ket : '') : 'Profil ' + j.profil.nama + (j.profil.sumber === 'kalender' && j.profil.ket ? ' · ' + j.profil.ket : '');
        setSaklar(j.aktif);
        if (aktifAudio) status(j.aktif ? 'Konsol aktif. Bel akan berbunyi otomatis sesuai jadwal.' : 'Bel otomatis sedang dimatikan.');
      })
      .catch(function (e) { if (e.message !== 'sesi') status('Tidak tersambung ke server. Mencoba lagi...', true); });
  }
  function kirim(aksi, isi) {
    var f = new FormData();
    f.append('_csrf', CSRF); f.append('aksi', aksi);
    Object.keys(isi || {}).forEach(function (k) { f.append(k, isi[k]); });
    return fetch(API, { method: 'POST', body: f, credentials: 'same-origin' }).then(function (r) { return r.json(); });
  }
  function status(t, salah) { var el = $('status-mesin'); el.textContent = t; el.classList.toggle('salah', !!salah); }

  // ---------------------------------------------------------------- jam & pemicu
  function sekarang() { return Date.now() + selisih; }
  function dua(n) { return (n < 10 ? '0' : '') + n; }
  function fmtSisa(ms) { var d = Math.max(0, Math.floor(ms / 1000)); return dua(Math.floor(d / 3600)) + ':' + dua(Math.floor(d % 3600 / 60)) + ':' + dua(d % 60); }

  function tick() {
    var n = sekarang(), w = new Date(n + zona); // getUTC* = waktu WIB
    $('jam').innerHTML = dua(w.getUTCHours()) + ':' + dua(w.getUTCMinutes()) + '<small>:' + dua(w.getUTCSeconds()) + '</small>';
    if (!data) return;
    var tglWib = w.getUTCFullYear() + '-' + dua(w.getUTCMonth() + 1) + '-' + dua(w.getUTCDate());
    if (tglWib !== tglData) { tglData = tglWib; diklaim = {}; ambil(); return; } // ganti hari
    $('tanggal').textContent = data.judul_tanggal;
    var berikut = null;
    data.jadwal.forEach(function (j) {
      if (!berikut && j.at > n) berikut = j;
      // Bunyikan bila waktunya tiba (toleransi 2 menit, sama dengan server)
      // (hanya bila konsol sudah diaktifkan dan saklar otomatis ON)
      if (aktifAudio && data.aktif && !diklaim[j.id] && n >= j.at && n - j.at < 120000) {
        diklaim[j.id] = true;
        kirim('klaim', { jadwal_id: j.id }).then(function (r) {
          if (r.bunyi) { mainkanJadwal(j); } else { status('Bel "' + j.nama + '" dilewati: ' + (r.alasan || 'sudah dibunyikan konsol lain') + '.'); }
          gambarJadwal();
        }).catch(function () { diklaim[j.id] = false; });
      }
    });
    if (berikut) {
      $('berikut-nama').textContent = berikut.jam + ' · ' + berikut.nama;
      $('berikut-hitung').textContent = fmtSisa(berikut.at - n);
    } else {
      $('berikut-nama').textContent = data.berikut ? data.berikut.tanggal + ', ' + data.berikut.jam : 'Tidak ada jadwal';
      $('berikut-hitung').textContent = data.berikut ? data.berikut.nama : '--:--:--';
    }
    if (Math.floor(n / 1000) % 60 === 0) gambarJadwal();
  }

  function gambarJadwal() {
    var ol = $('daftar-jadwal'), n = sekarang(), sudahTanda = false;
    if (!data) return;
    if (!data.jadwal.length) { ol.innerHTML = '<li class="kosong">' + (data.profil.libur ? 'Hari ini libur, bel tidak berbunyi.' : 'Profil ini belum punya jadwal.') + '</li>'; return; }
    ol.innerHTML = '';
    data.jadwal.forEach(function (j) {
      var li = document.createElement('li'), kelas = n >= j.at ? 'lewat' : '';
      if (!kelas && !sudahTanda) { kelas = 'berikutnya'; sudahTanda = true; }
      li.className = kelas + (diklaim[j.id] && n >= j.at ? ' bunyi' : '');
      li.innerHTML = '<span class="jam-kecil"></span><span class="isi"><b></b><small></small></span><button type="button" class="tombol-alat kecil" title="Uji bunyi">&#9654;</button>';
      li.querySelector('.jam-kecil').textContent = j.jam;
      li.querySelector('b').textContent = j.nama;
      li.querySelector('small').textContent = j.suara.nama + (j.ulang > 1 ? ' x' + j.ulang : '') + (j.teks ? ' + pengumuman' : '');
      li.querySelector('button').addEventListener('click', function () {
        if (!siap()) return;
        mainkanJadwal(j); kirim('catat', { sumber: 'uji', nama: 'Uji: ' + j.nama });
      });
      ol.appendChild(li);
    });
    // Gulir daftar agar bel berikutnya selalu terlihat
    var b = ol.querySelector('.berikutnya');
    if (b) ol.scrollTop = Math.max(0, b.offsetTop - ol.offsetTop - 70);
  }

  // ---------------------------------------------------------------- audio
  function siap() { if (!aktifAudio) { $('tirai').hidden = false; return false; } return true; }
  function volume() { return +$('volume').value / 100; }

  function nada(kode) {
    var t0 = ctx.currentTime + 0.05, g = ctx.createGain(), dur = 2;
    g.connect(master); g.gain.value = 1;
    function bunyi(f, mulai, lama, tipe, kuat) {
      var o = ctx.createOscillator(), a = ctx.createGain();
      o.type = tipe || 'sine'; o.frequency.value = f;
      a.gain.setValueAtTime(0.0001, t0 + mulai);
      a.gain.exponentialRampToValueAtTime(kuat || 0.5, t0 + mulai + 0.01);
      a.gain.exponentialRampToValueAtTime(0.0001, t0 + mulai + lama);
      o.connect(a); a.connect(g); o.start(t0 + mulai); o.stop(t0 + mulai + lama + 0.05);
      sedangMain.push(o);
    }
    function lonceng(f, mulai, lama) { // nada utama + harmonik agar terdengar seperti logam
      bunyi(f, mulai, lama, 'sine', 0.45); bunyi(f * 2.76, mulai, lama * 0.5, 'sine', 0.12); bunyi(f * 5.4, mulai, lama * 0.25, 'sine', 0.05);
    }
    if (kode === 'dingdong') { lonceng(784, 0, 1.6); lonceng(659, 0.55, 1.6); lonceng(523, 1.1, 2); dur = 3.2; }
    else if (kode === 'tiga_nada') { [523, 659, 784].forEach(function (f, i) { bunyi(f, i * 0.32, 0.9, 'triangle', 0.5); }); bunyi(1047, 0.96, 1.4, 'triangle', 0.45); dur = 2.5; }
    else if (kode === 'westminster') {
      [330, 262, 294, 196, 196, 294, 330, 262].forEach(function (f, i) { lonceng(f * 2, i * 0.62 + (i > 3 ? 0.5 : 0), 1.5); }); dur = 6.2;
    } else if (kode === 'lonceng') { for (var i = 0; i < 8; i++) lonceng(1320, i * 0.22, 0.5); dur = 2.2; }
    else if (kode === 'sirine') {
      var o = ctx.createOscillator(), a = ctx.createGain(); o.type = 'sawtooth'; a.gain.value = 0.25;
      for (var k = 0; k < 3; k++) { o.frequency.setValueAtTime(600, t0 + k * 1.6); o.frequency.linearRampToValueAtTime(1250, t0 + k * 1.6 + 0.8); o.frequency.linearRampToValueAtTime(600, t0 + k * 1.6 + 1.6); }
      o.connect(a); a.connect(g); o.start(t0); o.stop(t0 + 4.8); sedangMain.push(o); dur = 4.9;
    } else { // bel_listrik: palu memukul mangkuk logam ~25 kali per detik
      var o2 = ctx.createOscillator(), a2 = ctx.createGain(), lfo = ctx.createOscillator(), dalam = ctx.createGain();
      o2.type = 'square'; o2.frequency.value = 880; a2.gain.value = 0.18; lfo.frequency.value = 24; dalam.gain.value = 0.16;
      lfo.connect(dalam); dalam.connect(a2.gain); o2.connect(a2); a2.connect(g);
      a2.gain.setValueAtTime(0.18, t0 + 2.9); a2.gain.linearRampToValueAtTime(0, t0 + 3.1);
      [o2, lfo].forEach(function (x) { x.start(t0); x.stop(t0 + 3.2); sedangMain.push(x); }); dur = 3.3;
    }
    return tunggu(dur * 1000);
  }
  function tunggu(ms) { var id = stopId; return new Promise(function (ok) { setTimeout(function () { ok(id === stopId); }, ms); }); }
  function berkas(url) {
    return new Promise(function (ok) {
      var a = new Audio(url); a.volume = volume(); sedangMain.push(a);
      a.onended = a.onerror = function () { ok(true); };
      a.play().catch(function () { ok(true); });
    });
  }
  function ucap(teks) {
    return new Promise(function (ok) {
      if (!('speechSynthesis' in window) || !teks) return ok(true);
      var u = new SpeechSynthesisUtterance(teks), suara = speechSynthesis.getVoices().filter(function (v) { return v.lang.replace('_', '-').indexOf(data.tts.lang) === 0; })[0];
      u.lang = data.tts.lang; u.rate = data.tts.rate; u.volume = volume(); if (suara) u.voice = suara;
      var batas = setTimeout(function () { ok(true); }, 60000);
      u.onend = u.onerror = function () { clearTimeout(batas); ok(true); };
      speechSynthesis.speak(u);
    });
  }
  function putar(s) { return s.jenis === 'file' && s.url ? berkas(s.url) : nada(s.kode); }
  // Masukkan urutan suara ke antrean. Fungsi isi() mengembalikan Promise.
  function antrekan(label, isi) {
    var id = stopId;
    antre = antre.then(function () {
      if (id !== stopId) return;
      $('konsol').classList.add('berbunyi'); status('Berbunyi: ' + label);
      return isi().then(function () { $('konsol').classList.remove('berbunyi'); status('Konsol aktif. Bel akan berbunyi otomatis sesuai jadwal.'); });
    });
  }
  function mainkanJadwal(j) {
    antrekan(j.nama, function () {
      var p = Promise.resolve(), id = stopId;
      for (var i = 0; i < j.ulang; i++) p = p.then(function () { return id === stopId && putar(j.suara); });
      if (j.teks) for (var k = 0; k < data.tts.ulang; k++) p = p.then(function () { return id === stopId && ucap(j.teks); });
      return p;
    });
  }

  // ---------------------------------------------------------------- tombol
  $('aktifkan').addEventListener('click', function () {
    ctx = ctx || new (window.AudioContext || window.webkitAudioContext)();
    master = master || ctx.createGain(); master.gain.value = volume(); master.connect(ctx.destination);
    ctx.resume(); aktifAudio = true; $('tirai').hidden = true;
    if ('speechSynthesis' in window) speechSynthesis.getVoices();
    // Layar tetap menyala selama konsol terbuka (bila browser mendukung)
    if (navigator.wakeLock) navigator.wakeLock.request('screen').catch(function () {});
    status(data && !data.aktif ? 'Bel otomatis sedang dimatikan.' : 'Konsol aktif. Bel akan berbunyi otomatis sesuai jadwal.');
  });
  document.addEventListener('visibilitychange', function () {
    if (document.hidden) return;
    if (aktifAudio && navigator.wakeLock) navigator.wakeLock.request('screen').catch(function () {});
    ambil();
  });
  $('volume').addEventListener('input', function () {
    $('vol-angka').textContent = this.value; if (master) master.gain.value = volume();
    try { localStorage.setItem('bel-volume', this.value); } catch (e) {}
  });
  try { var v = localStorage.getItem('bel-volume'); if (v !== null) { $('volume').value = v; $('vol-angka').textContent = v; } } catch (e) {}
  $('henti').addEventListener('click', function () {
    stopId++;
    sedangMain.forEach(function (x) { try { x.stop ? x.stop() : (x.pause(), x.currentTime = 0); } catch (e) {} });
    sedangMain = []; if ('speechSynthesis' in window) speechSynthesis.cancel();
    antre = Promise.resolve(); $('konsol').classList.remove('berbunyi'); status('Suara dihentikan.');
  });
  $('layar-penuh').addEventListener('click', function () { document.fullscreenElement ? document.exitFullscreen() : document.documentElement.requestFullscreen().catch(function () {}); });
  function setSaklar(on) {
    var b = $('saklar'); b.setAttribute('aria-pressed', on ? 'true' : 'false'); b.classList.toggle('mati', !on);
    $('saklar-teks').textContent = on ? 'Otomatis ON' : 'Otomatis OFF';
    if (data) data.aktif = on;
  }
  $('saklar').addEventListener('click', function () {
    var on = $('saklar').getAttribute('aria-pressed') !== 'true';
    if (!on && !confirm('Matikan bel otomatis? Bel terjadwal tidak akan berbunyi sampai dinyalakan lagi.')) return;
    kirim('saklar', { aktif: on ? 1 : 0 }).then(function (r) { setSaklar(r.aktif); status(r.aktif ? 'Bel otomatis dinyalakan.' : 'Bel otomatis dimatikan.'); });
  });
  document.querySelectorAll('[data-manual]').forEach(function (b) {
    b.addEventListener('click', function () {
      if (!siap()) return;
      var s = JSON.parse(b.dataset.manual);
      antrekan(s.nama, function () { return putar(s); });
      kirim('catat', { sumber: 'manual', nama: 'Manual: ' + s.nama });
    });
  });
  $('pilih-templat').addEventListener('change', function () { if (this.value) $('teks-siaran').value = this.value; });
  $('form-siaran').addEventListener('submit', function (e) {
    e.preventDefault();
    if (!siap()) return;
    var teks = $('teks-siaran').value.trim(); if (!teks) return;
    antrekan('pengumuman', function () {
      var p = nada(data.pembuka || 'dingdong'), id = stopId;
      for (var k = 0; k < data.tts.ulang; k++) p = p.then(function () { return id === stopId && ucap(teks); });
      return p;
    });
    kirim('catat', { sumber: 'pengumuman', nama: 'Pengumuman: ' + teks.slice(0, 100) });
  });

  ambil();
  setInterval(tick, 250);
  setInterval(ambil, 5 * 60 * 1000); // segarkan jadwal & jaga sesi tetap hidup
})();
