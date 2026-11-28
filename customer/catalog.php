
<?php

require_once __DIR__ . "/../includes/functions.php";
requireCustomer();

// Mengambil produk aktif dari database
$stmt = $pdo->query(
    "SELECT id, name, description, price, stock, image
     FROM products
     WHERE is_active = 1
     ORDER BY id DESC"
);

$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fungsi keamanan output HTML
if (!function_exists("e")) {
    function e($value) {
        return htmlspecialchars(
            (string) $value,
            ENT_QUOTES,
            "UTF-8"
        );
    }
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

            <?php

            // Mengambil alamat gambar dari database
            $imagePath = trim(
                (string) ($product["image"] ?? "")
            );

            $imageSrc = "";

            if ($imagePath !== "") {

                // Menyamakan format pemisah folder
                $imagePath = str_replace(
                    "\\",
                    "/",
                    $imagePath
                );

                // Mendukung URL gambar eksternal
                if (preg_match(
                    '~^https?://~i',
                    $imagePath
                )) {

                    $imageSrc = $imagePath;

                } else {

                    // Menghapus slash di awal
                    $imagePath = ltrim(
                        $imagePath,
                        "/"
                    );

                    // Menghapus prefix folder lama
                    if (stripos(
                        $imagePath,
                        "cheese-fruit/"
                    ) === 0) {

                        $imagePath = substr(
                            $imagePath,
                            strlen("cheese-fruit/")
                        );

                    }

                    // Menghapus prefix relatif lama
                    while (strpos(
                        $imagePath,
                        "../"
                    ) === 0) {

                        $imagePath = substr(
                            $imagePath,
                            3
                        );

                    }

                    // Menyesuaikan lokasi folder gambar
                    if (strpos(
                        $imagePath,
                        "assets/"
                    ) === 0) {

                        $imageSrc = "../" . $imagePath;

                    } elseif (strpos(
                        $imagePath,
                        "images/"
                    ) === 0) {

                        $imageSrc = "../assets/" . $imagePath;

                    } elseif (strpos(
                        $imagePath,
                        "products/"
                    ) === 0) {

                        $imageSrc = "../assets/images/" . $imagePath;

                    } else {

                        // Jika database hanya menyimpan nama file
                        $imageSrc =
                            "../assets/images/products/" . $imagePath;

                    }

                }

            }

            ?>


            <article class="product-card">

                <div class="product-info">

                    <span class="eyebrow"></span>


                    <!-- GAMBAR PRODUK -->

                    <?php if (!empty($imageSrc)): ?>

                        <div class="catalog-image-box">

                            <img
                                src="<?= e($imageSrc) ?>"
                                alt="<?= e($product["name"]) ?>"
                                class="catalog-product-image"
                                loading="lazy"
                                style="
                                    width: 100%;
                                    height: 220px;
                                    object-fit: cover;
                                    object-position: center;
                                    display: block;
                                "
                            >

                        </div>

                    <?php else: ?>

                        <div class="catalog-image-placeholder">
                            🧀
                        </div>

                    <?php endif; ?>


                    <!-- NAMA PRODUK -->

                    <h3>
                        <?= e($product["name"]) ?>
                    </h3>


                    <!-- DESKRIPSI -->

                    <p>
                        <?= e($product["description"]) ?>
                    </p>


                    <!-- HARGA DAN STOK -->

                    <div class="product-bottom">

                        <strong class="price">

                            Rp <?= number_format(
                                $product["price"],
                                0,
                                ",",
                                "."
                            ) ?>

                        </strong>

                        <span class="stock">

                            <?= $product["stock"] > 0
                                ? "Stok: " . (int) $product["stock"]
                                : "Stok habis" ?>

                        </span>

                    </div>


                    <!-- TOMBOL KERANJANG -->

                    <?php if ($product["stock"] > 0): ?>

                        <form
                            action="add_to_cart.php"
                            method="POST"
                        >

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= e(csrfToken()) ?>"
                            >

                            <input
                                type="hidden"
                                name="product_id"
                                value="<?= (int) $product["id"] ?>"
                            >

                            <input
                                type="hidden"
                                name="quantity"
                                value="1"
                            >

                            <button
                                type="submit"
                                class="btn"
                            >
                                + Keranjang
                            </button>

                        </form>

                    <?php else: ?>

                        <button
                            class="btn"
                            disabled
                        >
                            Stok Habis
                        </button>

                    <?php endif; ?>


                </div>

            </article>

        <?php endforeach; ?>

    </div>


    <!-- JIKA PRODUK KOSONG -->

    <?php if (count($products) === 0): ?>

        <div class="card">

            <p>
                Belum ada produk yang tersedia.
            </p>

        </div>

    <?php endif; ?>


</main>


<!-- FOOTER -->

<footer class="footer">

    <div class="container">

        <strong>CHEESE FRUIT.</strong>

        <p>Sweet moments, cheesy bites.</p>

    </div>

</footer>


</body>
</html>
