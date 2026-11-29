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

    <title>Pembayaran Admin | Cheese Suit</title>

    <link rel="stylesheet"
          href="../assets/css/style.css">

    <style>
        body {
            background: #faf7f1;
            color: #483629;
            font-family: Arial, sans-serif;
        }

        .payment-page {
            max-width: 1200px;
            margin: 35px auto;
            padding: 0 20px 45px;
        }

        .payment-title {
            margin-bottom: 25px;
        }

        .payment-title h1 {
            font-size: 30px;
            margin: 7px 0;
            color: #5c3c21;
        }

        .payment-title p {
            color: #8a7664;
            font-size: 14px;
        }

        .payment-stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin: 25px 0;
        }

        .payment-stat {
            padding: 22px;
            border-radius: 14px;
            background: white;
            border: 1px solid #ede2d3;
        }

        .payment-stat small {
            display: block;
            color: #8a7664;
            margin-bottom: 10px;
        }

        .payment-stat strong {
            display: block;
            color: #6d4726;
            font-size: 24px;
        }

        .payment-panel {
            background: white;
            border: 1px solid #ede2d3;
            border-radius: 16px;
            padding: 22px;
            overflow: hidden;
        }

        .payment-panel h2 {
            margin: 0 0 20px;
            font-size: 19px;
        }

        .payment-table-wrap {
            overflow-x: auto;
        }

        .payment-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
        }

        .payment-table th {
            text-align: left;
            padding: 15px 12px;
            background: #f8f2e9;
            font-size: 12px;
            color: #765b42;
        }

        .payment-table td {
            padding: 17px 12px;
            border-bottom: 1px solid #eee8df;
            font-size: 13px;
            vertical-align: middle;
        }

        .payment-table tr:last-child td {
            border-bottom: none;
        }

        .payment-code {
            font-weight: 700;
            color: #5c3c21;
        }

        .payment-badge {
            display: inline-block;
            padding: 7px 11px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
        }

        .payment-badge.success {
            background: #e1f4e7;
            color: #247346;
        }

        .payment-badge.pending {
            background: #fff1d5;
            color: #946614;
        }

        .payment-badge.rejected {
            background: #ffe8e5;
            color: #a64236;
        }

        .payment-badge.auto {
            background: #e6edff;
            color: #405da0;
        }

        .payment-actions {
            display: flex;
            gap: 7px;
            flex-wrap: wrap;
        }

        .payment-action-btn {
            border: none;
            cursor: pointer;
            border-radius: 8px;
            padding: 9px 12px;
            font-size: 12px;
            font-weight: 700;
        }

        .payment-accept {
            background: #6f8a4c;
            color: white;
        }

        .payment-reject {
            background: #fff0ea;
            color: #a64b32;
        }

        .payment-proof {
            color: #7c542e;
            text-decoration: none;
            font-weight: 700;
        }

        .payment-message {
            padding: 14px 18px;
            border-radius: 10px;
            margin-bottom: 18px;
            font-size: 13px;
        }

        .payment-message.ok {
            background: #e1f4e7;
            color: #247346;
        }

        .payment-message.error {
            background: #ffe8e5;
            color: #a64236;
        }

        .payment-empty {
            text-align: center;
            padding: 40px 15px;
            color: #8a7664;
        }

        @media (max-width: 900px) {
            .payment-stats {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 520px) {
            .payment-stats {
                grid-template-columns: 1fr;
            }

            .payment-title h1 {
                font-size: 24px;
            }
        }
    </style>
    <link rel="stylesheet" href="../assets/css/admin-dashboard.css">
</head>

<body>

<div class="admin-shell">
    <?php require __DIR__ . "/../includes/admin_sidebar.php"; ?>

    <div class="admin-main">



<main class="payment-page">

    <div class="payment-title">
        <span class="eyebrow">ADMIN PANEL</span>
        <h1>Manajemen Pembayaran</h1>
    </div>

    <?php if ($success): ?>
        <div class="payment-message ok">
            Pembayaran berhasil diperbarui.
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="payment-message error">
            <?= paymentE($error) ?>
        </div>
    <?php endif; ?>

    <div class="payment-stats">

        <div class="payment-stat">
            <small>Total Transaksi</small>
            <strong><?= $totalPayments ?></strong>
        </div>

        <div class="payment-stat">
            <small>Pembayaran Diterima</small>
            <strong><?= $totalAccepted ?></strong>
        </div>

        <div class="payment-stat">
            <small>Menunggu Verifikasi</small>
            <strong><?= $totalPending ?></strong>
        </div>

        <div class="payment-stat">
            <small>Total Pembayaran Diterima</small>
            <strong>
                <?= paymentRupiah($totalRevenue) ?>
            </strong>
        </div>

    </div>

    <section class="payment-panel">

        <h2>Daftar Transaksi Pembayaran</h2>

        <div class="payment-table-wrap">
            <table class="payment-table">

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
                <div class="payment-empty">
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
                "ditolak" => "rejected",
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
                    <span class="payment-badge auto">
                        Midtrans
                    </span>
                </td>

                <td>
                    <?= paymentRupiah(
                        $payment["amount"]
                    ) ?>
                </td>

                <td>
                    <span class="payment-badge <?= $statusClass ?>">
                        <?= paymentE(
                            paymentStatusLabel($status)
                        ) ?>
                    </span>
                </td>

                <td>
                    <span style="color:#81909b;">
                        Otomatis
                    </span>
                </td>

                <td>
                    <span class="payment-badge <?= $statusClass ?>">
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
