<?php
// Sidebar bersama untuk semua halaman admin Cheese Fruit.
// Halaman aktif mengikuti nama file yang sedang dibuka.
$currentAdminPage = basename($_SERVER["SCRIPT_NAME"] ?? "");
$adminMenuItems = [
    ["index.php", "◫", "Dashboard"],
    ["products.php", "◇", "Kelola Produk"],
    ["orders.php", "▤", "Kelola Pesanan"],
    ["payments.php", "◈", "Pembayaran"],
    ["reports.php", "▥", "Rekap Penjualan"],
];
if ($currentAdminPage === "update_order_status.php") {
    $currentAdminPage = "orders.php";
} elseif ($currentAdminPage === "payment_proof.php") {
    $currentAdminPage = "payments.php";
}
?>
<aside class="admin-sidebar">
    <a href="<?= htmlspecialchars(baseUrl('admin/index.php'), ENT_QUOTES, 'UTF-8') ?>" class="admin-brand">
        <span class="admin-brand-icon">CF</span>
        <span>CHEESE FRUIT.</span>
    </a>

    <p class="admin-menu-label">MENU UTAMA</p>

    <nav class="admin-menu" aria-label="Menu admin">
        <?php foreach ($adminMenuItems as [$adminFile, $adminIcon, $adminLabel]): ?>
            <a href="<?= htmlspecialchars(baseUrl('admin/' . $adminFile), ENT_QUOTES, 'UTF-8') ?>"
               class="<?= $currentAdminPage === $adminFile ? 'selected' : '' ?>"
               <?= $currentAdminPage === $adminFile ? 'aria-current="page"' : '' ?>>
                <?= $adminIcon ?> &nbsp; <?= htmlspecialchars($adminLabel, ENT_QUOTES, 'UTF-8') ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="admin-sidebar-bottom">
        <p>Signed in as</p>
        <strong><?= htmlspecialchars((string) ($_SESSION["user"]["name"] ?? ""), ENT_QUOTES, "UTF-8") ?></strong>
        <a href="<?= htmlspecialchars(baseUrl('logout.php'), ENT_QUOTES, 'UTF-8') ?>">Keluar dari Admin →</a>
    </div>
</aside>
