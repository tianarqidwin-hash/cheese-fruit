
<?php
require_once "../includes/functions.php";
requireCustomer();

if (empty($_SESSION["cart"])) {
    header("Location: cart.php");
    exit;
}

$error = "";
$cart = $_SESSION["cart"];

// Proses pembuatan pesanan
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    verifyCsrf();

    try {
        $pdo->beginTransaction();

        // Urutkan ID untuk mengurangi risiko deadlock
        ksort($cart, SORT_NUMERIC);

        $items = [];
        $total = 0;

        foreach ($cart as $id => $quantity) {

            $id = (int) $id;
            $quantity = (int) $quantity;

            if ($quantity < 1) {
                throw new Exception(
                    "Jumlah produk tidak valid."
                );
            }

            // Kunci baris produk selama transaksi
            $stmt = $pdo->prepare(
                "SELECT id, name, price, stock
                 FROM products
                 WHERE id = ? AND is_active = 1
                 FOR UPDATE"
            );

            $stmt->execute([$id]);
            $product = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$product) {
                throw new Exception(
                    "Ada produk yang tidak tersedia."
                );
            }

            if ($quantity > (int) $product["stock"]) {
                throw new Exception(
                    "Stok " . $product["name"] .
                    " tidak mencukupi."
                );
            }

            $subtotal = (float) $product["price"] * $quantity;
            $total += $subtotal;

            $items[] = [
                "id" => $id,
                "quantity" => $quantity,
                "price" => $product["price"],
                "subtotal" => $subtotal
            ];
        }

        if (empty($items)) {
            throw new Exception(
                "Keranjang tidak memiliki produk."
            );
        }

        // Kode pesanan unik
        $orderCode = "CS-" .
            strtoupper(bin2hex(random_bytes(8)));

        // Simpan pesanan utama
        $stmt = $pdo->prepare(
            "INSERT INTO orders
             (user_id, order_code, total, status)
             VALUES (?, ?, ?, 'menunggu_pembayaran')"
        );

        $stmt->execute([
            $_SESSION["user"]["id"],
            $orderCode,
            $total
        ]);

        $orderId = $pdo->lastInsertId();

        // Simpan detail pesanan
        $insertItem = $pdo->prepare(
            "INSERT INTO order_items
             (order_id, product_id, quantity, price, subtotal)
             VALUES (?, ?, ?, ?, ?)"
        );

        // Kurangi stok
        $updateStock = $pdo->prepare(
            "UPDATE products
             SET stock = stock - ?
             WHERE id = ? AND stock >= ?"
        );

        foreach ($items as $item) {

            $insertItem->execute([
                $orderId,
                $item["id"],
                $item["quantity"],
                $item["price"],
                $item["subtotal"]
            ]);

            $updateStock->execute([
                $item["quantity"],
                $item["id"],
                $item["quantity"]
            ]);

            if ($updateStock->rowCount() !== 1) {
                throw new Exception(
                    "Stok berubah. Silakan coba lagi."
                );
            }
        }

        $pdo->commit();

        // Hapus keranjang hanya setelah transaksi sukses
        $_SESSION["cart"] = [];

        header(
            "Location: order_success.php?id=" . (int) $orderId
        );
        exit;

    } catch (Exception $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $error = $e->getMessage();
    }
}

// Tampilkan ringkasan checkout terbaru
$items = [];
$total = 0;

foreach ($_SESSION["cart"] as $id => $quantity) {

    $stmt = $pdo->prepare(
        "SELECT id, name, price, stock, is_active
         FROM products WHERE id = ?"
    );

    $stmt->execute([(int) $id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product || !$product["is_active"]) {
        $error = "Ada produk yang tidak tersedia. Periksa keranjang.";
        continue;
    }

    $product["quantity"] = (int) $quantity;
    $product["subtotal"] =
        $product["price"] * $product["quantity"];

    if ($quantity > $product["stock"]) {
        $error = "Stok berubah. Periksa keranjang sebelum checkout.";
    }

    $items[] = $product;
    $total += $product["subtotal"];
}

function e($value) {
    return htmlspecialchars(
        (string) $value,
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
          content="width=device-width, initial-scale=1.0">

    <title>Checkout | Cheese Suit</title>

    <link rel="stylesheet"
          href="../assets/css/style.css">
</head>
<body>

//naviigasi//
<?php require __DIR__ . "/../includes/customer_nav.php"; ?>

<main class="container">

    <div class="page-heading">
        <div>
            <span class="eyebrow">FINAL STEP</span>
            <h1>Checkout Pesanan</h1>
            <p>Periksa rincian pesananmu.</p>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="alert error"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="card checkout-card">

        <h2>Ringkasan Pesanan</h2>

        <p>
            Pelanggan:
            <strong>
                <?= e($_SESSION["user"]["name"]) ?>
            </strong>
        </p>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th>Jumlah</th>
                        <th>Harga</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>

                <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= e($item["name"]) ?></td>
                        <td><?= (int) $item["quantity"] ?></td>
                        <td><?= rupiah($item["price"]) ?></td>
                        <td><?= rupiah($item["subtotal"]) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="cart-summary">
            <p>Total produk</p>
            <h2><?= rupiah($total) ?></h2>

            <p class="checkout-note">
                Belum termasuk biaya pengiriman.
                Pembayaran dan pengiriman akan
                ditambahkan pada tahap berikutnya.
            </p>

            <form method="POST">
                <input type="hidden"
                       name="csrf_token"
                       value="<?= e(csrfToken()) ?>">

                <button class="btn"
                        type="submit"
                        <?= $error || empty($items)
                            ? "disabled"
                            : "" ?>>
                    Buat Pesanan Sekarang
                </button>
            </form>

            <p>
                <a href="cart.php">← Kembali ke keranjang</a>
            </p>
        </div>

    </div>

</main>

</body>
</html>
