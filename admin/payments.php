<?php

require_once __DIR__ . "/../includes/functions.php";
requireAdmin();

$error = "";
$success = isset($_GET["success"]);

// Halaman ini hanya memantau transaksi Midtrans.
// Status pembayaran diperbarui melalui webhook,
// bukan melalui tombol verifikasi admin.

try {
    $stmt = $pdo->query(
        "SELECT
            p.id,
            p.order_id,
            p.amount,
            p.payment_method,
            p.proof_image,
            p.status,
            p.created_at,
            o.order_code,
            o.status AS order_status,
            u.name AS customer_name
         FROM payments p
         JOIN orders o ON o.id = p.order_id
         JOIN users u ON u.id = o.user_id
         WHERE LEFT(p.payment_method, 9) = 'midtrans_'
         ORDER BY p.created_at DESC, p.id DESC"
    );

    $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Throwable $e) {

    error_log(
        "Cheese Fruit admin payments: " .
        $e->getMessage()
    );

    $payments = [];

    $error = "Gagal memuat data pembayaran. " .
             "Periksa tabel payments di database.";
}

// Ringkasan pembayaran
$totalPayments = count($payments);
$totalAccepted = 0;
$totalPending = 0;
$totalRevenue = 0;

foreach ($payments as $p) {

    if ($p["status"] === "diterima") {
        $totalAccepted++;
        $totalRevenue += (float) $p["amount"];
    }

    if ($p["status"] === "menunggu_verifikasi") {
        $totalPending++;
    }
}

// Escape output HTML
function paymentE($value) {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        "UTF-8"
    );
}

// Format nominal Rupiah
function paymentRupiah($amount) {
    return "Rp " . number_format(
        (float) $amount,
        0,
        ",",
        "."
    );
}

// Label status pembayaran
function paymentStatusLabel($status) {

    return match ($status) {
        "diterima" => "Diterima",
        "ditolak" => "Ditolak",
        "menunggu_verifikasi" => "Menunggu Verifikasi",
        default => ucwords(
            str_replace("_", " ", $status)
        )
    };
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Pembayaran Admin | Cheese Fruit</title>

    <link rel="stylesheet"
          href="../assets/css/style.css">

    <link rel="stylesheet"
          href="../assets/css/admin-dashboard.css">
</head>

<body class="admin-body">

<div class="admin-shell">
    <?php require __DIR__ . "/../includes/admin_sidebar.php"; ?>

    <div class="admin-main">



<main class="admin-page">

    <div class="admin-topbar">
        <div>
            <span class="admin-eyebrow">ADMIN PANEL</span>
            <h1>Manajemen Pembayaran</h1>
            <p>Pantau transaksi Midtrans yang masuk.</p>
        </div>

        <div class="admin-profile">
            <span class="admin-avatar">A</span>

            <div>
                <strong>Administrator</strong>
                <small>Admin Panel</small>
            </div>
        </div>
    </div>

    <?php if ($success): ?>
        <div class="admin-message success">
            Pembayaran berhasil diperbarui.
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="admin-message error">
            <?= paymentE($error) ?>
        </div>
    <?php endif; ?>

    <section class="admin-stats">

        <div class="admin-stat-card">
            <span>Total Transaksi</span>
            <strong><?= $totalPayments ?></strong>
            <small>Seluruh transaksi tercatat</small>
        </div>

        <div class="admin-stat-card">
            <span>Pembayaran Diterima</span>
            <strong><?= $totalAccepted ?></strong>
            <small>Transaksi terverifikasi</small>
        </div>

        <div class="admin-stat-card">
            <span>Menunggu Verifikasi</span>
            <strong><?= $totalPending ?></strong>
            <small>Perlu pemeriksaan</small>
        </div>

        <div class="admin-stat-card gold">
            <span>Total Pembayaran Diterima</span>
            <strong class="revenue">
                <?= paymentRupiah($totalRevenue) ?>
            </strong>
            <small>Nominal pembayaran terverifikasi</small>
        </div>

    </section>

    <section class="admin-panel admin-dashboard-section">

        <h2>Daftar Transaksi Pembayaran</h2>

        <div class="admin-table-wrap">
            <table class="admin-table">

                <thead>
                    <tr>
                        <th>Kode Pesanan</th>
                        <th>Pelanggan</th>
                        <th>Metode</th>
                        <th>Nominal</th>
                        <th>Status</th>
                        <th>Bukti</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
<tbody>

    <?php if (empty($payments)): ?>

        <tr>
            <td colspan="7">
                <div class="admin-empty">
                    Belum ada data pembayaran.
                </div>
            </td>
        </tr>

    <?php else: ?>

        <?php foreach ($payments as $payment): ?>

            <?php
            $status = $payment["status"];

            $statusClass = match ($status) {
                "diterima" => "success",
                "ditolak" => "danger",
                default => "pending"
            };
            ?>

            <tr>

                <td class="payment-code">
                    <?= paymentE(
                        $payment["order_code"]
                    ) ?>
                </td>

                <td>
                    <?= paymentE(
                        $payment["customer_name"]
                    ) ?>
                </td>

                <td>
                    <span class="admin-badge info">
                        Midtrans
                    </span>
                </td>

                <td>
                    <?= paymentRupiah(
                        $payment["amount"]
                    ) ?>
                </td>

                <td>
                    <span class="admin-badge <?= $statusClass ?>">
                        <?= paymentE(
                            paymentStatusLabel($status)
                        ) ?>
                    </span>
                </td>

                <td>
                    <span class="admin-badge neutral">
                        Otomatis
                    </span>
                </td>

                <td>
                    <span class="admin-badge <?= $statusClass ?>">
                        <?= paymentE(
                            paymentStatusLabel($status)
                        ) ?>
                    </span>
                </td>

            </tr>

        <?php endforeach; ?>

    <?php endif; ?>

</tbody>


            </table>
        </div>

    </section>

</main>
    </div>
</div>


</body>
</html>
