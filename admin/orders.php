<?php

require_once __DIR__ . "/../includes/functions.php";
requireAdmin();

// Mengambil semua pesanan beserta nama pelanggan
$stmt = $pdo->query(
    "SELECT
        o.id,
        o.order_code,
        o.total,
        o.status,
        o.created_at,
        u.name AS customer_name,
        u.email AS customer_email
     FROM orders o
     INNER JOIN users u ON o.user_id = u.id
     ORDER BY o.created_at DESC, o.id DESC"
);

$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Mengambil detail satu pesanan berdasarkan ID
$selectedOrder = null;
$orderItems = [];

if (isset($_GET["id"])) {

    $orderId = filter_input(
        INPUT_GET,
        "id",
        FILTER_VALIDATE_INT
    );

    if ($orderId !== false && $orderId !== null && $orderId > 0) {

        $stmt = $pdo->prepare(
            "SELECT
                o.*,
                u.name AS customer_name,
                u.email AS customer_email,
                u.phone AS customer_phone,
                (
                    SELECT p.status
                    FROM payments p
                    WHERE p.order_id = o.id
                    ORDER BY p.id DESC
                    LIMIT 1
                ) AS payment_status
             FROM orders o
             INNER JOIN users u ON o.user_id = u.id
             WHERE o.id = ?"
        );

        $stmt->execute([$orderId]);
        $selectedOrder = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($selectedOrder) {

            $stmt = $pdo->prepare(
                "SELECT
                    oi.quantity,
                    oi.price,
                    oi.subtotal,
                    p.name AS product_name
                 FROM order_items oi
                 INNER JOIN products p
                     ON oi.product_id = p.id
                 WHERE oi.order_id = ?
                 ORDER BY oi.id ASC"
            );

            $stmt->execute([$orderId]);
            $orderItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    }
}

if (!function_exists("e")) {
    function e($value) {
        return htmlspecialchars(
            (string) $value,
            ENT_QUOTES,
            "UTF-8"
        );
    }
}

if (!function_exists("orderStatus")) {
    function orderStatus($status) {
        return orderStatusLabel($status);
    }
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Manajemen Pesanan - Cheese Fruit</title>

    <link rel="stylesheet"
          href="../assets/css/style.css">

    <link rel="stylesheet" href="../assets/css/admin-dashboard.css">
</head>

<body class="admin-body">

<div class="admin-shell">
    <?php require __DIR__ . "/../includes/admin_sidebar.php"; ?>

    <div class="admin-main">

<main class="admin-page">

    <div class="admin-topbar">

        <div>
            <span class="admin-eyebrow">ADMIN PANEL</span>
            <h1>Manajemen Pesanan</h1>
            <p>Pantau dan kelola seluruh pesanan pelanggan.</p>
        </div>

        <div class="admin-profile">
            <span class="admin-avatar">A</span>

            <div>
                <strong>Administrator</strong>
                <small>Admin Panel</small>
            </div>
        </div>

    </div>

    <?php if (isset($_GET["updated"])): ?>

        <div class="alert success">
            Status pesanan berhasil diperbarui.
        </div>

    <?php endif; ?>


    <section class="admin-panel">

        <h2>Daftar Pesanan</h2>

        <?php if (empty($orders)): ?>

            <p class="admin-empty">
                Belum ada pesanan yang masuk.
            </p>

        <?php else: ?>

            <div class="admin-table-wrap">

                <table class="admin-table">

                    <thead>

                        <tr>
                            <th>Kode</th>
                            <th>Pelanggan</th>
                            <th>Tanggal</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php foreach ($orders as $order): ?>

                        <tr>

                            <td>

                                <strong>

                                    <a href="orders.php?id=<?= (int) $order["id"] ?>">

                                        <?= e($order["order_code"]) ?>

                                    </a>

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

                                <span class="admin-badge <?= e(orderStatusTone($order["status"])) ?>">

                                    <?= e(
                                        orderStatus($order["status"])
                                    ) ?>

                                </span>

                            </td>

                            <td>
                                <a href="orders.php?id=<?= (int) $order["id"] ?>#detail-pesanan"
                                   class="admin-btn small secondary">
                                    Lihat Detail
                                </a>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </section>


    <?php if ($selectedOrder): ?>

        <section class="admin-panel order-detail" id="detail-pesanan">

            <span class="admin-eyebrow">ORDER DETAILS</span>

            <h2>
                <?= e($selectedOrder["order_code"]) ?>
            </h2>


            <div class="order-meta">

                <p>
                    <strong>Pelanggan:</strong>
                    <?= e($selectedOrder["customer_name"]) ?>
                </p>

                <p>
                    <strong>Email:</strong>
                    <?= e($selectedOrder["customer_email"]) ?>
                </p>

                <p>
                    <strong>Telepon:</strong>
                    <?= e(
                        $selectedOrder["customer_phone"]
                        ?: "Belum diisi"
                    ) ?>
                </p>

                <p>
                    <strong>Nama Penerima:</strong>
                    <?= e($selectedOrder["recipient_name"] ?: $selectedOrder["customer_name"]) ?>
                </p>

                <p>
                    <strong>Nomor WhatsApp / Telepon:</strong>
                    <?= e($selectedOrder["recipient_phone"] ?: "Belum diisi") ?>
                </p>

                <p>
                    <strong>Alamat Lengkap:</strong>
                    <?= nl2br(e($selectedOrder["shipping_address"] ?: "Belum diisi")) ?>
                </p>

                <p>
                    <strong>Catatan Pengiriman:</strong>
                    <?= nl2br(e($selectedOrder["delivery_note"] ?: "-")) ?>
                </p>

                <p>
                    <strong>Status:</strong>
                    <span class="admin-badge <?= e(orderStatusTone($selectedOrder["status"])) ?>">
                        <?= e(
                            orderStatus($selectedOrder["status"])
                        ) ?>
                    </span>
                </p>

            </div>

            <?php
            $trackingStatus = $selectedOrder["status"];
            require __DIR__ . "/../includes/order_tracking.php";
            ?>

            <h3>Produk yang Dipesan</h3>


            <div class="table-responsive">

                <table>

                    <thead>

                        <tr>
                            <th>Produk</th>
                            <th>Harga Satuan</th>
                            <th>Jumlah</th>
                            <th>Subtotal</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php foreach ($orderItems as $item): ?>

                        <tr>

                            <td>
                                <?= e($item["product_name"]) ?>
                            </td>

                            <td>
                                <?= rupiah($item["price"]) ?>
                            </td>

                            <td>
                                <?= (int) $item["quantity"] ?>
                            </td>

                            <td>
                                <?= rupiah($item["subtotal"]) ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>


            <div class="cart-summary">

                <p>Total Produk</p>

                <h2>
                    <?= rupiah($selectedOrder["total"]) ?>
                </h2>

            </div>


            <?php
            $nextStatuses = orderNextStatuses($selectedOrder["status"]);
            $paymentAccepted = $selectedOrder["payment_status"] === "diterima";

            $statusHints = [
                "diterima" => "Pastikan pembayaran pelanggan sudah dikonfirmasi.",
                "diproses" => "Mulai siapkan produk setelah pesanan diterima.",
                "diantar" => "Pastikan pesanan telah diserahkan kepada kurir atau pelanggan.",
                "selesai" => "Pastikan pelanggan telah menerima pesanan."
            ];
            ?>

            <?php if ($nextStatuses && $paymentAccepted): ?>

                <div class="order-completion">

                    <h3>Perbarui Status Pesanan</h3>

                    <p>
                        <?= e(
                            $statusHints[$nextStatuses[0]] ??
                            "Lanjutkan tahap pesanan berikutnya."
                        ) ?>
                    </p>

                    <div class="admin-btn-group">

                        <?php foreach ($nextStatuses as $nextStatus): ?>

                            <form method="POST"
                                  action="update_order_status.php">

                                <input type="hidden"
                                       name="csrf_token"
                                       value="<?= e(csrfToken()) ?>">

                                <input type="hidden"
                                       name="order_id"
                                       value="<?= (int) $selectedOrder["id"] ?>">

                                <input type="hidden"
                                       name="status"
                                       value="<?= e($nextStatus) ?>">

                                <button type="submit"
                                        class="admin-btn <?= $nextStatus === $nextStatuses[0] ? 'primary' : 'secondary' ?>"
                                        onclick="return confirm(
                                            'Yakin ingin mengubah status menjadi <?= e(orderStatusLabel($nextStatus)) ?>?'
                                        )">

                                    <?= e(orderStatusActionLabel($nextStatus)) ?>

                                </button>

                            </form>

                        <?php endforeach; ?>

                    </div>

                </div>


            <?php elseif ($nextStatuses && !$paymentAccepted): ?>

                <div class="alert info">
                    Status pesanan akan tersedia setelah
                    pembayaran dikonfirmasi oleh sistem.
                </div>


            <?php elseif ($selectedOrder["status"] === "selesai"): ?>

                <div class="alert success">
                    ✓ Pesanan ini telah selesai.
                </div>


            <?php else: ?>

                <div class="alert">

                    Status pesanan tidak dapat dilanjutkan.
                    Pastikan pembayaran telah diverifikasi
                    terlebih dahulu.

                </div>

            <?php endif; ?>


            <a href="orders.php" class="btn btn-outline">
                Kembali ke Semua Pesanan
            </a>

        </section>


    <?php elseif (isset($_GET["id"])): ?>

        <div class="alert error">
            Pesanan tidak ditemukan.
        </div>

    <?php endif; ?>

</main>
    </div>
</div>


</body>
</html>
