<?php
session_start();
require_once __DIR__ . '/helpers.php';

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $error = 'Sesi form kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');

        if ($username !== '' && $password !== '') {
            $conn = getConnection();
            $stmt = $conn->prepare('SELECT id, username, password, nama_lengkap, role FROM users WHERE username = ? LIMIT 1');
            $stmt->bind_param('s', $username);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();
            $stmt->close();
            $conn->close();

            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
                $_SESSION['role'] = $user['role'];

                header('Location: dashboard.php');
                exit;
            }

            $error = 'Username atau password salah.';
        } else {
            $error = 'Username dan password wajib diisi.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="login-page">
    <div class="login-box">
        <h1><?= e(APP_NAME) ?></h1>
        <p>Masuk untuk mengelola data karyawan dan gaji</p>

        <?php if ($error !== ''): ?>
            <div class="alert error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" autocomplete="off">
            <?= csrfField() ?>
            <div class="mb-1">
                <label for="username">Username</label>
                <input id="username" name="username" type="text" value="admin" required>
            </div>

            <div class="mb-1">
                <label for="password">Password</label>
                <input id="password" name="password" type="password" value="admin123" required>
            </div>

            <button type="submit" class="block">Masuk</button>
        </form>

        <div class="mt-2">
            <small>Demo login: username <strong>admin</strong> password <strong>admin123</strong></small>
        </div>
    </div>
</body>
</html>
