
<?php
// Sidebar khusus admin Cheese Suit

$currentPage = basename(
    $_SERVER["SCRIPT_NAME"] ?? ""
);

$activeMenu = match ($currentPage) {
    "index.php" => "dashboard",
    "products.php" => "products",
    "orders.php",
    "update_order_status.php" => "orders",
    "payments.php",
    "payment_proof.php" => "payments",
    "reports.php" => "reports",
    default => ""
};
?>

<aside class="cs-admin-sidebar">

    <a href="/cheese-fruit/admin/index.php"
       class="cs-admin-brand">
        <span class="cs-brand-icon">CS</span>
        <span>CHEESE FRUIT.</span>
    </a>

    <div class="cs-sidebar-label">
        MAIN MENU
    </div>

    <nav class="cs-sidebar-nav">

        <a href="/cheese-fruit/admin/index.php"
           class="<?= $activeMenu === 'dashboard'
               ? 'active' : '' ?>">
            <span>▣</span>
            Dashboard
        </a>

        <a href="/cheese-fruit/admin/products.php"
           class="<?= $activeMenu === 'products'
               ? 'active' : '' ?>">
            <span>◇</span>
            Kelola Produk
        </a>

        <a href="/cheese-fruit/admin/orders.php"
           class="<?= $activeMenu === 'orders'
               ? 'active' : '' ?>">
            <span>▤</span>
            Kelola Pesanan
        </a>

        <a href="/cheese-fruit/admin/payments.php"
           class="<?= $activeMenu === 'payments'
               ? 'active' : '' ?>">
            <span>◈</span>
            Pembayaran
        </a>

        <a href="/cheese-fruit/admin/reports.php"
           class="<?= $activeMenu === 'reports'
               ? 'active' : '' ?>">
            <span>▥</span>
            Rekap Penjualan
        </a>

    </nav>

    <div class="cs-sidebar-bottom">
        <a href="/cheese-fruit/logout.php">
            <span>↪</span>
            Logout
        </a>
    </div>

</aside>
