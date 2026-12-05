<?php
session_start();
require_once __DIR__ . '/helpers.php';
requireLogin();

$conn = getConnection();

$totalKaryawan = (int) $conn->query("SELECT COUNT(*) AS total FROM employees")->fetch_assoc()['total'];
$gajiBulanIni = (float) $conn->query("SELECT COALESCE(SUM(total_gaji), 0) AS total FROM payrolls WHERE bulan = " . date('n') . " AND tahun = " . date('Y'))->fetch_assoc()['total'];
$gajiBelumDibayar = (int) $conn->query("SELECT COUNT(*) AS total FROM payrolls WHERE status = 'Belum Dibayar'")->fetch_assoc()['total'];
$jumlahDepartemen = (int) $conn->query("SELECT COUNT(*) AS total FROM departments")->fetch_assoc()['total'];

$employeeList = $conn->query("SELECT * FROM employees ORDER BY nama ASC LIMIT 5");
$payrollList = $conn->query("SELECT p.*, e.nama, e.nip FROM payrolls p INNER JOIN employees e ON e.id = p.employee_id ORDER BY p.tahun DESC, p.bulan DESC, p.id DESC LIMIT 5");

include __DIR__ . '/partials/header.php';
?>

<section class="card-grid">
    <div class="card">
        <h3>Total Karyawan</h3>
        <p class="big"><?= $totalKaryawan ?></p>
    </div>

    <div class="card">
        <h3>Gaji Bulan Ini</h3>
        <p class="big"><?= formatCurrency($gajiBulanIni) ?></p>
    </div>

    <div class="card">
        <h3>Belum Dibayar</h3>
        <p class="big"><?= $gajiBelumDibayar ?></p>
    </div>

    <div class="card">
        <h3>Departemen</h3>
        <p class="big"><?= $jumlahDepartemen ?></p>
    </div>
</section>

<div class="panel">
    <h2>Daftar Karyawan Terbaru</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>NIP</th>
                    <th>Nama</th>
                    <th>Jabatan</th>
                    <th>Departemen</th>
                    <th>Gaji Pokok</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $employeeList->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['nip']) ?></td>
                        <td><?= htmlspecialchars($row['nama']) ?></td>
                        <td><?= htmlspecialchars($row['jabatan']) ?></td>
                        <td><?= htmlspecialchars($row['departemen']) ?></td>
                        <td><?= formatCurrency((float) $row['gaji_pokok']) ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="panel">
    <h2>Transaksi Gaji Terbaru</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Bulan</th>
                    <th>Total Gaji</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $payrollList->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['nama']) ?></td>
                        <td><?= monthName((int) $row['bulan']) . ' ' . $row['tahun'] ?></td>
                        <td><?= formatCurrency((float) $row['total_gaji']) ?></td>
                        <td>
                            <?php if ($row['status'] === 'Sudah Dibayar'): ?>
                                <span class="badge good">Sudah Dibayar</span>
                            <?php else: ?>
                                <span class="badge warn">Belum Dibayar</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>
