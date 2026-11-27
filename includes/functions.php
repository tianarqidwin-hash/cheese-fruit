
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/../config/database.php";

function isLoggedIn() {
    return isset($_SESSION['user']);
}

function isAdmin() {
    return isLoggedIn()
        && $_SESSION['user']['role'] === 'admin';
}

function isCustomer() {
    return isLoggedIn()
        && $_SESSION['user']['role'] === 'customer';
}

function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: /cheese-fruit/login.php");
        exit;
    }
}

function requireAdmin() {
    requireLogin();

    if (!isAdmin()) {
        header("Location: /cheese-fruit/index.php");
        exit;
    }
}

function requireCustomer() {
    requireLogin();

    if (!isCustomer()) {
        header("Location: /cheese-fruit/admin/index.php");
        exit;
    }
}


function csrfToken() {
    if (empty($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }

    return $_SESSION["csrf_token"];
}

function verifyCsrf() {
    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals(csrfToken(), $token)) {
        http_response_code(403);
        exit("Permintaan tidak valid. Silakan refresh halaman.");
    }
}

function rupiah($amount) {
    return "Rp " . number_format(
        (float) $amount,
        0,
        ",",
        "."
    );
}
