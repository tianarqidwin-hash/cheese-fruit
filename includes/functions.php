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


function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: /login.php");
        exit;
    }
}

function requireAdmin() {
    requireLogin();

    if (!isAdmin()) {
        header("Location: /index.php");
        exit;
    }
}

function requireCustomer() {
    requireLogin();

    if (!isCustomer()) {
        header("Location: /admin/index.php");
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


function baseUrl($path = "") {
    $base = getenv("RAILWAY_ENVIRONMENT") !== false
        ? ""
        : "/cheese-fruit";

    return $base . "/" . ltrim($path, "/");
}


function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: " . baseUrl("login.php"));
        exit;
    }
}

function requireAdmin() {
    requireLogin();

    if (!isAdmin()) {
        header("Location: " . baseUrl("index.php"));
        exit;
    }
}

function requireCustomer() {
    requireLogin();

    if (!isCustomer()) {
        header("Location: " . baseUrl("admin/index.php"));
        exit;
    }
}
