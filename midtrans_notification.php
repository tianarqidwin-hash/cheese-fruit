
<?php

// MIDTRANS WEBHOOK - CHEESE SUIT
// Digunakan untuk menerima notifikasi pembayaran.

require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/config/midtrans.php";

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

// Webhook hanya menerima POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);

    echo json_encode([
        "success" => false,
        "message" => "Method not allowed"
    ]);

    exit;
}

try {

    // 1. Baca notifikasi dari Midtrans
    $rawBody = file_get_contents("php://input");

$debugFile = "C:/xampp/cheese-fruit-webhook-debug.log";

file_put_contents(
    $debugFile,
    date("Y-m-d H:i:s") .
    " | Webhook menerima " .
    strlen($rawBody) .
    " byte data" .
    PHP_EOL,
    FILE_APPEND | LOCK_EX
);


error_log(
    "[CHEESE-FRUIT BODY CHECK] " .
    "Method: " . $_SERVER["REQUEST_METHOD"] .
    " | Content-Type: " .
    ($_SERVER["CONTENT_TYPE"] ?? "-") .
    " | Body length: " . strlen($rawBody)
);

    $notification = json_decode($rawBody, true);

    if (!is_array($notification)) {
        throw new InvalidArgumentException(
            "Format notifikasi tidak valid."
        );
    }

    $orderCode = $notification["order_id"] ?? "";
    $transactionId = $notification["transaction_id"] ?? "";

    if (
        !is_string($orderCode) ||
        $orderCode === "" ||
        strlen($orderCode) > 30
    ) {
        throw new InvalidArgumentException(
            "Kode pesanan tidak valid."
        );
    }

    // 2. Minta status transaksi langsung dari API Midtrans
    // Gunakan transaction_id jika tersedia.
    // Ini membantu jika pencarian lewat order_id gagal.
    $lookupId = (
        is_string($transactionId) &&
        $transactionId !== "" &&
        strlen($transactionId) <= 100
    )
        ? $transactionId
        : $orderCode;

    $remote = \Midtrans\Transaction::status(
        $lookupId
    );
    
error_log(
    date("Y-m-d H:i:s") .
    " | API berhasil dipanggil" .
    " | Order ID: " .
    ($remote->order_id ?? "-") .
    " | Transaction Status: " .
    ($remote->transaction_status ?? "-") .
    PHP_EOL,
    3,
    "C:/xampp/cheese-fruit-webhook-debug.log"
);


    // 3. Ambil hasil verifikasi dari Midtrans
    $remoteOrderCode =
        (string) ($remote->order_id ?? "");

    $transactionStatus =
        (string) ($remote->transaction_status ?? "");

    $fraudStatus =
        (string) ($remote->fraud_status ?? "");

    $grossAmount =
        (string) ($remote->gross_amount ?? "");

    $paymentType =
        (string) ($remote->payment_type ?? "midtrans");

    // Catat informasi diagnosis di log Apache
    // Jangan mencatat Server Key atau token
    error_log(
        "[CHEESE-FRUIT MIDTRANS] " .
        "Order: " . $orderCode .
        " | Status API: " . $transactionStatus .
        " | Fraud: " . $fraudStatus
    );

    // 4. Pastikan transaksi milik pesanan yang benar
    if ($remoteOrderCode !== $orderCode) {
        throw new RuntimeException(
            "Order ID Midtrans tidak cocok."
        );
    }

    // 5. Mulai transaksi database
    $pdo->beginTransaction();

    // Kunci pesanan agar notifikasi berulang
    // tidak membuat pembayaran ganda
    $stmt = $pdo->prepare(
        "SELECT id, total, status
         FROM orders
         WHERE order_code = ?
         FOR UPDATE"
    );

    $stmt->execute([$orderCode]);

    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        throw new RuntimeException(
            "Pesanan Cheese fruit tidak ditemukan."
        );
    }

    // 6. Periksa nominal pembayaran
    if (
        !preg_match(
            '/^\d+(\.\d{1,2})?$/',
            $grossAmount
        )
    ) {
        throw new RuntimeException(
            "Nominal Midtrans tidak valid."
        );
    }

    $midtransTotal = number_format(
        (float) $grossAmount,
        2,
        ".",
        ""
    );

    $databaseTotal = number_format(
        (float) $order["total"],
        2,
        ".",
        ""
    );

    if ($midtransTotal !== $databaseTotal) {
        throw new RuntimeException(
            "Nominal pembayaran tidak sesuai."
        );
    }

    // 7. Tentukan apakah transaksi sudah dibayar
    $paymentSuccess = (
        $transactionStatus === "settlement" ||
        (
            $transactionStatus === "capture" &&
            $fraudStatus === "accept"
        )
    );

    if ($paymentSuccess) {

        // Pesanan dibatalkan tidak boleh
        // otomatis berubah menjadi diproses
        if ($order["status"] === "dibatalkan") {
            throw new RuntimeException(
                "Pesanan sudah dibatalkan."
            );
        }

        // 8. Periksa pembayaran yang sudah diterima
        $stmt = $pdo->prepare(
            "SELECT id
             FROM payments
             WHERE order_id = ?
               AND status = 'diterima'
             LIMIT 1"
        );

        $stmt->execute([$order["id"]]);

        $existingPayment = $stmt->fetchColumn();

        // 9. Catat pembayaran jika belum ada
        if (!$existingPayment) {

            $method = "midtrans_" .
                substr($paymentType, 0, 30);

            $stmt = $pdo->prepare(
                "INSERT INTO payments
                 (
                    order_id,
                    payment_method,
                    amount,
                    proof_image,
                    status
                 )
                 VALUES (
                    ?, ?, ?, NULL, 'diterima'
                 )"
            );

            $stmt->execute([
                $order["id"],
                $method,
                $order["total"]
            ]);
        }

        // 10. Ubah status pesanan menjadi diproses
        // Jangan mengubah pesanan yang sudah selesai
        if (in_array(
            $order["status"],
            [
                "menunggu_pembayaran",
                "menunggu_verifikasi"
            ],
            true
        )) {

            $stmt = $pdo->prepare(
                "UPDATE orders
                 SET status = 'diproses'
                 WHERE id = ?"
            );

            $stmt->execute([$order["id"]]);
        }

        error_log(
            "[CHEESE-FRUIT MIDTRANS] " .
            "Pembayaran terverifikasi: " .
            $orderCode
        );

    } else {

        // Pending, deny, expire, cancel
        // tidak dianggap sebagai pembayaran lunas.
        error_log(
            "[CHEESE-FRUIT MIDTRANS] " .
            "Belum berhasil: " .
            $orderCode .
            " | " . $transactionStatus
        );
    }

    // 11. Simpan semua perubahan
    $pdo->commit();

    http_response_code(200);

    echo json_encode([
        "success" => true,
        "message" => "Notification processed"
    ]);

} catch (InvalidArgumentException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log(
        "[CHEESE-FRUIT MIDTRANS] " .
        $e->getMessage()
    );

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Invalid notification"
    ]);

} catch (Throwable $e) {

error_log(
    date("Y-m-d H:i:s") .
    " | WEBHOOK ERROR: " .
    $e->getMessage() .
    PHP_EOL,
    3,
    "C:/xampp/cheese-fruit-webhook-debug.log"
);

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log(
        "[CHEESE-FRUIT MIDTRANS ERROR] " .
        $e->getMessage()
    );

    http_response_code(503);

    echo json_encode([
        "success" => false,
        "message" => "Notification processing failed"
    ]);
}

exit;
