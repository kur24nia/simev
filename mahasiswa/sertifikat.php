<?php
// FR-08: Sertifikat peserta (hanya jika Hadir) atau panitia. Simpan sebagai PDF lewat Ctrl+P.
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/validasi.php';
require_login();
$u = current_user();

if (isset($_GET['panitia'])) {
    $st = $pdo->prepare("SELECT e.judul, e.tanggal, e.lokasi, k.jabatan, k.divisi FROM kepanitiaan k JOIN event e ON e.id_event = k.id_event
                         WHERE k.id_panitia = ? AND k.id_user = ? AND e.tanggal <= ?");
    $st->execute([(int)$_GET['panitia'], $u['id_user'], date('Y-m-d H:i')]);
    $d = $st->fetch();
    if (!$d) { http_response_code(403); die('Sertifikat panitia tidak tersedia.'); }
    $sebagai = ($d['jabatan'] === 'Ketua' ? 'Ketua Panitia' : 'Panitia' . ($d['divisi'] ? ' Divisi ' . $d['divisi'] : ''));
} else {
    $st = $pdo->prepare("SELECT e.judul, e.tanggal, e.lokasi, p.status FROM pendaftaran p JOIN event e ON e.id_event = p.id_event
                         WHERE p.id_daftar = ? AND p.id_user = ?");
    $st->execute([(int)($_GET['id'] ?? 0), $u['id_user']]);
    $d = $st->fetch();
    if (!$d || $d['status'] !== 'Hadir') { http_response_code(403); die('Sertifikat hanya tersedia untuk peserta yang sudah check-in (status Hadir).'); }
    $sebagai = 'Peserta';
}
?>
<!doctype html>
<html lang="id"><head><meta charset="utf-8"><title>Sertifikat - <?= e($u['nama']) ?></title>
<style>
  @page { size: A4 landscape; margin: 0; }
  body { margin: 0; font-family: Georgia, serif; background: #eee; }
  .s { width: 297mm; height: 210mm; box-sizing: border-box; margin: 0 auto; background: #fff; padding: 22mm;
       border: 6mm solid #1f3b5c; outline: 1.5mm solid #c9a227; outline-offset: -11mm; text-align: center; }
  h1 { font-size: 44px; letter-spacing: 6px; margin: 18px 0 4px; color: #1f3b5c; }
  .nama { font-size: 34px; font-weight: bold; border-bottom: 2px solid #333; display: inline-block; padding: 0 30px 6px; margin: 18px 0; }
  .ttd { display: flex; justify-content: space-around; margin-top: 36px; font-size: 15px; }
  .no-print { text-align: center; padding: 12px; font-family: Arial; }
  @media print { .no-print { display: none; } body { background: #fff; } }
</style></head>
<body>
<div class="no-print">Tekan <b>Ctrl+P</b> lalu pilih <b>Save as PDF</b> untuk mengunduh sertifikat.
  <button onclick="window.print()">Cetak / Simpan PDF</button></div>
<div class="s">
  <div>HIMPUNAN MAHASISWA TEKNOLOGI INFORMASI</div>
  <h1>SERTIFIKAT</h1>
  <div>diberikan kepada</div>
  <div class="nama"><?= e($u['nama']) ?></div>
  <div>NIM <?= e($u['nim']) ?></div>
  <p style="font-size:18px;margin-top:18px">atas partisipasinya sebagai <b><?= e($sebagai) ?></b> dalam kegiatan<br>
    <b style="font-size:22px">"<?= e($d['judul']) ?>"</b><br>
    yang diselenggarakan pada <?= tgl_id($d['tanggal']) ?> di <?= e($d['lokasi']) ?>.</p>
  <div class="ttd"><div>Ketua HIMA TI<br><br><br>(..........................)</div><div>Ketua Panitia<br><br><br>(..........................)</div></div>
</div>
</body></html>
