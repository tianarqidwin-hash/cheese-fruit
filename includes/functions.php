<?php


if (session_status() === PHP_SESSION_NONE) {
    if (headers_sent($file, $line)) {
        error_log(
            "SESSION DEBUG: Output dimulai dari " .
            $file . " baris " . $line
        );
    }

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
