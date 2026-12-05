CREATE DATABASE IF NOT EXISTS penggajian CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE penggajian;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    nama_lengkap VARCHAR(100) NOT NULL,
    role ENUM('admin', 'hrd') NOT NULL DEFAULT 'admin',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_departemen VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS employees (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS payrolls (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT NOT NULL,
    bulan INT NOT NULL,
    tahun INT NOT NULL,
    gaji_pokok DECIMAL(12,2) NOT NULL,
    tunjangan DECIMAL(12,2) NOT NULL,
    bonus DECIMAL(12,2) NOT NULL,
    potongan DECIMAL(12,2) NOT NULL,
    total_gaji DECIMAL(12,2) NOT NULL,
    status ENUM('Belum Dibayar', 'Sudah Dibayar') NOT NULL DEFAULT 'Belum Dibayar',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_payroll (employee_id, bulan, tahun),
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO users (username, password, nama_lengkap, role)
VALUES ('admin', '$2y$10$hku3Nr/6lt6pQpoI/ByVI.ucW/jfk2NvkW/W6SJ.486NzO7gEv0hu', 'Administrator', 'admin')
ON DUPLICATE KEY UPDATE username = VALUES(username);
