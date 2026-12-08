<?php
// Tiket Saya: QR untuk check-in dan tombol sertifikat (aktif jika Hadir)
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/validasi.php';
require_login();
$uid = current_user()['id_user'];

$st = $pdo->prepare("SELECT p.*, e.judul, e.tanggal, e.lokasi, h.waktu_checkin
                     FROM pendaftaran p JOIN event e ON e.id_event = p.id_event
                     LEFT JOIN kehadiran h ON h.id_daftar = p.id_daftar
                     WHERE p.id_user = ? ORDER BY e.tanggal DESC");
$st->execute([$uid]);
$tiket = $st->fetchAll();

// Sertifikat panitia: event yang dipanitiai dan sudah lewat tanggalnya
$st = $pdo->prepare("SELECT k.*, e.judul, e.tanggal FROM kepanitiaan k JOIN event e ON e.id_event = k.id_event
                     WHERE k.id_user = ? AND e.status IN ('Disetujui','Selesai') AND e.tanggal <= ?");
$st->execute([$uid, date('Y-m-d H:i')]);
$panitia = $st->fetchAll();

$title = 'Tiket Saya - SIMEV';
require __DIR__ . '/../includes/header.php';
echo page_head('Tiket saya', 'Tunjukkan QR ke panitia saat check-in di lokasi acara.', 'Tiket');
?>
<?php if (!$tiket): ?>
  <div class="empty"><i class="bi bi-ticket-perforated"></i>Kamu belum punya tiket.<div class="mt-3"><a href="event.php" class="btn btn-primary">Jelajahi event</a></div></div>
<?php endif; ?>
<div class="row g-4">
<?php foreach ($tiket as $t): $hadir = $t['status'] === 'Hadir'; ?>
  <div class="col-sm-6 col-lg-4">
    <div class="ticket h-100">
      <div class="ticket-top">
        <div class="d-flex justify-content-between align-items-start gap-2">
          <h5><?= e($t['judul']) ?></h5><i class="bi bi-ticket-perforated fs-4 opacity-75"></i>
        </div>
        <div class="meta"><i class="bi bi-clock me-1"></i><?= tgl_id($t['tanggal']) ?> WIB</div>
        <div class="meta"><i class="bi bi-geo-alt me-1"></i><?= e($t['lokasi']) ?></div>
      </div>
      <div class="ticket-cut"></div>
      <div class="ticket-body">
        <div class="qr-box"><div class="qr" data-kode="<?= e($t['kode_qr']) ?>"></div></div>
        <div class="code mt-2"><?= e($t['kode_qr']) ?></div>
        <div class="my-3"><?= badge_status($t['status']) ?>
          <?php if ($hadir): ?><div class="small text-muted mt-1">Check-in <?= tgl_id($t['waktu_checkin']) ?></div><?php endif; ?></div>
        <?php if ($hadir): ?>
          <a href="sertifikat.php?id=<?= $t['id_daftar'] ?>" target="_blank" class="btn btn-primary w-100"><i class="bi bi-award me-1"></i>Unduh Sertifikat</a>
        <?php else: ?>
          <button class="btn btn-locked w-100" disabled><i class="bi bi-lock me-1"></i>Terbuka setelah check-in</button>
        <?php endif; ?>
      </div>
    </div>
  </div>
<?php endforeach; ?>
</div>

<?php if ($panitia): ?>
  <h5 class="mt-5 mb-3">Sertifikat panitia</h5>
  <div class="list-group">
    <?php foreach ($panitia as $p): ?>
      <div class="list-group-item d-flex justify-content-between align-items-center">
        <span><i class="bi bi-person-badge text-primary me-2"></i><b><?= e($p['judul']) ?></b> <span class="text-muted small">· <?= e($p['jabatan']) ?></span></span>
        <a href="sertifikat.php?panitia=<?= $p['id_panitia'] ?>" target="_blank" class="btn btn-sm btn-soft"><i class="bi bi-download me-1"></i>Unduh</a>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<script src="<?= BASE_URL ?>/assets/vendor/js/qrcode.min.js"></script>
<script>
  document.querySelectorAll('.qr').forEach(el => new QRCode(el, { text: el.dataset.kode, width: 168, height: 168, colorDark: '#1e1b4b' }));
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
