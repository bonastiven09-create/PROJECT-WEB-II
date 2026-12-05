<?php
session_start();
require_once __DIR__ . '/helpers.php';
requireLogin();
requireCsrf();

$conn = getConnection();
$allowedStatus = ['Aktif', 'Cuti', 'Resign'];

function readEmployeeInput(array $allowedStatus): array
{
    $status = trim($_POST['status'] ?? 'Aktif');

    return [
        'nip' => trim($_POST['nip'] ?? ''),
        'nama' => trim($_POST['nama'] ?? ''),
        'jabatan' => trim($_POST['jabatan'] ?? ''),
        'departemen' => trim($_POST['departemen'] ?? ''),
        'tanggal_masuk' => trim($_POST['tanggal_masuk'] ?? ''),
        'status' => in_array($status, $allowedStatus, true) ? $status : 'Aktif',
        'gaji_pokok' => max(0, (float) ($_POST['gaji_pokok'] ?? 0)),
        'tunjangan' => max(0, (float) ($_POST['tunjangan'] ?? 0)),
        'bonus' => max(0, (float) ($_POST['bonus'] ?? 0)),
        'potongan' => max(0, (float) ($_POST['potongan'] ?? 0)),
    ];
}

function validateEmployeeInput(array $d): ?string
{
    if ($d['nip'] === '' || $d['nama'] === '' || $d['jabatan'] === '' || $d['departemen'] === '' || $d['tanggal_masuk'] === '') {
        return 'Semua field wajib diisi.';
    }

    $date = DateTime::createFromFormat('Y-m-d', $d['tanggal_masuk']);
    if (!$date || $date->format('Y-m-d') !== $d['tanggal_masuk']) {
        return 'Tanggal masuk tidak valid.';
    }

    return null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $d = readEmployeeInput($allowedStatus);
        $error = validateEmployeeInput($d);

        if ($error !== null) {
            setFlash('error', $error);
        } else {
            $stmt = $conn->prepare('INSERT INTO employees (nip, nama, jabatan, departemen, tanggal_masuk, status, gaji_pokok, tunjangan, bonus, potongan) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->bind_param('ssssssdddd', $d['nip'], $d['nama'], $d['jabatan'], $d['departemen'], $d['tanggal_masuk'], $d['status'], $d['gaji_pokok'], $d['tunjangan'], $d['bonus'], $d['potongan']);

            if ($stmt->execute()) {
                setFlash('success', 'Data karyawan berhasil ditambahkan.');
            } elseif ($stmt->errno === 1062) {
                setFlash('error', 'NIP ' . $d['nip'] . ' sudah dipakai karyawan lain.');
            } else {
                setFlash('error', 'Gagal menambahkan data karyawan: ' . $stmt->error);
            }

            $stmt->close();
        }

        redirect('karyawan.php');
    }

    if ($action === 'update') {
        $id = (int) ($_POST['id'] ?? 0);
        $d = readEmployeeInput($allowedStatus);
        $error = $id > 0 ? validateEmployeeInput($d) : 'ID karyawan tidak valid.';

        if ($error !== null) {
            setFlash('error', $error);
            redirect($id > 0 ? 'karyawan.php?edit=' . $id : 'karyawan.php');
        }

        $stmt = $conn->prepare('UPDATE employees SET nip = ?, nama = ?, jabatan = ?, departemen = ?, tanggal_masuk = ?, status = ?, gaji_pokok = ?, tunjangan = ?, bonus = ?, potongan = ? WHERE id = ?');
        $stmt->bind_param('ssssssddddi', $d['nip'], $d['nama'], $d['jabatan'], $d['departemen'], $d['tanggal_masuk'], $d['status'], $d['gaji_pokok'], $d['tunjangan'], $d['bonus'], $d['potongan'], $id);

        if ($stmt->execute()) {
            setFlash('success', 'Data karyawan berhasil diperbarui. Gaji yang sudah dibuat sebelumnya tidak berubah; klik "Hitung & Simpan Gaji" lagi untuk memperbaruinya.');
        } elseif ($stmt->errno === 1062) {
            setFlash('error', 'NIP ' . $d['nip'] . ' sudah dipakai karyawan lain.');
        } else {
            setFlash('error', 'Gagal memperbarui data karyawan: ' . $stmt->error);
        }

        $stmt->close();
        redirect('karyawan.php');
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $hapusRiwayat = ($_POST['hapus_riwayat'] ?? '') === '1';

        if ($id <= 0) {
            setFlash('error', 'ID karyawan tidak valid.');
            redirect('karyawan.php');
        }

        // Hitung riwayat gaji karyawan ini.
        $cek = $conn->prepare('SELECT COUNT(*) AS total FROM payrolls WHERE employee_id = ?');
        $cek->bind_param('i', $id);
        $cek->execute();
        $jumlahGaji = (int) $cek->get_result()->fetch_assoc()['total'];
        $cek->close();

        // Karyawan yang punya riwayat gaji hanya dihapus kalau pengguna memilih "Hapus + Riwayat".
        if ($jumlahGaji > 0 && !$hapusRiwayat) {
            setFlash('error', 'Karyawan ini punya ' . $jumlahGaji . ' riwayat gaji. Pakai tombol "Hapus + Riwayat", atau ubah statusnya menjadi Resign.');
            redirect('karyawan.php');
        }

        // Hapus gaji, absensi, lalu karyawannya dalam satu transaksi.
        // Dihapus manual supaya tetap benar meski foreign key cascade tidak aktif di database lama.
        $conn->begin_transaction();

        try {
            foreach (['DELETE FROM payrolls WHERE employee_id = ?', 'DELETE FROM attendance WHERE employee_id = ?', 'DELETE FROM employees WHERE id = ?'] as $sql) {
                $stmt = $conn->prepare($sql);
                if (!$stmt || !$stmt->bind_param('i', $id) || !$stmt->execute()) {
                    throw new RuntimeException($conn->error ?: 'Query gagal');
                }
                $stmt->close();
            }

            $conn->commit();
            setFlash('success', $jumlahGaji > 0
                ? 'Karyawan beserta ' . $jumlahGaji . ' riwayat gaji dan absensinya berhasil dihapus.'
                : 'Data karyawan berhasil dihapus.');
        } catch (Throwable $ex) {
            $conn->rollback();
            setFlash('error', 'Gagal menghapus karyawan: ' . $ex->getMessage());
        }

        redirect('karyawan.php');
    }
}

