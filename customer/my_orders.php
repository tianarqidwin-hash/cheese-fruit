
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
    return ucwords(str_replace("_", " ", $status));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pesanan Saya | Cheese Suit</title>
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
            <p>Belum ada pesanan.</p>
            <a class="btn" href="catalog.php">
                Mulai Belanja
            </a>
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
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($orders as $o): ?>
                        <tr>
                            <td><?= e($o["order_code"]) ?></td>
                            <td><?= e($o["created_at"]) ?></td>
                            <td><?= rupiah($o["total"]) ?></td>
                            <td><?= e(statusLabel($o["status"])) ?></td>
                            <td>
                                <?php if ($o["status"] === "menunggu_pembayaran"): ?>
                                    <a href="payment.php?order_id=<?= (int)$o["id"] ?>" class="btn">
    Bayar Sekarang
</a>
                                <?php else: ?>
                                    <?= e(
                                        statusLabel(
                                            $o["payment_status"]
                                            ?? $o["status"]
                                        )
                                    ) ?>
                                <?php endif; ?>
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
