<?php
require 'koneksi.php';

$query = $koneksi->query(
    "SELECT * FROM barang ORDER BY id_barang DESC"
);
$barang = $query->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Kasir Minimarket</title>
<style>
* { box-sizing: border-box; }
body {
    font-family: "Segoe UI", Arial, sans-serif;
    margin: 0;
    min-height: 100vh;
    background: linear-gradient(135deg, #fff7ed 0%, #eff6ff 48%, #fdf2f8 100%);
    color: #1f2937;
    padding: 40px 20px;
}
.page-shell {
    max-width: 1100px;
    margin: 0 auto;
}
.card {
    background: rgba(255, 255, 255, 0.96);
    border: 1px solid rgba(15, 23, 42, 0.06);
    border-radius: 28px;
    box-shadow: 0 18px 45px rgba(15, 23, 42, 0.12);
    padding: 32px;
}
.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    margin-bottom: 24px;
    flex-wrap: wrap;
}
h2 {
    margin: 0;
    color: #b91c1c;
    font-size: clamp(1.8rem, 2vw, 2.5rem);
    letter-spacing: 0.5px;
}
.header-badge {
    background: #fff1f2;
    border: 1px solid #fecdd3;
    color: #be123c;
    padding: 8px 14px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1px;
}
.nav {
    display: flex;
    gap: 14px;
    margin-bottom: 26px;
    flex-wrap: wrap;
}
.nav a,
.primary-btn,
.back-link {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #2563eb, #1d4ed8);
    color: white;
    text-decoration: none;
    font-weight: 700;
    padding: 12px 18px;
    border-radius: 12px;
    box-shadow: 0 12px 24px rgba(37, 99, 235, 0.2);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.nav a:hover,
.primary-btn:hover,
.back-link:hover {
    transform: translateY(-1px);
    box-shadow: 0 14px 24px rgba(37, 99, 235, 0.24);
}
.table-wrap {
    overflow: hidden;
    border-radius: 18px;
    border: 1px solid #e5e7eb;
    background: #fff;
}
table {
    width: 100%;
    border-collapse: collapse;
}
th {
    background: linear-gradient(135deg, #dc2626, #b91c1c);
    color: white;
    font-size: 13px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
th, td {
    padding: 16px 14px;
    border-bottom: 1px solid #e5e7eb;
    text-align: left;
}
tr:nth-child(even) td {
    background: #fafafa;
}
tr:hover td {
    background: #fff5f5;
}
</style>
</head>
<body>
<div class="page-shell">
    <div class="card">
        <div class="header">
            <h2>Sistem Kasir Minimarket</h2>
            <div class="header-badge">Dashboard</div>
        </div>

        <div class="nav">
            <a href="tambah_barang.php">Tambah Barang</a>
            <a href="transaksi.php">Transaksi Kasir</a>
        </div>

        <div class="table-wrap">
            <table>
                <tr>
                    <th>Kode</th>
                    <th>Nama Barang</th>
                    <th>Harga</th>
                    <th>Stok</th>
                </tr>

                <?php foreach ($barang as $b): ?>
                <tr>
                    <td><?= htmlspecialchars($b['kode_barang']) ?></td>
                    <td><?= htmlspecialchars($b['nama_barang']) ?></td>
                    <td>Rp <?= number_format($b['harga'],0,',','.') ?></td>
                    <td><?= (int)$b['stok'] ?></td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>
</div>
</body>
</html>