<?php
session_start();
require_once __DIR__ . '/helpers.php';
requireLogin();

$conn = getConnection();
$employees = $conn->query('SELECT * FROM employees ORDER BY nama ASC');
$selectedId = (int) ($_GET['employee_id'] ?? $_POST['employee_id'] ?? 0);
$selectedMonth = (int) ($_GET['bulan'] ?? $_POST['bulan'] ?? date('n'));
$selectedYear = (int) ($_GET['tahun'] ?? $_POST['tahun'] ?? date('Y'));

if ($selectedId === 0 && $employees->num_rows > 0) {
    $firstEmployee = $employees->fetch_assoc();
    $selectedId = (int) $firstEmployee['id'];
}

$employees->data_seek(0);

$payroll = null;
if ($selectedId > 0) {
    $stmt = $conn->prepare('SELECT p.*, e.* FROM payrolls p INNER JOIN employees e ON e.id = p.employee_id WHERE p.employee_id = ? AND p.bulan = ? AND p.tahun = ?');
    $stmt->bind_param('iii', $selectedId, $selectedMonth, $selectedYear);
    $stmt->execute();
    $payroll = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

include __DIR__ . '/partials/header.php';
?>

<div class="panel">
    <h2>Cetak Slip Gaji</h2>
    <form method="get">
        <div class="form-grid">
            <div>
                <label>Karyawan</label>
                <select name="employee_id">
                    <?php while ($row = $employees->fetch_assoc()): ?>
                        <option value="<?= (int) $row['id'] ?>" <?= $row['id'] == $selectedId ? 'selected' : '' ?>><?= htmlspecialchars($row['nama']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div>
                <label>Bulan</label>
                <select name="bulan">
                    <?php for ($i = 1; $i <= 12; $i++): ?>
                        <option value="<?= $i ?>" <?= $i === $selectedMonth ? 'selected' : '' ?>><?= monthName($i) ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div>
                <label>Tahun</label>
                <select name="tahun">
                    <?php for ($y = date('Y') - 2; $y <= date('Y') + 2; $y++): ?>
                        <option value="<?= $y ?>" <?= $y === $selectedYear ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </div>
        </div>

        <div class="mt-2">
            <button type="submit">Tampilkan Slip</button>
        </div>
    </form>
</div>

<?php if ($payroll): ?>
    <div class="panel">
        <h2>Slip Gaji <?= htmlspecialchars($payroll['nama']) ?></h2>
        <div class="table-wrap">
            <table>
                <tr>
                    <th>Nama</th>
                    <td><?= htmlspecialchars($payroll['nama']) ?></td>
                    <th>NIP</th>
                    <td><?= htmlspecialchars($payroll['nip']) ?></td>
                </tr>
                <tr>
                    <th>Jabatan</th>
                    <td><?= htmlspecialchars($payroll['jabatan']) ?></td>
                    <th>Departemen</th>
                    <td><?= htmlspecialchars($payroll['departemen']) ?></td>
                </tr>
                <tr>
                    <th>Periode</th>
                    <td><?= monthName((int) $payroll['bulan']) . ' ' . $payroll['tahun'] ?></td>
                    <th>Status</th>
                    <td><?= htmlspecialchars($payroll['status']) ?></td>
                </tr>
            </table>
        </div>

        <div class="mt-2">
            <table>
                <thead>
                    <tr>
                        <th>Komponen</th>
                        <th>Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    <tr><td>Gaji Pokok</td><td><?= formatCurrency((float) $payroll['gaji_pokok']) ?></td></tr>
                    <tr><td>Tunjangan</td><td><?= formatCurrency((float) $payroll['tunjangan']) ?></td></tr>
                    <tr><td>Bonus</td><td><?= formatCurrency((float) $payroll['bonus']) ?></td></tr>
                    <tr><td>Potongan</td><td><?= formatCurrency((float) $payroll['potongan']) ?></td></tr>
                    <tr><th>Total Diterima</th><th><?= formatCurrency((float) $payroll['total_gaji']) ?></th></tr>
                </tbody>
            </table>
        </div>
    </div>
<?php else: ?>
    <div class="panel">
        <h2>Belum Ada Data</h2>
        <p>Belum tersedia slip gaji untuk karyawan dan periode yang dipilih.</p>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/partials/footer.php'; ?>
