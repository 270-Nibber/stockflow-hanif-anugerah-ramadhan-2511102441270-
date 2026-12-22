<?php
require_once __DIR__ . '/../config/koneksi.php';
require_login();

$pageTitle = 'Kategori Barang';
$error = '';
$namaKategori = '';

if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token']) || $_SESSION['csrf_token'] === '') {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($submittedToken)
        || !hash_equals($csrfToken, $submittedToken)
    ) {
        flash('Sesi formulir tidak valid. Silakan coba kembali.', 'error');
        header('Location: kategori.php');
        exit;
    }

    if (isset($_POST['hapus_id'])) {
        $idInput = $_POST['hapus_id'];
        $id = is_string($idInput) ? filter_var($idInput, FILTER_VALIDATE_INT) : false;

        if ($id === false || $id < 1) {
            flash('Kategori tidak ditemukan.', 'error');
            header('Location: kategori.php');
            exit;
        }

        $categoryCheck = $pdo->prepare('SELECT id FROM kategori WHERE id = ?');
        $categoryCheck->execute([$id]);

        if (!$categoryCheck->fetch()) {
            flash('Kategori tidak ditemukan.', 'error');
            header('Location: kategori.php');
            exit;
        }

        $itemCount = $pdo->prepare(
            'SELECT COUNT(*) FROM barang WHERE kategori_id = ?'
        );
        $itemCount->execute([$id]);

        if ((int) $itemCount->fetchColumn() > 0) {
            flash('Kategori masih digunakan oleh barang.', 'error');
            header('Location: kategori.php');
            exit;
        }

        try {
            $delete = $pdo->prepare('DELETE FROM kategori WHERE id = ?');
            $delete->execute([$id]);
        } catch (PDOException $exception) {
            $isReferencedByItem = $exception->getCode() === '23000'
                && isset($exception->errorInfo[1])
                && (int) $exception->errorInfo[1] === 1451;

            if (!$isReferencedByItem) {
                throw $exception;
            }

            flash('Kategori masih digunakan oleh barang.', 'error');
            header('Location: kategori.php');
            exit;
        }

        flash(
            $delete->rowCount() > 0
                ? 'Kategori berhasil dihapus.'
                : 'Kategori tidak ditemukan.',
            $delete->rowCount() > 0 ? 'success' : 'error'
        );
        header('Location: kategori.php');
        exit;
    }

    $namaInput = $_POST['nama_kategori'] ?? '';
    $namaKategori = is_string($namaInput) ? trim($namaInput) : '';

    if (preg_match('/\A.{1,100}\z/us', $namaKategori) !== 1) {
        $error = 'Nama kategori wajib diisi dan maksimal 100 karakter.';
    } else {
        $insert = $pdo->prepare('INSERT INTO kategori (nama_kategori) VALUES (?)');

        try {
            $insert->execute([$namaKategori]);
            flash('Kategori berhasil ditambahkan.');
            header('Location: kategori.php');
            exit;
        } catch (PDOException $exception) {
            $isDuplicateName = $exception->getCode() === '23000'
                && isset($exception->errorInfo[1])
                && (int) $exception->errorInfo[1] === 1062;

            if (!$isDuplicateName) {
                throw $exception;
            }

            $error = 'Nama kategori sudah tersedia.';
        }
    }
}

$items = $pdo->query(
    'SELECT k.id, k.nama_kategori, COUNT(b.id) AS jumlah_barang
    FROM kategori k
    LEFT JOIN barang b ON b.kategori_id = k.id
    GROUP BY k.id, k.nama_kategori
    ORDER BY k.nama_kategori'
)->fetchAll();

require __DIR__ . '/_header.php';
?>
<div class="two-col category-layout">
    <section class="panel form-panel">
        <div class="panel-heading">
            <div>
                <h3>Tambah kategori</h3>
                <p>Kelompokkan barang agar mudah ditemukan.</p>
            </div>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert error" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <label for="nama_kategori">Nama kategori</label>
            <input
                id="nama_kategori"
                name="nama_kategori"
                maxlength="100"
                placeholder="Contoh: Elektronik"
                value="<?= e($namaKategori) ?>"
                required
            >
            <button type="submit" class="btn primary full">＋ Simpan Kategori</button>
        </form>
    </section>

    <section class="panel">
        <div class="panel-heading">
            <div>
                <h3>Daftar kategori</h3>
                <p><?= count($items) ?> kategori terdaftar</p>
            </div>
        </div>

        <?php if (!$items): ?>
            <p class="empty">Belum ada kategori.</p>
        <?php else: ?>
            <?php foreach ($items as $item): ?>
                <div class="category-row">
                    <div>
                        <strong><?= e($item['nama_kategori']) ?></strong>
                        <small><?= (int) $item['jumlah_barang'] ?> barang</small>
                    </div>
                    <form
                        class="category-delete-form"
                        method="post"
                        onsubmit="return confirm('Hapus kategori ini?')"
                    >
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="hapus_id" value="<?= (int) $item['id'] ?>">
                        <button type="submit" class="danger-link">Hapus</button>
                    </form>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/_footer.php'; ?>
