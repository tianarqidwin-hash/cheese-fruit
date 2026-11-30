<?php
require_once "../includes/functions.php";
requireCustomer();

if (!isset($_SESSION["cart"])) {
    $_SESSION["cart"] = [];
}

$error = "";

// Mengubah jumlah atau menghapus produk
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    verifyCsrf();

    $id = (int) ($_POST["product_id"] ?? 0);
    $action = $_POST["action"] ?? "";

    if ($action === "remove") {
        unset($_SESSION["cart"][$id]);
    }

    if ($action === "update") {
        $qty = filter_var(
            $_POST["quantity"] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($qty === false || $qty < 0) {
            $error = "Jumlah produk tidak valid.";
        } elseif ($qty === 0) {
            unset($_SESSION["cart"][$id]);
        } else {
            $stmt = $pdo->prepare(
                "SELECT stock FROM products
                 WHERE id = ? AND is_active = 1"
            );
            $stmt->execute([$id]);
            $product = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$product || $qty > $product["stock"]) {
                $error = "Stok produk tidak mencukupi.";
            } else {
                $_SESSION["cart"][$id] = $qty;
            }
        }
    }

    if (!$error) {
        header("Location: cart.php");
        exit;
    }
}

// Mengambil detail produk dari MySQL
$items = [];
$total = 0;

foreach ($_SESSION["cart"] as $id => $qty) {
    $stmt = $pdo->prepare(
        "SELECT id, name, price, stock, is_active
         FROM products
         WHERE id = ?"
    );
    $stmt->execute([(int) $id]);

    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product || !$product["is_active"]) {
        unset($_SESSION["cart"][$id]);
        continue;
    }

    $product["quantity"] = (int) $qty;
    $product["subtotal"] =
        $product["price"] * $product["quantity"];

    $total += $product["subtotal"];
    $items[] = $product;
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

    <title>Keranjang | Cheese Fruit</title>

    <link rel="stylesheet"
          href="../assets/css/style.css">
</head>
<body>
    
<?php require __DIR__ . "/../includes/customer_nav.php"; ?>

<main class="container">

    <div class="page-heading">
        <div>
            <span class="eyebrow">YOUR SHOPPING BAG</span>
            <h1>Keranjang Belanja</h1>
            <p>Periksa produk pilihanmu sebelum checkout.</p>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="alert error"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if (empty($items)): ?>

        <div class="card empty-state">
            <div class="empty-icon">🛒</div>
            <h2>Keranjang masih kosong</h2>
            <p>Yuk, pilih camilan Cheese Fruit favoritmu!</p>

            <a href="catalog.php" class="btn">
                Lihat Produk
            </a>
        </div>

    <?php else: ?>

        <div class="card">

            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Produk</th>
                            <th>Harga</th>
                            <th>Jumlah</th>
                            <th>Subtotal</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td>
                                <strong><?= e($item["name"]) ?></strong>
                            </td>

                            <td>
                                <?= rupiah($item["price"]) ?>
                            </td>

                            <td>
                                <form method="POST">
                                    <input type="hidden"
                                           name="csrf_token"
                                           value="<?= e(csrfToken()) ?>">

                                    <input type="hidden"
                                           name="product_id"
                                           value="<?= (int) $item["id"] ?>">

                                    <input type="hidden"
                                           name="action"
                                           value="update">

                                    <input type="number"
                                           name="quantity"
                                           class="qty-input"
                                           min="0"
                                           max="<?= (int) $item["stock"] ?>"
                                           value="<?= (int) $item["quantity"] ?>">

                                    <button class="btn btn-small btn-outline">
                                        Ubah
                                    </button>
                                </form>
                            </td>

                            <td>
                                <?= rupiah($item["subtotal"]) ?>
                            </td>

                            <td>
                                <form method="POST">
                                    <input type="hidden"
                                           name="csrf_token"
                                           value="<?= e(csrfToken()) ?>">

                                    <input type="hidden"
                                           name="product_id"
                                           value="<?= (int) $item["id"] ?>">

                                    <input type="hidden"
                                           name="action"
                                           value="remove">

                                    <button class="btn btn-small btn-outline">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="cart-summary">
                <p>Total belanja</p>
                <h2><?= rupiah($total) ?></h2>

                <a href="checkout.php" class="btn">
                    Lanjut Checkout →
                </a>
            </div>

        </div>

    <?php endif; ?>

</main>

</body>
</html>
