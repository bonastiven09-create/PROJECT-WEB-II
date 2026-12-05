<?php
session_start();
require_once __DIR__ . '/helpers.php';
requireLogin();
requireCsrf();

$conn = getConnection();

function readPositionInput(): array
{
    return [
        'nama_jabatan' => trim($_POST['nama_jabatan'] ?? ''),
        'gaji_pokok' => max(0, (float) ($_POST['gaji_pokok'] ?? 0)),
        'tunjangan' => max(0, (float) ($_POST['tunjangan'] ?? 0)),
        'bonus' => max(0, (float) ($_POST['bonus'] ?? 0)),
        'potongan' => max(0, (float) ($_POST['potongan'] ?? 0)),
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    if ($action === 'save' || $action === 'update') {
        $d = readPositionInput();
        $namaLama = trim($_POST['nama_lama'] ?? '');

        if ($d['nama_jabatan'] === '') {
            setFlash('error', 'Nama jabatan wajib diisi.');
            redirect($action === 'update' ? 'jabatan.php?edit=' . $id : 'jabatan.php');
        }

        if ($action === 'save') {
            $stmt = $conn->prepare('INSERT INTO positions (nama_jabatan, gaji_pokok, tunjangan, bonus, potongan) VALUES (?, ?, ?, ?, ?)');
            $stmt->bind_param('sdddd', $d['nama_jabatan'], $d['gaji_pokok'], $d['tunjangan'], $d['bonus'], $d['potongan']);
        } else {
            $stmt = $conn->prepare('UPDATE positions SET nama_jabatan = ?, gaji_pokok = ?, tunjangan = ?, bonus = ?, potongan = ? WHERE id = ?');
            $stmt->bind_param('sddddi', $d['nama_jabatan'], $d['gaji_pokok'], $d['tunjangan'], $d['bonus'], $d['potongan'], $id);
        }

        if ($stmt->execute()) {
            // Jika nama jabatan diganti, karyawan yang memakai nama lama ikut diperbarui.
            if ($action === 'update' && $namaLama !== '' && $namaLama !== $d['nama_jabatan']) {
                $ubah = $conn->prepare('UPDATE employees SET jabatan = ? WHERE jabatan = ?');
                $ubah->bind_param('ss', $d['nama_jabatan'], $namaLama);
                $ubah->execute();
                $ubah->close();
            }

            setFlash('success', 'Jabatan berhasil ' . ($action === 'save' ? 'ditambahkan.' : 'diperbarui.'));
        } elseif ($stmt->errno === 1062) {
            setFlash('error', 'Jabatan "' . $d['nama_jabatan'] . '" sudah ada.');
        } else {
            setFlash('error', 'Gagal menyimpan jabatan: ' . $stmt->error);
        }

        $stmt->close();
        redirect('jabatan.php');
    }

    if ($action === 'delete' && $id > 0) {
        $cek = $conn->prepare('SELECT p.nama_jabatan, (SELECT COUNT(*) FROM employees e WHERE e.jabatan = p.nama_jabatan) AS dipakai FROM positions p WHERE p.id = ?');
        $cek->bind_param('i', $id);
        $cek->execute();
        $info = $cek->get_result()->fetch_assoc();
        $cek->close();

        if (!$info) {
            setFlash('error', 'Jabatan tidak ditemukan.');
        } elseif ((int) $info['dipakai'] > 0) {
            setFlash('error', 'Jabatan "' . $info['nama_jabatan'] . '" masih dipakai ' . (int) $info['dipakai'] . ' karyawan dan tidak bisa dihapus.');
        } else {
            $stmt = $conn->prepare('DELETE FROM positions WHERE id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            setFlash('success', 'Jabatan berhasil dihapus.');
        }

        redirect('jabatan.php');
    }

    redirect('jabatan.php');
}

$editPosition = null;
if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];
    $stmt = $conn->prepare('SELECT * FROM positions WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $editPosition = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$positions = $conn->query('SELECT p.*, (SELECT COUNT(*) FROM employees e WHERE e.jabatan = p.nama_jabatan) AS jumlah_karyawan FROM positions p ORDER BY p.nama_jabatan ASC')->fetch_all(MYSQLI_ASSOC);

include __DIR__ . '/partials/header.php';
?>

<div class="panel">
    <h2><?= $editPosition ? 'Edit Jabatan' : 'Tambah Jabatan' ?></h2>
    <p class="muted">Nilai di sini menjadi acuan otomatis saat memilih jabatan pada form karyawan.</p>
    <form method="post">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="<?= $editPosition ? 'update' : 'save' ?>">
        <?php if ($editPosition): ?>
            <input type="hidden" name="id" value="<?= (int) $editPosition['id'] ?>">
            <input type="hidden" name="nama_lama" value="<?= e($editPosition['nama_jabatan']) ?>">
        <?php endif; ?>

        <div class="form-grid">
            <div>
                <label for="nama_jabatan">Nama Jabatan</label>
                <input id="nama_jabatan" type="text" name="nama_jabatan" value="<?= e($editPosition['nama_jabatan'] ?? '') ?>" required>
            </div>
            <div>
                <label for="gaji_pokok">Gaji Pokok</label>
                <input id="gaji_pokok" type="number" step="1000" min="0" name="gaji_pokok" value="<?= e($editPosition['gaji_pokok'] ?? 0) ?>" required>
            </div>
            <div>
                <label for="tunjangan">Tunjangan</label>
                <input id="tunjangan" type="number" step="1000" min="0" name="tunjangan" value="<?= e($editPosition['tunjangan'] ?? 0) ?>" required>
            </div>
            <div>
                <label for="bonus">Bonus</label>
                <input id="bonus" type="number" step="1000" min="0" name="bonus" value="<?= e($editPosition['bonus'] ?? 0) ?>" required>
            </div>
            <div>
                <label for="potongan">Potongan</label>
                <input id="potongan" type="number" step="1000" min="0" name="potongan" value="<?= e($editPosition['potongan'] ?? 0) ?>" required>
            </div>
        </div>

        <div class="mt-2 inline-row">
            <button type="submit"><?= $editPosition ? 'Perbarui' : 'Simpan' ?></button>
            <?php if ($editPosition): ?>
                <a href="jabatan.php" class="btn secondary">Batal</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="panel">
    <h2>Daftar Jabatan</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Jabatan</th>
                    <th class="num">Gaji Pokok</th>
                    <th class="num">Tunjangan</th>
                    <th class="num">Bonus</th>
                    <th class="num">Potongan</th>
                    <th class="num">Dipakai</th>
                    <th class="col-aksi">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$positions): ?>
                    <tr><td colspan="7">Belum ada jabatan.</td></tr>
                <?php endif; ?>
                <?php foreach ($positions as $row): ?>
                    <tr>
                        <td class="col-nama"><?= e($row['nama_jabatan']) ?></td>
                        <td class="num"><?= formatCurrency((float) $row['gaji_pokok']) ?></td>
                        <td class="num"><?= formatCurrency((float) $row['tunjangan']) ?></td>
                        <td class="num"><?= formatCurrency((float) $row['bonus']) ?></td>
                        <td class="num"><?= formatCurrency((float) $row['potongan']) ?></td>
                        <td class="num"><?= (int) $row['jumlah_karyawan'] ?> karyawan</td>
                        <td class="col-aksi">
                            <div class="actions">
                                <a href="jabatan.php?edit=<?= (int) $row['id'] ?>" class="btn secondary">Edit</a>
                                <form method="post" onsubmit="return confirm('Hapus jabatan ini?');">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                    <button type="submit" class="danger">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>