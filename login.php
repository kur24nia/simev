<?php
// FR-01: Login (NIM atau email)
require __DIR__ . '/includes/auth.php';
if (current_user()) { header('Location: ' . BASE_URL . '/dashboard.php'); exit; }

$error = '';
$login = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $pass  = $_POST['password'] ?? '';
    if ($login === '' || $pass === '') {
        $error = 'NIM/email dan password wajib diisi.';
    } else {
        $st = $pdo->prepare('SELECT * FROM user WHERE nim = ? OR email = ? LIMIT 1');
        $st->execute([$login, $login]);
        $user = $st->fetch();
        if ($user && password_verify($pass, $user['password'])) {
            session_regenerate_id(true);
            unset($user['password']);
            $_SESSION['user'] = $user;
            header('Location: ' . BASE_URL . '/dashboard.php');
            exit;
        }
        $error = 'NIM/email atau password salah.';
    }
}
$title = 'Masuk - SIMEV';
require __DIR__ . '/includes/header.php';
?>
<div class="auth">
  <section class="auth-hero">
    <div class="brand text-white"><span class="brand-logo" style="background:rgba(255,255,255,.18);box-shadow:none"><i class="bi bi-calendar2-event"></i></span>
      <span>SIMEV<small class="text-white-50">HIMA Teknologi Informasi</small></span></div>
    <div>
      <h1 class="mb-4">Semua event HIMA, dari daftar sampai sertifikat.</h1>
      <div class="feat"><i class="bi bi-compass"></i><div><b>Temukan event</b><span>Lihat event yang dibuka beserta sisa kuotanya.</span></div></div>
      <div class="feat"><i class="bi bi-qr-code"></i><div><b>Tiket QR</b><span>Cukup tunjukkan QR saat check-in, tanpa antre absen kertas.</span></div></div>
      <div class="feat"><i class="bi bi-award"></i><div><b>Sertifikat otomatis</b><span>Langsung unduh setelah tercatat hadir.</span></div></div>
    </div>
    <div class="small text-white-50">Prototipe UAS Sistem Informasi · data simulasi</div>
  </section>
  <section class="auth-form">
    <div class="box">
      <div class="d-lg-none brand mb-4"><span class="brand-logo"><i class="bi bi-calendar2-event"></i></span><span>SIMEV<small>HIMA Teknologi Informasi</small></span></div>
      <h2 class="mb-1">Selamat datang 👋</h2>
      <p class="text-muted mb-4">Masuk dengan NIM atau email kampus.</p>
      <?php if ($error): ?><div class="alert alert-danger d-flex gap-2"><i class="bi bi-x-circle-fill mt-1"></i><div><?= e($error) ?></div></div><?php endif; ?>
      <form method="post" novalidate>
        <div class="mb-3"><label class="form-label">NIM / Email</label>
          <div class="input-icon"><i class="bi bi-person"></i><input name="login" class="form-control" value="<?= e($login) ?>" placeholder="contoh: 23010004" autofocus></div></div>
        <div class="mb-4"><label class="form-label">Password</label>
          <div class="input-icon"><i class="bi bi-lock"></i><input name="password" type="password" class="form-control" placeholder="••••••••"></div></div>
        <button class="btn btn-primary w-100 py-2">Masuk <i class="bi bi-arrow-right ms-1"></i></button>
      </form>
      <div class="small text-muted mt-4 p-3 bg-white border rounded-3"><i class="bi bi-info-circle me-1"></i>Akun demo: <b>admin@hima.test</b> atau <b>salsa@hima.test</b>, password <b>password123</b></div>
    </div>
  </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
