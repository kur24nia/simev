<?php
// FR-09: Rekap peserta per event + ekspor CSV (bisa dibuka di Excel).
// Admin: semua event. Ketua panitia: event yang ia ketuai.
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/validasi.php';
require_login();
$u = current_user();
$admin = $u['role'] === 'Admin';

if ($admin) {
    $events = $pdo->query("SELECT id_event, judul, kuota FROM event WHERE status IN ('Disetujui','Selesai') ORDER BY tanggal DESC")->fetchAll();
} else {
    $st = $pdo->prepare("SELECT e.id_event, e.judul, e.kuota FROM kepanitiaan k JOIN event e ON e.id_event = k.id_event
                         WHERE k.id_user = ? AND k.jabatan = 'Ketua' AND e.status IN ('Disetujui','Selesai') ORDER BY e.tanggal DESC");
    $st->execute([$u['id_user']]);
    $events = $st->fetchAll();
    if (!$events) { http_response_code(403); die('Akses ditolak: rekap hanya untuk Admin atau ketua panitia.'); }
}

$id = (int)($_GET['id'] ?? ($events[0]['id_event'] ?? 0));
$ev = current(array_filter($events, fn($x) => $x['id_event'] == $id));
if (!$ev) { http_response_code(403); die('Akses ditolak untuk event ini.'); }

$status = in_array($_GET['status'] ?? '', ['Terdaftar', 'Hadir'], true) ? $_GET['status'] : '';
$sql = "SELECT u.nim, u.nama, u.email, p.kode_qr, p.waktu_daftar, p.status, h.waktu_checkin
        FROM pendaftaran p JOIN user u ON u.id_user = p.id_user LEFT JOIN kehadiran h ON h.id_daftar = p.id_daftar
        WHERE p.id_event = ?" . ($status ? ' AND p.status = ?' : '') . " ORDER BY u.nama";
$st = $pdo->prepare($sql);
$st->execute($status ? [$id, $status] : [$id]);
$rows = $st->fetchAll();

if (isset($_GET['export'])) {
    $nama_file = 'rekap_' . preg_replace('/[^a-z0-9]+/i', '_', $ev['judul']) . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $nama_file . '"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");                 // BOM agar Excel membaca UTF-8
    fputcsv($out, ['No', 'NIM', 'Nama', 'Email', 'Kode Tiket', 'Waktu Daftar', 'Status', 'Waktu Check-in'], ';');
    foreach ($rows as $i => $r) {
        fputcsv($out, [$i + 1, $r['nim'], $r['nama'], $r['email'], $r['kode_qr'], $r['waktu_daftar'], $r['status'], $r['waktu_checkin'] ?? '-'], ';');
    }
    exit;
}

$st = $pdo->prepare("SELECT COUNT(*) total, COALESCE(SUM(status = 'Hadir'), 0) hadir FROM pendaftaran WHERE id_event = ?");
$st->execute([$id]);
$jml = $st->fetch();

$title = 'Rekap Peserta - SIMEV';
require __DIR__ . '/includes/header.php';
?>
<?= page_head('Rekap peserta', 'Data pendaftaran dan kehadiran per event.', 'Laporan') ?>
<form method="get" class="row g-2 mb-3">
  <div class="col-md-5"><select name="id" class="form-select" onchange="this.form.submit()">
    <?php foreach ($events as $x): ?><option value="<?= $x['id_event'] ?>" <?= $x['id_event'] == $id ? 'selected' : '' ?>><?= e($x['judul']) ?></option><?php endforeach; ?>
  </select></div>
  <div class="col-md-3"><select name="status" class="form-select" onchange="this.form.submit()">
    <option value="">Semua status</option>
    <?php foreach (['Terdaftar', 'Hadir'] as $s): ?><option <?= $status === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?>
  </select></div>
  <div class="col-md-4 text-md-end">
    <a class="btn btn-success" href="?id=<?= $id ?>&status=<?= e($status) ?>&export=1"><i class="bi bi-file-earmark-spreadsheet me-1"></i>Ekspor Excel (CSV)</a>
  </div>
</form>
<div class="row g-3 mb-3 text-center">
  <div class="col-md-4"><div class="card"><div class="card-body stat"><span class="ic ic-brand"><i class="bi bi-people"></i></span><div><div class="val"><?= $jml['total'] ?></div><div class="lbl">Terdaftar</div></div></div></div></div>
  <div class="col-md-4"><div class="card"><div class="card-body stat"><span class="ic ic-green"><i class="bi bi-person-check"></i></span><div><div class="val"><?= $jml['hadir'] ?></div><div class="lbl">Hadir</div></div></div></div></div>
  <div class="col-md-4"><div class="card"><div class="card-body stat"><span class="ic ic-amber"><i class="bi bi-door-open"></i></span><div><div class="val"><?= max(0, $ev['kuota'] - $jml['total']) ?></div><div class="lbl">Sisa kuota</div></div></div></div></div>
</div>
<div class="table-wrap">
<table class="table">
  <thead><tr><th>No</th><th>NIM</th><th>Nama</th><th>Waktu daftar</th><th>Status</th><th>Check-in</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $i => $r): ?>
    <tr><td><?= $i + 1 ?></td><td><?= e($r['nim']) ?></td><td><?= e($r['nama']) ?></td><td><?= tgl_id($r['waktu_daftar']) ?></td>
        <td><?= badge_status($r['status']) ?></td><td><?= $r['waktu_checkin'] ? date('H.i', strtotime($r['waktu_checkin'])) : '-' ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="6" class="text-muted">Belum ada peserta.</td></tr><?php endif; ?>
  </tbody>
</table>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
