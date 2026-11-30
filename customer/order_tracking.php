<?php

require_once __DIR__ . "/../includes/functions.php";
requireCustomer();

$orderId = filter_input(
    INPUT_GET,
    "order_id",
    FILTER_VALIDATE_INT
);

if (
    $orderId === false ||
    $orderId === null ||
    $orderId < 1
) {
    header(
        "Location: " . baseUrl("customer/my_orders.php")
    );
    exit;
}

$stmt = $pdo->prepare(
    "SELECT id, order_code, total, status, created_at,
            recipient_name, recipient_phone,
            shipping_address, delivery_note
     FROM orders
     WHERE id = ? AND user_id = ?
     LIMIT 1"
);

$stmt->execute([
    $orderId,
    $_SESSION["user"]["id"]
]);

$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    http_response_code(404);
    exit("Pesanan tidak ditemukan.");
}

$stmt = $pdo->prepare(
    "SELECT oi.quantity, oi.price, oi.subtotal,
            p.name AS product_name
     FROM order_items oi
     INNER JOIN products p ON oi.product_id = p.id
     WHERE oi.order_id = ?
     ORDER BY oi.id ASC"
);

$stmt->execute([$orderId]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare(
    "SELECT status, created_at
     FROM payments
     WHERE order_id = ?
     ORDER BY id DESC
     LIMIT 1"
);

$stmt->execute([$orderId]);
$payment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!function_exists("e")) {
    function e($value) {
        return htmlspecialchars(
            (string) $value,
            ENT_QUOTES,
            "UTF-8"
        );
    }
}

$trackingStatus = $order["status"];
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lacak Pesanan | Cheese Fruit</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

<?php require __DIR__ . "/../includes/customer_nav.php"; ?>

<main class="container">

    <div class="page-heading">
        <div>
            <span class="eyebrow">ORDER TRACKING</span>
            <h1>Lacak Pesanan</h1>
            <p>Pantau perkembangan pesananmu dari awal hingga selesai.</p>
        </div>
    </div>

    <section class="card">

        <div class="payment-summary">
            <div>
                <h2><?= e($order["order_code"]) ?></h2>
                <p>Dibuat pada <?= e($order["created_at"]) ?></p>
            </div>

            <div class="payment-amount">
                <?= rupiah($order["total"]) ?>
            </div>
        </div>

        <div class="order-info">
            <p>
                Penerima
                <strong><?= e($order["recipient_name"]) ?></strong>
            </p>
            <p>
                Nomor Kontak
                <strong><?= e($order["recipient_phone"] ?: "-") ?></strong>
            </p>
            <p>
                Alamat Pengiriman
                <strong><?= nl2br(e($order["shipping_address"] ?: "-")) ?></strong>
            </p>
            <p>
                Catatan
                <strong><?= nl2br(e($order["delivery_note"] ?: "-")) ?></strong>
            </p>
            <p>
                Pembayaran
                <strong>
                    <?= $payment
                        ? e(ucwords(str_replace("_", " ", $payment["status"])))
                        : "Menunggu pembayaran" ?>
                </strong>
            </p>
        </div>

        <?php if ($order["status"] === "menunggu_pembayaran"): ?>

            <a href="<?= e(baseUrl("customer/payment.php?order_id=" . (int) $order["id"])) ?>"
               class="btn">
                Selesaikan Pembayaran →
            </a>

        <?php elseif ($order["status"] === "menunggu_verifikasi"): ?>

            <div class="alert info">
                Pembayaran sedang diverifikasi.
                Status pesanan akan berubah setelah dikonfirmasi.
            </div>

        <?php elseif ($order["status"] === "dibatalkan"): ?>

            <div class="alert error">
                Pesanan ini dibatalkan.
            </div>

        <?php else: ?>

            <div class="alert info">
                Pembayaran telah dikonfirmasi. Pesananmu masuk dalam tahap penyiapan.
            </div>

        <?php endif; ?>

    </section>

    <?php require __DIR__ . "/../includes/order_tracking.php"; ?>

    <section class="card">
        <h2>Produk Dipesan</h2>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th>Harga</th>
                        <th>Jumlah</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= e($item["product_name"]) ?></td>
                        <td><?= rupiah($item["price"]) ?></td>
                        <td><?= (int) $item["quantity"] ?></td>
                        <td><?= rupiah($item["subtotal"]) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <a href="<?= e(baseUrl("customer/my_orders.php")) ?>" class="back-link">
        ← Kembali ke Pesanan Saya
    </a>

</main>

</body>
</html>
