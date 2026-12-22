<?php
require_once __DIR__ . '/../config/koneksi.php';
require_login();

$pageTitle = 'Data Barang';

if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

$searchInput = $_GET['q'] ?? '';
$q = is_string($searchInput) ? trim($searchInput) : '';

$categoryInput = $_GET['kategori'] ?? '0';
$categoryId = is_string($categoryInput) && ctype_digit($categoryInput)
    ? (int) $categoryInput
    : 0;

$sql = '
    SELECT b.*, k.nama_kategori
    FROM barang b
    JOIN kategori k ON k.id = b.kategori_id
    WHERE (b.nama_barang LIKE ? OR b.kode_barang LIKE ?)
';
$searchTerm = '%' . $q . '%';
$params = [$searchTerm, $searchTerm];

if ($categoryId > 0) {
    $sql .= ' AND b.kategori_id = ?';
    $params[] = $categoryId;
}

$sql .= ' ORDER BY b.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();
$categories = $pdo->query(
    'SELECT id, nama_kategori FROM kategori ORDER BY nama_kategori'
)->fetchAll();

require __DIR__ . '/_header.php';
?>
<div class="page-actions">
    <form class="filter-form" method="get">
        <input
            type="search"
            name="q"
            aria-label="Cari nama atau kode barang"
            placeholder="Cari nama atau kode barang..."
            value="<?= e($q) ?>"
        >

        <select name="kategori" aria-label="Filter berdasarkan kategori">
            <option value="0">Semua kategori</option>
            <?php foreach ($categories as $category): ?>
                <option
                    value="<?= (int) $category['id'] ?>"
                    <?= $categoryId === (int) $category['id'] ? 'selected' : '' ?>
                >
                    <?= e($category['nama_kategori']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit" class="btn secondary">Cari</button>
    </form>

    <a class="btn primary" href="tambah.php">＋ Tambah Barang</a>
</div>

<section class="panel table-panel">
    <div class="panel-heading">
        <div>
            <h3>Daftar inventaris</h3>
            <p><?= count($items) ?> barang ditemukan</p>
        </div>
    </div>

    <div class="table-wrap">
        <table aria-label="Daftar inventaris barang">
            <thead>
                <tr>
                    <th>Barang</th>
                    <th>Kode</th>
                    <th>Kategori</th>
                    <th>Stok</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$items): ?>
                    <tr>
                        <td colspan="6" class="empty">
                            Tidak ada barang yang cocok dengan pencarian atau kategori ini.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($items as $item): ?>
                        <?php
                        $stock = (int) $item['stok'];
                        $minimumStock = (int) $item['batas_minimum'];
                        $status = $stock <= 0
                            ? 'Habis'
                            : ($stock <= $minimumStock ? 'Menipis' : 'Tersedia');
                        $statusClass = $status === 'Tersedia'
                            ? 'pill-green'
                            : ($status === 'Menipis' ? 'pill-orange' : 'pill-red');
                        ?>
                        <tr>
                            <td>
                                <div class="product-cell">
                                    <?php if (!empty($item['gambar'])): ?>
                                        <img
                                            src="../assets/uploads/<?= e($item['gambar']) ?>"
                                            alt="<?= e('Foto ' . $item['nama_barang']) ?>"
                                        >
                                    <?php else: ?>
                                        <div class="image-placeholder" aria-hidden="true">▤</div>
                                    <?php endif; ?>
                                    <strong><?= e($item['nama_barang']) ?></strong>
                                </div>
                            </td>
                            <td><?= e($item['kode_barang']) ?></td>
                            <td><?= e($item['nama_kategori']) ?></td>
                            <td><strong><?= $stock ?></strong> unit</td>
                            <td>
                                <span class="pill <?= $statusClass ?>">
                                    <?= e($status) ?>
                                </span>
                            </td>
                            <td>
                                <div class="action-links">
                                    <a href="edit.php?id=<?= (int) $item['id'] ?>">Edit</a>
                                    <form
                                        method="post"
                                        action="hapus.php"
                                        onsubmit="return confirm('Hapus barang ini?')"
                                    >
                                        <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <button type="submit" class="danger-link">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/_footer.php'; ?>
