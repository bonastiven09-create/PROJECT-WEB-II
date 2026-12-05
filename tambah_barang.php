<?php
require 'koneksi.php';

$pesan = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kode = trim($_POST['kode']);
    $nama = trim($_POST['nama']);
    $harga = filter_var($_POST['harga'], FILTER_VALIDATE_INT);
    $stok = filter_var($_POST['stok'], FILTER_VALIDATE_INT);

    if ($kode === '' || $nama === '' ||
        $harga === false || $harga < 0 ||
        $stok === false || $stok < 0) {
        $pesan = "Data barang tidak valid.";
    } else {
        try {
            $sql = "INSERT INTO barang
                    (kode_barang,nama_barang,harga,stok)
                    VALUES (?,?,?,?)";
            $stmt = $koneksi->prepare($sql);
            $stmt->execute([$kode,$nama,$harga,$stok]);
            $pesan = "Barang berhasil disimpan.";
        } catch (PDOException $e) {
            $pesan = "Gagal menyimpan. Periksa kode barang.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tambah Barang</title>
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
            background: linear-gradient(135deg, #fef3c7 0%, #dbeafe 45%, #fdf2f8 100%);
            color: #1f2937;
        }
        .page-shell {
            width: min(680px, 100%);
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
        input {
            width: 100%;
            border: 1px solid #d1d5db;
            border-radius: 12px;
            padding: 12px 14px;
            font-size: 1rem;
            background: #fff;
            color: #111827;
        }
        input:focus {
            outline: none;
            border-color: #60a5fa;
            box-shadow: 0 0 0 3px rgba(96, 165, 250, 0.2);
        }
        .primary-btn,
        .back-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: none;
            border-radius: 12px;
            padding: 12px 18px;
            text-decoration: none;
            font-weight: 700;
            cursor: pointer;
            background: linear-gradient(135deg, #129b44, #15803d);
            color: white;
            box-shadow: 0 12px 24px rgba(22, 163, 74, 0.2);
        }
        .back-link {
            margin-top: 18px;
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            box-shadow: 0 12px 24px rgba(37, 99, 235, 0.2);
        }
    </style>
</head>
<body>
<div class="page-shell">
    <div class="card">
        <h2>Tambah Barang Minimarket</h2>
        <p class="message"><?= htmlspecialchars($pesan) ?></p>

        <form method="POST">
            <label>
                Kode Barang
                <input name="kode" required>
            </label>

            <label>
                Nama Barang
                <input name="nama" required>
            </label>

            <label>
                Harga
                <input type="number" name="harga" min="0" required>
            </label>

            <label>
                Stok
                <input type="number" name="stok" min="0" required>
            </label>

            <button class="primary-btn" type="submit">Simpan Barang</button>
        </form>

        <a class="back-link" href="index.php">Kembali</a>
    </div>
</div>
</body>
</html>