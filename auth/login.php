<?php
require_once __DIR__ . '/../config/koneksi.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: ../pages/dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['nama'] = $user['nama'];

        header('Location: ../pages/dashboard.php');
        exit;
    }

    $error = 'Username atau password tidak sesuai.';
}

$notice = $_SESSION['flash']['message'] ?? '';
unset($_SESSION['flash']);
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk | STOCKFLOW</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="auth-page">
    <main class="auth-card">
        <div class="brand-mark" aria-hidden="true">I</div>
        <p class="eyebrow">INVENTORY MANAGEMENT</p>
        <h1>Selamat datang kembali</h1>
        <p class="muted">Masuk untuk melanjutkan pengelolaan inventaris.</p>

        <?php if ($notice): ?>
            <div class="alert success" role="status"><?= e($notice) ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert error" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post">
            <label for="username">Username</label>
            <input
                id="username"
                name="username"
                autocomplete="username"
                value="<?= e($_POST['username'] ?? '') ?>"
                required
            >

            <label for="password">Password</label>
            <input
                id="password"
                type="password"
                name="password"
                autocomplete="current-password"
                required
            >

            <button type="submit" class="btn primary full">
                Masuk ke Dashboard
            </button>
        </form>

        <p class="auth-switch">
            Belum punya akun?
            <a href="register.php">Daftar sekarang</a>
        </p>
    </main>
</body>
</html>
