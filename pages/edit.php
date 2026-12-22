<?php
require_once __DIR__ . '/../config/koneksi.php';
require_login();

$pageTitle = 'Edit Barang';

$idInput = $_GET['id'] ?? '';
$id = is_string($idInput) ? filter_var($idInput, FILTER_VALIDATE_INT) : false;

if ($id === false || $id < 1) {
    flash('Barang tidak ditemukan.', 'error');
    header('Location: barang.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM barang WHERE id = ?');
$stmt->execute([$id]);
$item = $stmt->fetch();

if (!$item) {
    flash('Barang tidak ditemukan.', 'error');
    header('Location: barang.php');
    exit;
}

$categories = $pdo->query(
    'SELECT id, nama_kategori FROM kategori ORDER BY nama_kategori'
)->fetchAll();

$error = '';
$kode = $item['kode_barang'];
$nama = $item['nama_barang'];
$kategoriId = (int) $item['kategori_id'];
$minimumInput = (string) $item['batas_minimum'];
$deskripsi = $item['deskripsi'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kodeInput = $_POST['kode_barang'] ?? '';
    $namaInput = $_POST['nama_barang'] ?? '';
    $kategoriInput = $_POST['kategori_id'] ?? '';
    $minimumValue = $_POST['batas_minimum'] ?? '';
    $deskripsiInput = $_POST['deskripsi'] ?? '';

    $kode = is_string($kodeInput) ? trim($kodeInput) : '';
    $nama = is_string($namaInput) ? trim($namaInput) : '';
    $kategoriId = is_string($kategoriInput) && ctype_digit($kategoriInput)
        ? (int) $kategoriInput
        : 0;
    $minimumInput = is_string($minimumValue) ? $minimumValue : '';
    $deskripsi = is_string($deskripsiInput) ? trim($deskripsiInput) : '';
    $minimumStock = filter_var($minimumInput, FILTER_VALIDATE_INT);

    $validKode = preg_match('/\A.{1,40}\z/us', $kode) === 1;
    $validNama = preg_match('/\A.{1,150}\z/us', $nama) === 1;
    $validKategori = $kategoriId > 0
        && in_array($kategoriId, array_map('intval', array_column($categories, 'id')), true);

    if (!$validKode || !$validNama || !$validKategori || $minimumStock === false || $minimumStock < 0) {
        $error = 'Periksa kembali kode, nama, kategori, dan batas minimum stok.';
    } else {
        $check = $pdo->prepare(
            'SELECT id FROM barang WHERE kode_barang = ? AND id <> ?'
        );
        $check->execute([$kode, $id]);

        if ($check->fetch()) {
            $error = 'Kode barang sudah digunakan.';
        }
    }

    $newImageName = null;
    $newImagePath = null;

    if ($error === '') {
        $upload = $_FILES['gambar'] ?? null;

        if ($upload !== null) {
            if (!is_array($upload) || !isset($upload['error'])) {
                $error = 'File gambar tidak dapat diproses.';
            } elseif ($upload['error'] !== UPLOAD_ERR_NO_FILE) {
                if ($upload['error'] !== UPLOAD_ERR_OK || !isset($upload['tmp_name']) || !is_string($upload['tmp_name']) || !is_uploaded_file($upload['tmp_name'])) {
                    $error = 'Upload gambar gagal. Silakan coba kembali.';
                } else {
                    $imageInfo = @getimagesize($upload['tmp_name']);
                    $imageMime = is_array($imageInfo) ? ($imageInfo['mime'] ?? '') : '';
                    $imageExtensions = [
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png',
                        'image/webp' => 'webp',
                    ];
                    $imageSize = filesize($upload['tmp_name']);

                    if (
                        !isset($imageExtensions[$imageMime])
                        || $imageSize === false
                        || $imageSize > 2 * 1024 * 1024
                    ) {
                        $error = 'Gambar harus JPG, PNG, atau WEBP dengan ukuran maksimal 2 MB.';
                    } else {
                        $newImageName = bin2hex(random_bytes(12)) . '.' . $imageExtensions[$imageMime];
                        $newImagePath = __DIR__ . '/../assets/uploads/' . $newImageName;

                        if (!move_uploaded_file($upload['tmp_name'], $newImagePath)) {
                            $error = 'Gambar gagal disimpan. Periksa izin folder upload.';
                            $newImageName = null;
                            $newImagePath = null;
                        }
                    }
                }
            }
        }
    }

    if ($error === '') {
        $imageName = $newImageName ?? $item['gambar'];
        $update = $pdo->prepare(
            'UPDATE barang
            SET kode_barang = ?, nama_barang = ?, kategori_id = ?,
                batas_minimum = ?, deskripsi = ?, gambar = ?
            WHERE id = ?'
        );

        try {
            $update->execute([
                $kode,
                $nama,
                $kategoriId,
                $minimumStock,
                $deskripsi,
                $imageName,
                $id,
            ]);
        } catch (PDOException $exception) {
            if (
                $newImagePath !== null
                && is_file($newImagePath)
                && !unlink($newImagePath)
            ) {
                error_log('STOCKFLOW could not remove uncommitted item image: ' . $newImagePath);
            }

            $isDuplicateCode = $exception->getCode() === '23000'
                && isset($exception->errorInfo[1])
                && (int) $exception->errorInfo[1] === 1062;

            if (!$isDuplicateCode) {
                throw $exception;
            }

            $error = 'Kode barang sudah digunakan.';
        }

        if ($error === '') {
            if (
                $newImageName !== null
                && !empty($item['gambar'])
            ) {
                $oldImagePath = __DIR__ . '/../assets/uploads/' . basename($item['gambar']);

                if (is_file($oldImagePath) && !unlink($oldImagePath)) {
                    error_log('STOCKFLOW could not remove replaced item image: ' . $oldImagePath);
                }
            }

            flash('Data barang berhasil diperbarui.');
            header('Location: barang.php');
            exit;
        }
    }
}

$selectedCategoryId = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? $kategoriId
    : (int) $item['kategori_id'];

require __DIR__ . '/_header.php';
?>
<section class="panel form-panel">
    <div class="panel-heading">
        <div>
            <h3>Perbarui informasi barang</h3>
            <p>Stok hanya dapat berubah melalui transaksi masuk atau keluar.</p>
        </div>
    </div>

    <?php if ($error !== ''): ?>
        <div class="alert error" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="form-grid">
        <div>
            <label for="kode_barang">Kode barang</label>
            <input
                id="kode_barang"
                name="kode_barang"
                maxlength="40"
                value="<?= e($kode) ?>"
                required
            >
        </div>

        <div>
            <label for="nama_barang">Nama barang</label>
            <input
                id="nama_barang"
                name="nama_barang"
                maxlength="150"
                value="<?= e($nama) ?>"
                required
            >
        </div>

        <div>
            <label for="kategori_id">Kategori</label>
            <select id="kategori_id" name="kategori_id" required>
                <option value="" <?= $selectedCategoryId < 1 ? 'selected' : '' ?>>
                    Pilih kategori
                </option>
                <?php foreach ($categories as $category): ?>
                    <option
                        value="<?= (int) $category['id'] ?>"
                        <?= $selectedCategoryId === (int) $category['id'] ? 'selected' : '' ?>
                    >
                        <?= e($category['nama_kategori']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label for="batas_minimum">Batas minimum stok</label>
            <input
                id="batas_minimum"
                type="number"
                min="0"
                name="batas_minimum"
                value="<?= e($minimumInput) ?>"
                required
            >
        </div>

        <div class="full-field">
            <label for="gambar">Foto barang</label>
            <?php if (!empty($item['gambar'])): ?>
                <img
                    class="preview-image"
                    src="../assets/uploads/<?= e(basename($item['gambar'])) ?>"
                    alt="<?= e('Foto ' . $item['nama_barang']) ?>"
                >
            <?php endif; ?>
            <input
                id="gambar"
                type="file"
                name="gambar"
                accept=".jpg,.jpeg,.png,.webp"
            >
        </div>

        <div class="full-field">
            <label for="deskripsi">Deskripsi</label>
            <textarea id="deskripsi" name="deskripsi" rows="4"><?= e($deskripsi) ?></textarea>
        </div>

        <div class="form-buttons">
            <a class="btn secondary" href="barang.php">Batal</a>
            <button type="submit" class="btn primary">Simpan Perubahan</button>
        </div>
    </form>
</section>
<?php require __DIR__ . '/_footer.php'; ?>
