<?php
// Validasi data event (dipakai Admin saat membuat event dan Ketua Panitia saat melengkapi detail)
function validasi_event(array $d): array {
    $err = [];
    if (trim($d['judul'] ?? '') === '')         $err[] = 'Judul event wajib diisi.';
    elseif (mb_strlen($d['judul']) > 150)       $err[] = 'Judul event maksimal 150 karakter.';
    if (trim($d['lokasi'] ?? '') === '')        $err[] = 'Lokasi wajib diisi.';
    $tgl = $d['tanggal'] ?? '';
    if ($tgl === '' || !strtotime($tgl))        $err[] = 'Tanggal dan jam wajib diisi dengan benar.';
    elseif (strtotime($tgl) < time())           $err[] = 'Tanggal event tidak boleh di masa lalu.';
    $kuota = $d['kuota'] ?? '';
    if (filter_var($kuota, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10000]]) === false)
                                                $err[] = 'Kuota harus angka bulat lebih dari 0.';
    return $err;
}

// Ubah input datetime-local (2026-12-12T08:00) ke format database (2026-12-12 08:00)
function format_tanggal_db(string $tgl): string { return date('Y-m-d H:i', strtotime($tgl)); }

// Tampilan tanggal Indonesia singkat
function tgl_id(string $tgl): string {
    $bln = ['', 'Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    $t = strtotime($tgl);
    return date('j', $t) . ' ' . $bln[(int)date('n', $t)] . ' ' . date('Y, H.i', $t);
}

function badge_status(string $s): string {
    $ikon = ['Draf' => 'pencil', 'Diajukan' => 'hourglass-split', 'Disetujui' => 'check-circle', 'Ditolak' => 'x-circle',
             'Selesai' => 'flag', 'Terdaftar' => 'bookmark-check', 'Hadir' => 'person-check'];
    return '<span class="st st-' . e($s) . '"><i class="bi bi-' . ($ikon[$s] ?? 'dot') . '"></i>' . e($s) . '</span>';
}

// Judul halaman seragam
function page_head(string $judul, string $sub = '', string $eyebrow = '', string $aksi = ''): string {
    return '<div class="page-head"><div>' . ($eyebrow ? '<div class="eyebrow">' . e($eyebrow) . '</div>' : '')
         . '<h1>' . e($judul) . '</h1>' . ($sub ? '<p>' . e($sub) . '</p>' : '') . '</div>' . $aksi . '</div>';
}

function bulan_singkat(string $tgl): array {
    $bln = ['', 'Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    $t = strtotime($tgl);
    return [date('j', $t), $bln[(int)date('n', $t)]];
}
