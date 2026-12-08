# SIMEV-HIMA TI (PHP native + SQLite)

Tidak perlu XAMPP atau MySQL. Database berupa satu file SQLite yang dibuat otomatis.

## 1. Install PHP (sekali saja)
**Windows**
1. Unduh PHP 8.x "VS16 x64 Thread Safe" (.zip) dari https://windows.php.net/download
2. Ekstrak ke `C:\php`
3. Di folder itu, salin `php.ini-development` menjadi `php.ini`, buka, lalu hapus tanda `;` di depan baris:
   - `extension_dir = "ext"`
   - `extension=pdo_sqlite`
   - `extension=sqlite3`
   - `extension=mbstring`
4. Tambahkan `C:\php` ke PATH (Start > "Edit the system environment variables" > Environment Variables > Path > New).
5. Buka terminal baru, cek: `php -v`

**Mac:** `brew install php`  ·  **Linux:** `sudo apt install php-cli php-sqlite3`

## 2. Jalankan aplikasi
Buka folder `simev` di VS Code, lalu di terminal VS Code:
```
php -S localhost:8000
```
Buka http://localhost:8000 di browser. File `database/simev.sqlite` akan dibuat otomatis berisi data dummy.

Reset data: hapus `database/simev.sqlite`, lalu refresh browser.
Melihat isi database: pasang extension VS Code **SQLite Viewer**, lalu klik file `simev.sqlite`.

## Akun dummy (password semua: `password123`)
| Login | Role | Keterangan |
|---|---|---|
| ADM001 / admin@hima.test | Admin | Pengurus inti HIMA |
| salsa@hima.test | Mahasiswa | Ketua panitia "Seminar AI" |
| budi@hima.test | Mahasiswa | Anggota panitia Seminar AI, ketua Futsal |
| rani@hima.test | Mahasiswa | Anggota panitia Seminar AI |
| dimas@hima.test | Mahasiswa | Peserta (sudah Hadir di Seminar AI) |
| ayu@hima.test | Mahasiswa | Peserta |

"Workshop UI/UX" sengaja diberi kuota 2 dan sudah penuh, untuk uji TC-02.
"Futsal Antar Angkatan" berstatus Diajukan, untuk mencoba halaman Persetujuan.

## Struktur folder
```
simev/
├── config/database.php     koneksi PDO SQLite + buat database otomatis
├── includes/auth.php       session, cek login, cek Admin, cek panitia per event
├── includes/header.php     navbar sesuai role & kepanitiaan
├── includes/footer.php
├── database/schema.sql     5 tabel + data dummy
├── login.php, logout.php, dashboard.php, index.php
├── rekap.php                 rekap peserta + ekspor CSV (Admin & ketua panitia)
├── admin/        event.php (buat event + tunjuk ketua), persetujuan.php
├── panitia/      index.php, kelola.php (detail & anggota), checkin.php (scan QR)
├── mahasiswa/    event.php, daftar.php, tiket.php (QR), sertifikat.php
├── assets/css/style.css
└── uploads/poster/
```

## Catatan
- QR tiket dan scanner kamera memakai library dari cdnjs, jadi laptop perlu online.
- Kamera untuk scan QR hanya bisa dipakai lewat `localhost` (atau HTTPS). Jika kamera bermasalah, gunakan check-in manual dengan kode tiket atau NIM.
- Sertifikat dibuka di tab baru; tekan Ctrl+P lalu pilih "Save as PDF".

## Status FR
- [x] FR-01 Login + menu sesuai role dan kepanitiaan
- [x] FR-02 Admin buat event & tunjuk ketua
- [x] FR-03 Ketua kelola anggota & detail event
- [x] FR-04 Admin setujui/tolak event
- [x] FR-05 Mahasiswa daftar event
- [x] FR-06 Tiket QR
- [x] FR-07 Check-in scan QR
- [x] FR-08 Sertifikat
- [x] FR-09 Rekap & ekspor
