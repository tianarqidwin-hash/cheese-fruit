
<?php
require_once "../includes/functions.php";
requireCustomer();


$stmt = $pdo->query(
    "SELECT id, name, description, price, stock, image
     FROM products
     WHERE is_active = 1
     ORDER BY id DESC"
);

$products = $stmt->fetchAll(PDO::FETCH_ASSOC);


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

    <title>Katalog Produk | Cheese Fruit</title>

    <link rel="stylesheet"
          href="../assets/css/style.css">
</head>
<body>

<?php require __DIR__ . "/../includes/customer_nav.php"; ?>

<section class="catalog-hero">
    <div class="container">
        <span class="eyebrow">MADE WITH LOVE</span>
        <h1>Something sweet for your day.</h1>
        <p>
            Jelajahi pilihan camilan Cheese
            yang manis dan gurih.
        </p>
    </div>
</section>

<main class="container">

    <div class="page-heading">
        <div>
            <span class="eyebrow">OUR COLLECTION</span>
            <h2>Katalog Produk</h2>
            <p>Pilih camilan favoritmu.</p>
        </div>
    </div>

    <div class="product-grid">

        <?php foreach ($products as $product): ?>

            <article class="product-card">

                <div class="product-info">

                    <span class="eyebrow"></span>

                    
                    <?php if (!empty($product["image"])): ?>

                        <div class="catalog-image-box">
                            
                <img
                    src="/cheese-fruit/<?= htmlspecialchars(
                        $product["image"],
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>"
                    alt="<?= htmlspecialchars(
                        $product["name"],
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>"
                    class="catalog-product-image"
                    style="width:100%; height:220px; object-fit:cover; object-position:center; display:block;">

                        </div>

                    <?php else: ?>

                        <div class="catalog-image-placeholder">
                            🧀
                        </div>

                    <?php endif; ?>



                    <h3>
                        <?= e($product["name"]) ?>
                    </h3>

                    <p>
                        <?= e($product["description"]) ?>
                    </p>

                    <div class="product-bottom">

                        <strong class="price">
                            Rp <?= number_format(
                                $product["price"], 0, ",", "."
                            ) ?>
                        </strong>

                        <span class="stock">
                            <?= $product["stock"] > 0
                                ? "Stok: " . (int) $product["stock"]
                                : "Stok habis" ?>
                        </span>

                    </div>

                    
<?php if ($product["stock"] > 0): ?>

    <form action="add_to_cart.php" method="POST">

        <input type="hidden"
               name="csrf_token"
               value="<?= htmlspecialchars(csrfToken()) ?>">

        <input type="hidden"
               name="product_id"
               value="<?= (int) $product["id"] ?>">

        <input type="hidden"
               name="quantity"
               value="1">

        <button type="submit" class="btn">
            + Keranjang
        </button>

    </form>

<?php else: ?>

    <button class="btn" disabled>
        Stok Habis
    </button>

<?php endif; ?>


                </div>
            </article>

        <?php endforeach; ?>

    </div>

    <?php if (count($products) === 0): ?>
        <div class="card">
            <p>Belum ada produk yang tersedia.</p>
        </div>
    <?php endif; ?>

</main>

<footer class="footer">
    <div class="container">
        <strong>CHEESE FRUIT.</strong>
        <p>Sweet moments, cheesy bites.</p>
    </div>
</footer>

</body>
</html>
