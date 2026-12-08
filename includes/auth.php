<?php
// Dipanggil di awal setiap halaman: require __DIR__ . '/../includes/auth.php';
date_default_timezone_set('Asia/Jakarta');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/database.php';

define('BASE_URL', ''); // jalankan: php -S localhost:8000 dari dalam folder simev

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function current_user() { return $_SESSION['user'] ?? null; }

function require_login() {
    if (!current_user()) { header('Location: ' . BASE_URL . '/login.php'); exit; }
}

// NFR-01: hak akses berbasis peran
function require_admin() {
    require_login();
    if (current_user()['role'] !== 'Admin') { http_response_code(403); die('Akses ditolak: khusus Admin.'); }
}

// Panitia = penugasan per event, dicek dari tabel kepanitiaan
function get_kepanitiaan($id_event) {
    global $pdo;
    $u = current_user();
    if (!$u) return null;
    $st = $pdo->prepare('SELECT * FROM kepanitiaan WHERE id_user = ? AND id_event = ?');
    $st->execute([$u['id_user'], $id_event]);
    return $st->fetch() ?: null;
}

function require_panitia($id_event, $harus_ketua = false) {
    require_login();
    $p = get_kepanitiaan($id_event);
    if (!$p) { http_response_code(403); die('Akses ditolak: Anda bukan panitia event ini.'); }
    if ($harus_ketua && $p['jabatan'] !== 'Ketua') { http_response_code(403); die('Akses ditolak: halaman ini khusus ketua panitia.'); }
    return $p;
}

// Daftar event yang dipanitiai user (untuk menu "Event Saya (Panitia)")
function event_panitia_saya() {
    global $pdo;
    $st = $pdo->prepare('SELECT e.*, k.jabatan, k.divisi FROM kepanitiaan k JOIN event e ON e.id_event = k.id_event WHERE k.id_user = ? ORDER BY e.tanggal');
    $st->execute([current_user()['id_user']]);
    return $st->fetchAll();
}

function flash($msg = null, $type = 'success') {
    if ($msg !== null) { $_SESSION['flash'] = [$msg, $type]; return; }
    $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f;
}
