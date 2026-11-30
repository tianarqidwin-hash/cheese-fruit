<?php

// MIDTRANS WEBHOOK - CHEESE FRUIT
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

    if ($rawBody === false || $rawBody === "") {
        throw new InvalidArgumentException(
            "Notifikasi kosong."
        );
    }

    $notification = json_decode($rawBody, true);

    if (!is_array($notification)) {
        throw new InvalidArgumentException(
            "Format notifikasi tidak valid."
        );
    }

    // 2. Ambil data notifikasi
    $orderCode = $notification["order_id"] ?? "";
    $statusCode = $notification["status_code"] ?? "";
    $grossAmount = $notification["gross_amount"] ?? "";
    $signatureKey = $notification["signature_key"] ?? "";

    if (
        !is_string($orderCode) ||
        $orderCode === "" ||
        strlen($orderCode) > 50
    ) {
        throw new InvalidArgumentException(
            "Kode pesanan tidak valid."
        );
    }

    if (
        !is_string($statusCode) ||
        !preg_match('/^\d+$/D', $statusCode)
    ) {
        throw new InvalidArgumentException(
            "Status code tidak valid."
        );
    }

    if (
        !is_string($grossAmount) ||
        !preg_match('/^\d+(\.\d{1,2})?$/D', $grossAmount)
    ) {
        throw new InvalidArgumentException(
            "Nominal pembayaran tidak valid."
        );
    }

    if (
        !is_string($signatureKey) ||
        !preg_match('/^[a-f0-9]{128}$/iD', $signatureKey)
    ) {
        throw new InvalidArgumentException(
            "Signature tidak valid."
        );
    }

    // 3. Validasi signature Midtrans
    $serverKey = \Midtrans\Config::$serverKey ?? "";

    if ($serverKey === "") {
        throw new RuntimeException(
            "Midtrans Server Key belum dikonfigurasi."
        );
    }

   $expectedSignature = hash(
    "sha512",
    $orderCode .
    $statusCode .
    $grossAmount .
    $midtransSignatureSecretKey
    );

    if (!hash_equals(
        $expectedSignature,
        strtolower($signatureKey)
    )) {

        error_log(
            "[CHEESE-FRUIT MIDTRANS] Signature tidak valid: " .
            $orderCode
        );

        http_response_code(401);

        echo json_encode([
            "success" => false,
            "message" => "Invalid signature"
        ]);

        exit;
    }

    // 4. Verifikasi status langsung ke API Midtrans
    // Gunakan order_id, bukan transaction_id dari notifikasi.
    $remote = \Midtrans\Transaction::status(
        $orderCode
    );

    $remoteOrderCode =
        (string) ($remote->order_id ?? "");

    $transactionStatus =
        (string) ($remote->transaction_status ?? "");

    $fraudStatus =
        (string) ($remote->fraud_status ?? "");

    $remoteGrossAmount =
        (string) ($remote->gross_amount ?? "");

    $paymentType =
        (string) ($remote->payment_type ?? "other");

    // 5. Pastikan order ID sesuai
    if ($remoteOrderCode !== $orderCode) {
        throw new RuntimeException(
            "Order ID Midtrans tidak cocok."
        );
    }

    // Normalisasi nominal tanpa perbandingan float
    $normalizeAmount = static function ($amount) {

        $amount = trim((string) $amount);

        if (!preg_match(
            '/^\d+(\.\d{1,2})?$/D',
            $amount
        )) {
            return null;
        }

        $parts = explode(".", $amount, 2);

        $whole = ltrim($parts[0], "0");

        if ($whole === "") {
            $whole = "0";
        }

        $decimal = str_pad(
            $parts[1] ?? "",
            2,
            "0"
        );

        return $whole . "." . $decimal;
    };

    // 6. Mulai transaksi database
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

    // 7. Periksa nominal pembayaran
    $midtransTotal = $normalizeAmount(
        $remoteGrossAmount
    );

    $databaseTotal = $normalizeAmount(
        $order["total"]
    );

    $notificationTotal = $normalizeAmount(
        $grossAmount
    );

    if (
        $midtransTotal === null ||
        $databaseTotal === null ||
        $notificationTotal === null ||
        $midtransTotal !== $databaseTotal ||
        $notificationTotal !== $databaseTotal
    ) {
        throw new RuntimeException(
            "Nominal pembayaran tidak sesuai."
        );
    }

    // 8. Tentukan apakah transaksi sudah dibayar
    $paymentSuccess = (
        $transactionStatus === "settlement" ||
        (
            $transactionStatus === "capture" &&
            $fraudStatus === "accept"
        )
    );

    if ($paymentSuccess) {

        // Pesanan dibatalkan tidak boleh
        // otomatis berubah menjadi diterima
        if ($order["status"] === "dibatalkan") {
            throw new RuntimeException(
                "Pesanan sudah dibatalkan."
            );
        }

        // 9. Periksa pembayaran yang sudah diterima
        $stmt = $pdo->prepare(
            "SELECT id
             FROM payments
             WHERE order_id = ?
               AND status = 'diterima'
             LIMIT 1"
        );

        $stmt->execute([$order["id"]]);

        $existingPayment = $stmt->fetchColumn();

        // 10. Catat pembayaran jika belum ada
        if (!$existingPayment) {

            $paymentType = preg_replace(
                '/[^a-zA-Z0-9_]/',
                "",
                $paymentType
            );

            if ($paymentType === "") {
                $paymentType = "other";
            }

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

        // 11. Ubah status menjadi pesanan diterima
        // Tahap berikutnya dilanjutkan dari panel admin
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
                 SET status = 'diterima'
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

    // 12. Simpan semua perubahan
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
