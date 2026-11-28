<?php

require_once __DIR__ . "/../includes/functions.php";
requireAdmin();

// Hanya menerima permintaan POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: orders.php");
    exit;
}

// Validasi CSRF
verifyCsrf();

// Validasi ID pesanan
$orderId = filter_input(
    INPUT_POST,
    "order_id",
    FILTER_VALIDATE_INT
);

$newStatus = $_POST["status"] ?? "";

if (
    $orderId === false ||
    $orderId === null ||
    $orderId < 1 ||
    $newStatus !== "selesai"
) {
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
        throw new DomainException(
            "Pesanan tidak ditemukan."
        );
    }

    // Hanya pesanan diproses yang boleh diselesaikan
    if ($order["status"] !== "diproses") {
        throw new DomainException(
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

    if ((int) $stmt->fetchColumn() < 1) {
        throw new DomainException(
            "Pembayaran belum diverifikasi."
        );
    }

    // Perbarui status pesanan
    $stmt = $pdo->prepare(
        "UPDATE orders
         SET status = 'selesai'
         WHERE id = ?
           AND status = 'diproses'"
    );

    $stmt->execute([$orderId]);

    if ($stmt->rowCount() !== 1) {
        throw new DomainException(
            "Status pesanan gagal diperbarui."
        );
    }

    // Simpan perubahan
    $pdo->commit();

    header(
        "Location: orders.php?id=" .
        (int) $orderId . "&updated=1"
    );

    exit;

} catch (Throwable $e) {

    // Batalkan transaksi jika terjadi kegagalan
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // Catat kesalahan untuk pemeriksaan Railway
    error_log(
        "Update order status error: " .
        $e->getMessage()
    );

    http_response_code(400);

    // Tampilkan pesan yang aman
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
