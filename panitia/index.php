<?php
// Daftar event yang dipanitiai user (panitia = penugasan per event)
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/validasi.php';
require_login();
$events = event_panitia_saya();

$title = 'Event Saya (Panitia) - SIMEV';
require __DIR__ . '/../includes/header.php';
?>
<?= page_head('Event yang saya panitiai', 'Peran panitia bisa berbeda di tiap event.', 'Kepanitiaan') ?>
<?php if (!$events): ?>
  <div class="empty"><i class="bi bi-people"></i>Anda belum ditugaskan sebagai panitia di event mana pun.</div>
<?php endif; ?>
<div class="row g-3">
<?php foreach ($events as $ev): ?>
  <div class="col-md-6">
    <div class="card h-100">
      <div class="card-body">
        <div class="d-flex justify-content-between">
          <h5 class="mb-1"><?= e($ev['judul']) ?></h5><?= badge_status($ev['status']) ?>
        </div>
        <div class="ev-meta my-2"><span><i class="bi bi-clock"></i><?= tgl_id($ev['tanggal']) ?> WIB</span><span><i class="bi bi-geo-alt"></i><?= e($ev['lokasi']) ?></span></div>
        <div class="mb-3"><span class="badge text-bg-light border"><i class="bi bi-person-badge me-1"></i><?= e($ev['jabatan']) ?><?= $ev['divisi'] ? ' · ' . e($ev['divisi']) : '' ?></span></div>
        <?php if ($ev['status'] === 'Ditolak' && $ev['alasan_tolak']): ?>
          <div class="alert alert-danger py-2 small">Ditolak Admin: <?= e($ev['alasan_tolak']) ?></div>
        <?php endif; ?>
        <?php if ($ev['jabatan'] === 'Ketua'): ?>
          <a href="kelola.php?id=<?= $ev['id_event'] ?>" class="btn btn-primary btn-sm"><i class="bi bi-sliders me-1"></i>Kelola</a>
        <?php endif; ?>
        <?php if ($ev['status'] === 'Disetujui'): ?>
          <a href="checkin.php?id=<?= $ev['id_event'] ?>" class="btn btn-soft btn-sm"><i class="bi bi-qr-code-scan me-1"></i>Check-in</a>
          <?php if ($ev['jabatan'] === 'Ketua'): ?>
            <a href="../rekap.php?id=<?= $ev['id_event'] ?>" class="btn btn-soft btn-sm"><i class="bi bi-bar-chart me-1"></i>Rekap</a>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
<?php endforeach; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
