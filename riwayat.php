<?php
session_start();
require_once __DIR__ . '/helpers.php';
requireLogin();

$conn = getConnection();

// Filter: tahun (0 = semua), karyawan (0 = semua), status pembayaran (kosong = semua)
$tahunFilter = (int) ($_GET['tahun'] ?? date('Y'));
$employeeFilter = (int) ($_GET['employee_id'] ?? 0);
$statusFilter = $_GET['status'] ?? '';

if (!in_array($statusFilter, ['', 'Belum Dibayar', 'Sudah Dibayar'], true)) {
    $statusFilter = '';
}

$sql = 'SELECT p.*, e.nama, e.nip, e.jabatan
        FROM payrolls p
        INNER JOIN employees e ON e.id = p.employee_id
        WHERE 1 = 1';
$types = '';
$params = [];

if ($tahunFilter > 0) {
    $sql .= ' AND p.tahun = ?';
    $types .= 'i';
    $params[] = $tahunFilter;
}

if ($employeeFilter > 0) {
    $sql .= ' AND p.employee_id = ?';
    $types .= 'i';
    $params[] = $employeeFilter;
}

if ($statusFilter !== '') {
    $sql .= ' AND p.status = ?';
    $types .= 's';
    $params[] = $statusFilter;
}

$sql .= ' ORDER BY p.tahun DESC, p.bulan DESC, e.nama ASC';

$stmt = $conn->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Pilihan untuk dropdown filter
$employeeOptions = $conn->query('SELECT id, nama, nip FROM employees ORDER BY nama ASC')->fetch_all(MYSQLI_ASSOC);

$yearOptions = array_map('intval', array_column($conn->query('SELECT DISTINCT tahun FROM payrolls')->fetch_all(MYSQLI_ASSOC), 'tahun'));
$yearOptions[] = (int) date('Y');
$yearOptions = array_values(array_unique($yearOptions));
rsort($yearOptions);

$totalGaji = 0.0;
$sudah = 0;
foreach ($rows as $r) {
    $totalGaji += (float) $r['total_gaji'];
    if ($r['status'] === 'Sudah Dibayar') {
        $sudah++;
    }
}
$belum = count($rows) - $sudah;

include __DIR__ . '/partials/header.php';
?>

<div class="panel">
    <h2>Riwayat Penggajian</h2>
    <form method="get" class="btn-row">
        <div class="form-grid" style="grid-template-columns: repeat(3, 190px);">
            <div>
                <label for="tahun">Tahun</label>
                <select id="tahun" name="tahun">
                    <option value="0" <?= $tahunFilter === 0 ? 'selected' : '' ?>>Semua tahun</option>
                    <?php foreach ($yearOptions as $y): ?>
                        <option value="<?= $y ?>" <?= $y === $tahunFilter ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="employee_id">Karyawan</label>
                <select id="employee_id" name="employee_id">
                    <option value="0">Semua karyawan</option>
                    <?php foreach ($employeeOptions as $emp): ?>
                        <option value="<?= (int) $emp['id'] ?>" <?= (int) $emp['id'] === $employeeFilter ? 'selected' : '' ?>>
                            <?= e($emp['nama']) ?> (<?= e($emp['nip']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="" <?= $statusFilter === '' ? 'selected' : '' ?>>Semua status</option>
                    <option value="Belum Dibayar" <?= $statusFilter === 'Belum Dibayar' ? 'selected' : '' ?>>Belum Dibayar</option>
                    <option value="Sudah Dibayar" <?= $statusFilter === 'Sudah Dibayar' ? 'selected' : '' ?>>Sudah Dibayar</option>
                </select>
            </div>
        </div>
        <button type="submit" class="secondary">Tampilkan</button>
    </form>
</div>

<div class="card-grid">
    <div class="card"><h3>Jumlah Data</h3><p class="big"><?= count($rows) ?></p></div>
    <div class="card"><h3>Total Gaji</h3><p class="big"><?= formatCurrency($totalGaji) ?></p></div>
    <div class="card"><h3>Sudah Dibayar</h3><p class="big"><?= $sudah ?></p></div>
    <div class="card"><h3>Belum Dibayar</h3><p class="big"><?= $belum ?></p></div>
</div>

<div class="panel">
    <h2>Daftar Gaji</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Periode</th>
                    <th>Karyawan</th>
                    <th>Jabatan</th>
                    <th class="num">Total Gaji</th>
                    <th>Status</th>
                    <th>Dibayar Pada</th>
                    <th>Dibayar Oleh</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$rows): ?>
                    <tr><td colspan="7">Tidak ada data sesuai filter. Gaji dibuat lewat menu Penggajian.</td></tr>
                <?php endif; ?>
                <?php foreach ($rows as $r): ?>
                    <?php $paid = $r['status'] === 'Sudah Dibayar'; ?>
                    <tr>
                        <td class="nowrap"><?= e(monthName((int) $r['bulan']) . ' ' . $r['tahun']) ?></td>
                        <td class="col-nama">
                            <?= e($r['nama']) ?>
                            <span class="cell-sub"><?= e($r['nip']) ?></span>
                        </td>
                        <td><?= e($r['jabatan']) ?></td>
                        <td class="num"><strong><?= formatCurrency((float) $r['total_gaji']) ?></strong></td>
                        <td><span class="badge <?= $paid ? 'good' : 'warn' ?>"><?= e($r['status']) ?></span></td>
                        <td class="nowrap"><?= e(formatDateTime($r['tanggal_dibayar'])) ?></td>
                        <td><?= e($r['dibayar_oleh'] ?: '-') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <?php if ($rows): ?>
                <tfoot>
                    <tr>
                        <td colspan="3">Total (<?= count($rows) ?> data)</td>
                        <td class="num"><?= formatCurrency($totalGaji) ?></td>
                        <td colspan="3"></td>
                    </tr>
                </tfoot>
            <?php endif; ?>
        </table>
    </div>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>
