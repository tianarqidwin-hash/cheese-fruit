
<?php
require_once __DIR__ . "/../includes/functions.php";
requireAdmin();

$error = "";
$success = isset($_GET["success"]);

// Menangani verifikasi pembayaran manual
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    verifyCsrf();

    $paymentId = filter_input(
        INPUT_POST,
        "payment_id",
        FILTER_VALIDATE_INT
    );

    $action = $_POST["action"] ?? "";

    if (
        !$paymentId ||
        !in_array($action, ["accept", "reject"], true)
    ) {
        http_response_code(400);
        exit("Permintaan tidak valid.");
    }

    try {
        $pdo->beginTransaction();

        // Ambil pembayaran dan kunci baris
        $stmt = $pdo->prepare(
            "SELECT
                p.id,
                p.order_id,
                p.status,
                p.payment_method,
                o.status AS order_status
             FROM payments p
             JOIN orders o ON o.id = p.order_id
             WHERE p.id = ?
             FOR UPDATE"
        );

        $stmt->execute([$paymentId]);
        $payment = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$payment) {
            throw new Exception(
                "Pembayaran tidak ditemukan."
            );
        }

        // Midtrans tidak boleh diverifikasi manual
        $method = $payment["payment_method"] ?? "";

        if (str_starts_with($method, "midtrans_")) {
            throw new Exception(
                "Pembayaran Midtrans diverifikasi " .
                "otomatis oleh sistem."
            );
        }

        // Hanya pembayaran yang masih menunggu
        // yang bisa diterima atau ditolak
        if (
            $payment["status"] !==
                "menunggu_verifikasi" ||
            $payment["order_status"] !==
                "menunggu_verifikasi"
        ) {
            throw new Exception(
                "Pembayaran ini sudah diproses " .
                "atau status pesanan tidak sesuai."
            );
        }

        // Pastikan belum ada pembayaran diterima
        // untuk pesanan yang sama
        $stmt = $pdo->prepare(
            "SELECT COUNT(*)
             FROM payments
             WHERE order_id = ?
               AND status = 'diterima'"
        );

        $stmt->execute([$payment["order_id"]]);

        if ((int)$stmt->fetchColumn() > 0) {
            throw new Exception(
                "Pesanan ini sudah memiliki " .
                "pembayaran yang diterima."
            );
        }

        $newPaymentStatus =
            $action === "accept"
                ? "diterima"
                : "ditolak";

        $newOrderStatus =
            $action === "accept"
                ? "diproses"
                : "menunggu_pembayaran";

        // Perbarui pembayaran manual
        $stmt = $pdo->prepare(
            "UPDATE payments
             SET status = ?
             WHERE id = ?
               AND status = 'menunggu_verifikasi'"
        );

        $stmt->execute([
            $newPaymentStatus,
            $paymentId
        ]);

        if ($stmt->rowCount() !== 1) {
            throw new Exception(
                "Status pembayaran gagal diperbarui."
            );
        }

        // Perbarui status pesanan
        $stmt = $pdo->prepare(
            "UPDATE orders
             SET status = ?
             WHERE id = ?
               AND status = 'menunggu_verifikasi'"
        );

        $stmt->execute([
            $newOrderStatus,
            $payment["order_id"]
        ]);

        if ($stmt->rowCount() !== 1) {
            throw new Exception(
                "Status pesanan gagal diperbarui."
            );
        }

        $pdo->commit();

        header("Location: payments.php?success=1");
        exit;

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $error = $e->getMessage();
    }
}

// Ambil daftar pembayaran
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
        $totalRevenue += (float)$p["amount"];
    }

    if ($p["status"] === "menunggu_verifikasi") {
        $totalPending++;
    }
}

// Escape output HTML
function paymentE($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        "UTF-8"
    );
}

// Format nominal Rupiah
function paymentRupiah($amount) {
    return "Rp " . number_format(
        (float)$amount,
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
          <link rel="stylesheet"
      href="../assets/css/admin-unified.css">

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
</head>

<body>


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
                        $method = $payment["payment_method"] ?? "";

                        $isMidtrans = str_starts_with(
                            $method,
                            "midtrans_"
                        );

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
                                <?php if ($isMidtrans): ?>
                                    <span class="payment-badge auto">
                                        Midtrans
                                    </span>
                                <?php else: ?>
                                    Transfer Manual
                                <?php endif; ?>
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
                                <?php if ($isMidtrans): ?>

                                    <span style="color:#81909b;">
                                        Otomatis
                                    </span>

                                <?php elseif (!empty(
                                    $payment["proof_image"]
                                )): ?>

                                    <a
                                        href="payment_proof.php?id=<?= (int)$payment["id"] ?>"
                                        target="_blank"
                                        rel="noopener"
                                        class="payment-proof"
                                    >
                                        Lihat Bukti
                                    </a>

                                <?php else: ?>

                                    -

                                <?php endif; ?>
                            </td>

                            <td>

                                <?php if ($isMidtrans): ?>

                                    <span class="payment-badge success">
                                        Sudah Dibayar
                                    </span>

                                <?php elseif (
                                    $status === "menunggu_verifikasi" &&
                                    $payment["order_status"] ===
                                        "menunggu_verifikasi"
                                ): ?>

                                    <form method="POST"
                                          class="payment-actions">

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= paymentE(
                                                csrfToken()
                                            ) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="payment_id"
                                            value="<?= (int)$payment["id"] ?>"
                                        >

                                        <button
                                            type="submit"
                                            name="action"
                                            value="accept"
                                            class="payment-action-btn payment-accept"
                                            onclick="return confirm('Terima pembayaran ini? Pastikan dana benar-benar sudah masuk.')"
                                        >
                                            Terima
                                        </button>

                                        <button
                                            type="submit"
                                            name="action"
                                            value="reject"
                                            class="payment-action-btn payment-reject"
                                            onclick="return confirm('Tolak pembayaran ini?')"
                                        >
                                            Tolak
                                        </button>

                                    </form>

                                <?php else: ?>

                                    <span style="color:#999;">
                                        Sudah diperiksa
                                    </span>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

                </tbody>

            </table>
        </div>

    </section>

</main>

</body>
</html>
