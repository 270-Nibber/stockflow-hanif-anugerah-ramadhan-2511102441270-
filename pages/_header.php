<?php
require_once __DIR__ . '/../config/koneksi.php';
require_login();

$pageTitle = $pageTitle ?? 'Dashboard';
$current   = basename($_SERVER['PHP_SELF']);
$userName  = $_SESSION['nama'] ?? $_SESSION['username'] ?? 'Pengguna';
$userInitial = strtoupper(substr((string) $userName, 0, 1));

$flashData = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$flashMessage = is_array($flashData) ? ($flashData['message'] ?? '') : '';
$flashType = is_array($flashData) ? ($flashData['type'] ?? 'success') : 'success';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | STOCKFLOW</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <a class="brand" href="dashboard.php">
            <span class="brand-mark small">I</span>
            <span>STOCKFLOW<small>Inventory system</small></span>
        </a>

        <div class="nav-label">MENU UTAMA</div>
        <nav aria-label="Navigasi utama">
            <a class="<?= $current === 'dashboard.php' ? 'active' : '' ?>" href="dashboard.php">
                ▦ <span>Dashboard</span>
            </a>
            <a class="<?= in_array($current, ['barang.php', 'tambah.php', 'edit.php'], true) ? 'active' : '' ?>" href="barang.php">
                ▤ <span>Data Barang</span>
            </a>
            <a class="<?= $current === 'kategori.php' ? 'active' : '' ?>" href="kategori.php">
                ▧ <span>Kategori</span>
            </a>
            <a class="<?= $current === 'transaksi.php' ? 'active' : '' ?>" href="transaksi.php">
                ⇄ <span>Stok Masuk / Keluar</span>
            </a>
            <a class="<?= $current === 'riwayat.php' ? 'active' : '' ?>" href="riwayat.php">
                ◷ <span>Riwayat Transaksi</span>
            </a>
        </nav>

        <div class="sidebar-bottom">
            <div class="user-mini">
                <div class="avatar"><?= e($userInitial) ?></div>
                <div>
                    <strong><?= e($userName) ?></strong>
                    <small>Pengelola inventaris</small>
                </div>
            </div>
            <a class="logout" href="../auth/logout.php">↪ Keluar</a>
        </div>
    </aside>

    <main class="main-area">
        <header class="topbar">
            <div>
                <span class="eyebrow">WORKSPACE / STOCKFLOW</span>
                <h1><?= e($pageTitle) ?></h1>
            </div>
            <div class="top-user">Halo, <strong><?= e($userName) ?></strong></div>
        </header>

        <section class="content">
        <?php if ($flashMessage !== ''): ?>
            <div class="alert <?= e($flashType) ?>" role="alert">
                <?= e($flashMessage) ?>
            </div>
        <?php endif; ?>
