<?php
$u = current_user();
$aktif = function ($path) { return str_starts_with($_SERVER['SCRIPT_NAME'], $path) ? 'active' : ''; };
$inisial = $u ? strtoupper(mb_substr($u['nama'], 0, 1)) : '';
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? 'SIMEV-HIMA TI') ?></title>
  <link href="<?= BASE_URL ?>/assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
  <link href="<?= BASE_URL ?>/assets/vendor/icons/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
<?php if ($u): ?>
<nav class="navbar navbar-expand-lg topbar">
  <div class="container">
    <a class="brand me-4" href="<?= BASE_URL ?>/dashboard.php">
      <span class="brand-logo"><i class="bi bi-calendar2-event"></i></span>
      <span>SIMEV<small>HIMA Teknologi Informasi</small></span>
    </a>
    <button class="navbar-toggler border-0" data-bs-toggle="collapse" data-bs-target="#nav"><i class="bi bi-list fs-3"></i></button>
    <div class="collapse navbar-collapse" id="nav">
      <ul class="navbar-nav me-auto gap-1 my-2 my-lg-0">
        <li class="nav-item"><a class="nav-link <?= $aktif('/dashboard') ?>" href="<?= BASE_URL ?>/dashboard.php"><i class="bi bi-grid"></i>Beranda</a></li>
        <?php if ($u['role'] === 'Admin'): ?>
          <li class="nav-item"><a class="nav-link <?= $aktif('/admin/event') ?>" href="<?= BASE_URL ?>/admin/event.php"><i class="bi bi-calendar-plus"></i>Kelola Event</a></li>
          <li class="nav-item"><a class="nav-link <?= $aktif('/admin/persetujuan') ?>" href="<?= BASE_URL ?>/admin/persetujuan.php"><i class="bi bi-patch-check"></i>Persetujuan</a></li>
          <li class="nav-item"><a class="nav-link <?= $aktif('/rekap') ?>" href="<?= BASE_URL ?>/rekap.php"><i class="bi bi-bar-chart"></i>Rekap</a></li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link <?= $aktif('/mahasiswa/event') ?>" href="<?= BASE_URL ?>/mahasiswa/event.php"><i class="bi bi-compass"></i>Jelajahi Event</a></li>
          <li class="nav-item"><a class="nav-link <?= $aktif('/mahasiswa/tiket') ?>" href="<?= BASE_URL ?>/mahasiswa/tiket.php"><i class="bi bi-ticket-perforated"></i>Tiket Saya</a></li>
          <?php if (event_panitia_saya()): ?>
            <li class="nav-item"><a class="nav-link <?= $aktif('/panitia') . $aktif('/rekap') ?>" href="<?= BASE_URL ?>/panitia/index.php"><i class="bi bi-people"></i>Panitia</a></li>
          <?php endif; ?>
        <?php endif; ?>
      </ul>
      <div class="d-flex align-items-center gap-3 pb-2 pb-lg-0">
        <div class="user-chip">
          <span class="avatar"><?= e($inisial) ?></span>
          <div><div class="nm"><?= e($u['nama']) ?></div><div class="rl"><?= e($u['role']) ?> · <?= e($u['nim']) ?></div></div>
        </div>
        <a class="btn btn-sm btn-light border" href="<?= BASE_URL ?>/logout.php" title="Keluar"><i class="bi bi-box-arrow-right"></i></a>
      </div>
    </div>
  </div>
</nav>
<main class="container py-4">
<?php endif; ?>
<?php if ($f = flash()): $ikon = ['success' => 'check-circle-fill', 'danger' => 'x-circle-fill', 'warning' => 'exclamation-triangle-fill', 'info' => 'info-circle-fill']; ?>
  <div class="alert alert-<?= e($f[1]) ?> d-flex gap-2 align-items-start <?= $u ? '' : 'm-3' ?>"><i class="bi bi-<?= $ikon[$f[1]] ?? 'info-circle-fill' ?> mt-1"></i><div><?= e($f[0]) ?></div></div>
<?php endif; ?>
