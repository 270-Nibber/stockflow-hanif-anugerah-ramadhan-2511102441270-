<?php
require_once __DIR__ . '/../config/koneksi.php';
require_login();

$pageTitle = 'Transaksi Stok';
$error = '';

$items = $pdo->query(
    'SELECT id, kode_barang, nama_barang, stok
    FROM barang
    ORDER BY nama_barang'
)->fetchAll();

if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token']) || $_SESSION['csrf_token'] === '') {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

$selectedItemId = 0;
$jenis = '';
$jumlahInput = '';
$catatan = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($submittedToken)
        || !hash_equals($csrfToken, $submittedToken)
    ) {
        $error = 'Sesi formulir tidak valid. Muat ulang halaman dan coba kembali.';
    } else {
        $itemInput = $_POST['barang_id'] ?? '';
        $typeInput = $_POST['jenis'] ?? '';
        $quantityValue = $_POST['jumlah'] ?? '';
        $noteInput = $_POST['catatan'] ?? '';

        $selectedItemId = is_string($itemInput) && ctype_digit($itemInput)
            ? (int) $itemInput
            : 0;
        $jenis = is_string($typeInput) && in_array($typeInput, ['masuk', 'keluar'], true)
            ? $typeInput
            : '';
        $jumlahInput = is_string($quantityValue) ? $quantityValue : '';
        $catatan = is_string($noteInput) ? trim($noteInput) : '';
        $jumlah = filter_var($jumlahInput, FILTER_VALIDATE_INT);
        $validNote = preg_match('/\A.{0,255}\z/us', $catatan) === 1;

        if (
            $selectedItemId < 1
            || $jenis === ''
            || $jumlah === false
            || $jumlah < 1
            || $jumlah > 2147483647
            || !$validNote
        ) {
            $error = 'Periksa kembali barang, jenis transaksi, jumlah, dan catatan.';
        } else {
            try {
                $pdo->beginTransaction();

                $stockQuery = $pdo->prepare(
                    'SELECT stok FROM barang WHERE id = ? FOR UPDATE'
                );
                $stockQuery->execute([$selectedItemId]);
                $item = $stockQuery->fetch();

                if (!$item) {
                    $error = 'Barang tidak ditemukan.';
                } else {
                    $currentStock = (int) $item['stok'];

                    if ($jenis === 'keluar' && $jumlah > $currentStock) {
                        $error = 'Stok tidak mencukupi untuk transaksi keluar.';
                    } elseif (
                        $jenis === 'masuk'
                        && $currentStock > 2147483647 - $jumlah
                    ) {
                        $error = 'Jumlah stok melebihi batas maksimum yang dapat disimpan.';
                    } else {
                        $stockDelta = $jenis === 'masuk' ? $jumlah : -$jumlah;
                        $updateStock = $pdo->prepare(
                            'UPDATE barang SET stok = stok + ? WHERE id = ?'
                        );
                        $updateStock->execute([$stockDelta, $selectedItemId]);

                        $insertTransaction = $pdo->prepare(
                            'INSERT INTO transaksi
                                (barang_id, user_id, jenis, jumlah, catatan)
                            VALUES (?, ?, ?, ?, ?)'
                        );
                        $insertTransaction->execute([
                            $selectedItemId,
                            (int) $_SESSION['user_id'],
                            $jenis,
                            $jumlah,
                            $catatan !== '' ? $catatan : null,
                        ]);

                        $pdo->commit();
                        flash('Transaksi stok berhasil dicatat.');
                        header('Location: riwayat.php');
                        exit;
                    }
                }

                $pdo->rollBack();
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                throw $exception;
            }
        }
    }
}

require __DIR__ . '/_header.php';
?>
<div class="two-col transaction-layout">
    <section class="panel form-panel">
        <div class="panel-heading">
            <div>
                <h3>Catat pergerakan stok</h3>
                <p>Setiap transaksi akan memperbarui jumlah stok barang.</p>
            </div>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert error" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

            <label for="barang_id">Pilih barang</label>
            <select id="barang_id" name="barang_id" required>
                <option value="">Pilih barang</option>
                <?php foreach ($items as $item): ?>
                    <option
                        value="<?= (int) $item['id'] ?>"
                        <?= $selectedItemId === (int) $item['id'] ? 'selected' : '' ?>
                    >
                        <?= e($item['kode_barang'] . ' — ' . $item['nama_barang'] . ' (stok: ' . $item['stok'] . ')') ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="jenis">Jenis transaksi</label>
            <select id="jenis" name="jenis" required>
                <option value="">Pilih jenis transaksi</option>
                <option value="masuk" <?= $jenis === 'masuk' ? 'selected' : '' ?>>
                    Stok masuk
                </option>
                <option value="keluar" <?= $jenis === 'keluar' ? 'selected' : '' ?>>
                    Stok keluar
                </option>
            </select>

            <label for="jumlah">Jumlah</label>
            <input
                id="jumlah"
                type="number"
                name="jumlah"
                min="1"
                max="2147483647"
                value="<?= e($jumlahInput) ?>"
                required
                placeholder="Masukkan jumlah unit"
            >

            <label for="catatan">Catatan</label>
            <textarea
                id="catatan"
                name="catatan"
                rows="3"
                maxlength="255"
                placeholder="Keterangan transaksi (opsional)"
            ><?= e($catatan) ?></textarea>

            <button type="submit" class="btn primary full">Simpan Transaksi</button>
        </form>
    </section>

    <section class="panel tips-panel">
        <div class="tips-icon" aria-hidden="true">⇄</div>
        <h3>Alur transaksi inventaris</h3>

        <div class="tip-step">
            <b>01</b>
            <div>
                <strong>Stok masuk</strong>
                <p>Menambah jumlah stok saat barang diterima atau dibeli.</p>
            </div>
        </div>
        <div class="tip-step">
            <b>02</b>
            <div>
                <strong>Stok keluar</strong>
                <p>Mengurangi stok saat barang digunakan atau dikeluarkan.</p>
            </div>
        </div>
        <div class="tip-step">
            <b>03</b>
            <div>
                <strong>Pembaruan otomatis</strong>
                <p>Jumlah stok pada data barang berubah setelah transaksi berhasil.</p>
            </div>
        </div>
    </section>
</div>
<?php require __DIR__ . '/_footer.php'; ?>
