
<?php
// Jalankan hanya melalui terminal PHP (CLI)
if (PHP_SAPI !== "cli") {
    http_response_code(403);
    exit("Akses ditolak.");
}

require_once __DIR__ . "/config/midtrans.php";

$orderCode = $argv[1] ?? "";

if ($orderCode === "") {
    exit("Masukkan kode pesanan.\n");
}

try {
    $result = \Midtrans\Transaction::status(
        $orderCode
    );

    echo "Order ID: "
        . ($result->order_id ?? "-") . "\n";

    echo "Status: "
        . ($result->transaction_status ?? "-") . "\n";

    echo "Jumlah: "
        . ($result->gross_amount ?? "-") . "\n";

} catch (Throwable $e) {
    echo "Gagal memeriksa transaksi: "
        . $e->getMessage() . "\n";
}
