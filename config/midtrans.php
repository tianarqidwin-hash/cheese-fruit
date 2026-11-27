
<?php

require_once __DIR__ . "/../vendor/autoload.php";

$secretsFile = "C:/xampp/cheese-fruit-secrets.php";

if (!file_exists($secretsFile)) {
    exit("File konfigurasi Midtrans belum ditemukan.");
}

$keys = require $secretsFile;

\Midtrans\Config::$serverKey = $keys["server_key"];
\Midtrans\Config::$clientKey = $keys["client_key"];
\Midtrans\Config::$isProduction = false;
\Midtrans\Config::$isSanitized = true;
\Midtrans\Config::$is3ds = true;
