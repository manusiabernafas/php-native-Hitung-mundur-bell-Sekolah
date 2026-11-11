-- Bel Sekolah Otomatis - skema database MySQL / MariaDB
-- Impor lewat phpMyAdmin (tab Import) atau: mysql -u root < database/bel_sekolah.sql
CREATE DATABASE IF NOT EXISTS bel_sekolah CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bel_sekolah;
SET NAMES utf8mb4;
SET time_zone = '+07:00';

DROP TABLE IF EXISTS log_bunyi, templat, tanggal_khusus, jadwal, hari_profil, profil, suara, pengaturan, pengguna, batas_coba;

CREATE TABLE pengguna (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  username VARCHAR(40) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','operator') NOT NULL DEFAULT 'operator',
  aktif TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE pengaturan (
  kunci VARCHAR(40) PRIMARY KEY,
  nilai TEXT
) ENGINE=InnoDB;

-- Nada bawaan (dibuat di browser) atau berkas MP3/WAV/OGG unggahan
CREATE TABLE suara (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(80) NOT NULL,
  jenis ENUM('nada','file') NOT NULL,
  kode VARCHAR(30) NOT NULL DEFAULT '',   -- kode nada bawaan
  file VARCHAR(80) NOT NULL DEFAULT '',   -- nama berkas di uploads/audio
  ukuran INT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

-- Kumpulan jadwal: Reguler, Jumat, Ujian, Ramadhan, dst.
CREATE TABLE profil (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(60) NOT NULL,
  warna VARCHAR(12) NOT NULL DEFAULT 'amber',
  keterangan VARCHAR(200) NOT NULL DEFAULT ''
) ENGINE=InnoDB;

-- Profil bawaan per hari (1 = Senin ... 7 = Minggu). NULL = tidak ada bel
CREATE TABLE hari_profil (
  hari TINYINT PRIMARY KEY,
  profil_id INT NULL,
  FOREIGN KEY (profil_id) REFERENCES profil(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE jadwal (
  id INT AUTO_INCREMENT PRIMARY KEY,
  profil_id INT NOT NULL,
  jam TIME NOT NULL,
  nama VARCHAR(80) NOT NULL,
  suara_id INT NULL,
  ulang TINYINT NOT NULL DEFAULT 1,       -- berapa kali nada diputar
  teks VARCHAR(500) NOT NULL DEFAULT '',  -- pengumuman suara (text-to-speech) setelah nada
  aktif TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY (profil_id, jam),
  FOREIGN KEY (profil_id) REFERENCES profil(id) ON DELETE CASCADE,
  FOREIGN KEY (suara_id) REFERENCES suara(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Tanggal khusus mengalahkan profil per hari: ujian, libur nasional, kegiatan
CREATE TABLE tanggal_khusus (
  tanggal DATE PRIMARY KEY,
  profil_id INT NULL,                     -- NULL = libur, bel tidak berbunyi
  keterangan VARCHAR(120) NOT NULL DEFAULT '',
  FOREIGN KEY (profil_id) REFERENCES profil(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE templat (
  id INT AUTO_INCREMENT PRIMARY KEY,
  judul VARCHAR(80) NOT NULL,
  teks VARCHAR(500) NOT NULL
) ENGINE=InnoDB;

-- Riwayat bel. UNIQUE (tanggal, jadwal_id) = satu bel otomatis hanya berbunyi sekali
-- walaupun konsol dibuka di beberapa komputer sekaligus.
CREATE TABLE log_bunyi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tanggal DATE NOT NULL,
  jadwal_id INT NULL,
  waktu DATETIME NOT NULL,
  nama VARCHAR(120) NOT NULL,
  sumber ENUM('otomatis','manual','pengumuman','uji') NOT NULL,
  user_id INT NULL,
  UNIQUE KEY satu_kali (tanggal, jadwal_id),
  INDEX (waktu),
  FOREIGN KEY (jadwal_id) REFERENCES jadwal(id) ON DELETE SET NULL,
  FOREIGN KEY (user_id) REFERENCES pengguna(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE batas_coba (
  kunci VARCHAR(80) PRIMARY KEY,
  n INT NOT NULL DEFAULT 0,
  mulai DATETIME NOT NULL
) ENGINE=InnoDB;


INSERT INTO pengguna (nama, username, password, role) VALUES ('Bambang Sutejo, S.Pd.', 'admin', '$2y$12$0t423R6AhiaH5c49CYnnH.cYCi.WBvIvaUV5nHIcFAdIvsZB3BMuq', 'admin'), ('Pak Darto (Piket)', 'piket', '$2y$12$AyTXEVYhJAfqexmM1YbEWuLxyJnXEyW/t3sTlGXa1zmdUMlimzpi.', 'operator');

INSERT INTO pengaturan (kunci, nilai) VALUES ('nama_sekolah', 'SMP Negeri 2 Sidoharjo'), ('aktif', '1'), ('volume', '85'), ('tts_suara', 'id-ID'), ('tts_kecepatan', '0.9'), ('tts_ulang', '2'), ('nada_pembuka', 'dingdong');

INSERT INTO suara (nama, jenis, kode) VALUES ('Bel listrik klasik', 'nada', 'bel_listrik'), ('Ding-dong pengumuman', 'nada', 'dingdong'), ('Westminster', 'nada', 'westminster'), ('Tiga nada naik', 'nada', 'tiga_nada'), ('Lonceng sekolah', 'nada', 'lonceng'), ('Sirine evakuasi', 'nada', 'sirine');

INSERT INTO profil (nama, warna, keterangan) VALUES ('Reguler', 'amber', 'Senin - Kamis, 40 menit per jam pelajaran'), ('Jumat', 'hijau', 'Jumat: senam / Jumat bersih, pulang sebelum sholat Jumat'), ('Ujian (PTS/PAS)', 'merah', 'Tiga sesi ujian, 90 menit per sesi'), ('Ramadhan', 'ungu', '30 menit per jam pelajaran, pulang lebih awal');

INSERT INTO hari_profil (hari, profil_id) VALUES (1,1),(2,1),(3,1),(4,1),(5,2),(6,NULL),(7,NULL);

INSERT INTO jadwal (profil_id, jam, nama, suara_id, ulang, teks) VALUES
(1, '06:55:00', 'Persiapan masuk', 2, 1, 'Perhatian. Lima menit lagi bel masuk berbunyi. Seluruh siswa dimohon segera menuju kelas masing-masing.'),
(1, '07:00:00', 'Masuk, jam ke-1', 1, 2, ''),
(1, '07:40:00', 'Jam ke-2', 5, 1, ''),
(1, '08:20:00', 'Jam ke-3', 5, 1, ''),
(1, '09:00:00', 'Istirahat pertama', 4, 2, 'Waktu istirahat pertama. Jaga kebersihan dan buang sampah pada tempatnya.'),
(1, '09:15:00', 'Jam ke-4', 1, 2, ''),
(1, '09:55:00', 'Jam ke-5', 5, 1, ''),
(1, '10:35:00', 'Jam ke-6', 5, 1, ''),
(1, '11:15:00', 'Jam ke-7', 5, 1, ''),
(1, '11:55:00', 'Istirahat kedua, sholat Dzuhur', 4, 2, 'Waktu istirahat kedua. Bagi yang beragama Islam, silakan menuju masjid untuk sholat Dzuhur berjamaah.'),
(1, '12:30:00', 'Jam ke-8', 1, 2, ''),
(1, '13:10:00', 'Jam ke-9', 5, 1, ''),
(1, '13:50:00', 'Pulang', 3, 1, 'Kegiatan belajar hari ini telah selesai. Hati-hati di jalan dan sampai jumpa besok.'),
(2, '06:30:00', 'Senam pagi / Jumat bersih', 2, 1, 'Selamat pagi. Seluruh siswa dimohon berkumpul di lapangan untuk senam pagi.'),
(2, '07:30:00', 'Masuk, jam ke-1', 1, 2, ''),
(2, '08:10:00', 'Jam ke-2', 5, 1, ''),
(2, '08:50:00', 'Istirahat', 4, 2, ''),
(2, '09:05:00', 'Jam ke-3', 1, 2, ''),
(2, '09:45:00', 'Jam ke-4', 5, 1, ''),
(2, '10:25:00', 'Pulang', 3, 1, 'Kegiatan hari Jumat telah selesai. Selamat menunaikan ibadah sholat Jumat.'),
(3, '07:15:00', 'Persiapan ujian sesi 1', 2, 1, 'Peserta ujian dimohon memasuki ruang ujian masing-masing dan menyiapkan alat tulis.'),
(3, '07:30:00', 'Mulai sesi 1', 1, 2, ''),
(3, '08:45:00', 'Sesi 1 tinggal 15 menit', 2, 1, 'Waktu ujian sesi pertama tinggal lima belas menit. Periksa kembali jawaban kalian.'),
(3, '09:00:00', 'Selesai sesi 1, istirahat', 3, 1, 'Waktu ujian sesi pertama telah habis. Letakkan alat tulis.'),
(3, '09:30:00', 'Mulai sesi 2', 1, 2, ''),
(3, '10:45:00', 'Sesi 2 tinggal 15 menit', 2, 1, 'Waktu ujian sesi kedua tinggal lima belas menit.'),
(3, '11:00:00', 'Selesai sesi 2', 3, 1, 'Waktu ujian sesi kedua telah habis. Terima kasih, sampai jumpa besok.'),
(4, '07:25:00', 'Persiapan masuk', 2, 1, 'Lima menit lagi bel masuk. Selamat menunaikan ibadah puasa.'),
(4, '07:30:00', 'Masuk, tadarus bersama', 1, 2, ''),
(4, '08:00:00', 'Jam ke-1', 5, 1, ''),
(4, '08:30:00', 'Jam ke-2', 5, 1, ''),
(4, '09:00:00', 'Jam ke-3', 5, 1, ''),
(4, '09:30:00', 'Istirahat', 4, 1, ''),
(4, '09:45:00', 'Jam ke-4', 1, 2, ''),
(4, '10:15:00', 'Jam ke-5', 5, 1, ''),
(4, '10:45:00', 'Kultum dan sholat Dzuhur', 2, 1, 'Seluruh siswa dimohon menuju masjid untuk kultum dan persiapan sholat Dzuhur berjamaah.'),
(4, '11:30:00', 'Pulang', 3, 1, 'Kegiatan hari ini selesai. Selamat menunaikan ibadah puasa, hati-hati di jalan.');

INSERT INTO tanggal_khusus (tanggal, profil_id, keterangan)
SELECT d, 3, 'Penilaian Akhir Semester (PAS)' FROM (
  SELECT CURDATE() + INTERVAL (7 - WEEKDAY(CURDATE()) + n) DAY d FROM (SELECT 0 n UNION SELECT 1 UNION SELECT 2 UNION SELECT 3) x) t;

INSERT IGNORE INTO tanggal_khusus (tanggal, profil_id, keterangan) VALUES ('2026-12-25', NULL, 'Hari Raya Natal'), ('2026-12-24', NULL, 'Cuti bersama Natal'), ('2027-01-01', NULL, 'Tahun Baru 2027'), ('2026-11-25', NULL, 'Hari Guru Nasional (upacara, tanpa KBM)');

INSERT INTO templat (judul, teks) VALUES ('Panggilan ke ruang guru', 'Mohon perhatian. Ketua kelas dari setiap kelas dimohon segera ke ruang guru. Terima kasih.'), ('Upacara bendera', 'Seluruh siswa dimohon segera berkumpul di lapangan untuk mengikuti upacara bendera. Gunakan topi dan dasi.'), ('Kendaraan menghalangi', 'Mohon perhatian. Pemilik kendaraan yang parkir di depan gerbang dimohon memindahkan kendaraannya.'), ('Latihan evakuasi', 'Ini adalah latihan evakuasi. Tetap tenang, tinggalkan kelas dengan tertib, dan berkumpul di titik kumpul lapangan.'), ('Rapat guru', 'Bapak dan Ibu guru dimohon berkumpul di ruang rapat setelah jam pelajaran terakhir.');

INSERT IGNORE INTO log_bunyi (tanggal, jadwal_id, waktu, nama, sumber)
SELECT tg, j.id, TIMESTAMP(tg, j.jam), j.nama, 'otomatis'
FROM (SELECT CURDATE() - INTERVAL n DAY tg FROM (SELECT 0 n UNION SELECT 1 UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5
      UNION SELECT 6 UNION SELECT 7 UNION SELECT 8 UNION SELECT 9 UNION SELECT 10) x) h
JOIN hari_profil hp ON hp.hari = WEEKDAY(h.tg) + 1
JOIN jadwal j ON j.profil_id = hp.profil_id AND j.aktif = 1
WHERE TIMESTAMP(h.tg, j.jam) < NOW()
ORDER BY tg, j.jam;

INSERT INTO log_bunyi (tanggal, waktu, nama, sumber, user_id)
SELECT DATE(waktu), waktu + INTERVAL 7 MINUTE, 'Pengumuman: Panggilan ke ruang guru', 'pengumuman', 2 FROM log_bunyi WHERE nama = 'Jam ke-3' AND sumber = 'otomatis' ORDER BY waktu DESC LIMIT 3;

INSERT INTO log_bunyi (tanggal, waktu, nama, sumber, user_id)
SELECT DATE(waktu), waktu + INTERVAL 2 MINUTE, 'Manual: Bel listrik klasik', 'manual', 2 FROM log_bunyi WHERE nama = 'Jam ke-5' AND sumber = 'otomatis' ORDER BY waktu DESC LIMIT 2;
