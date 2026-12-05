<?php
session_start();
require_once __DIR__ . '/helpers.php';
requireLogin();
requireCsrf();

$conn = getConnection();
[$bulan, $tahun] = requestPeriod();
$periodeLabel = monthName($bulan) . ' ' . $tahun;
$selfUrl = 'gaji.php?bulan=' . $bulan . '&tahun=' . $tahun;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    /* ---------- Hitung & simpan gaji satu periode ---------- */
    if ($action === 'generate') {
        $employees = $conn->query("SELECT * FROM employees WHERE status <> 'Resign' ORDER BY nama ASC");

        if (!$employees || $employees->num_rows === 0) {
            setFlash('error', 'Belum ada karyawan aktif yang bisa digaji.');
            redirect($selfUrl);
        }

        // Variabel scalar yang di-bind ke prepared statement (diisi ulang tiap baris).
        $empId = 0;
        $payrollId = 0;
        $gp = $tj = $bn = $jamLembur = $uangLembur = $pot = $potAbsen = $total = 0.0;
        $hariAlpa = 0;

        $findStmt = $conn->prepare('SELECT id, status FROM payrolls WHERE employee_id = ? AND bulan = ? AND tahun = ? FOR UPDATE');
        $findStmt->bind_param('iii', $empId, $bulan, $tahun);

        $insertStmt = $conn->prepare("INSERT INTO payrolls (employee_id, bulan, tahun, gaji_pokok, tunjangan, bonus, lembur_jam, uang_lembur, potongan, hari_alpa, potongan_absen, total_gaji, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Belum Dibayar')");
        $insertStmt->bind_param('iiiddddddidd', $empId, $bulan, $tahun, $gp, $tj, $bn, $jamLembur, $uangLembur, $pot, $hariAlpa, $potAbsen, $total);

        // Hanya baris yang MASIH "Belum Dibayar" yang boleh ditimpa.
        $updateStmt = $conn->prepare("UPDATE payrolls SET gaji_pokok = ?, tunjangan = ?, bonus = ?, lembur_jam = ?, uang_lembur = ?, potongan = ?, hari_alpa = ?, potongan_absen = ?, total_gaji = ? WHERE id = ? AND status = 'Belum Dibayar'");
        $updateStmt->bind_param('ddddddiddi', $gp, $tj, $bn, $jamLembur, $uangLembur, $pot, $hariAlpa, $potAbsen, $total, $payrollId);

        $baru = $diperbarui = $dilewati = 0;

        $conn->begin_transaction();

        while ($employee = $employees->fetch_assoc()) {
            $empId = (int) $employee['id'];

            $findStmt->execute();
            $existing = $findStmt->get_result()->fetch_assoc();

            // Gaji yang sudah dibayar dikunci: tidak dihitung ulang sama sekali.
            if ($existing && $existing['status'] === 'Sudah Dibayar') {
                $dilewati++;
                continue;
            }

            $c = hitungKomponenGaji($employee, getAttendanceSummary($conn, $empId, $bulan, $tahun));
            $gp = $c['gaji_pokok'];
            $tj = $c['tunjangan'];
            $bn = $c['bonus'];
            $jamLembur = $c['lembur_jam'];
            $uangLembur = $c['uang_lembur'];
            $pot = $c['potongan'];
            $hariAlpa = $c['hari_alpa'];
            $potAbsen = $c['potongan_absen'];
            $total = $c['total_gaji'];

            if ($existing) {
                $payrollId = (int) $existing['id'];
                $updateStmt->execute();
                $diperbarui++;
            } else {
                $insertStmt->execute();
                $baru++;
            }
        }

        $conn->commit();

        setFlash('success', "Gaji periode $periodeLabel: $baru dibuat baru, $diperbarui diperbarui, $dilewati dilewati karena sudah dibayar.");
        redirect($selfUrl);
    }

    /* ---------- Bayar gaji satu karyawan ---------- */
    if ($action === 'pay') {
        $payrollId = (int) ($_POST['payroll_id'] ?? 0);
        $namaUser = $_SESSION['nama_lengkap'] ?? 'Admin';

        if ($payrollId <= 0) {
            setFlash('error', 'ID payroll tidak valid.');
            redirect($selfUrl);
        }

        // Satu query atomik: hanya berhasil kalau status MASIH "Belum Dibayar".
        // Klik ganda, dua tab, atau refresh tidak akan bisa membayar dua kali.
        $stmt = $conn->prepare("UPDATE payrolls SET status = 'Sudah Dibayar', tanggal_dibayar = NOW(), dibayar_oleh = ? WHERE id = ? AND status = 'Belum Dibayar'");
        $stmt->bind_param('si', $namaUser, $payrollId);
        $stmt->execute();
        $berhasil = $stmt->affected_rows === 1;
        $stmt->close();

        $info = $conn->prepare('SELECT p.status, p.tanggal_dibayar, p.bulan, p.tahun, e.nama FROM payrolls p INNER JOIN employees e ON e.id = p.employee_id WHERE p.id = ?');
        $info->bind_param('i', $payrollId);
        $info->execute();
        $row = $info->get_result()->fetch_assoc();
        $info->close();

        if (!$row) {
            setFlash('error', 'Data gaji tidak ditemukan.');
        } else {
            $label = monthName((int) $row['bulan']) . ' ' . $row['tahun'];

            if ($berhasil) {
                setFlash('success', 'Gaji ' . $row['nama'] . ' periode ' . $label . ' berhasil dibayarkan.');
            } else {
                setFlash('error', $row['nama'] . ' sudah menerima gaji periode ' . $label . ' pada ' . formatDateTime($row['tanggal_dibayar']) . '. Gaji tidak bisa dibayar dua kali di bulan yang sama.');
            }
        }

        redirect($selfUrl);
    }

    redirect($selfUrl);
}

