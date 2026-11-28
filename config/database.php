<?php
date_default_timezone_set("Asia/Jakarta");
$isRailway = getenv("RAILWAY_ENVIRONMENT") !== false;

$host = $isRailway
    ? getenv("MYSQLHOST")
    : "127.0.0.1";

$port = $isRailway
    ? (getenv("MYSQLPORT") ?: "3306")
    : "3306";

$dbname = $isRailway
    ? getenv("MYSQLDATABASE")
    : "cheese_suit_baru";

$username = $isRailway
    ? getenv("MYSQLUSER")
    : "root";

$password = $isRailway
    ? getenv("MYSQLPASSWORD")
    : "";

try {
    $pdo = new PDO(
        "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
    $pdo->exec("SET time_zone = '+07:00'");
} catch (PDOException $e) {
    error_log("Database connection error: " . $e->getMessage());
    http_response_code(503);
    exit("Koneksi database gagal.");
}
