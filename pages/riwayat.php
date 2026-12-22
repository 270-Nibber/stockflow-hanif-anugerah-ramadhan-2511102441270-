<?php
require_once __DIR__ . '/../config/koneksi.php';
require_login();

$pageTitle = 'Riwayat Transaksi';

$searchInput = $_GET['q'] ?? '';
$q = is_string($searchInput) ? trim($searchInput) : '';

$typeInput = $_GET['jenis'] ?? '';
$jenis = is_string($typeInput) && in_array($typeInput, ['masuk', 'keluar'], true)
    ? $typeInput
    : '';

$sql = '
    SELECT
        t.jenis,
        t.jumlah,
        t.created_at,
        t.catatan,
        b.nama_barang,
        b.kode_barang,
        u.nama AS petugas
    FROM transaksi t
    JOIN barang b ON b.id = t.barang_id
    JOIN users u ON u.id = t.user_id
    WHERE (b.nama_barang LIKE ? OR b.kode_barang LIKE ?)
';
$searchTerm = '%' . $q . '%';
$params = [$searchTerm, $searchTerm];

if ($jenis !== '') {
    $sql .= ' AND t.jenis = ?';
    $params[] = $jenis;
}

$sql .= ' ORDER BY t.created_at DESC, t.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

require __DIR__ . '/_header.php';
?>
<div class="page-actions">
    <form method="get" class="filter-form">
        <input
            type="search"
            name="q"
            aria-label="Cari nama atau kode barang"
            placeholder="Cari nama atau kode barang..."
            value="<?= e($q) ?>"
        >

        <select name="jenis" aria-label="Filter berdasarkan jenis transaksi">
            <option value="">Semua transaksi</option>
            <option value="masuk" <?= $jenis === 'masuk' ? 'selected' : '' ?>>
                Stok masuk
            </option>
            <option value="keluar" <?= $jenis === 'keluar' ? 'selected' : '' ?>>
                Stok keluar
            </option>
        </select>

        <button type="submit" class="btn secondary">Filter</button>
    </form>

    <a class="btn primary" href="transaksi.php">＋ Catat Transaksi</a>
</div>

<section class="panel table-panel">
    <div class="panel-heading">
        <div>
            <h3>Log aktivitas stok</h3>
            <p><?= count($rows) ?> transaksi tercatat</p>
        </div>
    </div>

    <div class="table-wrap">
        <table aria-label="Riwayat transaksi stok">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Barang</th>
                    <th>Jenis</th>
                    <th>Jumlah</th>
                    <th>Petugas</th>
                    <th>Catatan</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$rows): ?>
                    <tr>
                        <td colspan="6" class="empty">
                            Belum ada transaksi yang sesuai.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($rows as $row): ?>
                        <?php $isIncoming = $row['jenis'] === 'masuk'; ?>
                        <tr>
                            <td><?= date('d/m/Y H:i', strtotime($row['created_at'])) ?></td>
                            <td>
                                <strong><?= e($row['nama_barang']) ?></strong>
                                <small class="table-sub"><?= e($row['kode_barang']) ?></small>
                            </td>
                            <td>
                                <span class="pill <?= $isIncoming ? 'pill-green' : 'pill-orange' ?>">
                                    <?= e(ucfirst($row['jenis'])) ?>
                                </span>
                            </td>
                            <td><?= (int) $row['jumlah'] ?> unit</td>
                            <td><?= e($row['petugas']) ?></td>
                            <td><?= e($row['catatan'] ?: '—') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/_footer.php'; ?>