// Jumlah riwayat gaji per karyawan, dipakai untuk memilih jenis tombol hapus.
$employees = $conn->query('SELECT e.*, (SELECT COUNT(*) FROM payrolls p WHERE p.employee_id = e.id) AS jumlah_gaji FROM employees e ORDER BY e.nama ASC');
$editEmployee = null;

if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];
    $stmt = $conn->prepare('SELECT * FROM employees WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $editEmployee = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

/* ---------- Data jabatan untuk dropdown & auto-isi gaji ---------- */
$positions = getPositions($conn);
$jabatanSekarang = $editEmployee['jabatan'] ?? '';
$namaJabatanMaster = array_column($positions, 'nama_jabatan');

// Peta jabatan -> nilai gaji, dikirim ke JavaScript. JSON_HEX_* mencegah karakter berbahaya keluar dari <script>.
$posisiMap = [];
foreach ($positions as $p) {
    $posisiMap[$p['nama_jabatan']] = [
        'gaji_pokok' => (float) $p['gaji_pokok'],
        'tunjangan' => (float) $p['tunjangan'],
        'bonus' => (float) $p['bonus'],
        'potongan' => (float) $p['potongan'],
    ];
}
$jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;

$statusBadge = ['Aktif' => 'good', 'Cuti' => 'warn', 'Resign' => 'bad'];

include __DIR__ . '/partials/header.php';
?>

<div class="panel">
    <h2><?= $editEmployee ? 'Edit Karyawan' : 'Tambah Karyawan' ?></h2>
    <form method="post">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="<?= $editEmployee ? 'update' : 'save' ?>">
        <?php if ($editEmployee): ?>
            <input type="hidden" name="id" value="<?= (int) $editEmployee['id'] ?>">
        <?php endif; ?>

        <div class="form-grid">
            <div class="form-section">Data Karyawan</div>
            <div>
                <label for="nip">NIP</label>
                <input id="nip" type="text" name="nip" value="<?= e($editEmployee['nip'] ?? '') ?>" required>
            </div>
            <div>
                <label for="nama">Nama</label>
                <input id="nama" type="text" name="nama" value="<?= e($editEmployee['nama'] ?? '') ?>" required>
            </div>
            <div>
                <label for="jabatan">Jabatan</label>
                <select id="jabatan" name="jabatan" required>
                    <option value="">-- Pilih jabatan --</option>
                    <?php foreach ($positions as $p): ?>
                        <option value="<?= e($p['nama_jabatan']) ?>" <?= $jabatanSekarang === $p['nama_jabatan'] ? 'selected' : '' ?>>
                            <?= e($p['nama_jabatan']) ?>
                        </option>
                    <?php endforeach; ?>
                    <?php if ($jabatanSekarang !== '' && !in_array($jabatanSekarang, $namaJabatanMaster, true)): ?>
                        <option value="<?= e($jabatanSekarang) ?>" selected><?= e($jabatanSekarang) ?> (tidak ada di master)</option>
                    <?php endif; ?>
                </select>
                <span class="cell-sub"><a href="jabatan.php">Kelola daftar jabatan</a></span>
            </div>
            <div>
                <label for="departemen">Departemen</label>
                <input id="departemen" type="text" name="departemen" value="<?= e($editEmployee['departemen'] ?? '') ?>" required>
            </div>
            <div>
                <label for="tanggal_masuk">Tanggal Masuk</label>
                <input id="tanggal_masuk" type="date" name="tanggal_masuk" value="<?= e($editEmployee['tanggal_masuk'] ?? '') ?>" required>
            </div>
            <div>
                <label for="status">Status</label>
                <select id="status" name="status">
                    <?php foreach ($allowedStatus as $s): ?>
                        <option value="<?= e($s) ?>" <?= (($editEmployee['status'] ?? 'Aktif') === $s) ? 'selected' : '' ?>><?= e($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-section">Komponen Gaji per Bulan (Rp) — terisi otomatis saat jabatan dipilih, masih bisa diubah</div>
            <div>
                <label for="gaji_pokok">Gaji Pokok</label>
                <input id="gaji_pokok" type="number" step="1000" min="0" name="gaji_pokok" value="<?= e($editEmployee['gaji_pokok'] ?? 0) ?>" required>
            </div>
            <div>
                <label for="tunjangan">Tunjangan</label>
                <input id="tunjangan" type="number" step="1000" min="0" name="tunjangan" value="<?= e($editEmployee['tunjangan'] ?? 0) ?>" required>
            </div>
            <div>
                <label for="bonus">Bonus</label>
                <input id="bonus" type="number" step="1000" min="0" name="bonus" value="<?= e($editEmployee['bonus'] ?? 0) ?>" required>
            </div>
            <div>
                <label for="potongan">Potongan</label>
                <input id="potongan" type="number" step="1000" min="0" name="potongan" value="<?= e($editEmployee['potongan'] ?? 0) ?>" required>
            </div>

            <div class="form-section">Ringkasan Jabatan</div>
            <div class="card-grid" style="grid-column: 1 / -1; margin-bottom: 0;">
                <div class="card"><h3>Gaji Pokok</h3><p class="big" id="pv-pokok">-</p></div>
                <div class="card"><h3>Tunjangan</h3><p class="big" id="pv-tunjangan">-</p></div>
                <div class="card"><h3>Bonus</h3><p class="big" id="pv-bonus">-</p></div>
                <div class="card"><h3>Potongan</h3><p class="big" id="pv-potongan">-</p></div>
                <div class="card"><h3>Estimasi Take Home</h3><p class="big" id="pv-bersih">-</p></div>
            </div>
            <p class="muted" style="grid-column: 1 / -1; margin: 0;">
                Estimasi belum termasuk lembur dan potongan absensi, karena keduanya dihitung per periode saat penggajian.
            </p>
        </div>

        <div class="mt-2 inline-row">
            <button type="submit"><?= $editEmployee ? 'Perbarui' : 'Simpan' ?></button>
            <?php if ($editEmployee): ?>
                <a href="karyawan.php" class="btn secondary">Batal</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="panel">
    <h2>Daftar Karyawan</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th class="nowrap">NIP</th>
                    <th>Nama</th>
                    <th>Jabatan</th>
                    <th>Departemen</th>
                    <th class="num">Gaji Pokok</th>
                    <th>Status</th>
                    <th class="col-aksi">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($employees->num_rows === 0): ?>
                    <tr><td colspan="7">Belum ada data karyawan.</td></tr>
                <?php endif; ?>
                <?php while ($row = $employees->fetch_assoc()): ?>
                    <?php $punyaRiwayat = (int) $row['jumlah_gaji'] > 0; ?>
                    <tr>
                        <td class="nowrap"><?= e($row['nip']) ?></td>
                        <td class="col-nama">
                            <?= e($row['nama']) ?>
                            <span class="cell-sub">Masuk <?= e(formatDate($row['tanggal_masuk'])) ?></span>
                        </td>
                        <td><?= e($row['jabatan']) ?></td>
                        <td><?= e($row['departemen']) ?></td>
                        <td class="num"><?= formatCurrency((float) $row['gaji_pokok']) ?></td>
                        <td><span class="badge <?= $statusBadge[$row['status']] ?? 'warn' ?>"><?= e($row['status']) ?></span></td>
                        <td class="col-aksi">
                            <div class="actions">
                                <a href="karyawan.php?edit=<?= (int) $row['id'] ?>" class="btn secondary">Edit</a>

                                <?php if ($punyaRiwayat): ?>
                                    <form method="post" data-confirm="<?= e('Karyawan ' . $row['nama'] . ' punya ' . $row['jumlah_gaji'] . ' riwayat gaji. Riwayat gaji dan absensinya akan ikut terhapus PERMANEN. Lanjutkan?') ?>">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                        <input type="hidden" name="hapus_riwayat" value="1">
                                        <button type="submit" class="danger">Hapus + Riwayat</button>
                                    </form>
                                <?php else: ?>
                                    <form method="post" data-confirm="<?= e('Hapus karyawan ' . $row['nama'] . '?') ?>">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                        <button type="submit" class="danger">Hapus</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                            <?php if ($punyaRiwayat): ?>
                                <span class="cell-sub">Atau ubah status ke Resign lewat Edit</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
const posisi = <?= json_encode($posisiMap, $jsonFlags) ?>;
const selJabatan = document.getElementById('jabatan');
const kolomGaji = ['gaji_pokok', 'tunjangan', 'bonus', 'potongan'];
const rp = n => 'Rp ' + Math.round(n).toLocaleString('id-ID');

// Menghitung ulang ringkasan dari nilai yang ada di input (termasuk yang sudah diubah manual).
function renderPreview() {
    const nilai = id => parseFloat(document.getElementById(id).value) || 0;
    const pokok = nilai('gaji_pokok');
    const tunjangan = nilai('tunjangan');
    const bonus = nilai('bonus');
    const potongan = nilai('potongan');

    document.getElementById('pv-pokok').textContent = rp(pokok);
    document.getElementById('pv-tunjangan').textContent = rp(tunjangan);
    document.getElementById('pv-bonus').textContent = rp(bonus);
    document.getElementById('pv-potongan').textContent = rp(potongan);
    document.getElementById('pv-bersih').textContent = rp(Math.max(0, pokok + tunjangan + bonus - potongan));
}

// Saat jabatan dipilih, isi semua komponen gaji dari master jabatan.
selJabatan.addEventListener('change', () => {
    const p = posisi[selJabatan.value];
    if (p) {
        kolomGaji.forEach(k => document.getElementById(k).value = p[k]);
    }
    renderPreview();
});

kolomGaji.forEach(k => document.getElementById(k).addEventListener('input', renderPreview));
renderPreview();

// Konfirmasi sebelum menghapus. Pesan diambil dari atribut data-confirm masing-masing form.
document.querySelectorAll('form[data-confirm]').forEach(form => {
    form.addEventListener('submit', ev => {
        if (!confirm(form.dataset.confirm)) {
            ev.preventDefault();
        }
    });
});
</script>

<?php include __DIR__ . '/partials/footer.php'; ?>