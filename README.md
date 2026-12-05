# Sistem Informasi Penggajian

Aplikasi penggajian karyawan berbasis PHP, HTML, CSS, dan MariaDB/MySQL. Aplikasi digunakan untuk mengelola data karyawan, jabatan, absensi, perhitungan gaji, slip gaji, riwayat pembayaran, dan laporan bulanan.

## Fitur

- Login administrator dan HRD.
- Dashboard ringkasan karyawan, gaji bulan ini, status pembayaran, dan departemen.
- Pengelolaan data karyawan.
- Pengelolaan jabatan beserta gaji pokok, tunjangan, bonus, dan potongan.
- Pencatatan absensi, status izin, sakit, alpa, dan jam lembur.
- Perhitungan gaji pokok, tunjangan, bonus, lembur, dan potongan.
- Pembayaran gaji dan pencatatan riwayat transaksi.
- Pembuatan slip gaji.
- Laporan gaji bulanan.

## Teknologi

- PHP
- MariaDB/MySQL
- HTML
- CSS
- XAMPP

## Struktur Database

Database yang digunakan adalah `penggajian`. Tabel utama terdiri atas:

- `users` untuk akun pengguna dan role.
- `departments` untuk data departemen.
- `positions` untuk master jabatan.
- `employees` untuk data karyawan.
- `attendance` untuk data absensi dan lembur.
- `payrolls` untuk data gaji dan status pembayaran.

## Persyaratan

- XAMPP
- Apache
- MariaDB atau MySQL
- Web browser

## Instalasi

1. Aktifkan **Apache** dan **MySQL** pada XAMPP Control Panel.
2. Buat atau impor database dengan file:

   ```text
   database/schema.sql
   ```

3. Letakkan folder proyek di:

   ```text
   C:\xampp\htdocs\Project-web-II
   ```

4. Sesuaikan konfigurasi database pada `config.php` jika diperlukan:

   ```php
   define('DB_HOST', '127.0.0.1');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   define('DB_NAME', 'penggajian');
   ```

5. Buka aplikasi melalui browser:

   ```text
   http://localhost/Project-web-II/
   ```

## Akun Demo

```text
Username: admin
Password: admin123
```

## Tangkapan Layar

### Login

![Halaman Login](docs/login.png)

### Dashboard

![Dashboard Penggajian](docs/dashboard.png)

### Data Karyawan

![Data Karyawan](docs/karyawan.png)

### Jabatan

![Data Jabatan](docs/jabatan.png)

### Absensi dan Lembur

![Absensi dan Lembur](docs/absensi.png)

### Penggajian

![Penggajian](docs/penggajian.png)

### Slip Gaji

![Slip Gaji](docs/slip-gaji.png)

### Riwayat Penggajian

![Riwayat Penggajian](docs/riwayat.png)

### Laporan Bulanan

![Laporan Bulanan](docs/laporan.png)
