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
                u.phone AS customer_phone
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
        $labels = [
            "menunggu_pembayaran" => "Menunggu Pembayaran",
            "menunggu_verifikasi" => "Menunggu Verifikasi",
            "diproses" => "Diproses",
            "selesai" => "Selesai",
            "dibatalkan" => "Dibatalkan"
        ];

        return $labels[$status] ?? $status;
    }
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Manajemen Pesanan - Cheese Suit</title>

    <link rel="stylesheet"
          href="../assets/css/style.css">

    <link rel="stylesheet" href="../assets/css/admin-dashboard.css">
</head>

<body>

<div class="admin-shell">
    <?php require __DIR__ . "/../includes/admin_sidebar.php"; ?>

    <div class="admin-main">


<main class="container">

    <?php if (isset($_GET["updated"])): ?>

        <div class="alert success">
            Status pesanan berhasil diubah menjadi Selesai.
        </div>

    <?php endif; ?>

    <div class="page-heading">

        <div>

            <span class="eyebrow">ADMIN PANEL</span>

            <h1>Manajemen Pesanan</h1>

        </div>

    </div>


    <section class="card">

        <h2>Daftar Pesanan</h2>

        <?php if (empty($orders)): ?>

            <p>Belum ada pesanan yang masuk.</p>

        <?php else: ?>

            <div class="table-responsive">

                <table>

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

                                <span class="status">

                                    <?= e(
                                        orderStatus($order["status"])
                                    ) ?>

                                </span>

                            </td>

                            <td>
                                <a href="orders.php?id=<?= (int) $order["id"] ?>#detail-pesanan"
                                   class="btn btn-outline"
                                   style="white-space: nowrap;">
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

        <section class="card order-detail" id="detail-pesanan">

            <span class="eyebrow">ORDER DETAILS</span>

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
                    <?= e(
                        orderStatus($selectedOrder["status"])
                    ) ?>
                </p>

            </div>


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


            <?php if ($selectedOrder["status"] === "diproses"): ?>

                <div class="order-completion">

                    <h3>Konfirmasi Penyelesaian</h3>

                    <p>
                        Pastikan produk sudah selesai disiapkan
                        dan diterima atau diserahkan kepada
                        pelanggan sebelum menandai selesai.
                    </p>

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
                               value="selesai">

                        <button type="submit"
                                class="btn"
                                onclick="return confirm(
                                    'Yakin pesanan ini sudah selesai?'
                                )">

                            ✓ Tandai Pesanan Selesai

                        </button>

                    </form>

                </div>


            <?php elseif ($selectedOrder["status"] === "selesai"): ?>

                <div class="alert success">
                    ✓ Pesanan ini telah selesai.
                </div>


            <?php else: ?>

                <div class="alert">

                    Pesanan belum dapat diselesaikan.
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
