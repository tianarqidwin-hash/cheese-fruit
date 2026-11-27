
<?php
// Semua halaman yang memanggil file ini
// harus sudah menjalankan functions.php
// dan requireCustomer().

$currentPage = basename($_SERVER["SCRIPT_NAME"]);
$cartCount = array_sum($_SESSION["cart"] ?? []);
?>

<header class="navbar">
    <a href="/cheese-fruit/customer/catalog.php"
       class="logo">
        CHEESE FRUIT.
    </a>

    <nav class="customer-menu">

        <a href="/cheese-fruit/customer/catalog.php"
           class="<?= $currentPage === 'catalog.php'
               ? 'nav-active' : '' ?>">
            Katalog
        </a>

        <a href="/cheese-fruit/customer/cart.php"
           class="<?= $currentPage === 'cart.php'
               ? 'nav-active' : '' ?>">
            🛒 Keranjang
            <span class="cart-badge">
                <?= (int) $cartCount ?>
            </span>
        </a>

        <a href="/cheese-fruit/customer/my_orders.php"
           class="<?= $currentPage === 'my_orders.php'
               ? 'nav-active' : '' ?>">
            Pesanan Saya
        </a>

        <a href="/cheese-fruit/logout.php">
            Logout
        </a>

    </nav>
</header>
