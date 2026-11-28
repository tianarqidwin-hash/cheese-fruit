<?php

require_once __DIR__ . "/../includes/functions.php";

requireCustomer();

// Pastikan request menggunakan POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: catalog.php");
    exit;
}

// Validasi CSRF
verifyCsrf();

// Ambil data produk
$productId = filter_input(
    INPUT_POST,
    "product_id",
    FILTER_VALIDATE_INT
);

$quantity = filter_input(
    INPUT_POST,
    "quantity",
    FILTER_VALIDATE_INT
);

// Validasi input
if (!$productId || !$quantity || $quantity < 1) {
    header("Location: catalog.php");
    exit;
}

// Periksa produk dan stok database
$stmt = $pdo->prepare(
    "SELECT id, stock
     FROM products
     WHERE id = ? AND is_active = 1"
);

$stmt->execute([$productId]);

$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    exit("Produk tidak ditemukan atau tidak tersedia.");
}

// Inisialisasi keranjang
if (!isset($_SESSION["cart"])) {
    $_SESSION["cart"] = [];
}

// Hitung jumlah produk
$previousQty = (int) (
    $_SESSION["cart"][$productId] ?? 0
);

$newQty = $previousQty + $quantity;

// Periksa stok
if ($newQty > (int) $product["stock"]) {
    exit(
        "Jumlah melebihi stok yang tersedia. " .
        '<a href="cart.php">Kembali ke keranjang</a>'
    );
}

// Simpan ke session
$_SESSION["cart"][$productId] = $newQty;

// Kembali ke keranjang
header("Location: cart.php");
exit;
