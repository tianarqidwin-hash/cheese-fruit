
<?php
require_once "../includes/functions.php";
requireAdmin();

// Hanya menerima permintaan POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: orders.php");
    exit;
}

verifyCsrf();

$orderId = filter_input(
    INPUT_POST,
    "order_id",
    FILTER_VALIDATE_INT
);

$newStatus = $_POST["status"] ?? "";

if (!$orderId || $newStatus !== "selesai") {
    http_response_code(400);
    exit("Permintaan tidak valid.");
}

try {
    $pdo->beginTransaction();

    // Kunci pesanan selama proses pembaruan
    $stmt = $pdo->prepare(
        "SELECT id, status
         FROM orders
         WHERE id = ?
         FOR UPDATE"
    );

    $stmt->execute([$orderId]);

    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        throw new Exception("Pesanan tidak ditemukan.");
    }

    // Hanya pesanan diproses yang boleh diselesaikan
    if ($order["status"] !== "diproses") {
        throw new Exception(
            "Hanya pesanan yang sedang diproses " .
            "yang bisa ditandai selesai."
        );
    }

    // Pastikan pembayaran sudah diterima
    $stmt = $pdo->prepare(
        "SELECT COUNT(*)
         FROM payments
         WHERE order_id = ?
           AND status = 'diterima'"
    );

    $stmt->execute([$orderId]);

    if ((int)$stmt->fetchColumn() < 1) {
        throw new Exception(
            "Pembayaran belum diverifikasi."
        );
    }

    $stmt = $pdo->prepare(
        "UPDATE orders
         SET status = 'selesai'
         WHERE id = ? AND status = 'diproses'"
    );

    $stmt->execute([$orderId]);

    if ($stmt->rowCount() !== 1) {
        throw new Exception(
            "Status pesanan gagal diperbarui."
        );
    }

    $pdo->commit();

    header(
        "Location: orders.php?id=" .
        $orderId . "&updated=1"
    );
    exit;

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    http_response_code(400);

    echo "<h3>Gagal mengubah status</h3>";
    echo "<p>" . htmlspecialchars(
        $e->getMessage(),
        ENT_QUOTES,
        "UTF-8"
    ) . "</p>";

    echo '<a href="orders.php">Kembali ke Pesanan</a>';
}
