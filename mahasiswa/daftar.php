<?php
// FR-05 & FR-06: Mahasiswa mendaftar event, sistem menerbitkan tiket QR
require __DIR__ . '/../includes/auth.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: event.php'); exit; }

$u  = current_user();
$id = (int)($_POST['id_event'] ?? 0);

function gagal($pesan) { flash($pesan, 'danger'); header('Location: event.php'); exit; }

if ($u['role'] !== 'Mahasiswa') gagal('Hanya akun mahasiswa yang bisa mendaftar event.');

// BEGIN IMMEDIATE mengunci database sebentar, agar dua orang yang mendaftar
// bersamaan tidak sama-sama lolos saat kuota tinggal 1.
$pdo->exec('BEGIN IMMEDIATE');
try {
    $st = $pdo->prepare("SELECT e.*, (SELECT COUNT(*) FROM pendaftaran p WHERE p.id_event = e.id_event) AS terdaftar
                         FROM event e WHERE e.id_event = ?");
    $st->execute([$id]);
    $ev = $st->fetch();

    $cek = function ($sql) use ($pdo, $u, $id) { $s = $pdo->prepare($sql); $s->execute([$u['id_user'], $id]); return $s->fetch(); };

    if (!$ev || $ev['status'] !== 'Disetujui')      throw new Exception('Event tidak ditemukan atau belum dibuka.');
    if ($ev['tanggal'] < date('Y-m-d H:i'))         throw new Exception('Pendaftaran ditutup karena event sudah lewat.');
    if ($cek('SELECT 1 FROM pendaftaran WHERE id_user=? AND id_event=?'))
                                                    throw new Exception('Anda sudah terdaftar di event ini.');
    if ($cek('SELECT 1 FROM kepanitiaan WHERE id_user=? AND id_event=?'))
                                                    throw new Exception('Panitia tidak bisa mendaftar sebagai peserta di event yang sama.');
    if ($ev['terdaftar'] >= $ev['kuota'])           throw new Exception('Kuota penuh. Pendaftaran tidak dapat diproses.');

    $kode = 'EVT' . $id . '-' . $u['nim'] . '-' . strtoupper(bin2hex(random_bytes(2)));
    $pdo->prepare('INSERT INTO pendaftaran (id_user, id_event, kode_qr, waktu_daftar) VALUES (?, ?, ?, ?)')
        ->execute([$u['id_user'], $id, $kode, date('Y-m-d H:i:s')]);   // waktu WIB, bukan UTC bawaan SQLite
    $pdo->exec('COMMIT');
} catch (Exception $e) {
    $pdo->exec('ROLLBACK');
    gagal($e->getMessage());
}

flash('Pendaftaran berhasil! Tunjukkan QR di bawah ini saat check-in di lokasi acara.');
header('Location: tiket.php'); exit;
