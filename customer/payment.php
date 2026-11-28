<?php

require_once __DIR__ . "/../includes/functions.php";
requireCustomer();

require_once __DIR__ . "/../config/midtrans.php";

$orderId = filter_input(
    INPUT_GET,
    "order_id",
    FILTER_VALIDATE_INT
);

if (!$orderId) {
    header("Location: my_orders.php");
    exit;
}

$stmt = $pdo->prepare(
    "SELECT id, order_code, total, status, snap_token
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

$error = "";
$snapToken = null;

if ($order["status"] === "menunggu_pembayaran") {
    try {

        if (!empty($order["snap_token"])) {
            $snapToken = $order["snap_token"];

        } else {

            $params = [
                "transaction_details" => [
                    "order_id" =>
                        $order["order_code"],

                    "gross_amount" =>
                        (int)$order["total"]
                ],
                "customer_details" => [
                    "first_name" =>
                        $_SESSION["user"]["name"],

                    "email" =>
                        $_SESSION["user"]["email"]
                ]
            ];

            $snapToken = \Midtrans\Snap::getSnapToken(
                $params
            );

            $update = $pdo->prepare(
                "UPDATE orders
                 SET snap_token = ?
                 WHERE id = ?
                   AND snap_token IS NULL"
            );

            $update->execute([
                $snapToken,
                $orderId
            ]);
        }

    } catch (Throwable $e) {

        error_log(
            "Midtrans error: " . $e->getMessage()
        );

        $error =
            "Gagal menghubungkan pembayaran Midtrans. " .
            "Periksa konfigurasi dan koneksi internet.";
    }
}

function e($value) {
    return htmlspecialchars(
        (string)$value,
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
          content="width=device-width, initial-scale=1">

    <title>Pembayaran - Cheese Suit</title>

    <link rel="stylesheet"
          href="../assets/css/style.css">
</head>
<body>

<?php require __DIR__ .
    "/../includes/customer_nav.php"; ?>

<main class="container">

    <div class="page-heading">
        <div>
            <span class="eyebrow">CHECKOUT PAGES</span>

            <h1>Halaman Pembayaran </h1>

            <p>
                Selesaikan pembayaran anda.
            </p>
        </div>
    </div>

    <div class="card checkout-card">

        <h2>
            <?= htmlspecialchars(
                $order["order_code"]
            ) ?>
        </h2>

        <p>Total Pembayaran</p>

        <h2>
            <?= rupiah($order["total"]) ?>
        </h2>

        <?php if ($error): ?>
            <div class="alert error">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <?php if (
            $order["status"] === "menunggu_pembayaran"
            && $snapToken
        ): ?>

            <div class="alert">
                Pilih Metode Pembayaran Anda.
            </div>

            <button id="pay-button" class="btn">
                Bayar Sekarang
            </button>

        <?php else: ?>

            <div class="alert">
                Status pesanan:
                <?= e($order["status"]) ?>
            </div>

        <?php endif; ?>

        <p style="margin-top:20px">
            <a href="my_orders.php">
                ← Kembali ke Pesanan Saya
            </a>
        </p>

    </div>

</main>

<?php if ($snapToken): ?>

<script
    src="https://app.sandbox.midtrans.com/snap/snap.js"
    data-client-key="<?= e(
        \Midtrans\Config::$clientKey
    ) ?>">
</script>

<script>
document.getElementById("pay-button")
    ?.addEventListener("click", function() {

        window.snap.pay(
            <?= json_encode($snapToken) ?>,
            {
                onSuccess: function() {
                    window.location.href =
                        "my_orders.php";
                },

                onPending: function() {
                    window.location.href =
                        "my_orders.php";
                },

                onError: function() {
                    alert(
                        "Pembayaran belum berhasil."
                    );
                }
            }
        );
    });
</script>

<?php endif; ?>

</body>
</html>
