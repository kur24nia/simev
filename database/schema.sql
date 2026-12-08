-- =========================================================
-- SIMEV-HIMA TI : Sistem Informasi Manajemen Event HIMA TI
-- Database SQLite. Dijalankan OTOMATIS saat aplikasi pertama kali dibuka
-- (file database/simev.sqlite dibuat sendiri). Semua data DUMMY.
-- Password semua akun dummy: password123
-- =========================================================

-- 1. USER: hanya 2 role. "Panitia" BUKAN role, tapi penugasan di tabel kepanitiaan.
CREATE TABLE user (
  id_user     INTEGER PRIMARY KEY AUTOINCREMENT,
  nim         TEXT NOT NULL UNIQUE,
  nama        TEXT NOT NULL,
  email       TEXT NOT NULL UNIQUE,
  password    TEXT NOT NULL,                       -- hasil password_hash()
  role        TEXT NOT NULL DEFAULT 'Mahasiswa' CHECK (role IN ('Admin','Mahasiswa')),
  created_at  TEXT DEFAULT (datetime('now','localtime'))
);

-- 2. EVENT
CREATE TABLE event (
  id_event      INTEGER PRIMARY KEY AUTOINCREMENT,
  judul         TEXT NOT NULL,
  deskripsi     TEXT,
  tanggal       TEXT NOT NULL,                     -- format 'YYYY-MM-DD HH:MM'
  lokasi        TEXT NOT NULL,
  kuota         INTEGER NOT NULL CHECK (kuota > 0),
  poster        TEXT,
  status        TEXT NOT NULL DEFAULT 'Draf'
                CHECK (status IN ('Draf','Diajukan','Disetujui','Ditolak','Selesai')),
  alasan_tolak  TEXT,
  created_at    TEXT DEFAULT (datetime('now','localtime'))
);

-- 3. KEPANITIAAN: siapa jadi panitia di event mana (many-to-many User-Event)
CREATE TABLE kepanitiaan (
  id_panitia  INTEGER PRIMARY KEY AUTOINCREMENT,
  id_user     INTEGER NOT NULL REFERENCES user(id_user)   ON DELETE CASCADE,
  id_event    INTEGER NOT NULL REFERENCES event(id_event) ON DELETE CASCADE,
  jabatan     TEXT NOT NULL DEFAULT 'Anggota' CHECK (jabatan IN ('Ketua','Anggota')),
  divisi      TEXT,
  UNIQUE (id_user, id_event)
);

-- 4. PENDAFTARAN: mahasiswa sebagai peserta event (many-to-many User-Event)
CREATE TABLE pendaftaran (
  id_daftar     INTEGER PRIMARY KEY AUTOINCREMENT,
  id_user       INTEGER NOT NULL REFERENCES user(id_user)   ON DELETE CASCADE,
  id_event      INTEGER NOT NULL REFERENCES event(id_event) ON DELETE CASCADE,
  kode_qr       TEXT NOT NULL UNIQUE,
  status        TEXT NOT NULL DEFAULT 'Terdaftar' CHECK (status IN ('Terdaftar','Hadir')),
  waktu_daftar  TEXT DEFAULT (datetime('now','localtime')),
  UNIQUE (id_user, id_event)                       -- cegah daftar ganda
);

-- 5. KEHADIRAN: check-in per pendaftaran (maks. 1)
CREATE TABLE kehadiran (
  id_hadir       INTEGER PRIMARY KEY AUTOINCREMENT,
  id_daftar      INTEGER NOT NULL UNIQUE REFERENCES pendaftaran(id_daftar) ON DELETE CASCADE,
  id_petugas     INTEGER NOT NULL REFERENCES kepanitiaan(id_panitia),
  waktu_checkin  TEXT DEFAULT (datetime('now','localtime'))
);

-- ================= DATA DUMMY =================
-- {{HASH}} diganti otomatis dengan hash dari 'password123'
INSERT INTO user (nim, nama, email, password, role) VALUES
('ADM001',   'Raka Aditya',   'admin@hima.test', '{{HASH}}', 'Admin'),
('22010001', 'Salsa Nabila',  'salsa@hima.test', '{{HASH}}', 'Mahasiswa'),
('22010002', 'Budi Santoso',  'budi@hima.test',  '{{HASH}}', 'Mahasiswa'),
('22010003', 'Rani Puspita',  'rani@hima.test',  '{{HASH}}', 'Mahasiswa'),
('23010004', 'Dimas Pratama', 'dimas@hima.test', '{{HASH}}', 'Mahasiswa'),
('23010005', 'Ayu Lestari',   'ayu@hima.test',   '{{HASH}}', 'Mahasiswa');

INSERT INTO event (judul, deskripsi, tanggal, lokasi, kuota, status) VALUES
('Seminar AI untuk Mahasiswa', 'Seminar pengenalan AI generatif.',       '2026-12-12 08:00', 'Aula Gedung B', 100, 'Disetujui'),
('Workshop UI/UX',             'Praktik desain antarmuka dengan Figma.', '2026-12-20 09:00', 'Lab 3',           2, 'Disetujui'),
('Futsal Antar Angkatan',      NULL,                                     '2027-01-10 15:00', 'GOR Kampus',     64, 'Diajukan');  -- untuk mencoba halaman Persetujuan

INSERT INTO kepanitiaan (id_user, id_event, jabatan, divisi) VALUES
(2, 1, 'Ketua',   NULL),          -- Salsa ketua Seminar AI
(3, 1, 'Anggota', 'Acara'),       -- Budi panitia Seminar AI
(4, 1, 'Anggota', 'Registrasi'),  -- Rani panitia Seminar AI
(3, 3, 'Ketua',   NULL);          -- Budi ketua Futsal (peran beda tiap event)

INSERT INTO pendaftaran (id_user, id_event, kode_qr, status) VALUES
(5, 1, 'EVT1-23010004-A1B2', 'Hadir'),
(6, 1, 'EVT1-23010005-C3D4', 'Terdaftar'),
(5, 2, 'EVT2-23010004-E5F6', 'Terdaftar'),
(6, 2, 'EVT2-23010005-G7H8', 'Terdaftar');  -- Workshop UI/UX kuota 2 -> PENUH (uji TC-02)

INSERT INTO kehadiran (id_daftar, id_petugas) VALUES (1, 3);  -- Dimas check-in oleh Rani
