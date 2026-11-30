<?php

require_once __DIR__ . "/../includes/functions.php";
requireAdmin();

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

$newStatus = (string) ($_POST["status"] ?? "");
$knownStatuses = [
    "diterima",
    "diproses",
    "diantar",
    "selesai"
];

if (
    $orderId === false ||
    $orderId === null ||
    $orderId < 1 ||
    !in_array($newStatus, $knownStatuses, true)
) {
    http_response_code(400);
    exit("Permintaan tidak valid.");
}

try {

    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        "SELECT id, status
         FROM orders
         WHERE id = ?
         FOR UPDATE"
    );

    $stmt->execute([$orderId]);

    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        throw new DomainException(
            "Pesanan tidak ditemukan."
        );
    }

    $currentStatus = (string) $order["status"];
    $allowedStatuses = orderNextStatuses($currentStatus);

    if (!in_array($newStatus, $allowedStatuses, true)) {
        throw new DomainException(
            "Transisi status pesanan tidak diizinkan."
        );
    }

    $stmt = $pdo->prepare(
        "SELECT COUNT(*)
         FROM payments
         WHERE order_id = ?
           AND status = 'diterima'"
    );

    $stmt->execute([$orderId]);

    if ((int) $stmt->fetchColumn() < 1) {
        throw new DomainException(
            "Pembayaran belum diverifikasi."
        );
    }

    $stmt = $pdo->prepare(
        "UPDATE orders
         SET status = ?
         WHERE id = ?
           AND status = ?"
    );

    $stmt->execute([
        $newStatus,
        $orderId,
        $currentStatus
    ]);

    if ($stmt->rowCount() !== 1) {
        throw new DomainException(
            "Status pesanan gagal diperbarui."
        );
    }

    $pdo->commit();

    header(
        "Location: orders.php?id=" .
        (int) $orderId . "&updated=1"
    );

    exit;

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log(
        "Update order status error: " .
        $e->getMessage()
    );

    http_response_code(400);

    $message = $e instanceof DomainException
        ? $e->getMessage()
        : "Terjadi kesalahan saat memperbarui status pesanan.";

    echo "<h3>Gagal mengubah status</h3>";

    echo "<p>" . htmlspecialchars(
        $message,
        ENT_QUOTES,
        "UTF-8"
    ) . "</p>";

    echo '<a href="orders.php">Kembali ke Pesanan</a>';
}
