
<?php
require_once "../includes/functions.php";
requireAdmin();

function e($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        "UTF-8"
    );
}

// Rekap per bulan berdasarkan pesanan yang
// memiliki pembayaran diterima.
$stmt = $pdo->query(
    "SELECT
        DATE_FORMAT(o.created_at, '%Y-%m') AS bulan,
        COUNT(*) AS jumlah_pesanan,
        SUM(o.total) AS total_penjualan
     FROM orders o
     WHERE o.status <> 'dibatalkan'
       AND EXISTS (
           SELECT 1 FROM payments p
           WHERE p.order_id = o.id
             AND p.status = 'diterima'
       )
     GROUP BY DATE_FORMAT(o.created_at, '%Y-%m')
     ORDER BY bulan DESC"
);

$monthlyReports = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Total keseluruhan
$totalSales = 0;
$totalTransactions = 0;

foreach ($monthlyReports as $report) {
    $totalSales += (float)$report["total_penjualan"];
    $totalTransactions += (int)$report["jumlah_pesanan"];
}

// Rincian transaksi terkonfirmasi
$stmt = $pdo->query(
    "SELECT
        o.order_code,
        o.created_at,
        o.total,
        u.name AS customer_name
     FROM orders o
     JOIN users u ON o.user_id = u.id
     WHERE o.status <> 'dibatalkan'
       AND EXISTS (
           SELECT 1 FROM payments p
           WHERE p.order_id = o.id
             AND p.status = 'diterima'
       )
     ORDER BY o.id DESC"
);

$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Rekap Penjualan | Cheese Suit</title>

    <link rel="stylesheet"
          href="../assets/css/style.css">
          <link rel="stylesheet"
      href="../assets/css/admin-unified.css">

    <link rel="stylesheet"
          href="../assets/css/admin-dashboard.css">
</head>

<body class="admin-body">

<div class="admin-shell">

    <aside class="admin-sidebar">

        <a href="index.php" class="admin-brand">
            <span class="admin-brand-icon">CS</span>
            <span>JS.Official.</span>
        </a>

        <p class="admin-menu-label">MAIN MENU</p>


        <div class="admin-sidebar-bottom">
            <p>Signed in as</p>
            <strong>
                <?= e($_SESSION["user"]["name"]) ?>
            </strong>
            <a href="../logout.php">Logout →</a>
        </div>

    </aside>

    <main class="admin-main">

        <div class="admin-topbar">
            <div>
                <span class="admin-eyebrow">
                    FINANCIAL OVERVIEW
                </span>
                <h1>Rekap Penjualan</h1>
            </div>
        </div>

        <section class="admin-stats report-stats">

            <div class="admin-stat-card gold">
                <span>Total Penjualan Terkonfirmasi</span>
                <strong class="revenue">
                    <?= rupiah($totalSales) ?>
                </strong>
                <small>Akumulasi pesanan yang dibayar</small>
            </div>

            <div class="admin-stat-card">
                <span>Jumlah Transaksi</span>
                <strong><?= $totalTransactions ?></strong>
                <small>Pesanan dengan pembayaran diterima</small>
            </div>

        </section>

        <section class="admin-dashboard-section">

            <div class="admin-section-header">
                <div>
                    <h2>Rekap Bulanan</h2>
                    <p>
                        Perhitungan total dilakukan
                        secara otomatis oleh sistem.
                    </p>
                </div>
            </div>

            <div class="admin-table-card">
                <div class="admin-table-scroll">
                    <table>
                        <thead>
                            <tr>
                                <th>Bulan</th>
                                <th>Jumlah Pesanan</th>
                                <th>Total Penjualan</th>
                            </tr>
                        </thead>

                        <tbody>
                        <?php foreach ($monthlyReports as $row): ?>
                            <tr>
                                <td><?= e($row["bulan"]) ?></td>
                                <td>
                                    <?= (int)$row["jumlah_pesanan"] ?>
                                </td>
                                <td>
                                    <strong>
                                        <?= rupiah(
                                            $row["total_penjualan"]
                                        ) ?>
                                    </strong>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if (!$monthlyReports): ?>
                    <p class="admin-empty">
                        Belum ada penjualan terkonfirmasi.
                    </p>
                <?php endif; ?>
            </div>

        </section>

        <section class="admin-dashboard-section">

            <div class="admin-section-header">
                <div>
                    <h2>Rincian Transaksi</h2>
                    <p>
                        Daftar pesanan yang pembayarannya
                        telah diterima admin.
                    </p>
                </div>
            </div>

            <div class="admin-table-card">
                <div class="admin-table-scroll">
                    <table>
                        <thead>
                            <tr>
                                <th>Kode Pesanan</th>
                                <th>Pelanggan</th>
                                <th>Tanggal Pesanan</th>
                                <th>Nominal</th>
                            </tr>
                        </thead>

                        <tbody>
                        <?php foreach ($transactions as $row): ?>
                            <tr>
                                <td>
                                    <?= e($row["order_code"]) ?>
                                </td>
                                <td>
                                    <?= e($row["customer_name"]) ?>
                                </td>
                                <td>
                                    <?= e($row["created_at"]) ?>
                                </td>
                                <td>
                                    <strong>
                                        <?= rupiah($row["total"]) ?>
                                    </strong>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if (!$transactions): ?>
                    <p class="admin-empty">
                        Belum ada transaksi terkonfirmasi.
                    </p>
                <?php endif; ?>
            </div>

        </section>

        <div class="admin-report-note">
            Catatan: rekap ini menghitung nilai produk
            dari pesanan yang pembayarannya diterima,
            dikelompokkan berdasarkan tanggal pesanan.
            Rekap ini belum termasuk biaya operasional,
            laba bersih, refund, atau ongkir.
        </div>

    </main>

</div>

</body>
</html>
