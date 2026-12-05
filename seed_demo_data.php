<?php
require_once __DIR__ . '/db.php';

$conn = getConnection();

$employees = [
    [
        'nip' => 'EMP001',
        'nama' => 'Andi Wijaya',
        'jabatan' => 'Staff IT',
        'departemen' => 'IT',
        'tanggal_masuk' => '2024-01-15',
        'status' => 'Aktif',
        'gaji_pokok' => 5000000,
        'tunjangan' => 1000000,
        'bonus' => 500000,
        'potongan' => 250000,
    ],
    [
        'nip' => 'EMP002',
        'nama' => 'Siti Rahma',
        'jabatan' => 'Staff Keuangan',
        'departemen' => 'Keuangan',
        'tanggal_masuk' => '2023-05-02',
        'status' => 'Aktif',
        'gaji_pokok' => 4200000,
        'tunjangan' => 900000,
        'bonus' => 400000,
        'potongan' => 200000,
    ],
    [
        'nip' => 'EMP003',
        'nama' => 'Budi Santoso',
        'jabatan' => 'Operator Produksi',
        'departemen' => 'Produksi',
        'tanggal_masuk' => '2022-11-10',
        'status' => 'Aktif',
        'gaji_pokok' => 3800000,
        'tunjangan' => 800000,
        'bonus' => 350000,
        'potongan' => 180000,
    ],
    [
        'nip' => 'EMP004',
        'nama' => 'Dewi Lestari',
        'jabatan' => 'Staff HRD',
        'departemen' => 'HRD',
        'tanggal_masuk' => '2021-08-21',
        'status' => 'Aktif',
        'gaji_pokok' => 5500000,
        'tunjangan' => 1200000,
        'bonus' => 600000,
        'potongan' => 300000,
    ],
];

foreach ($employees as $emp) {
    $stmt = $conn->prepare('INSERT INTO employees (nip, nama, jabatan, departemen, tanggal_masuk, status, gaji_pokok, tunjangan, bonus, potongan) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE nama = VALUES(nama), jabatan = VALUES(jabatan), departemen = VALUES(departemen), tanggal_masuk = VALUES(tanggal_masuk), status = VALUES(status), gaji_pokok = VALUES(gaji_pokok), tunjangan = VALUES(tunjangan), bonus = VALUES(bonus), potongan = VALUES(potongan)');
    $stmt->bind_param('ssssssdddd', $emp['nip'], $emp['nama'], $emp['jabatan'], $emp['departemen'], $emp['tanggal_masuk'], $emp['status'], $emp['gaji_pokok'], $emp['tunjangan'], $emp['bonus'], $emp['potongan']);
    $stmt->execute();
    $stmt->close();
}

$month = (int) date('n');
$year = (int) date('Y');

$employeeRows = $conn->query('SELECT * FROM employees ORDER BY nama ASC');
while ($employee = $employeeRows->fetch_assoc()) {
    $total = (float) $employee['gaji_pokok'] + (float) $employee['tunjangan'] + (float) $employee['bonus'] - (float) $employee['potongan'];
    $stmt = $conn->prepare('INSERT INTO payrolls (employee_id, bulan, tahun, gaji_pokok, tunjangan, bonus, potongan, total_gaji, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, "Belum Dibayar") ON DUPLICATE KEY UPDATE gaji_pokok = VALUES(gaji_pokok), tunjangan = VALUES(tunjangan), bonus = VALUES(bonus), potongan = VALUES(potongan), total_gaji = VALUES(total_gaji), status = VALUES(status)');
    $stmt->bind_param('iiiddddd', $employee['id'], $month, $year, $employee['gaji_pokok'], $employee['tunjangan'], $employee['bonus'], $employee['potongan'], $total);
    $stmt->execute();
    $stmt->close();
}

$conn->close();

echo "Demo data berhasil dibuat.\n";
