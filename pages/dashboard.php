<?php
require_once __DIR__ . '/../config/koneksi.php';
require_login();

$pageTitle = 'Dashboard';

$totalBarang = (int) $pdo->query(
    'SELECT COUNT(*) FROM barang'
)->fetchColumn();

$totalStok = (int) $pdo->query(
    'SELECT COALESCE(SUM(stok), 0) FROM barang'
)->fetchColumn();

$stokMenipis = (int) $pdo->query(
    'SELECT COUNT(*) FROM barang WHERE stok > 0 AND stok <= batas_minimum'
)->fetchColumn();

$stokHabis = (int) $pdo->query(
    'SELECT COUNT(*) FROM barang WHERE stok <= 0'
)->fetchColumn();

$activity = $pdo->query(
    "SELECT
        COUNT(CASE WHEN jenis = 'masuk' THEN 1 END) AS stok_masuk,
        COUNT(CASE WHEN jenis = 'keluar' THEN 1 END) AS stok_keluar
    FROM transaksi
    WHERE created_at >= CURDATE()
      AND created_at < CURDATE() + INTERVAL 1 DAY"
)->fetch();
$masuk = (int) $activity['stok_masuk'];
$keluar = (int) $activity['stok_keluar'];

$recent = $pdo->query(
    'SELECT t.jenis, t.jumlah, t.created_at, b.nama_barang, u.nama AS petugas
    FROM transaksi t
    JOIN barang b ON b.id = t.barang_id
    JOIN users u ON u.id = t.user_id
    ORDER BY t.created_at DESC, t.id DESC
    LIMIT 6'
)->fetchAll();

$low = $pdo->query(
    'SELECT nama_barang, kode_barang, stok
    FROM barang
    WHERE stok <= batas_minimum
    ORDER BY stok ASC, nama_barang ASC
    LIMIT 5'
)->fetchAll();

require __DIR__ . '/_header.php';
?>
<div class="welcome-panel">
    <div>
        <span class="eyebrow light">RINGKASAN INVENTARIS</span>
        <h2>Kelola stok dengan lebih terarah.</h2>
        <p>Pantau kondisi barang dan aktivitas inventaris dalam satu tempat.</p>
        <a class="btn white" href="tambah.php">＋ Tambah Barang</a>
    </div>
    <div class="welcome-art" aria-hidden="true">▤</div>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <span>Total jenis barang</span>
        <strong><?= number_format($totalBarang) ?></strong>
        <small>Barang terdaftar</small>
    </div>
    <div class="stat-card">
        <span>Total stok tersedia</span>
        <strong><?= number_format($totalStok) ?></strong>
        <small>Akumulasi seluruh stok</small>
    </div>
    <div class="stat-card warning-stat">
        <span>Stok menipis</span>
        <strong><?= number_format($stokMenipis) ?></strong>
        <small>Perlu segera diperiksa</small>
    </div>
    <div class="stat-card danger-stat">
        <span>Stok habis</span>
        <strong><?= number_format($stokHabis) ?></strong>
        <small>Barang tidak tersedia</small>
    </div>
</div>

<div class="two-col">
    <section class="panel">
        <div class="panel-heading">
            <div>
                <h3>Aktivitas hari ini</h3>
                <p>Ringkasan transaksi stok</p>
            </div>
            <a href="transaksi.php">Catat transaksi →</a>
        </div>

        <div class="activity-cards">
            <div class="activity">
                <span class="activity-icon green" aria-hidden="true">↓</span>
                <div>
                    <small>Stok masuk</small>
                    <strong><?= $masuk ?> transaksi</strong>
                </div>
            </div>
            <div class="activity">
                <span class="activity-icon orange" aria-hidden="true">↑</span>
                <div>
                    <small>Stok keluar</small>
                    <strong><?= $keluar ?> transaksi</strong>
                </div>
            </div>
        </div>
    </section>

    <section class="panel">
        <div class="panel-heading">
            <div>
                <h3>Perlu perhatian</h3>
                <p>Barang dengan stok pada atau di bawah batas minimum</p>
            </div>
            <a href="barang.php">Lihat semua →</a>
        </div>

        <?php if (!$low): ?>
            <p class="empty">Tidak ada barang yang perlu perhatian.</p>
        <?php else: ?>
            <?php foreach ($low as $item): ?>
                <div class="low-row">
                    <div>
                        <strong><?= e($item['nama_barang']) ?></strong>
                        <small><?= e($item['kode_barang']) ?></small>
                    </div>
                    <span class="stock-number"><?= (int) $item['stok'] ?> unit</span>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</div>

<section class="panel table-panel">
    <div class="panel-heading">
        <div>
            <h3>Transaksi terbaru</h3>
            <p>Aktivitas inventaris terakhir</p>
        </div>
        <a href="riwayat.php">Lihat riwayat →</a>
    </div>

    <div class="table-wrap">
        <table aria-label="Transaksi terbaru">
            <thead>
                <tr>
                    <th>Barang</th>
                    <th>Jenis</th>
                    <th>Jumlah</th>
                    <th>Petugas</th>
                    <th>Tanggal</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$recent): ?>
                    <tr>
                        <td colspan="5" class="empty">Belum ada transaksi.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($recent as $transaction): ?>
                        <?php $isIncoming = $transaction['jenis'] === 'masuk'; ?>
                        <tr>
                            <td><strong><?= e($transaction['nama_barang']) ?></strong></td>
                            <td>
                                <span class="pill <?= $isIncoming ? 'pill-green' : 'pill-orange' ?>">
                                    <?= e(ucfirst($transaction['jenis'])) ?>
                                </span>
                            </td>
                            <td><?= (int) $transaction['jumlah'] ?> unit</td>
                            <td><?= e($transaction['petugas']) ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($transaction['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/_footer.php'; ?>
