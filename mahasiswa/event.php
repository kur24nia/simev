<?php
// Daftar event yang sudah disetujui Admin (halaman utama mahasiswa)
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/validasi.php';
require_login();
$uid = current_user()['id_user'];
$q = trim($_GET['q'] ?? '');

$st = $pdo->prepare("
    SELECT e.*,
      (SELECT COUNT(*) FROM pendaftaran p WHERE p.id_event = e.id_event) AS terdaftar,
      (SELECT 1 FROM pendaftaran p WHERE p.id_event = e.id_event AND p.id_user = :u1) AS sudah_daftar,
      (SELECT 1 FROM kepanitiaan k WHERE k.id_event = e.id_event AND k.id_user = :u2) AS saya_panitia
    FROM event e
    WHERE e.status = 'Disetujui' AND e.tanggal >= :now
      AND (e.judul LIKE :q1 OR e.lokasi LIKE :q2)
    ORDER BY e.tanggal");
$st->execute([':u1' => $uid, ':u2' => $uid, ':now' => date('Y-m-d H:i'), ':q1' => "%$q%", ':q2' => "%$q%"]);
$events = $st->fetchAll();

$title = 'Jelajahi Event - SIMEV';
require __DIR__ . '/../includes/header.php';
$cari = '<form method="get" style="min-width:260px"><div class="input-icon"><i class="bi bi-search"></i><input name="q" class="form-control" placeholder="Cari judul atau lokasi..." value="' . e($q) . '"></div></form>';
echo page_head('Event yang dibuka', count($events) . ' event siap kamu ikuti', 'Jelajahi', $cari);
?>
<?php if (!$events): ?>
  <div class="empty"><i class="bi bi-calendar-x"></i>Belum ada event yang dibuka<?= $q ? ' untuk pencarian "' . e($q) . '"' : '' ?>.</div>
<?php endif; ?>
<div class="row g-4">
<?php foreach ($events as $i => $ev):
    $sisa = max(0, $ev['kuota'] - $ev['terdaftar']);
    $persen = min(100, round($ev['terdaftar'] / $ev['kuota'] * 100));
    [$tgl, $bln] = bulan_singkat($ev['tanggal']); ?>
  <div class="col-sm-6 col-lg-4">
    <div class="card ev-card h-100">
      <div class="ev-cover c<?= $ev['id_event'] % 3 ?>">
        <?php if ($ev['poster']): ?><img src="<?= BASE_URL ?>/uploads/poster/<?= e($ev['poster']) ?>" alt="Poster"><?php else: ?><i class="bi bi-stars"></i><?php endif; ?>
        <div class="ev-date"><div class="d"><?= $tgl ?></div><div class="m"><?= $bln ?></div></div>
      </div>
      <div class="card-body d-flex flex-column">
        <h5 class="mb-2"><?= e($ev['judul']) ?></h5>
        <div class="ev-meta mb-3">
          <span><i class="bi bi-clock"></i><?= tgl_id($ev['tanggal']) ?> WIB</span>
          <span><i class="bi bi-geo-alt"></i><?= e($ev['lokasi']) ?></span>
        </div>
        <?php if ($ev['deskripsi']): ?><p class="small text-muted mb-3"><?= e($ev['deskripsi']) ?></p><?php endif; ?>
        <div class="mt-auto">
          <div class="d-flex justify-content-between small mb-1"><span class="text-muted">Kuota terisi</span><b class="<?= $sisa ? '' : 'text-danger' ?>"><?= $sisa ? 'Sisa ' . $sisa . ' kursi' : 'Penuh' ?></b></div>
          <div class="quota mb-3 <?= $sisa ? '' : 'full' ?>"><span style="width:<?= $persen ?>%"></span></div>
          <?php if ($ev['sudah_daftar']): ?>
            <a href="tiket.php" class="btn btn-soft w-100"><i class="bi bi-ticket-perforated me-1"></i>Sudah terdaftar · Lihat tiket</a>
          <?php elseif ($ev['saya_panitia']): ?>
            <button class="btn btn-locked w-100" disabled><i class="bi bi-person-badge me-1"></i>Anda panitia event ini</button>
          <?php elseif (!$sisa): ?>
            <button class="btn btn-locked w-100" disabled><i class="bi bi-slash-circle me-1"></i>Kuota penuh</button>
          <?php else: ?>
            <form method="post" action="daftar.php" onsubmit="return confirm('Daftar ke <?= e($ev['judul']) ?>?')">
              <input type="hidden" name="id_event" value="<?= $ev['id_event'] ?>">
              <button class="btn btn-primary w-100">Daftar sekarang <i class="bi bi-arrow-right ms-1"></i></button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
<?php endforeach; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
