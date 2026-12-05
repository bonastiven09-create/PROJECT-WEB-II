<?php

define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'penggajian');
define('APP_NAME', 'Sistem Informasi Penggajian');
define('APP_VERSION', '1.1.0');

date_default_timezone_set('Asia/Jakarta');

// Aturan perhitungan gaji (ubah sesuai kebijakan perusahaan)
define('HARI_KERJA_SEBULAN', 22);     // pembagi untuk potongan per hari
define('LEMBUR_DIVISOR', 173);        // tarif lembur per jam = gaji pokok / 173
define('LEMBUR_PENGALI', 1.5);        // tarif lembur dikali pengali ini
define('POTONGAN_ALPA_AKTIF', true);  // false = absensi tidak memotong gaji

// Status absensi yang memotong gaji per hari.
// Default hanya 'Alpa' (tidak hadir tanpa keterangan).
// Tambahkan 'Izin' dan/atau 'Sakit' jika kebijakan perusahaan juga memotong untuk keduanya.
define('POTONG_STATUS_ABSENSI', ['Alpa']);