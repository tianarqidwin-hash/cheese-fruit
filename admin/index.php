<?php

require_once __DIR__ . "/../includes/functions.php";
requireAdmin();

function e($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        "UTF-8"
    );
}

// Jumlah seluruh pesanan
$totalOrders = (int)$pdo->query(
    "SELECT COUNT(*) FROM orders"
)->fetchColumn();

// Jumlah produk yang aktif
$totalProducts = (int)$pdo->query(
    "SELECT COUNT(*)
     FROM products
     WHERE is_active = 1"
)->fetchColumn();

// Pembayaran menunggu verifikasi
$pendingPayments = (int)$pdo->query(
    "SELECT COUNT(*)
     FROM payments
     WHERE status = 'menunggu_verifikasi'"
)->fetchColumn();

// Jumlah pesanan yang belum dibayar
$unpaidOrders = (int)$pdo->query(
    "SELECT COUNT(*)
     FROM orders
     WHERE status = 'menunggu_pembayaran'"
)->fetchColumn();

// Pendapatan dari pesanan yang pembayaran
// transfernya sudah diterima admin.
// EXISTS menghindari hitungan ganda per pesanan.
$totalRevenue = (float)$pdo->query(
    "SELECT COALESCE(SUM(o.total), 0)
     FROM orders o
     WHERE o.status <> 'dibatalkan'
       AND EXISTS (
           SELECT 1 FROM payments p
           WHERE p.order_id = o.id
             AND p.status = 'diterima'
       )"
)->fetchColumn();

// Lima pesanan terbaru
$stmt = $pdo->query(
    "SELECT o.id,
            o.order_code,
            o.total,
            o.status,
            o.created_at,
            u.name AS customer_name
     FROM orders o
     JOIN users u ON o.user_id = u.id
     ORDER BY o.id DESC
     LIMIT 5"
);

$recentOrders = $stmt->fetchAll(PDO::FETCH_ASSOC);

$statusNames = [
    "menunggu_pembayaran" => "Menunggu Pembayaran",
    "menunggu_verifikasi" => "Menunggu Verifikasi",
    "diproses" => "Diproses",
    "selesai" => "Selesai",
    "dibatalkan" => "Dibatalkan"
];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Dashboard Admin | Cheese Fruit</title>

    <link rel="stylesheet"
          href="../assets/css/style.css">

    <link rel="stylesheet"
          href="../assets/css/admin-dashboard.css">
</head>
<body class="admin-body">

<div class="admin-shell">

    <!-- SIDEBAR -->
    <aside class="admin-sidebar">

        <a href="index.php" class="admin-brand">
            <span class="admin-brand-icon">CS</span>
            <span>JS.Official</span>
        </a>

        <p class="admin-menu-label">MAIN MENU</p>

        <nav class="admin-menu">
            <a class="selected" href="index.php">
                ◫ &nbsp; Dashboard
            </a>

            <a href="products.php">
                ◇ &nbsp; Kelola Produk
            </a>

            <a href="orders.php">
                ▤ &nbsp; Kelola Pesanan
            </a>

            <a href="payments.php">
                ◈ &nbsp; Pembayaran
            </a>

            <a href="reports.php">
                ▥ &nbsp; Rekap Penjualan
            </a>
        </nav>

        <div class="admin-sidebar-bottom">
            <p>Signed in as</p>
            <strong>
                <?= e($_SESSION["user"]["name"]) ?>
            </strong>

            <a href="../logout.php">
                Keluar dari Admin →
            </a>
        </div>

    </aside>

    <!-- KONTEN -->
    <main class="admin-main">

        <div class="admin-topbar">
            <div>
                <span class="admin-eyebrow">
                    BUSINESS MANAGEMENT
                </span>
                <h1>Dashboard Overview</h1>
        
            </div>

            <div class="admin-profile">
                <span class="admin-avatar">A</span>

                <div>
                    <strong>Administrator</strong>
                
                </div>
            </div>
        </div>

        <!-- RINGKASAN STATISTIK -->
        <section class="admin-stats">

            <div class="admin-stat-card">
                <span>Total Pesanan</span>
                <strong><?= $totalOrders ?></strong>
                <small>Seluruh pesanan tercatat</small>
            </div>

            <div class="admin-stat-card gold">
                <span>Penjualan Terkonfirmasi</span>
                <strong class="revenue">
                    <?= rupiah($totalRevenue) ?>
                </strong>
                <small>Pembayaran yang telah diterima</small>
            </div>

            <div class="admin-stat-card">
                <span>Menunggu Verifikasi</span>
                <strong><?= $pendingPayments ?></strong>
                <small>Bukti pembayaran perlu diperiksa</small>
            </div>

            <div class="admin-stat-card">
                <span>Produk Aktif</span>
                <strong><?= $totalProducts ?></strong>
                <small>Ditampilkan pada katalog</small>
            </div>

        </section>

        <!-- PESANAN TERBARU -->
        <section class="admin-dashboard-section">

            <div class="admin-section-header">
                <div>
                    <h2>Pesanan Terbaru</h2>
                    <p>
                        Pantau transaksi pelanggan
                        yang baru masuk.
                    </p>
                </div>

                <a href="orders.php"
                   class="admin-view-all">
                    Lihat Semua →
                </a>
            </div>

            <div class="admin-table-card">
                <div class="admin-table-scroll">
                    <table>
                        <thead>
                            <tr>
                                <th>Kode Pesanan</th>
                                <th>Pelanggan</th>
                                <th>Tanggal</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>

                        <tbody>
                        <?php foreach ($recentOrders as $order): ?>
                            <tr>
                                <td>
                                    <strong>
                                        <?= e($order["order_code"]) ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= e($order["customer_name"]) ?>
                                </td>

                                <td>
                                    <?= e($order["created_at"]) ?>
                                </td>

                                <td>
                                    <?= rupiah($order["total"]) ?>
                                </td>

                                <td>
                                    <span class="admin-status">
                                        <?= e(
                                            $statusNames[$order["status"]]
                                            ?? $order["status"]
                                        ) ?>
                                    </span>
                                </td>

                                <td>
                                    <a class="admin-detail-btn"
                                       href="orders.php?id=<?= (int)$order["id"] ?>">
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if (!$recentOrders): ?>
                    <p class="admin-empty">
                        Belum ada pesanan masuk.
                    </p>
                <?php endif; ?>
            </div>

        </section>

        <!-- AKSES CEPAT -->
        <section class="admin-bottom-grid">

            <div class="admin-action-panel">
                <span class="admin-eyebrow">
                    QUICK ACCESS
                </span>

                <h2>Kelola Produk</h2>

                <p>
                    Tambahkan produk, periksa pembayaran,
                    dan kelola pesanan melalui dashboard.
                </p>

                <div class="admin-actions">
                    <a href="products.php">
                        Kelola Produk ↗
                    </a>

                    <a href="payments.php">
                        Periksa Pembayaran ↗
                    </a>

                    <a href="reports.php">
                        Lihat Laporan ↗
                    </a>
                </div>
            </div>

            <div class="admin-highlight-panel">
                <span>PERLU PERHATIAN</span>

                <strong><?= $unpaidOrders ?></strong>

                <h3>Pesanan Belum Dibayar</h3>

                <p>
                    Periksa pesanan yang masih
                    menunggu pembayaran pelanggan.
                </p>

                <a href="orders.php">
                    Cek Pesanan →
                </a>
            </div>

        </section>

    </main>

</div>

</body>
</html>
