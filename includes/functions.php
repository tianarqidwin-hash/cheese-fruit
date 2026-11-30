<?php


if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/../config/database.php";

// Alamat website untuk localhost dan Railway
function baseUrl($path = "") {
    $base = getenv("RAILWAY_ENVIRONMENT") !== false
        ? ""
        : "/cheese-fruit";

    return $base . "/" . ltrim($path, "/");
}

// Cek status login
function isLoggedIn() {
    return isset($_SESSION["user"]);
}

// Cek role admin
function isAdmin() {
    return isLoggedIn()
        && $_SESSION["user"]["role"] === "admin";
}

// Cek role customer
function isCustomer() {
    return isLoggedIn()
        && $_SESSION["user"]["role"] === "customer";
}

// Wajib login
function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: " . baseUrl("login.php"));
        exit;
    }
}

// Wajib admin
function requireAdmin() {
    requireLogin();

    if (!isAdmin()) {
        header("Location: " . baseUrl("index.php"));
        exit;
    }
}

// Wajib customer
function requireCustomer() {
    requireLogin();

    if (!isCustomer()) {
        header("Location: " . baseUrl("admin/index.php"));
        exit;
    }
}

// Membuat CSRF token
function csrfToken() {
    if (empty($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }

    return $_SESSION["csrf_token"];
}

// Memverifikasi CSRF token
function verifyCsrf() {
    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals(csrfToken(), $token)) {
        http_response_code(403);
        exit("Permintaan tidak valid. Silakan refresh halaman.");
    }
}

// Format harga rupiah
function rupiah($amount) {
    return "Rp " . number_format(
        (float) $amount,
        0,
        ",",
        "."
    );
}

function orderTrackingStages() {
    return [
        "menunggu_pembayaran" => [
            "Menunggu Pembayaran",
            "Pesanan dibuat dan menunggu pembayaran."
        ],
        "diterima" => [
            "Pesanan Diterima",
            "Pembayaran dikonfirmasi. Pesanan masuk antrean."
        ],
        "diproses" => [
            "Diproses",
            "Pesanan sedang disiapkan oleh penjual."
        ],
        "diantar" => [
            "Diantar",
            "Pesanan sedang dalam perjalanan ke pelanggan."
        ],
        "selesai" => [
            "Selesai",
            "Pesanan telah diterima pelanggan."
        ]
    ];
}

function orderStatusLabel($status) {
    $labels = [];

    foreach (orderTrackingStages() as $key => $stage) {
        $labels[$key] = $stage[0];
    }

    $labels += [
        "menunggu_verifikasi" => "Menunggu Verifikasi",
        "dibatalkan" => "Dibatalkan"
    ];

    $status = (string) $status;

    return $labels[$status]
        ?? ucwords(str_replace("_", " ", $status));
}

function orderStatusTone($status) {
    return match ($status) {
        "selesai", "diterima" => "success",
        "diproses", "diantar" => "info",
        "dibatalkan", "ditolak", "gagal", "deny", "cancel", "expire" => "danger",
        "menunggu_verifikasi" => "pending",
        default => ""
    };
}

function orderStageIndex($status) {
    if ($status === "menunggu_verifikasi") {
        return 0;
    }

    $stages = array_keys(orderTrackingStages());
    $index = array_search((string) $status, $stages, true);

    return $index === false ? -1 : $index;
}

function orderNextStatuses($status) {
    $transitions = [
        "menunggu_pembayaran" => [],
        "menunggu_verifikasi" => ["diterima"],
        "diterima" => ["diproses"],
        "diproses" => ["diantar", "selesai"],
        "diantar" => ["selesai"],
        "selesai" => [],
        "dibatalkan" => []
    ];

    return $transitions[$status] ?? [];
}

function orderStatusActionLabel($status) {
    return match ($status) {
        "diterima" => "Terima Pesanan",
        "diproses" => "Mulai Proses",
        "diantar" => "Tandai Diantar",
        "selesai" => "Tandai Selesai",
        default => orderStatusLabel($status)
    };
}
