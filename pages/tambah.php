<?php
require_once __DIR__ . '/../config/koneksi.php';
require_login();

$pageTitle = 'Tambah Barang';
$categories = $pdo->query(
    'SELECT id, nama_kategori FROM kategori ORDER BY nama_kategori'
)->fetchAll();

if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token']) || $_SESSION['csrf_token'] === '') {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

$error = '';
$kode = '';
$nama = '';
$kategoriId = 0;
$stokInput = '0';
$minimumInput = '5';
$deskripsi = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($submittedToken)
        || !hash_equals($csrfToken, $submittedToken)
    ) {
        flash('Sesi formulir tidak valid. Silakan coba kembali.', 'error');
        header('Location: tambah.php');
        exit;
    }

    $kodeInput = $_POST['kode_barang'] ?? '';
    $namaInput = $_POST['nama_barang'] ?? '';
    $categoryInput = $_POST['kategori_id'] ?? '';
    $stockValue = $_POST['stok'] ?? '';
    $minimumValue = $_POST['batas_minimum'] ?? '';
    $descriptionInput = $_POST['deskripsi'] ?? '';

    $kode = is_string($kodeInput) ? trim($kodeInput) : '';
    $nama = is_string($namaInput) ? trim($namaInput) : '';
    $kategoriId = is_string($categoryInput) && ctype_digit($categoryInput)
        ? (int) $categoryInput
        : 0;
    $stokInput = is_string($stockValue) ? $stockValue : '';
    $minimumInput = is_string($minimumValue) ? $minimumValue : '';
    $deskripsi = is_string($descriptionInput) ? trim($descriptionInput) : '';

    $stok = filter_var($stokInput, FILTER_VALIDATE_INT);
    $minimumStock = filter_var($minimumInput, FILTER_VALIDATE_INT);
    $validKode = preg_match('/\A.{1,40}\z/us', $kode) === 1;
    $validNama = preg_match('/\A.{1,150}\z/us', $nama) === 1;
    $validKategori = $kategoriId > 0
        && in_array($kategoriId, array_map('intval', array_column($categories, 'id')), true);

    if (
        !$validKode
        || !$validNama
        || !$validKategori
        || $stok === false
        || $stok < 0
        || $minimumStock === false
        || $minimumStock < 0
    ) {
        $error = 'Periksa kembali kode, nama, kategori, stok, dan batas minimum stok.';
    } else {
        $codeCheck = $pdo->prepare(
            'SELECT id FROM barang WHERE kode_barang = ?'
        );
        $codeCheck->execute([$kode]);

        if ($codeCheck->fetch()) {
            $error = 'Kode barang sudah digunakan.';
        }
    }

    $gambar = null;
    $imagePath = null;

    if ($error === '') {
        $upload = $_FILES['gambar'] ?? null;

        if ($upload !== null) {
            if (!is_array($upload) || !isset($upload['error'])) {
                $error = 'File gambar tidak dapat diproses.';
            } elseif ($upload['error'] !== UPLOAD_ERR_NO_FILE) {
                if (
                    $upload['error'] !== UPLOAD_ERR_OK
                    || !isset($upload['tmp_name'])
                    || !is_string($upload['tmp_name'])
                    || !is_uploaded_file($upload['tmp_name'])
                ) {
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
                        $gambar = bin2hex(random_bytes(12)) . '.' . $imageExtensions[$imageMime];
                        $imagePath = __DIR__ . '/../assets/uploads/' . $gambar;

                        if (!move_uploaded_file($upload['tmp_name'], $imagePath)) {
                            $error = 'Gambar gagal disimpan. Periksa izin folder upload.';
                            $gambar = null;
                            $imagePath = null;
                        }
                    }
                }
            }
        }
    }

    if ($error === '') {
        $insert = $pdo->prepare(
            'INSERT INTO barang
                (kode_barang, nama_barang, kategori_id, stok, batas_minimum, deskripsi, gambar)
            VALUES (?, ?, ?, ?, ?, ?, ?)'
        );

        try {
            $insert->execute([
                $kode,
                $nama,
                $kategoriId,
                $stok,
                $minimumStock,
                $deskripsi,
                $gambar,
            ]);
        } catch (PDOException $exception) {
            if (
                $imagePath !== null
                && is_file($imagePath)
                && !unlink($imagePath)
            ) {
                error_log('STOCKFLOW could not remove uncommitted item image: ' . $imagePath);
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
            flash('Barang berhasil ditambahkan.');
            header('Location: barang.php');
            exit;
        }
    }
}

require __DIR__ . '/_header.php';
?>
<section class="panel form-panel">
    <div class="panel-heading">
        <div>
            <h3>Informasi barang</h3>
            <p>Masukkan identitas dan jumlah stok awal barang.</p>
        </div>
    </div>

    <?php if ($error !== ''): ?>
        <div class="alert error" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="form-grid">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

        <div>
            <label for="kode_barang">Kode barang</label>
            <input
                id="kode_barang"
                name="kode_barang"
                maxlength="40"
                value="<?= e($kode) ?>"
                placeholder="Contoh: INV-001"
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
                placeholder="Nama barang"
                required
            >
        </div>

        <div>
            <label for="kategori_id">Kategori</label>
            <select id="kategori_id" name="kategori_id" required>
                <option value="">Pilih kategori</option>
                <?php foreach ($categories as $category): ?>
                    <option
                        value="<?= (int) $category['id'] ?>"
                        <?= $kategoriId === (int) $category['id'] ? 'selected' : '' ?>
                    >
                        <?= e($category['nama_kategori']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label for="stok">Stok awal</label>
            <input
                id="stok"
                type="number"
                min="0"
                name="stok"
                value="<?= e($stokInput) ?>"
                required
            >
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

        <div>
            <label for="gambar">Foto barang (maks. 2 MB)</label>
            <input
                id="gambar"
                type="file"
                name="gambar"
                accept=".jpg,.jpeg,.png,.webp"
            >
        </div>

        <div class="full-field">
            <label for="deskripsi">Deskripsi</label>
            <textarea
                id="deskripsi"
                name="deskripsi"
                rows="4"
                placeholder="Keterangan tambahan barang..."
            ><?= e($deskripsi) ?></textarea>
        </div>

        <div class="form-buttons">
            <a class="btn secondary" href="barang.php">Batal</a>
            <button type="submit" class="btn primary">Simpan Barang</button>
        </div>
    </form>
</section>
<?php require __DIR__ . '/_footer.php'; ?>
