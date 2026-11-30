<?php
require_once "../includes/functions.php";
requireCustomer();

$stmt = $pdo->prepare(
    "SELECT o.id, o.order_code, o.total,
            o.status, o.created_at,
            (SELECT p.status
             FROM payments p
             WHERE p.order_id = o.id
             ORDER BY p.id DESC
             LIMIT 1) AS payment_status
     FROM orders o
     WHERE o.user_id = ?
     ORDER BY o.id DESC"
);

$stmt->execute([$_SESSION["user"]["id"]]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

function e($v) {
    return htmlspecialchars(
        (string)$v, ENT_QUOTES, "UTF-8"
    );
}

function statusLabel($status) {
    return orderStatusLabel($status);
}

function statusClass($status) {
    $aliases = [
        "settlement" => "selesai",
        "capture" => "diterima",
        "success" => "selesai",
        "processing" => "diproses",
        "shipping" => "diantar"
    ];

    $status = (string) $status;

    return orderStatusTone($aliases[$status] ?? $status);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pesanan Saya | Cheese Fruit</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>


<?php require __DIR__ . "/../includes/customer_nav.php"; ?>

<main class="container">
    <div class="page-heading">
        <div>
            <span class="eyebrow">ORDER HISTORY</span>
            <h1>Pesanan Saya</h1>
            <p>Pantau pesanan dan pembayaranmu.</p>
        </div>
    </div>

    <section class="card">
        <?php if (!$orders): ?>
            <div class="empty-state">
                <div class="empty-icon">📦</div>
                <h2>Belum ada pesanan</h2>
                <p>Yuk, mulai belanja camilan favoritmu.</p>
                <a class="btn" href="catalog.php">
                    Mulai Belanja
                </a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table>
                    <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Tanggal</th>
                        <th>Total</th>
                        <th>Status Pesanan</th>
                        <th>Pembayaran</th>
                        <th>Aksi</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($orders as $o): ?>
                        <tr>
                            <td>
                                <a class="tracking-link"
                                   href="order_tracking.php?order_id=<?= (int)$o["id"] ?>">
                                    <?= e($o["order_code"]) ?>
                                </a>
                            </td>
                            <td><?= e($o["created_at"]) ?></td>
                            <td><?= rupiah($o["total"]) ?></td>
                            <td>
                                <span class="status <?= e(statusClass($o["status"])) ?>">
                                    <?= e(statusLabel($o["status"])) ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($o["status"] === "menunggu_pembayaran"): ?>
                                    <a href="payment.php?order_id=<?= (int)$o["id"] ?>" class="btn btn-small">
                                        Bayar Sekarang
                                    </a>
                                <?php else: ?>
                                    <span class="status <?= e(statusClass($o["payment_status"] ?? $o["status"])) ?>">
                                        <?= e(
                                            statusLabel(
                                                $o["payment_status"]
                                                ?? $o["status"]
                                            )
                                        ) ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="order_tracking.php?order_id=<?= (int)$o["id"] ?>"
                                   class="btn btn-small btn-outline">
                                    Lacak
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</main>

</body>
</html>
