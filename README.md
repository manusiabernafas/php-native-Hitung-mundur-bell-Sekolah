# Bel Sekolah Otomatis (PHP Native + MySQL)

Aplikasi bel sekolah berbasis web. Satu komputer di ruang TU / piket yang tersambung ke ampli membuka halaman **Konsol bel**, lalu bel berbunyi otomatis sesuai jadwal, lengkap dengan pengumuman suara (text-to-speech Bahasa Indonesia). Jadwal dikelompokkan dalam profil (Reguler, Jumat, Ujian, Ramadhan) dan bisa diganti per tanggal lewat kalender.

## Isi folder
```
index.php                 router
config/database.php       koneksi MySQL
includes/                 fungsi bantu, keamanan, header & footer
pages/                    konsol, jadwal, profil & hari, kalender, suara, templat, riwayat, pengaturan, pengguna
pages/api.php             API JSON untuk konsol (jadwal hari ini, klaim bel, catat riwayat, saklar)
assets/js/bel.js          mesin bel: jam server, pemicu, nada Web Audio, antrean suara, TTS
database/bel_sekolah.sql  skema + data contoh
uploads/audio/            suara unggahan (skrip diblokir lewat .htaccess)
```

## Instalasi (XAMPP / Laragon)
1. Salin folder `bel-sekolah` ke `C:\xampp\htdocs\`.
2. Jalankan Apache dan MySQL.
3. Buka `http://localhost/phpmyadmin` → **Import** → pilih `database/bel_sekolah.sql`.
4. Sesuaikan `config/database.php` bila user/password MySQL berbeda.
5. Buka `http://localhost/bel-sekolah` dengan **Google Chrome** atau **Microsoft Edge**.

| Peran | Username | Sandi | Akses |
|---|---|---|---|
| Admin | `admin` | `admin123` | semua menu |
| Operator (guru piket / TU) | `piket` | `piket123` | konsol, jadwal, kalender, suara, templat, riwayat |

Segera ganti sandi di menu **Akun**.

## Menyiapkan komputer bel
1. Sambungkan output audio komputer (jack 3,5 mm) ke input AUX ampli / mixer sound system sekolah.
2. Matikan mode tidur (Sleep) dan screensaver yang mengunci layar. Konsol juga meminta layar tetap menyala bila browser mendukung.
3. Buka **Konsol bel**, tekan **Aktifkan sekarang** (browser hanya boleh memutar suara setelah ada klik), lalu biarkan tab tetap terbuka. Bisa dibuat layar penuh.
4. Uji tiap bel dengan tombol putar di daftar jadwal sebelum dipakai.

Konsol boleh dibuka di beberapa komputer sekaligus (mis. ruang TU dan ruang guru). Setiap bel otomatis hanya dibunyikan oleh satu konsol: konsol yang lebih dulu "mengklaim" bel ke server.

## Mengatur jadwal
- **Profil & hari**: profil adalah satu set jadwal. Atur profil untuk tiap hari (mis. Senin-Kamis Reguler, Jumat Jumat, Sabtu-Minggu tanpa bel). Profil baru bisa menyalin jadwal profil lain.
- **Jadwal**: tambah bel (jam, nama, suara, berapa kali diulang, teks pengumuman). Tombol **Geser semua bel** memajukan / memundurkan seluruh jadwal profil, misalnya saat upacara molor 15 menit.
- **Kalender**: tanggal khusus mengalahkan profil harian, misalnya satu minggu ujian memakai profil Ujian, atau libur nasional tanpa bel. Sabtu/Minggu bisa dilewati otomatis.
- **Suara**: 6 nada bawaan dibuat langsung oleh browser (ding-dong, bel listrik, Westminster, tiga nada, lonceng, sirine). Tambahkan MP3/WAV/OGG sendiri, maks. 5 MB.
- **Pengumuman**: simpan kalimat yang sering dibacakan, lalu siarkan dari konsol.

## Catatan
- Pengumuman suara memakai fitur text-to-speech bawaan browser. Suara Bahasa Indonesia tersedia di Chrome/Edge pada Windows 10/11 dan Android. Tulis angka dengan huruf agar terbaca jelas.
- Jam konsol mengikuti jam server dan ditampilkan dalam WIB. Pastikan jam server benar.
- Bel yang terlewat lebih dari 2 menit (komputer baru menyala, listrik padam) tidak dibunyikan menyusul agar tidak membingungkan.
- Bila sesi habis atau akun dinonaktifkan, konsol menampilkan pesan untuk masuk lagi.

## Keamanan
PDO prepared statement, CSRF di semua form dan API, password_hash, batas percobaan masuk per IP (database), hak akses per peran, unggahan suara diperiksa dari isinya dan disimpan dengan nama acak, folder internal & uploads tidak bisa menjalankan skrip, CSV riwayat aman dari formula injection.
