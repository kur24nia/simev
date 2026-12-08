<?php
// Database SQLite: satu file, tidak perlu MySQL/XAMPP.
// Jika file belum ada, dibuat otomatis dari database/schema.sql.
// Untuk reset data dummy: hapus file database/simev.sqlite lalu refresh browser.
$DB_FILE   = __DIR__ . '/../database/simev.sqlite';
$SCHEMA    = __DIR__ . '/../database/schema.sql';
$baru      = !file_exists($DB_FILE);

try {
    $pdo = new PDO('sqlite:' . $DB_FILE, null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');   // wajib di SQLite agar FK aktif

    if ($baru) {
        $sql = file_get_contents($SCHEMA);
        $sql = str_replace('{{HASH}}', password_hash('password123', PASSWORD_DEFAULT), $sql);
        $pdo->exec($sql);
    }
} catch (PDOException $e) {
    if ($baru && file_exists($DB_FILE)) @unlink($DB_FILE);
    die('Koneksi database gagal: ' . $e->getMessage()
        . '<br>Pastikan extension pdo_sqlite aktif di php.ini.');
}
