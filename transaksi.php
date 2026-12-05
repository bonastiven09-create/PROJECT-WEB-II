<?php
require 'koneksi.php';

$pesan = "";
$hasil = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_var($_POST['id_barang'] ?? null,
                     FILTER_VALIDATE_INT);
    $jumlah = filter_var($_POST['jumlah'] ?? null,
                         FILTER_VALIDATE_INT);
    $bayar = filter_var($_POST['bayar'] ?? null,
                       FILTER_VALIDATE_INT);

    if (!$id || !$jumlah || $jumlah < 1 ||
        $bayar === false || $bayar < 0) {
        $pesan = "Input transaksi tidak valid.";
    } else {
        try {
            $koneksi->beginTransaction();

            $stmt = $koneksi->prepare(
                "SELECT * FROM barang
                 WHERE id_barang = ? FOR UPDATE"
            );
            $stmt->execute([$id]);
            $barang = $stmt->fetch();

            if (!$barang) {
                throw new Exception("Barang tidak ditemukan.");
            }

            if ($jumlah > $barang['stok']) {
                throw new Exception("Stok tidak mencukupi.");
            }

            $total = $barang['harga'] * $jumlah;

            if ($bayar < $total) {
                throw new Exception("Uang pembayaran kurang.");
            }

            $kembalian = $bayar - $total;

            $stmt = $koneksi->prepare(
                "INSERT INTO penjualan
                 (total,bayar,kembalian)
                 VALUES (?,?,?)"
            );
            $stmt->execute([$total,$bayar,$kembalian]);

            $idPenjualan = $koneksi->lastInsertId();

            $stmt = $koneksi->prepare(
                "INSERT INTO detail_penjualan
                 (id_penjualan,id_barang,jumlah,harga,subtotal)
                 VALUES (?,?,?,?,?)"
            );
            $stmt->execute([
                $idPenjualan,
                $id,
                $jumlah,
                $barang['harga'],
                $total
            ]);

            $stmt = $koneksi->prepare(
                "UPDATE barang SET stok = stok - ?
                 WHERE id_barang = ?"
            );
            $stmt->execute([$jumlah,$id]);

            $koneksi->commit();

            $hasil = [
                'barang' => $barang['nama_barang'],
                'jumlah' => $jumlah,
                'total' => $total,
                'bayar' => $bayar,
                'kembalian' => $kembalian
            ];

            $pesan = "Transaksi berhasil disimpan.";
        } catch (Exception $e) {
            if ($koneksi->inTransaction()) {
                $koneksi->rollBack();
            }
            $pesan = $e instanceof PDOException
                ? "Terjadi kesalahan database."
                : $e->getMessage();
        }
    }
}

$barangList = $koneksi->query(
    "SELECT * FROM barang WHERE stok > 0
     ORDER BY nama_barang"
)->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Transaksi Kasir</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
            font-family: "Segoe UI", Arial, sans-serif;
            background: linear-gradient(135deg, #ecfeff 0%, #eff6ff 40%, #fdf2f8 100%);
            color: #1f2937;
        }
        .page-shell {
            width: min(760px, 100%);
        }
        .card {
            background: rgba(255, 255, 255, 0.96);
            border: 1px solid rgba(15, 23, 42, 0.06);
            border-radius: 24px;
            box-shadow: 0 20px 45px rgba(15, 23, 42, 0.12);
            padding: 30px;
        }
        h2 {
            margin: 0 0 18px;
            color: #b91c1c;
            font-size: clamp(1.8rem, 2vw, 2.3rem);
        }
        .message {
            margin: 0 0 18px;
            padding: 12px 14px;
            border-radius: 10px;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1d4ed8;
            font-weight: 600;
        }
        form {
            display: grid;
            gap: 16px;
        }
        label {
            display: grid;
            gap: 8px;
            font-size: 0.96rem;
            font-weight: 700;
            color: #374151;
        }
        select,
        input,
        button {
            width: 100%;
            border: 1px solid #d1d5db;
            border-radius: 12px;
            padding: 12px 14px;
            font-size: 1rem;
            background: #fff;
            color: #111827;
        }
        select:focus,
        input:focus {
            outline: none;
            border-color: #60a5fa;
            box-shadow: 0 0 0 3px rgba(96, 165, 250, 0.2);
        }
        .primary-btn,
        .print-btn,
        .back-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: none;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 700;
            cursor: pointer;
            padding: 12px 18px;
        }
        .primary-btn {
            background: linear-gradient(135deg, #f59e0b, #d97706);
            color: white;
            box-shadow: 0 12px 24px rgba(245, 158, 11, 0.22);
        }
        .receipt {
            margin-top: 22px;
            background: linear-gradient(135deg, #f8fafc, #fef2f2);
            border: 1px solid #e5e7eb;
            border-radius: 18px;
            padding: 22px;
        }
        .receipt h3 {
            margin-top: 0;
            color: #111827;
        }
        .receipt p {
            margin: 10px 0;
            color: #374151;
            font-weight: 600;
        }
        .print-btn {
            margin-top: 10px;
            background: linear-gradient(135deg, #7c3aed, #6d28d9);
            color: white;
            box-shadow: 0 12px 24px rgba(124, 58, 237, 0.22);
        }
        .back-link {
            margin-top: 18px;
            display: inline-flex;
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            color: white;
            box-shadow: 0 12px 24px rgba(37, 99, 235, 0.2);
        }
    </style>
</head>
<body>
<div class="page-shell">
    <div class="card">
        <h2>Transaksi Kasir Minimarket</h2>
        <p class="message"><?= htmlspecialchars($pesan) ?></p>

        <form method="POST">
            <label>
                Pilih Barang
                <select name="id_barang" required>
                    <?php foreach ($barangList as $b): ?>
                        <option value="<?= (int)$b['id_barang'] ?>">
                            <?= htmlspecialchars($b['nama_barang']) ?>
                            - Rp <?= number_format($b['harga'],0,',','.') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label>
                Jumlah
                <input type="number" name="jumlah" min="1" required>
            </label>

            <label>
                Uang Pembayaran
                <input type="number" name="bayar" min="0" required>
            </label>

            <button class="primary-btn" type="submit">Proses Transaksi</button>
        </form>

        <?php if ($hasil): ?>
            <div class="receipt">
                <h3>Struk Pembayaran</h3>
                <p>Barang: <?= htmlspecialchars($hasil['barang']) ?></p>
                <p>Jumlah: <?= $hasil['jumlah'] ?></p>
                <p>Total: Rp <?= number_format($hasil['total'],0,',','.') ?></p>
                <p>Bayar: Rp <?= number_format($hasil['bayar'],0,',','.') ?></p>
                <p>Kembalian: Rp <?= number_format($hasil['kembalian'],0,',','.') ?></p>
                <button class="print-btn" onclick="window.print()">Cetak Struk</button>
            </div>
        <?php endif; ?>

        <a class="back-link" href="index.php">Kembali</a>
    </div>
</div>
</body>
</html>