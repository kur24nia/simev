<?php
// FR-02: Admin membuat event dan menunjuk ketua panitia
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/validasi.php';
require_admin();

$errors = [];
$old = ['judul' => '', 'tanggal' => '', 'lokasi' => '', 'kuota' => '', 'deskripsi' => '', 'id_ketua' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = array_merge($old, array_map('trim', $_POST));
    $errors = validasi_event($old);

    // Ketua harus akun Mahasiswa yang valid
    $st = $pdo->prepare("SELECT id_user FROM user WHERE id_user = ? AND role = 'Mahasiswa'");
    $st->execute([$old['id_ketua']]);
    if (!$st->fetch()) $errors[] = 'Ketua panitia wajib dipilih dari daftar mahasiswa.';

    if (!$errors) {
        $pdo->beginTransaction();
        $pdo->prepare('INSERT INTO event (judul, deskripsi, tanggal, lokasi, kuota, status) VALUES (?,?,?,?,?,\'Draf\')')
            ->execute([$old['judul'], $old['deskripsi'] ?: null, format_tanggal_db($old['tanggal']), $old['lokasi'], (int)$old['kuota']]);
        $id_event = $pdo->lastInsertId();
        $pdo->prepare("INSERT INTO kepanitiaan (id_user, id_event, jabatan) VALUES (?, ?, 'Ketua')")
            ->execute([$old['id_ketua'], $id_event]);
        $pdo->commit();
        flash('Event "' . $old['judul'] . '" berhasil dibuat dengan status Draf. Ketua panitia kini bisa melengkapi detail dan mengajukannya.');
        header('Location: event.php'); exit;
    }
}

$mahasiswa = $pdo->query("SELECT id_user, nim, nama FROM user WHERE role = 'Mahasiswa' ORDER BY nama")->fetchAll();
$events = $pdo->query("
    SELECT e.*, u.nama AS ketua,
           (SELECT COUNT(*) FROM pendaftaran p WHERE p.id_event = e.id_event) AS terdaftar
    FROM event e
    LEFT JOIN kepanitiaan k ON k.id_event = e.id_event AND k.jabatan = 'Ketua'
    LEFT JOIN user u ON u.id_user = k.id_user
    ORDER BY e.tanggal DESC")->fetchAll();

$title = 'Kelola Event - SIMEV';
require __DIR__ . '/../includes/header.php';
?>
<?= page_head('Kelola event', 'Buat event baru, tunjuk ketua panitia, dan pantau semua event.', 'Admin') ?>
<div class="row g-4">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header"><i class="bi bi-calendar-plus me-2 text-primary"></i>Buat event baru</div>
      <div class="card-body">
        <?php if ($errors): ?>
          <div class="alert alert-danger py-2"><ul class="mb-0 ps-3"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        <form method="post" novalidate>
          <div class="mb-2"><label class="form-label">Judul event *</label>
            <input name="judul" class="form-control" value="<?= e($old['judul']) ?>"></div>
          <div class="mb-2"><label class="form-label">Tanggal & jam *</label>
            <input name="tanggal" type="datetime-local" class="form-control" value="<?= e($old['tanggal']) ?>"></div>
          <div class="mb-2"><label class="form-label">Lokasi *</label>
            <input name="lokasi" class="form-control" value="<?= e($old['lokasi']) ?>"></div>
          <div class="mb-2"><label class="form-label">Kuota peserta *</label>
            <input name="kuota" type="number" class="form-control" value="<?= e($old['kuota']) ?>"></div>
          <div class="mb-2"><label class="form-label">Deskripsi</label>
            <textarea name="deskripsi" class="form-control" rows="2"><?= e($old['deskripsi']) ?></textarea></div>
          <div class="mb-3"><label class="form-label">Ketua panitia *</label>
            <select name="id_ketua" class="form-select">
              <option value="">-- pilih mahasiswa --</option>
              <?php foreach ($mahasiswa as $m): ?>
                <option value="<?= $m['id_user'] ?>" <?= $old['id_ketua'] == $m['id_user'] ? 'selected' : '' ?>><?= e($m['nama']) ?> (<?= e($m['nim']) ?>)</option>
              <?php endforeach; ?>
            </select></div>
          <button class="btn btn-primary w-100"><i class="bi bi-save me-1"></i>Simpan sebagai draf</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-8">
    <h5 class="mb-3">Semua event</h5>
    <div class="table-wrap">
      <table class="table align-middle">
        <thead><tr><th>Event</th><th>Tanggal</th><th>Ketua</th><th>Peserta</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($events as $ev): ?>
          <tr>
            <td><b><?= e($ev['judul']) ?></b><div class="small text-muted"><i class="bi bi-geo-alt"></i> <?= e($ev['lokasi']) ?></div></td>
            <td class="small"><?= tgl_id($ev['tanggal']) ?></td>
            <td><?= e($ev['ketua'] ?? '-') ?></td>
            <td><?= $ev['terdaftar'] ?> / <?= $ev['kuota'] ?></td>
            <td><?= badge_status($ev['status']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
