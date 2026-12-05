<?php
require_once __DIR__ . '/config.php';

// Samakan perilaku di semua versi PHP: error mysqli dikembalikan sebagai nilai false,
// bukan exception (PHP 8.1+ default-nya melempar exception).
mysqli_report(MYSQLI_REPORT_OFF);

function getConnection(): mysqli
{
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

    if ($conn->connect_error) {
        $fallback = @new mysqli(DB_HOST, DB_USER, DB_PASS);

        if ($fallback && !$fallback->connect_error) {
            $fallback->query("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $fallback->close();

            $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        }
    }

    if ($conn->connect_error) {
        throw new RuntimeException('Koneksi database gagal: ' . $conn->connect_error);
    }

    $conn->set_charset('utf8mb4');

    return $conn;
}

/**
 * Tambah kolom hanya jika belum ada, supaya database lama
 * (yang dibuat versi sebelumnya) otomatis ikut ter-upgrade.
 */
function ensureColumn(mysqli $conn, string $table, string $column, string $definition): void
{
    $result = $conn->query("SHOW COLUMNS FROM `$table` LIKE '" . $conn->real_escape_string($column) . "'");

    if ($result && $result->num_rows === 0) {
        $conn->query("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
    }
}

function initializeDatabase(): void
{
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS);

    if ($conn->connect_error) {
        throw new RuntimeException('Koneksi database gagal: ' . $conn->connect_error);
    }

    $conn->query("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $conn->select_db(DB_NAME);

    $tables = [
        "CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            nama_lengkap VARCHAR(100) NOT NULL,
            role ENUM('admin', 'hrd') NOT NULL DEFAULT 'admin',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS departments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nama_departemen VARCHAR(100) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        // Master jabatan: nilai default gaji per jabatan, dipakai saat memilih jabatan di form karyawan.
        "CREATE TABLE IF NOT EXISTS positions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nama_jabatan VARCHAR(100) NOT NULL UNIQUE,
            gaji_pokok DECIMAL(12,2) NOT NULL DEFAULT 0,
            tunjangan DECIMAL(12,2) NOT NULL DEFAULT 0,
            bonus DECIMAL(12,2) NOT NULL DEFAULT 0,
            potongan DECIMAL(12,2) NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS employees (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nip VARCHAR(30) NOT NULL UNIQUE,
            nama VARCHAR(100) NOT NULL,
            jabatan VARCHAR(100) NOT NULL,
            departemen VARCHAR(100) NOT NULL,
            tanggal_masuk DATE NOT NULL,
            status VARCHAR(30) NOT NULL DEFAULT 'Aktif',
            gaji_pokok DECIMAL(12,2) NOT NULL DEFAULT 0,
            tunjangan DECIMAL(12,2) NOT NULL DEFAULT 0,
            bonus DECIMAL(12,2) NOT NULL DEFAULT 0,
            potongan DECIMAL(12,2) NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS payrolls (
            id INT AUTO_INCREMENT PRIMARY KEY,
            employee_id INT NOT NULL,
            bulan INT NOT NULL,
            tahun INT NOT NULL,
            gaji_pokok DECIMAL(12,2) NOT NULL,
            tunjangan DECIMAL(12,2) NOT NULL,
            bonus DECIMAL(12,2) NOT NULL,
            lembur_jam DECIMAL(6,1) NOT NULL DEFAULT 0,
            uang_lembur DECIMAL(12,2) NOT NULL DEFAULT 0,
            potongan DECIMAL(12,2) NOT NULL,
            hari_alpa INT NOT NULL DEFAULT 0,
            potongan_absen DECIMAL(12,2) NOT NULL DEFAULT 0,
            total_gaji DECIMAL(12,2) NOT NULL,
            status ENUM('Belum Dibayar', 'Sudah Dibayar') NOT NULL DEFAULT 'Belum Dibayar',
            tanggal_dibayar DATETIME NULL,
            dibayar_oleh VARCHAR(100) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_payroll (employee_id, bulan, tahun),
            FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS attendance (
            id INT AUTO_INCREMENT PRIMARY KEY,
            employee_id INT NOT NULL,
            tanggal DATE NOT NULL,
            status ENUM('Hadir', 'Izin', 'Sakit', 'Alpa') NOT NULL DEFAULT 'Hadir',
            lembur_jam DECIMAL(4,1) NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_attendance (employee_id, tanggal),
            FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    ];

    foreach ($tables as $sql) {
        $conn->query($sql);
    }

    // Upgrade untuk database lama (tabel payrolls versi sebelumnya)
    ensureColumn($conn, 'payrolls', 'lembur_jam', 'DECIMAL(6,1) NOT NULL DEFAULT 0 AFTER bonus');
    ensureColumn($conn, 'payrolls', 'uang_lembur', 'DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER lembur_jam');
    ensureColumn($conn, 'payrolls', 'hari_alpa', 'INT NOT NULL DEFAULT 0 AFTER potongan');
    ensureColumn($conn, 'payrolls', 'potongan_absen', 'DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER hari_alpa');
    ensureColumn($conn, 'payrolls', 'tanggal_dibayar', 'DATETIME NULL AFTER status');
    ensureColumn($conn, 'payrolls', 'dibayar_oleh', 'VARCHAR(100) NULL AFTER tanggal_dibayar');

    // Buat akun admin awal hanya jika belum ada (hash bcrypt itu lambat,
    // jadi jangan dihitung di setiap halaman).
    $result = $conn->query("SELECT id FROM users WHERE username = 'admin'");

    if ($result && $result->num_rows === 0) {
        $adminPassword = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (username, password, nama_lengkap, role) VALUES ('admin', ?, 'Administrator', 'admin')");
        $stmt->bind_param('s', $adminPassword);
        $stmt->execute();
        $stmt->close();
    }

    // Isi contoh jabatan hanya jika master jabatan masih kosong.
    $count = $conn->query("SELECT COUNT(*) AS total FROM positions");

    if ($count && (int) $count->fetch_assoc()['total'] === 0) {
        $seed = [
            ['Staff IT', 5000000, 1000000, 500000, 250000],
            ['Staff Keuangan', 4200000, 900000, 400000, 200000],
            ['Operator Produksi', 3800000, 800000, 350000, 180000],
            ['Staff HRD', 5500000, 1200000, 600000, 300000],
        ];

        $stmt = $conn->prepare("INSERT INTO positions (nama_jabatan, gaji_pokok, tunjangan, bonus, potongan) VALUES (?, ?, ?, ?, ?)");

        foreach ($seed as [$nama, $pokok, $tunjangan, $bonus, $potongan]) {
            $stmt->bind_param('sdddd', $nama, $pokok, $tunjangan, $bonus, $potongan);
            $stmt->execute();
        }

        $stmt->close();
    }

    $conn->close();
}

initializeDatabase();