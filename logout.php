<?php

require_once __DIR__ . "/includes/functions.php";

// Hapus seluruh data session
$_SESSION = [];

// Hapus cookie session jika digunakan
if (ini_get("session.use_cookies")) {

    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        "",
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Hancurkan session
if (session_status() === PHP_SESSION_ACTIVE) {
    session_destroy();
}

// Kembali ke halaman login
header("Location: " . baseUrl("login.php"));
exit;
