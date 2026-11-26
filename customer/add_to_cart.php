
<?php
require_once "../includes/functions.php";
requireCustomer();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: catalog.php");
    exit;
}

verifyCsrf();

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

if (!$productId || !$quantity || $quantity < 1) {
    header("Location: catalog.php");
    exit;
}

// Periksa produk dan stok di database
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

if (!isset($_SESSION["cart"])) {
    $_SESSION["cart"] = [];
}

$previousQty = (int) (
    $_SESSION["cart"][$productId] ?? 0
);

$newQty = $previousQty + $quantity;

if ($newQty > (int) $product["stock"]) {
    exit(
        "Jumlah melebihi stok yang tersedia. " .
        '<a href="cart.php">Kembali ke keranjang</a>'
    );
}

// Keranjang disimpan sementara di PHP Session
$_SESSION["cart"][$productId] = $newQty;

header("Location: cart.php");
exit;
