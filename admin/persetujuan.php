<?php
// FR-04: Admin menyetujui atau menolak event yang diajukan ketua panitia
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/validasi.php';
require_admin();

$error_id = null; $error_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id    = (int)($_POST['id_event'] ?? 0);
    $aksi  = $_POST['aksi'] ?? '';
    $alasan = trim($_POST['alasan'] ?? '');

    $st = $pdo->prepare("SELECT * FROM event WHERE id_event = ? AND status = 'Diajukan'");
    $st->execute([$id]);
    $ev = $st->fetch();

    if (!$ev) {
        flash('Event tidak ditemukan atau sudah diproses.', 'warning');
        header('Location: persetujuan.php'); exit;
    } elseif ($aksi === 'setujui') {
        $pdo->prepare("UPDATE event SET status = 'Disetujui', alasan_tolak = NULL WHERE id_event = ?")->execute([$id]);
        flash('Event "' . $ev['judul'] . '" disetujui dan sekarang tampil untuk mahasiswa.');
        header('Location: persetujuan.php'); exit;
    } elseif ($aksi === 'tolak') {
        if ($alasan === '') {
            $error_id = $id; $error_msg = 'Alasan penolakan wajib diisi agar ketua panitia tahu apa yang harus direvisi.';
        } else {
            $pdo->prepare("UPDATE event SET status = 'Ditolak', alasan_tolak = ? WHERE id_event = ?")->execute([$alasan, $id]);
            flash('Event "' . $ev['judul'] . '" ditolak. Ketua panitia bisa merevisi dan mengajukan ulang.', 'info');
            header('Location: persetujuan.php'); exit;
        }
    }
}

$events = $pdo->query("
    SELECT e.*, u.nama AS ketua,
           (SELECT COUNT(*) FROM kepanitiaan k2 WHERE k2.id_event = e.id_event) AS jml_panitia
    FROM event e
    LEFT JOIN kepanitiaan k ON k.id_event = e.id_event AND k.jabatan = 'Ketua'
    LEFT JOIN user u ON u.id_user = k.id_user
    WHERE e.status = 'Diajukan' ORDER BY e.tanggal")->fetchAll();

$title = 'Persetujuan Event - SIMEV';
require __DIR__ . '/../includes/header.php';
?>
<?= page_head('Persetujuan event', count($events) . ' event menunggu keputusan Anda', 'Admin') ?>
<?php if (!$events): ?>
  <div class="empty"><i class="bi bi-inbox"></i>Belum ada event yang diajukan ketua panitia.</div>
<?php endif; ?>
<?php foreach ($events as $ev): ?>
  <div class="card mb-3">
    <div class="card-body">
      <div class="d-flex justify-content-between flex-wrap gap-2">
        <div>
          <h5 class="mb-1"><?= e($ev['judul']) ?></h5>
          <div class="ev-meta my-2"><span><i class="bi bi-clock"></i><?= tgl_id($ev['tanggal']) ?> WIB</span><span><i class="bi bi-geo-alt"></i><?= e($ev['lokasi']) ?> · Kuota <?= $ev['kuota'] ?></span><span><i class="bi bi-person-badge"></i>Ketua: <?= e($ev['ketua'] ?? '-') ?> · <?= $ev['jml_panitia'] ?> orang panitia</span></div>
          <?php if ($ev['deskripsi']): ?><p class="mt-2 mb-0"><?= nl2br(e($ev['deskripsi'])) ?></p><?php endif; ?>
        </div>
        <form method="post">
          <input type="hidden" name="id_event" value="<?= $ev['id_event'] ?>">
          <button name="aksi" value="setujui" class="btn btn-success"><i class="bi bi-check2 me-1"></i>Setujui</button>
        </form>
      </div>
      <form method="post" class="mt-3" novalidate>
        <input type="hidden" name="id_event" value="<?= $ev['id_event'] ?>">
        <?php if ($error_id === (int)$ev['id_event']): ?><div class="alert alert-danger py-2"><?= e($error_msg) ?></div><?php endif; ?>
        <div class="input-group">
          <input name="alasan" class="form-control" placeholder="Alasan penolakan / catatan revisi...">
          <button name="aksi" value="tolak" class="btn btn-outline-danger"><i class="bi bi-x-lg me-1"></i>Tolak</button>
        </div>
      </form>
    </div>
  </div>
<?php endforeach; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
