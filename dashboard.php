<?php
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/validasi.php';
require_login();
$u = current_user();
$title = 'Beranda - SIMEV';
require __DIR__ . '/includes/header.php';
$sapa = (int)date('H') < 11 ? 'Selamat pagi' : ((int)date('H') < 15 ? 'Selamat siang' : ((int)date('H') < 18 ? 'Selamat sore' : 'Selamat malam'));
echo page_head($sapa . ', ' . explode(' ', $u['nama'])[0] . '!', $u['role'] === 'Admin' ? 'Ringkasan event HIMA TI hari ini.' : 'Mau ikut event apa minggu ini?', 'Beranda');
?>
<?php if ($u['role'] === 'Admin'):
    $hitung = array_column($pdo->query("SELECT status, COUNT(*) n FROM event GROUP BY status")->fetchAll(), 'n', 'status');
    $peserta = $pdo->query("SELECT COUNT(*) total, COALESCE(SUM(status='Hadir'),0) hadir FROM pendaftaran")->fetch();
    $kartu = [
        ['Menunggu persetujuan', $hitung['Diajukan'] ?? 0, 'hourglass-split', 'ic-amber', 'admin/persetujuan.php'],
        ['Event aktif', $hitung['Disetujui'] ?? 0, 'calendar-check', 'ic-green', 'admin/event.php'],
        ['Draf', $hitung['Draf'] ?? 0, 'pencil-square', 'ic-slate', 'admin/event.php'],
        ['Peserta hadir', $peserta['hadir'] . '/' . $peserta['total'], 'people', 'ic-brand', 'rekap.php'],
    ]; ?>
  <div class="row g-3 mb-4">
    <?php foreach ($kartu as [$lbl, $val, $ic, $cls, $href]): ?>
      <div class="col-sm-6 col-xl-3"><a href="<?= BASE_URL ?>/<?= $href ?>" class="card h-100 text-reset"><div class="card-body stat">
        <span class="ic <?= $cls ?>"><i class="bi bi-<?= $ic ?>"></i></span>
        <div><div class="val"><?= $val ?></div><div class="lbl"><?= $lbl ?></div></div>
      </div></a></div>
    <?php endforeach; ?>
  </div>
  <?php if (($hitung['Diajukan'] ?? 0) > 0): ?>
    <div class="alert alert-warning d-flex justify-content-between align-items-center flex-wrap gap-2">
      <span><i class="bi bi-bell me-2"></i>Ada <?= $hitung['Diajukan'] ?> event yang menunggu keputusan Anda.</span>
      <a href="<?= BASE_URL ?>/admin/persetujuan.php" class="btn btn-sm btn-dark">Tinjau sekarang</a>
    </div>
  <?php endif; ?>
<?php else:
    $panitia = event_panitia_saya();
    $st = $pdo->prepare("SELECT COUNT(*) total, COALESCE(SUM(status='Hadir'),0) hadir FROM pendaftaran WHERE id_user = ?");
    $st->execute([$u['id_user']]); $saya = $st->fetch(); ?>
  <div class="row g-3 mb-4">
    <div class="col-sm-4"><a href="<?= BASE_URL ?>/mahasiswa/tiket.php" class="card h-100 text-reset"><div class="card-body stat"><span class="ic ic-brand"><i class="bi bi-ticket-perforated"></i></span><div><div class="val"><?= $saya['total'] ?></div><div class="lbl">Tiket saya</div></div></div></a></div>
    <div class="col-sm-4"><div class="card h-100"><div class="card-body stat"><span class="ic ic-green"><i class="bi bi-award"></i></span><div><div class="val"><?= $saya['hadir'] ?></div><div class="lbl">Sertifikat tersedia</div></div></div></div></div>
    <div class="col-sm-4"><a href="<?= BASE_URL ?>/panitia/index.php" class="card h-100 text-reset"><div class="card-body stat"><span class="ic ic-amber"><i class="bi bi-people"></i></span><div><div class="val"><?= count($panitia) ?></div><div class="lbl">Event yang saya panitiai</div></div></div></a></div>
  </div>
  <?php if ($panitia): ?>
    <h5 class="mb-3">Tugas kepanitiaan</h5>
    <div class="list-group mb-4">
      <?php foreach ($panitia as $p): ?>
        <a href="<?= BASE_URL ?>/panitia/index.php" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center gap-2">
          <span><b><?= e($p['judul']) ?></b><div class="small text-muted"><?= e($p['jabatan']) ?><?= $p['divisi'] ? ' · ' . e($p['divisi']) : '' ?> · <?= tgl_id($p['tanggal']) ?></div></span>
          <?= badge_status($p['status']) ?>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
  <a href="<?= BASE_URL ?>/mahasiswa/event.php" class="btn btn-primary"><i class="bi bi-compass me-1"></i> Jelajahi event yang dibuka</a>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
