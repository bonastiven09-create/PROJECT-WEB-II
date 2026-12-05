<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../helpers.php';
requireLogin();
$user = getCurrentUser();
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= APP_NAME ?></title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <header class="topbar">
        <div class="container topbar-inner">
            <div class="brand"><?= APP_NAME ?></div>
            <div class="user-badge">Halo, <?= htmlspecialchars($user['nama_lengkap'] ?? 'Admin') ?></div>
        </div>
    </header>

    <div class="layout container">
        <?php include __DIR__ . '/sidebar.php'; ?>
        <main class="content">
