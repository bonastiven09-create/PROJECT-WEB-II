<?php
session_start();
require_once __DIR__ . '/helpers.php';
requireLogin();

$conn = getConnection();
[$bulan, $tahun] = requestPeriod();
$periodeLabel = monthName($bulan) . ' ' . $tahun;

$stmt = $conn->prepare(
    'SELECT p.*, e.nama, e.nip, e.jabatan, e.departemen
     FROM payrolls p
     INNER JOIN employees e ON e.id = p.employee_id
     WHERE p.bulan = ? AND p.tahun = ?
     ORDER BY e.departemen ASC, e.nama ASC'
);
$stmt->bind_param('ii', $bulan, $tahun);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$total = [
    'gaji_pokok' => 0.0,
    'tunjangan' => 0.0,
    'bonus' => 0.0,
    'uang_lembur' => 0.0,
    'potongan' => 0.0,
    'total_gaji' => 0.0,
];
$sudah = 0;
$perDepartemen = [];

foreach ($rows as $r) {
    $potonganBaris = (float) $r['potongan'] + (float) $r['potongan_absen'];

    $total['gaji_pokok'] += (float) $r['gaji_pokok'];
    $total['tunjangan'] += (float) $r['tunjangan'];
    $total['bonus'] += (float) $r['bonus'];
    $total['uang_lembur'] += (float) $r['uang_lembur'];
    $total['potongan'] += $potonganBaris;
    $total['total_gaji'] += (float) $r['total_gaji'];

    if ($r['status'] === 'Sudah Dibayar') {
        $sudah++;
    }

    $dep = $r['departemen'];
    $perDepartemen[$dep] ??= ['jumlah' => 0, 'total' => 0.0];
    $perDepartemen[$dep]['jumlah']++;
    $perDepartemen[$dep]['total'] += (float) $r['total_gaji'];
}

$belum = count($rows) - $sudah;

include __DIR__ . '/partials/header.php';
?>

<div class="panel">
    <h2>Laporan Bulanan</h2>
    <form method="get" class="btn-row">
        <div class="form-grid" style="grid-template-columns: repeat(2, 170px);">
            <?= periodSelects($bulan, $tahun) ?>
        </div>
        <button type="submit" class="secondary">Tampilkan</button>
        <button type="button" class="no-print" onclick="window.print()">Cetak</button>
    </form>
    <p class="muted mt-1">
        Laporan ini membaca gaji yang sudah disimpan di menu Penggajian. Jika angkanya belum sesuai,
        hitung ulang gaji di sana terlebih dahulu.
    </p>
</div>

<?php if (!$rows): ?>
    <div class="panel">
        <h2>Belum Ada Data</h2>
        <p>Belum ada gaji tersimpan untuk periode <?= e($periodeLabel) ?>. Buka menu Penggajian lalu klik "Hitung &amp; Simpan Gaji".</p>
    </div>
<?php else: ?>

    <div class="card-grid">
        <div class="card"><h3>Karyawan Digaji</h3><p class="big"><?= count($rows) ?></p></div>
        <div class="card"><h3>Total Gaji</h3><p class="big"><?= formatCurrency($total['total_gaji']) ?></p></div>
        <div class="card"><h3>Sudah Dibayar</h3><p class="big"><?= $sudah ?></p></div>
        <div class="card"><h3>Belum Dibayar</h3><p class="big"><?= $belum ?></p></div>
    </div>

    <div class="panel">
        <h2>Rincian Gaji <?= e($periodeLabel) ?></h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Karyawan</th>
                        <th>Departemen</th>
                        <th class="num">Gaji Pokok</th>
                        <th class="num">Tunjangan</th>
                        <th class="num">Bonus</th>
                        <th class="num">Lembur</th>
                        <th class="num">Potongan</th>
                        <th class="num">Total</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $r): ?>
                        <?php $paid = $r['status'] === 'Sudah Dibayar'; ?>
                        <tr>
                            <td class="col-nama">
                                <?= e($r['nama']) ?>
                                <span class="cell-sub"><?= e($r['nip']) ?></span>
                            </td>
                            <td><?= e($r['departemen']) ?></td>
                            <td class="num"><?= formatCurrency((float) $r['gaji_pokok']) ?></td>
                            <td class="num"><?= formatCurrency((float) $r['tunjangan']) ?></td>
                            <td class="num"><?= formatCurrency((float) $r['bonus']) ?></td>
                            <td class="num"><?= formatCurrency((float) $r['uang_lembur']) ?></td>
                            <td class="num"><?= formatCurrency((float) $r['potongan'] + (float) $r['potongan_absen']) ?></td>
                            <td class="num"><strong><?= formatCurrency((float) $r['total_gaji']) ?></strong></td>
                            <td><span class="badge <?= $paid ? 'good' : 'warn' ?>"><?= e($r['status']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="2">Total</td>
                        <td class="num"><?= formatCurrency($total['gaji_pokok']) ?></td>
                        <td class="num"><?= formatCurrency($total['tunjangan']) ?></td>
                        <td class="num"><?= formatCurrency($total['bonus']) ?></td>
                        <td class="num"><?= formatCurrency($total['uang_lembur']) ?></td>
                        <td class="num"><?= formatCurrency($total['potongan']) ?></td>
                        <td class="num"><?= formatCurrency($total['total_gaji']) ?></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <div class="panel">
        <h2>Rekap per Departemen</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Departemen</th>
                        <th class="num">Jumlah Karyawan</th>
                        <th class="num">Total Gaji</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($perDepartemen as $dep => $info): ?>
                        <tr>
                            <td><?= e($dep) ?></td>
                            <td class="num"><?= $info['jumlah'] ?></td>
                            <td class="num"><?= formatCurrency($info['total']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php endif; ?>

<?php include __DIR__ . '/partials/footer.php'; ?>
