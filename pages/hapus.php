<?php
require_once __DIR__ . '/../config/koneksi.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    flash('Permintaan penghapusan tidak valid.', 'error');
    header('Location: barang.php');
    exit;
}

$submittedToken = $_POST['csrf_token'] ?? '';
$sessionToken = $_SESSION['csrf_token'] ?? '';

if (
    !is_string($submittedToken)
    || !is_string($sessionToken)
    || $sessionToken === ''
    || !hash_equals($sessionToken, $submittedToken)
) {
    flash('Sesi formulir tidak valid. Silakan coba kembali.', 'error');
    header('Location: barang.php');
    exit;
}

$idInput = $_POST['id'] ?? '';
$id = is_string($idInput) ? filter_var($idInput, FILTER_VALIDATE_INT) : false;

if ($id === false || $id < 1) {
    flash('Barang tidak ditemukan.', 'error');
    header('Location: barang.php');
    exit;
}

$stmt = $pdo->prepare('SELECT gambar FROM barang WHERE id = ?');
$stmt->execute([$id]);
$item = $stmt->fetch();

if (!$item) {
    flash('Barang tidak ditemukan.', 'error');
    header('Location: barang.php');
    exit;
}

$transactionCount = $pdo->prepare(
    'SELECT COUNT(*) FROM transaksi WHERE barang_id = ?'
);
$transactionCount->execute([$id]);

if ((int) $transactionCount->fetchColumn() > 0) {
    flash('Barang memiliki riwayat transaksi sehingga tidak dapat dihapus.', 'error');
    header('Location: barang.php');
    exit;
}

try {
    $delete = $pdo->prepare('DELETE FROM barang WHERE id = ?');
    $delete->execute([$id]);
} catch (PDOException $exception) {
    $isReferencedByTransaction = $exception->getCode() === '23000'
        && isset($exception->errorInfo[1])
        && (int) $exception->errorInfo[1] === 1451;

    if (!$isReferencedByTransaction) {
        throw $exception;
    }

    flash('Barang memiliki riwayat transaksi sehingga tidak dapat dihapus.', 'error');
    header('Location: barang.php');
    exit;
}

if ($delete->rowCount() === 0) {
    flash('Barang tidak ditemukan.', 'error');
    header('Location: barang.php');
    exit;
}

if (!empty($item['gambar'])) {
    $imagePath = __DIR__ . '/../assets/uploads/' . basename($item['gambar']);

    if (is_file($imagePath) && !unlink($imagePath)) {
        error_log('STOCKFLOW could not remove deleted item image: ' . $imagePath);
    }
}

flash('Barang berhasil dihapus.');
header('Location: barang.php');
exit;
