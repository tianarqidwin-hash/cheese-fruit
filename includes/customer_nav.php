<?php

// Pastikan functions.php sudah dipanggil sebelum file ini disertakan.

$currentPage = basename($_SERVER["SCRIPT_NAME"]);
$cartCount = array_sum($_SESSION["cart"] ?? []);

?>

<header class="navbar">

    <a href="<?= htmlspecialchars(baseUrl('customer/catalog.php'), ENT_QUOTES, 'UTF-8') ?>"
       class="logo">
        CHEESE FRUIT.
    </a>

    <nav class="customer-menu" aria-label="Menu pelanggan">

        <a href="<?= htmlspecialchars(baseUrl('customer/catalog.php'), ENT_QUOTES, 'UTF-8') ?>"
           class="<?= $currentPage === 'catalog.php' ? 'nav-active' : '' ?>">
            Katalog
        </a>

        <a href="<?= htmlspecialchars(baseUrl('customer/cart.php'), ENT_QUOTES, 'UTF-8') ?>"
           class="<?= $currentPage === 'cart.php' ? 'nav-active' : '' ?>">
            Keranjang
            <span class="cart-badge"><?= (int) $cartCount ?></span>
        </a>

        <a href="<?= htmlspecialchars(baseUrl('customer/my_orders.php'), ENT_QUOTES, 'UTF-8') ?>"
           class="<?= $currentPage === 'my_orders.php' ? 'nav-active' : '' ?>">
            Pesanan Saya
        </a>

        <a href="<?= htmlspecialchars(baseUrl('logout.php'), ENT_QUOTES, 'UTF-8') ?>">
            Logout
        </a>

    </nav>

</header>
