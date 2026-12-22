<?php
require_once __DIR__ . '/../config/koneksi.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: ../pages/dashboard.php');
    exit;
}

$error = '';
$nama = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $namaInput = $_POST['nama'] ?? '';
    $usernameInput = $_POST['username'] ?? '';
    $passwordInput = $_POST['password'] ?? '';

    $nama = is_string($namaInput) ? trim($namaInput) : '';
    $username = is_string($usernameInput) ? trim($usernameInput) : '';
    $password = is_string($passwordInput) ? $passwordInput : '';

    $validNama = preg_match('/\A.{1,100}\z/us', $nama) === 1;
    $validUsername = preg_match('/\A.{1,50}\z/us', $username) === 1;
    $validPassword = preg_match('/\A.{6,}\z/us', $password) === 1;

    if (!$validNama || !$validUsername || !$validPassword) {
        $error = 'Nama wajib 1–100 karakter, username 1–50 karakter, dan password minimal 6 karakter.';
    } else {
        $stmt = $pdo->prepare(
            'INSERT INTO users (nama, username, password) VALUES (?, ?, ?)'
        );

        try {
            $stmt->execute([
                $nama,
                $username,
                password_hash($password, PASSWORD_DEFAULT),
            ]);

            flash('Akun berhasil dibuat. Silakan masuk.');
            header('Location: login.php');
            exit;
        } catch (PDOException $exception) {
            $isDuplicateUsername = $exception->getCode() === '23000'
                && isset($exception->errorInfo[1])
                && (int) $exception->errorInfo[1] === 1062;

            if (!$isDuplicateUsername) {
                throw $exception;
            }

            $error = 'Username sudah digunakan.';
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar | STOCKFLOW</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="auth-page">
    <main class="auth-card">
        <div class="brand-mark" aria-hidden="true">I</div>
        <p class="eyebrow">INVENTORY MANAGEMENT</p>
        <h1>Buat akun STOCKFLOW</h1>
        <p class="muted">Daftar untuk mulai mengelola inventaris.</p>

        <?php if ($error !== ''): ?>
            <div class="alert error" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post">
            <label for="nama">Nama lengkap</label>
            <input
                id="nama"
                name="nama"
                maxlength="100"
                autocomplete="name"
                value="<?= e($nama) ?>"
                required
            >

            <label for="username">Username</label>
            <input
                id="username"
                name="username"
                maxlength="50"
                autocomplete="username"
                value="<?= e($username) ?>"
                required
            >

            <label for="password">Password</label>
            <input
                id="password"
                type="password"
                name="password"
                minlength="6"
                autocomplete="new-password"
                required
            >

            <button type="submit" class="btn primary full">Daftar</button>
        </form>

        <p class="auth-switch">
            Sudah punya akun?
            <a href="login.php">Masuk</a>
        </p>
    </main>
</body>
</html>
