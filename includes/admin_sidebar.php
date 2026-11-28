<?php
// Sidebar khusus admin Cheese Fruit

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

// Membuat URL otomatis untuk localhost dan Railway
$adminUrl = function ($path) {
    return htmlspecialchars(
        baseUrl("admin/" . $path),
        ENT_QUOTES,
        "UTF-8"
    );
};

$logoutUrl = htmlspecialchars(
    baseUrl("logout.php"),
    ENT_QUOTES,
    "UTF-8"
);
?>

<aside class="cs-admin-sidebar">

    <a href="<?= $adminUrl('index.php') ?>"
       class="cs-admin-brand">

        <span class="cs-brand-icon">CS</span>
        <span>CHEESE FRUIT.</span>

    </a>

    <div class="cs-sidebar-label">
        MAIN MENU
    </div>

    <nav class="cs-sidebar-nav">

        <a href="<?= $adminUrl('index.php') ?>"
           class="<?= $activeMenu === 'dashboard' ? 'active' : '' ?>">
            <span>▣</span>
            Dashboard
        </a>

        <a href="<?= $adminUrl('products.php') ?>"
           class="<?= $activeMenu === 'products' ? 'active' : '' ?>">
            <span>◇</span>
            Kelola Produk
        </a>

        <a href="<?= $adminUrl('orders.php') ?>"
           class="<?= $activeMenu === 'orders' ? 'active' : '' ?>">
            <span>▤</span>
            Kelola Pesanan
        </a>

        <a href="<?= $adminUrl('payments.php') ?>"
           class="<?= $activeMenu === 'payments' ? 'active' : '' ?>">
            <span>◈</span>
            Pembayaran
        </a>

        <a href="<?= $adminUrl('reports.php') ?>"
           class="<?= $activeMenu === 'reports' ? 'active' : '' ?>">
            <span>▥</span>
            Rekap Penjualan
        </a>

    </nav>

    <div class="cs-sidebar-bottom">

        <a href="<?= $logoutUrl ?>">
            <span>↪</span>
            Logout
        </a>

    </div>

</aside>
