<?php
session_start();
require_once __DIR__ . '/helpers.php';
requireLogin();
requireCsrf();

$conn = getConnection();
[$bulan, $tahun] = requestPeriod();
$periodeLabel = monthName($bulan) . ' ' . $tahun;
$selfUrl = 'absensi.php?bulan=' . $bulan . '&tahun=' . $tahun;
$prefixPeriode = sprintf('%04d-%02d', $tahun, $bulan);
$statusList = ['Hadir', 'Izin', 'Sakit', 'Alpa'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    /* ---------- Simpan absensi (satu karyawan, satu tanggal) ---------- */
    if ($action === 'save') {
        $employeeId = (int) ($_POST['employee_id'] ?? 0);
        $tanggal = trim($_POST['tanggal'] ?? '');
        $status = trim($_POST['status'] ?? 'Hadir');
        $lembur = min(24, max(0, (float) ($_POST['lembur_jam'] ?? 0)));
        $valid = DateTime::createFromFormat('Y-m-d', $tanggal);

        if ($employeeId <= 0) {
            setFlash('error', 'Pilih karyawan terlebih dahulu.');
        } elseif (!$valid || $valid->format('Y-m-d') !== $tanggal) {
            setFlash('error', 'Tanggal tidak valid.');
        } elseif (substr($tanggal, 0, 7) !== $prefixPeriode) {
            setFlash('error', 'Tanggal harus berada di dalam periode ' . $periodeLabel . '.');
        } elseif (!in_array($status, $statusList, true)) {
            setFlash('error', 'Status absensi tidak valid.');
        } else {
            // Satu karyawan hanya punya satu catatan per tanggal (uniq_attendance).
            // Jika sudah ada, datanya ditimpa.
            $stmt = $conn->prepare('INSERT INTO attendance (employee_id, tanggal, status, lembur_jam) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE status = VALUES(status), lembur_jam = VALUES(lembur_jam)');
            $stmt->bind_param('issd', $employeeId, $tanggal, $status, $lembur);

            if ($stmt->execute()) {
                setFlash('success', 'Absensi berhasil disimpan.');
            } else {
                setFlash('error', 'Gagal menyimpan absensi: ' . $stmt->error);
            }

            $stmt->close();
        }

        redirect($selfUrl);
    }

    /* ---------- Hapus satu catatan absensi ---------- */
    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $conn->prepare('DELETE FROM attendance WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
        setFlash('success', 'Catatan absensi dihapus.');
        redirect($selfUrl);
    }

    redirect($selfUrl);
}

/* ---------- Data untuk tampilan ---------- */
$employees = $conn->query("SELECT * FROM employees WHERE status <> 'Resign' ORDER BY nama ASC")->fetch_all(MYSQLI_ASSOC);

[$start, $end] = periodRange($bulan, $tahun);
$stmt = $conn->prepare('SELECT a.*, e.nama, e.nip FROM attendance a INNER JOIN employees e ON e.id = a.employee_id WHERE a.tanggal >= ? AND a.tanggal < ? ORDER BY a.tanggal DESC, e.nama ASC');
$stmt->bind_param('ss', $start, $end);
$stmt->execute();
$records = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Rekap per karyawan, sekaligus estimasi potongan yang akan masuk ke gaji periode ini.
$rekap = [];
foreach ($employees as $emp) {
    $absen = getAttendanceSummary($conn, (int) $emp['id'], $bulan, $tahun);
    $rekap[] = [
        'emp' => $emp,
        'absen' => $absen,
        'hitung' => hitungKomponenGaji($emp, $absen),
    ];
}

// Tanggal default di form: hari ini jika berada di periode ini, selain itu tanggal 1.
$defaultTanggal = date('Y-m') === $prefixPeriode ? date('Y-m-d') : $prefixPeriode . '-01';
$badge = ['Hadir' => 'good', 'Izin' => 'warn', 'Sakit' => 'warn', 'Alpa' => 'bad'];

include __DIR__ . '/partials/header.php';
?>

<div class="panel">
    <h2>Periode Absensi</h2>
    <form method="get" class="btn-row">
        <div class="form-grid" style="grid-template-columns: repeat(2, 170px);">
            <?= periodSelects($bulan, $tahun) ?>
        </div>
        <button type="submit" class="secondary">Tampilkan</button>
    </form>
    <p class="muted mt-1">
        Status yang memotong gaji per hari: <strong><?= e(implode(', ', POTONG_STATUS_ABSENSI)) ?></strong>.
        Potongan = gaji pokok ÷ <?= HARI_KERJA_SEBULAN ?> hari × jumlah hari yang dipotong.
        Hari tanpa catatan absensi tidak dipotong.
    </p>