/* ---------- Tampilkan rekap ---------- */
$stmt = $conn->prepare('SELECT p.*, e.nama, e.nip FROM payrolls p INNER JOIN employees e ON e.id = p.employee_id WHERE p.bulan = ? AND p.tahun = ? ORDER BY e.nama ASC');
$stmt->bind_param('ii', $bulan, $tahun);
$stmt->execute();
$records = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$sum = ['gaji_pokok' => 0, 'tunjangan' => 0, 'bonus' => 0, 'uang_lembur' => 0, 'potongan' => 0, 'total_gaji' => 0];
foreach ($records as $r) {
    $sum['gaji_pokok'] += (float) $r['gaji_pokok'];
    $sum['tunjangan'] += (float) $r['tunjangan'];
    $sum['bonus'] += (float) $r['bonus'];
    $sum['uang_lembur'] += (float) $r['uang_lembur'];
    $sum['potongan'] += (float) $r['potongan'] + (float) $r['potongan_absen'];
    $sum['total_gaji'] += (float) $r['total_gaji'];
}

include __DIR__ . '/partials/header.php';
?>

<div class="panel">
    <h2>Periode Gaji</h2>
    <div class="btn-row">
        <form method="get" class="btn-row">
            <div class="form-grid" style="grid-template-columns: repeat(2, 170px);">
                <?= periodSelects($bulan, $tahun) ?>
            </div>
            <button type="submit" class="secondary">Tampilkan</button>
        </form>

        <form method="post" onsubmit="this.querySelector('button').disabled = true;">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="generate">
            <input type="hidden" name="bulan" value="<?= $bulan ?>">
            <input type="hidden" name="tahun" value="<?= $tahun ?>">
            <button type="submit">Hitung &amp; Simpan Gaji <?= e($periodeLabel) ?></button>
        </form>
    </div>
    <p class="muted mt-1">
        Gaji dihitung dari data karyawan + absensi periode (lembur &amp; alpa). Karyawan berstatus Resign tidak ikut dihitung.
        Gaji yang sudah dibayar dikunci dan tidak ikut dihitung ulang.
    </p>
</div>

