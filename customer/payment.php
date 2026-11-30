<?php

require_once __DIR__ . "/../includes/functions.php";
requireCustomer();

require_once __DIR__ . "/../config/midtrans.php";

// Ambil ID pesanan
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

// Ambil pesanan milik customer yang sedang login
$stmt = $pdo->prepare(
    "SELECT id, order_code, total, status, snap_token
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

$error = "";
$snapToken = null;

// Buat Snap Token hanya untuk pesanan yang menunggu pembayaran
if ($order["status"] === "menunggu_pembayaran") {

    try {

        // Gunakan token yang sudah tersimpan jika tersedia
        if (!empty($order["snap_token"])) {

            $snapToken = $order["snap_token"];

        } else {

            // Data transaksi Midtrans
            $params = [

                "transaction_details" => [
                    "order_id" => $order["order_code"],
                    "gross_amount" => (int) $order["total"]
                ],

                "customer_details" => [
                    "first_name" =>
                        $_SESSION["user"]["name"],

                    "email" =>
                        $_SESSION["user"]["email"]
                ]

            ];

            // Buat Snap Token menggunakan Server Key
            $newSnapToken = \Midtrans\Snap::getSnapToken(
                $params
            );

            if (
                !is_string($newSnapToken) ||
                $newSnapToken === ""
            ) {
                throw new RuntimeException(
                    "Snap Token tidak berhasil dibuat."
                );
            }

            // Simpan token hanya jika belum ada
            $update = $pdo->prepare(
                "UPDATE orders
                 SET snap_token = ?
                 WHERE id = ?
                   AND user_id = ?
                   AND snap_token IS NULL"
            );

            $update->execute([
                $newSnapToken,
                $orderId,
                $_SESSION["user"]["id"]
            ]);

            if ($update->rowCount() === 1) {

                $snapToken = $newSnapToken;

            } else {

                // Ambil token yang mungkin sudah dibuat
                // oleh request lain secara bersamaan
                $check = $pdo->prepare(
                    "SELECT snap_token
                     FROM orders
                     WHERE id = ?
                       AND user_id = ?
                     LIMIT 1"
                );

                $check->execute([
                    $orderId,
                    $_SESSION["user"]["id"]
                ]);

                $snapToken = $check->fetchColumn();

                if (!$snapToken) {
                    throw new RuntimeException(
                        "Snap Token gagal disimpan."
                    );
                }
            }
        }

    } catch (Throwable $e) {

        error_log(
            "Midtrans payment error: " .
            $e->getMessage()
        );

        $error =
            "Gagal menghubungkan pembayaran Midtrans. " .
            "Periksa konfigurasi dan koneksi internet.";
    }
}

// URL Snap.js menyesuaikan mode Midtrans
$snapJsUrl = \Midtrans\Config::$isProduction
    ? "https://app.midtrans.com/snap/snap.js"
    : "https://app.sandbox.midtrans.com/snap/snap.js";

// URL kembali setelah proses pembayaran
$ordersUrl = baseUrl("customer/my_orders.php");

if (!function_exists("e")) {
    function e($value) {
        return htmlspecialchars(
            (string) $value,
            ENT_QUOTES,
            "UTF-8"
        );
    }
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Pembayaran - Cheese Fruit</title>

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

        <div class="payment-summary">

            <div>

                <h2>
                    <?= e($order["order_code"]) ?>
                </h2>

                <p>Total Pembayaran</p>

            </div>

            <div class="payment-amount">
                <?= rupiah($order["total"]) ?>
            </div>

        </div>


        <?php if ($error): ?>

            <div class="alert error">
                <?= e($error) ?>
            </div>

        <?php endif; ?>


        <?php if (
            $order["status"] === "menunggu_pembayaran"
            && $snapToken
        ): ?>

            <div class="alert info">
                Pilih Metode Pembayaran Anda.
            </div>

            <button id="pay-button" class="btn btn-block">
                Bayar Sekarang
            </button>

        <?php else: ?>

            <div class="alert info">

                Status pesanan:
                <?= e($order["status"]) ?>

            </div>

        <?php endif; ?>


        <a href="<?= e($ordersUrl) ?>" class="back-link">
            ← Kembali ke Pesanan Saya
        </a>

    </div>

</main>


<?php if ($snapToken): ?>

<script
    src="<?= e($snapJsUrl) ?>"
    data-client-key="<?= e(
        \Midtrans\Config::$clientKey
    ) ?>">
</script>

<script>

const payButton = document.getElementById("pay-button");

payButton?.addEventListener("click", function() {

    if (!window.snap) {
        alert("Layanan pembayaran belum berhasil dimuat.");
        return;
    }

    window.snap.pay(
        <?= json_encode($snapToken) ?>,
        {

            onSuccess: function() {

                window.location.href =
                    <?= json_encode($ordersUrl) ?>;

            },

            onPending: function() {

                window.location.href =
                    <?= json_encode($ordersUrl) ?>;

            },

            onError: function() {

                alert(
                    "Pembayaran belum berhasil."
                );

            },

            onClose: function() {

                console.log(
                    "Customer menutup halaman pembayaran."
                );

            }

        }
    );

});

</script>

<?php endif; ?>

</body>
</html>
