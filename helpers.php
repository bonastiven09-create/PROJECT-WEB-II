<?php
require_once __DIR__ . '/db.php';

/* ---------- Dasar ---------- */

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function requireLogin(): void
{
    if (!isset($_SESSION['user_id'])) {
        header('Location: index.php');
        exit;
    }
}

function getCurrentUser(): ?array
{
    if (!isset($_SESSION['user_id'])) {
        return null;
    }

    $conn = getConnection();
    $stmt = $conn->prepare('SELECT id, username, nama_lengkap, role FROM users WHERE id = ?');
    $stmt->bind_param('i', $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    $conn->close();

    return $user;
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/* ---------- Format ---------- */

function formatCurrency(float $value): string
{
    return 'Rp ' . number_format($value, 0, ',', '.');
}

function formatDateTime(?string $value): string
{
    $time = $value ? strtotime($value) : false;

    return $time ? date('d-m-Y H:i', $time) : '-';
}

function formatDate(?string $value): string
{
    $time = $value ? strtotime($value) : false;

    return $time ? date('d-m-Y', $time) : '-';
}

function monthName(int $month): string
{
    $months = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    return $months[$month] ?? 'Bulan ' . $month;
}

/* ---------- Pesan flash (tampil sekali setelah redirect) ---------- */

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function pullFlash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    return $flash;
}

/* ---------- Perlindungan CSRF ---------- */

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function verifyCsrf(): bool
{
    $token = $_POST['csrf_token'] ?? '';

    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

/** Tolak semua request POST yang tokennya tidak cocok. */
function requireCsrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verifyCsrf()) {
        http_response_code(403);
        exit('Token keamanan (CSRF) tidak valid. Muat ulang halaman lalu coba lagi.');
    }
}

/* ---------- Periode (bulan & tahun) ---------- */

function requestPeriod(): array
{
    $bulan = (int) ($_POST['bulan'] ?? $_GET['bulan'] ?? date('n'));
    $tahun = (int) ($_POST['tahun'] ?? $_GET['tahun'] ?? date('Y'));

    if ($bulan < 1 || $bulan > 12) {
        $bulan = (int) date('n');
    }

    if ($tahun < 2000 || $tahun > 2100) {
        $tahun = (int) date('Y');
    }

    return [$bulan, $tahun];
}

/** Rentang tanggal [awal, akhir) untuk satu bulan. */
function periodRange(int $bulan, int $tahun): array
{
    $start = sprintf('%04d-%02d-01', $tahun, $bulan);
    $end = date('Y-m-d', strtotime($start . ' +1 month'));

    return [$start, $end];
}

/** Dua dropdown (Bulan & Tahun) untuk form filter/generate. */
function periodSelects(int $bulan, int $tahun): string
{
    $html = '<div><label for="bulan">Bulan</label><select id="bulan" name="bulan">';

    for ($i = 1; $i <= 12; $i++) {
        $html .= '<option value="' . $i . '"' . ($i === $bulan ? ' selected' : '') . '>' . e(monthName($i)) . '</option>';
    }

    $html .= '</select></div><div><label for="tahun">Tahun</label><select id="tahun" name="tahun">';

    for ($y = (int) date('Y') - 2; $y <= (int) date('Y') + 2; $y++) {
        $html .= '<option value="' . $y . '"' . ($y === $tahun ? ' selected' : '') . '>' . $y . '</option>';
    }

    return $html . '</select></div>';
}

/* ---------- Master jabatan ---------- */

/** Semua jabatan beserta nilai gaji defaultnya, diurutkan berdasarkan nama. */
function getPositions(mysqli $conn): array
{
    $result = $conn->query('SELECT * FROM positions ORDER BY nama_jabatan ASC');

    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

/* ---------- Absensi & perhitungan gaji ---------- */

/**
 * Rekap absensi satu karyawan dalam satu periode.
 * 'hari_potong' = jumlah hari yang statusnya termasuk POTONG_STATUS_ABSENSI (default: Alpa).
 */
function getAttendanceSummary(mysqli $conn, int $employeeId, int $bulan, int $tahun): array
{
    [$start, $end] = periodRange($bulan, $tahun);

    $stmt = $conn->prepare(
        'SELECT status, COUNT(*) AS jumlah, COALESCE(SUM(lembur_jam), 0) AS lembur
         FROM attendance
         WHERE employee_id = ? AND tanggal >= ? AND tanggal < ?
         GROUP BY status'
    );
    $stmt->bind_param('iss', $employeeId, $start, $end);
    $stmt->execute();
    $result = $stmt->get_result();

    $ringkasan = ['Hadir' => 0, 'Izin' => 0, 'Sakit' => 0, 'Alpa' => 0];
    $hariPotong = 0;
    $lembur = 0.0;

    while ($row = $result->fetch_assoc()) {
        $ringkasan[$row['status']] = (int) $row['jumlah'];
        $lembur += (float) $row['lembur'];

        if (in_array($row['status'], POTONG_STATUS_ABSENSI, true)) {
            $hariPotong += (int) $row['jumlah'];
        }
    }

    $stmt->close();

    return [
        'hadir' => $ringkasan['Hadir'],
        'izin' => $ringkasan['Izin'],
        'sakit' => $ringkasan['Sakit'],
        'alpa' => $ringkasan['Alpa'],
        'hari_potong' => $hariPotong,
        'lembur' => $lembur,
    ];
}

/**
 * Hitung semua komponen gaji satu karyawan untuk satu periode.
 *  - uang lembur    = jam lembur x (gaji pokok / LEMBUR_DIVISOR x LEMBUR_PENGALI)
 *  - potongan absen = hari dipotong x (gaji pokok / HARI_KERJA_SEBULAN)
 *  - total          = pokok + tunjangan + bonus + lembur - potongan - potongan absen
 */
function hitungKomponenGaji(array $employee, array $absensi): array
{
    $pokok = (float) $employee['gaji_pokok'];
    $tunjangan = (float) $employee['tunjangan'];
    $bonus = (float) $employee['bonus'];
    $potongan = (float) $employee['potongan'];

    $jamLembur = (float) $absensi['lembur'];
    $hariPotong = (int) $absensi['hari_potong'];

    $uangLembur = round(($pokok / LEMBUR_DIVISOR) * LEMBUR_PENGALI * $jamLembur);
    $potonganAbsen = POTONGAN_ALPA_AKTIF ? round(($pokok / HARI_KERJA_SEBULAN) * $hariPotong) : 0.0;

    $total = max(0.0, $pokok + $tunjangan + $bonus + $uangLembur - $potongan - $potonganAbsen);

    return [
        'gaji_pokok' => $pokok,
        'tunjangan' => $tunjangan,
        'bonus' => $bonus,
        'lembur_jam' => $jamLembur,
        'uang_lembur' => $uangLembur,
        'potongan' => $potongan,
        'hari_alpa' => $hariPotong,
        'potongan_absen' => $potonganAbsen,
        'total_gaji' => $total,
    ];
}