<div class="panel">
    <h2>Rekap Gaji Bulan <?= e($periodeLabel) ?></h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Karyawan</th>
                    <th class="num">Gaji Pokok</th>
                    <th class="num">Tunjangan</th>
                    <th class="num">Bonus</th>
                    <th class="num">Lembur</th>
                    <th class="num">Potongan</th>
                    <th class="num">Total</th>
                    <th>Status</th>
                    <th>Pemberitahuan</th>
                    <th class="col-aksi">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$records): ?>
                    <tr><td colspan="10">Belum ada data gaji untuk periode ini. Klik "Hitung &amp; Simpan Gaji".</td></tr>
                <?php endif; ?>
                <?php foreach ($records as $row): ?>
                    <?php $paid = $row['status'] === 'Sudah Dibayar'; ?>
                    <tr>
                        <td class="col-nama">
                            <?= e($row['nama']) ?>
                            <span class="cell-sub"><?= e($row['nip']) ?></span>
                        </td>
                        <td class="num"><?= formatCurrency((float) $row['gaji_pokok']) ?></td>
                        <td class="num"><?= formatCurrency((float) $row['tunjangan']) ?></td>
                        <td class="num"><?= formatCurrency((float) $row['bonus']) ?></td>
                        <td class="num">
                            <?= formatCurrency((float) $row['uang_lembur']) ?>
                            <?php if ((float) $row['lembur_jam'] > 0): ?>
                                <span class="cell-sub"><?= rtrim(rtrim(number_format((float) $row['lembur_jam'], 1, ',', '.'), '0'), ',') ?> jam</span>
                            <?php endif; ?>
                        </td>
                        <td class="num">
                            <?= formatCurrency((float) $row['potongan'] + (float) $row['potongan_absen']) ?>
                            <?php if ((int) $row['hari_alpa'] > 0): ?>
                                <span class="cell-sub">alpa <?= (int) $row['hari_alpa'] ?> hari</span>
                            <?php endif; ?>
                        </td>
                        <td class="num"><strong><?= formatCurrency((float) $row['total_gaji']) ?></strong></td>
                        <td class="nowrap">
                            <?php if ($paid): ?>
                                <span class="badge good">Sudah Dibayar</span>
                                <span class="cell-sub"><?= e(formatDateTime($row['tanggal_dibayar'])) ?></span>
                            <?php else: ?>
                                <span class="badge warn">Belum Dibayar</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($paid): ?>
                                <span class="badge bad">Sudah menerima gaji bulan ini. Tidak dapat menerima gaji kedua.</span>
                            <?php else: ?>
                                <span class="muted">Belum menerima gaji bulan ini.</span>
                            <?php endif; ?>
                        </td>
                        <td class="col-aksi">
                            <?php if ($paid): ?>
                                <span class="badge good">Selesai</span>
                            <?php else: ?>
                                <form method="post" style="margin:0;" onsubmit="if (!confirm('Bayar gaji <?= e(addslashes($row['nama'])) ?> untuk <?= e($periodeLabel) ?>?')) { return false; } this.querySelector('button').disabled = true;">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="pay">
                                    <input type="hidden" name="payroll_id" value="<?= (int) $row['id'] ?>">
                                    <input type="hidden" name="bulan" value="<?= $bulan ?>">
                                    <input type="hidden" name="tahun" value="<?= $tahun ?>">
                                    <button type="submit">Bayar</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <?php if ($records): ?>
                <tfoot>
                    <tr>
                        <td>Total</td>
                        <td class="num"><?= formatCurrency($sum['gaji_pokok']) ?></td>
                        <td class="num"><?= formatCurrency($sum['tunjangan']) ?></td>
                        <td class="num"><?= formatCurrency($sum['bonus']) ?></td>
                        <td class="num"><?= formatCurrency($sum['uang_lembur']) ?></td>
                        <td class="num"><?= formatCurrency($sum['potongan']) ?></td>
                        <td class="num"><?= formatCurrency($sum['total_gaji']) ?></td>
                        <td colspan="3"></td>
                    </tr>
                </tfoot>
            <?php endif; ?>
        </table>
    </div>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>
