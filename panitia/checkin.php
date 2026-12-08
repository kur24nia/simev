<?php
// FR-07: Panitia event melakukan check-in peserta dengan scan QR (atau input manual)
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/validasi.php';

$id = (int)($_GET['id'] ?? 0);
$saya = require_panitia($id);                    // semua panitia event ini (ketua/anggota)

$st = $pdo->prepare('SELECT * FROM event WHERE id_event = ?');
$st->execute([$id]);
$ev = $st->fetch();
if (!$ev || $ev['status'] !== 'Disetujui') die('Check-in hanya bisa dilakukan untuk event yang sudah disetujui.');

$hasil = null;   // [tipe, pesan]
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kode = trim($_POST['kode'] ?? '');
    if ($kode === '') {
        $hasil = ['danger', 'Kode tiket / NIM wajib diisi.'];
    } else {
        // Cari berdasarkan kode QR atau NIM, tapi HANYA di event ini
        $st = $pdo->prepare("SELECT p.*, u.nama, u.nim FROM pendaftaran p JOIN user u ON u.id_user = p.id_user
                             WHERE p.id_event = ? AND (p.kode_qr = ? OR u.nim = ?)");
        $st->execute([$id, $kode, $kode]);
        $p = $st->fetch();

        if (!$p) {
            $hasil = ['danger', 'Tiket "' . $kode . '" tidak terdaftar di event ini.'];
        } elseif ($p['status'] === 'Hadir') {
            $hasil = ['warning', $p['nama'] . ' (' . $p['nim'] . ') sudah check-in sebelumnya.'];
        } else {
            $pdo->beginTransaction();
            $pdo->prepare('INSERT INTO kehadiran (id_daftar, id_petugas, waktu_checkin) VALUES (?, ?, ?)')
                ->execute([$p['id_daftar'], $saya['id_panitia'], date('Y-m-d H:i:s')]);
            $pdo->prepare("UPDATE pendaftaran SET status = 'Hadir' WHERE id_daftar = ?")->execute([$p['id_daftar']]);
            $pdo->commit();
            $hasil = ['success', 'Check-in berhasil: ' . $p['nama'] . ' (' . $p['nim'] . ') pukul ' . date('H.i')];
        }
    }
}

$st = $pdo->prepare("SELECT COUNT(*) total, SUM(status = 'Hadir') hadir FROM pendaftaran WHERE id_event = ?");
$st->execute([$id]);
$jml = $st->fetch();

$st = $pdo->prepare("SELECT u.nama, u.nim, h.waktu_checkin, pu.nama AS petugas FROM kehadiran h
                     JOIN pendaftaran p ON p.id_daftar = h.id_daftar JOIN user u ON u.id_user = p.id_user
                     JOIN kepanitiaan k ON k.id_panitia = h.id_petugas JOIN user pu ON pu.id_user = k.id_user
                     WHERE p.id_event = ? ORDER BY h.waktu_checkin DESC LIMIT 10");
$st->execute([$id]);
$terakhir = $st->fetchAll();

$title = 'Check-in - SIMEV';
require __DIR__ . '/../includes/header.php';
?>
<a href="index.php" class="small"><i class="bi bi-arrow-left"></i> Event yang saya panitiai</a>
<?php $persen = $jml['total'] ? round($jml['hadir'] / $jml['total'] * 100) : 0; ?>
<div class="page-head mt-2"><div><div class="eyebrow">Check-in peserta</div><h1><?= e($ev['judul']) ?></h1></div>
  <div class="card px-3 py-2" style="min-width:220px"><div class="d-flex justify-content-between small"><span class="text-muted">Kehadiran</span><b><?= (int)$jml['hadir'] ?> / <?= $jml['total'] ?></b></div>
  <div class="quota mt-2"><span style="width:<?= $persen ?>%"></span></div></div></div>

<div class="row g-4">
  <div class="col-md-6">
    <?php if ($hasil): $ik = ['success' => 'check-circle-fill', 'warning' => 'exclamation-triangle-fill', 'danger' => 'x-circle-fill']; ?>
      <div class="alert alert-<?= $hasil[0] ?> fs-5 d-flex gap-2 align-items-start"><i class="bi bi-<?= $ik[$hasil[0]] ?> mt-1"></i><div><?= e($hasil[1]) ?></div></div><?php endif; ?>
    <div class="card mb-3"><div class="card-body"><div id="reader" class="bg-white"></div></div></div>
    <form method="post" id="form-checkin" class="mb-2" novalidate>
      <label class="form-label">Check-in manual (jika kamera bermasalah)</label>
      <div class="input-group">
        <input name="kode" id="kode" class="form-control" placeholder="Kode tiket atau NIM" autocomplete="off">
        <button class="btn btn-primary"><i class="bi bi-check2-circle me-1"></i>Check-in</button>
      </div>
    </form>
    <div class="small text-muted">Kamera hanya bisa dipakai di <code>localhost</code> atau HTTPS. Izinkan akses kamera saat browser meminta.</div>
  </div>
  <div class="col-md-6">
    <h6 class="mb-3">10 check-in terakhir</h6>
    <div class="table-wrap"><table class="table">
      <thead><tr><th>Nama</th><th>NIM</th><th>Waktu</th><th>Petugas</th></tr></thead>
      <tbody>
      <?php foreach ($terakhir as $t): ?>
        <tr><td><?= e($t['nama']) ?></td><td><?= e($t['nim']) ?></td><td><?= date('H.i', strtotime($t['waktu_checkin'])) ?></td><td><?= e($t['petugas']) ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$terakhir): ?><tr><td colspan="4" class="text-muted">Belum ada peserta check-in.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
  </div>
</div>

<script src="<?= BASE_URL ?>/assets/vendor/js/html5-qrcode.min.js"></script>
<script>
  // Saat QR terbaca: isi kolom kode lalu kirim form otomatis
  if (window.Html5QrcodeScanner) {
    const scanner = new Html5QrcodeScanner('reader', { fps: 10, qrbox: 220 }, false);
    scanner.render(text => {
      scanner.clear();
      document.getElementById('kode').value = text;
      document.getElementById('form-checkin').submit();
    });
  } else {
    document.getElementById('reader').outerHTML = '<div class="alert alert-warning">Scanner gagal dimuat. Gunakan check-in manual.</div>';
  }
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