</div>

<div class="panel">
    <h2>Catat Absensi</h2>
    <form method="post">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="bulan" value="<?= $bulan ?>">
        <input type="hidden" name="tahun" value="<?= $tahun ?>">

        <div class="form-grid">
            <div>
                <label for="employee_id">Karyawan</label>
                <select id="employee_id" name="employee_id" required>
                    <option value="">-- Pilih karyawan --</option>
                    <?php foreach ($employees as $emp): ?>
                        <option value="<?= (int) $emp['id'] ?>"><?= e($emp['nama']) ?> (<?= e($emp['nip']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="tanggal">Tanggal</label>
                <input id="tanggal" type="date" name="tanggal" value="<?= e($defaultTanggal) ?>" min="<?= e($prefixPeriode) ?>-01" required>
            </div>
            <div>
                <label for="status">Status</label>
                <select id="status" name="status">
                    <?php foreach ($statusList as $s): ?>
                        <option value="<?= e($s) ?>"><?= e($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="lembur_jam">Lembur (jam)</label>
                <input id="lembur_jam" type="number" step="0.5" min="0" max="24" name="lembur_jam" value="0">
            </div>
        </div>

        <div class="mt-2">
            <button type="submit">Simpan Absensi</button>
        </div>
    </form>
</div>

<div class="panel">
    <h2>Rekap Absensi &amp; Estimasi Potongan <?= e($periodeLabel) ?></h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Karyawan</th>
                    <th class="num">Hadir</th>
                    <th class="num">Izin</th>
                    <th class="num">Sakit</th>
                    <th class="num">Alpa</th>
                    <th class="num">Hari Dipotong</th>
                    <th class="num">Lembur (jam)</th>
                    <th class="num">Potongan Absensi</th>
                    <th class="num">Uang Lembur</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$rekap): ?>
                    <tr><td colspan="9">Belum ada karyawan aktif.</td></tr>
                <?php endif; ?>
                <?php foreach ($rekap as $r): ?>
                    <tr>
                        <td class="col-nama">
                            <?= e($r['emp']['nama']) ?>
                            <span class="cell-sub"><?= e($r['emp']['nip']) ?></span>
                        </td>
                        <td class="num"><?= $r['absen']['hadir'] ?></td>
                        <td class="num"><?= $r['absen']['izin'] ?></td>
                        <td class="num"><?= $r['absen']['sakit'] ?></td>
                        <td class="num"><?= $r['absen']['alpa'] ?></td>
                        <td class="num">
                            <?php if ($r['absen']['hari_potong'] > 0): ?>
                                <span class="badge bad"><?= $r['absen']['hari_potong'] ?> hari</span>
                            <?php else: ?>
                                0
                            <?php endif; ?>
                        </td>
                        <td class="num"><?= rtrim(rtrim(number_format($r['absen']['lembur'], 1, ',', '.'), '0'), ',') ?></td>
                        <td class="num"><?= formatCurrency($r['hitung']['potongan_absen']) ?></td>
                        <td class="num"><?= formatCurrency($r['hitung']['uang_lembur']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p class="muted mt-1">
        Angka ini adalah estimasi dari data absensi saat ini. Untuk memasukkannya ke gaji, klik "Hitung &amp; Simpan Gaji" di halaman Penggajian.
    </p>
</div>

<div class="panel">
    <h2>Catatan Absensi <?= e($periodeLabel) ?></h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Karyawan</th>
                    <th>Status</th>
                    <th class="num">Lembur</th>
                    <th class="col-aksi">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$records): ?>
                    <tr><td colspan="5">Belum ada catatan absensi untuk periode ini.</td></tr>
                <?php endif; ?>
                <?php foreach ($records as $row): ?>
                    <tr>
                        <td class="nowrap"><?= e(formatDate($row['tanggal'])) ?></td>
                        <td class="col-nama">
                            <?= e($row['nama']) ?>
                            <span class="cell-sub"><?= e($row['nip']) ?></span>
                        </td>
                        <td><span class="badge <?= $badge[$row['status']] ?? 'warn' ?>"><?= e($row['status']) ?></span></td>
                        <td class="num"><?= (float) $row['lembur_jam'] > 0 ? rtrim(rtrim(number_format((float) $row['lembur_jam'], 1, ',', '.'), '0'), ',') . ' jam' : '-' ?></td>
                        <td class="col-aksi">
                            <form method="post" style="margin:0;" onsubmit="return confirm('Hapus catatan absensi ini?');">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                <input type="hidden" name="bulan" value="<?= $bulan ?>">
                                <input type="hidden" name="tahun" value="<?= $tahun ?>">
                                <button type="submit" class="danger">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>