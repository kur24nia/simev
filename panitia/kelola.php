<?php
// FR-03: Ketua panitia melengkapi detail event, mengelola anggota panitia, lalu mengajukan ke Admin
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/validasi.php';

$id = (int)($_GET['id'] ?? 0);
require_panitia($id, true);                      // hanya ketua panitia event ini

function ambil_event($pdo, $id) {
    $st = $pdo->prepare('SELECT * FROM event WHERE id_event = ?');
    $st->execute([$id]);
    return $st->fetch();
}
$ev = ambil_event($pdo, $id);
if (!$ev) { http_response_code(404); die('Event tidak ditemukan.'); }
$bisa_edit = in_array($ev['status'], ['Draf', 'Ditolak'], true);

$errors = []; $err_anggota = '';
$form = [
    'judul' => $ev['judul'], 'lokasi' => $ev['lokasi'], 'kuota' => $ev['kuota'],
    'deskripsi' => $ev['deskripsi'], 'tanggal' => date('Y-m-d\TH:i', strtotime($ev['tanggal'])),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if (in_array($aksi, ['simpan', 'ajukan'], true)) {
        if (!$bisa_edit) die('Event yang sudah diajukan/disetujui tidak bisa diubah.');
        $form = array_merge($form, array_map('trim', array_intersect_key($_POST, $form)));
        $errors = validasi_event($form);

        // Upload poster (opsional): jpg/png maks 2 MB
        $poster = $ev['poster'];
        if (!empty($_FILES['poster']['name'])) {
            $f = $_FILES['poster'];
            $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
            if ($f['error'] !== UPLOAD_ERR_OK)                 $errors[] = 'Upload poster gagal.';
            elseif (!in_array($ext, ['jpg', 'jpeg', 'png']))   $errors[] = 'Poster harus berformat JPG atau PNG.';
            elseif ($f['size'] > 2 * 1024 * 1024)              $errors[] = 'Ukuran poster maksimal 2 MB.';
            else {
                $poster = 'event' . $id . '_' . time() . '.' . $ext;
                move_uploaded_file($f['tmp_name'], __DIR__ . '/../uploads/poster/' . $poster);
            }
        }

        if (!$errors) {
            $status = $aksi === 'ajukan' ? 'Diajukan' : $ev['status'];
            $pdo->prepare('UPDATE event SET judul=?, deskripsi=?, tanggal=?, lokasi=?, kuota=?, poster=?, status=? WHERE id_event=?')
                ->execute([$form['judul'], $form['deskripsi'] ?: null, format_tanggal_db($form['tanggal']),
                           $form['lokasi'], (int)$form['kuota'], $poster, $status, $id]);
            flash($aksi === 'ajukan'
                ? 'Event diajukan ke Admin. Tunggu persetujuan sebelum event tampil ke mahasiswa.'
                : 'Perubahan disimpan.');
            header('Location: kelola.php?id=' . $id); exit;
        }
    }

    if ($aksi === 'tambah_anggota') {
        $nim = trim($_POST['nim'] ?? '');
        $divisi = trim($_POST['divisi'] ?? '');
        $st = $pdo->prepare("SELECT * FROM user WHERE nim = ? AND role = 'Mahasiswa'");
        $st->execute([$nim]);
        $calon = $st->fetch();
        $cek = function ($sql) use ($pdo, $calon, $id) { $s = $pdo->prepare($sql); $s->execute([$calon['id_user'], $id]); return $s->fetch(); };

        if ($nim === '' || $divisi === '')      $err_anggota = 'NIM dan divisi wajib diisi.';
        elseif (!$calon)                        $err_anggota = 'NIM tidak ditemukan atau bukan akun mahasiswa.';
        elseif ($cek('SELECT 1 FROM kepanitiaan WHERE id_user=? AND id_event=?'))
                                                $err_anggota = $calon['nama'] . ' sudah menjadi panitia event ini.';
        elseif ($cek('SELECT 1 FROM pendaftaran WHERE id_user=? AND id_event=?'))
                                                $err_anggota = $calon['nama'] . ' sudah terdaftar sebagai peserta event ini.';
        else {
            $pdo->prepare("INSERT INTO kepanitiaan (id_user, id_event, jabatan, divisi) VALUES (?, ?, 'Anggota', ?)")
                ->execute([$calon['id_user'], $id, $divisi]);
            flash($calon['nama'] . ' ditambahkan sebagai panitia divisi ' . $divisi . '.');
            header('Location: kelola.php?id=' . $id); exit;
        }
    }

    if ($aksi === 'hapus_anggota') {
        // Ketua tidak bisa dihapus; anggota yang sudah melakukan check-in juga dipertahankan (riwayat)
        $id_panitia = (int)($_POST['id_panitia'] ?? 0);
        $st = $pdo->prepare("SELECT k.*, (SELECT COUNT(*) FROM kehadiran h WHERE h.id_petugas = k.id_panitia) AS jml_checkin
                             FROM kepanitiaan k WHERE id_panitia = ? AND id_event = ? AND jabatan = 'Anggota'");
        $st->execute([$id_panitia, $id]);
        $a = $st->fetch();
        if (!$a)                     flash('Anggota tidak ditemukan.', 'warning');
        elseif ($a['jml_checkin'])   flash('Anggota ini sudah mencatat check-in peserta, jadi tidak bisa dihapus.', 'warning');
        else { $pdo->prepare('DELETE FROM kepanitiaan WHERE id_panitia = ?')->execute([$id_panitia]); flash('Anggota dihapus dari kepanitiaan.'); }
        header('Location: kelola.php?id=' . $id); exit;
    }
}

$st = $pdo->prepare("SELECT k.*, u.nama, u.nim FROM kepanitiaan k JOIN user u ON u.id_user = k.id_user
                     WHERE k.id_event = ? ORDER BY k.jabatan = 'Ketua' DESC, u.nama");
$st->execute([$id]);
$panitia = $st->fetchAll();

$title = 'Kelola Event - SIMEV';
require __DIR__ . '/../includes/header.php';
?>
<a href="index.php" class="small"><i class="bi bi-arrow-left"></i> Event yang saya panitiai</a>
<div class="page-head mt-2"><div><div class="eyebrow">Kelola event · Ketua panitia</div><h1><?= e($ev['judul']) ?></h1></div><?= badge_status($ev['status']) ?></div>
<?php if ($ev['status'] === 'Ditolak' && $ev['alasan_tolak']): ?>
  <div class="alert alert-danger">Catatan revisi dari Admin: <?= e($ev['alasan_tolak']) ?></div>
<?php elseif (!$bisa_edit): ?>
  <div class="alert alert-info">Event berstatus <?= e($ev['status']) ?>, detail event tidak bisa diubah lagi. Anggota panitia tetap bisa dikelola.</div>
<?php endif; ?>

<div class="row g-4">
  <div class="col-lg-7">
    <div class="card"><div class="card-header"><i class="bi bi-card-text me-2 text-primary"></i>Detail event</div><div class="card-body">
      <?php if ($errors): ?>
        <div class="alert alert-danger py-2"><ul class="mb-0 ps-3"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
      <?php endif; ?>
      <form method="post" enctype="multipart/form-data" novalidate>
        <fieldset <?= $bisa_edit ? '' : 'disabled' ?>>
          <div class="mb-2"><label class="form-label">Judul event *</label>
            <input name="judul" class="form-control" value="<?= e($form['judul']) ?>"></div>
          <div class="row">
            <div class="col-md-7 mb-2"><label class="form-label">Tanggal & jam *</label>
              <input name="tanggal" type="datetime-local" class="form-control" value="<?= e($form['tanggal']) ?>"></div>
            <div class="col-md-5 mb-2"><label class="form-label">Kuota *</label>
              <input name="kuota" type="number" class="form-control" value="<?= e($form['kuota']) ?>"></div>
          </div>
          <div class="mb-2"><label class="form-label">Lokasi *</label>
            <input name="lokasi" class="form-control" value="<?= e($form['lokasi']) ?>"></div>
          <div class="mb-2"><label class="form-label">Deskripsi</label>
            <textarea name="deskripsi" class="form-control" rows="3"><?= e($form['deskripsi']) ?></textarea></div>
          <div class="mb-3"><label class="form-label">Poster (JPG/PNG, maks 2 MB)</label>
            <?php if ($ev['poster']): ?><img src="<?= BASE_URL ?>/uploads/poster/<?= e($ev['poster']) ?>" class="d-block mb-2 rounded" style="max-height:120px"><?php endif; ?>
            <input name="poster" type="file" accept=".jpg,.jpeg,.png" class="form-control"></div>
          <button name="aksi" value="simpan" class="btn btn-outline-primary"><i class="bi bi-save me-1"></i>Simpan draf</button>
          <button name="aksi" value="ajukan" class="btn btn-primary"
                  onclick="return confirm('Ajukan event ke Admin? Setelah diajukan, detail tidak bisa diubah.')">Ajukan ke Admin <i class="bi bi-send ms-1"></i></button>
        </fieldset>
      </form>
    </div></div>
  </div>

  <div class="col-lg-5">
    <div class="card"><div class="card-header"><i class="bi bi-people me-2 text-primary"></i>Anggota panitia (<?= count($panitia) ?>)</div><div class="card-body">
      <table class="table table-sm align-middle">
        <thead><tr><th>Nama</th><th>Jabatan</th><th>Divisi</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($panitia as $p): ?>
          <tr>
            <td><?= e($p['nama']) ?><div class="small text-muted"><?= e($p['nim']) ?></div></td>
            <td><?= e($p['jabatan']) ?></td>
            <td><?= e($p['divisi'] ?? '-') ?></td>
            <td><?php if ($p['jabatan'] === 'Anggota'): ?>
              <form method="post" onsubmit="return confirm('Hapus <?= e($p['nama']) ?> dari panitia?')">
                <input type="hidden" name="id_panitia" value="<?= $p['id_panitia'] ?>">
                <button name="aksi" value="hapus_anggota" class="btn btn-sm btn-light border text-danger"><i class="bi bi-trash"></i></button>
              </form><?php endif; ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php if ($err_anggota): ?><div class="alert alert-danger py-2 small"><?= e($err_anggota) ?></div><?php endif; ?>
      <form method="post" class="row g-2" novalidate>
        <div class="col-5"><input name="nim" class="form-control form-control-sm" placeholder="NIM mahasiswa" value="<?= e($_POST['nim'] ?? '') ?>"></div>
        <div class="col-5"><input name="divisi" class="form-control form-control-sm" placeholder="Divisi" value="<?= e($_POST['divisi'] ?? '') ?>"></div>
        <div class="col-2"><button name="aksi" value="tambah_anggota" class="btn btn-sm btn-primary w-100"><i class="bi bi-person-plus"></i></button></div>
      </form>
    </div></div>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
