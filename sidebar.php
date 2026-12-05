<aside class="sidebar">
    <nav>
        <a class="<?= $currentPage === 'dashboard.php' ? 'active' : '' ?>" href="dashboard.php">Dashboard</a>
        <a class="<?= $currentPage === 'karyawan.php' ? 'active' : '' ?>" href="karyawan.php">Data Karyawan</a>
        <a class="<?= $currentPage === 'jabatan.php' ? 'active' : '' ?>" href="jabatan.php">Jabatan</a>
        <a class="<?= $currentPage === 'absensi.php' ? 'active' : '' ?>" href="absensi.php">Absensi &amp; Lembur</a>
        <a class="<?= $currentPage === 'gaji.php' ? 'active' : '' ?>" href="gaji.php">Penggajian</a>
        <a class="<?= $currentPage === 'slip-gaji.php' ? 'active' : '' ?>" href="slip-gaji.php">Slip Gaji</a>
        <a class="<?= $currentPage === 'riwayat.php' ? 'active' : '' ?>" href="riwayat.php">Riwayat Penggajian</a>
        <a class="<?= $currentPage === 'laporan.php' ? 'active' : '' ?>" href="laporan.php">Laporan Bulanan</a>
        <a href="logout.php">Keluar</a>
    </nav>
</aside>
