<?php

require_once __DIR__ . "/../includes/functions.php";
requireCustomer();

$orderId = filter_input(
    INPUT_GET,
    "id",
    FILTER_VALIDATE_INT
);

if (!$orderId) {
    header("Location: " . baseUrl("customer/catalog.php"));
    exit;
}

// Hanya pemilik pesanan yang boleh melihatnya
$stmt = $pdo->prepare(
    "SELECT id, order_code, total, status, created_at
     FROM orders
     WHERE id = ? AND user_id = ?"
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

function e($value) {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        "UTF-8"
    );
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Pesanan Berhasil | Cheese Fruit</title>

    <link rel="stylesheet"
          href="../assets/css/style.css">
</head>

<body>

<?php require __DIR__ . "/../includes/customer_nav.php"; ?>

<main class="container">

    <div class="success-page">

        <div class="card success-card">

            <div class="success-icon">✓</div>

            <span class="eyebrow">ORDER CREATED</span>

            <h1>Pesanan Berhasil Dibuat!</h1>

            <div class="order-info">

                <p>
                    Kode Pesanan
                    <strong>
                        <?= e($order["order_code"]) ?>
                    </strong>
                </p>

                <p>
                    Total Produk
                    <strong>
                        <?= rupiah($order["total"]) ?>
                    </strong>
                </p>

                <p>
                    Status
                    <span class="status <?= e(orderStatusTone($order["status"])) ?>">
                        <?= e(orderStatusLabel($order["status"])) ?>
                    </span>
                </p>

            </div>

            <p class="checkout-note">
                Pesananmu berhasil dicatat.
                Klik Bayar Sekarang untuk melanjutkan
                pembayaran.
            </p>

            <?php if ($order["status"] === "menunggu_pembayaran"): ?>

                <a
                    href="<?= e(
                        baseUrl(
                            "customer/payment.php?order_id=" .
                            (int) $order["id"]
                        )
                    ) ?>"
                    class="btn btn-block"
                >
                    Bayar Sekarang
                </a>

            <?php endif; ?>

            <a
                href="<?= e(baseUrl("customer/order_tracking.php?order_id=" . (int) $order["id"])) ?>"
                class="btn btn-outline btn-block"
            >
                Lacak Pesanan
            </a>

            <a
                href="<?= e(baseUrl("customer/catalog.php")) ?>"
                class="btn btn-outline btn-block"
            >
                Kembali ke Katalog
            </a>

        </div>

    </div>

</main>

</body>
</html>
