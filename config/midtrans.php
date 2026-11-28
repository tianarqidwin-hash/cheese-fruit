<?php

require_once __DIR__ . "/../vendor/autoload.php";

// Lokasi file rahasia localhost
$secretsFile = "C:/xampp/cheese-fruit-secrets.php";

$keys = [];

if (is_file($secretsFile)) {
    $loadedKeys = require $secretsFile;

    if (is_array($loadedKeys)) {
        $keys = $loadedKeys;
    }
}

// Ambil credential dari Railway Variables
// Jika tidak tersedia, gunakan file rahasia localhost.
$getCredential = function ($envName, $localName) use ($keys) {

    $value = getenv($envName);

    if (
        $value !== false &&
        trim($value) !== ""
    ) {
        return trim($value);
    }

    return trim((string)($keys[$localName] ?? ""));
};

$serverKey = $getCredential(
    "MIDTRANS_SERVER_KEY",
    "server_key"
);

$clientKey = $getCredential(
    "MIDTRANS_CLIENT_KEY",
    "client_key"
);

$signatureSecretKey = $getCredential(
    "MIDTRANS_SIGNATURE_SECRET_KEY",
    "signature_secret_key"
);

// Pastikan credential tersedia
if (
    $serverKey === "" ||
    $clientKey === "" ||
    $signatureSecretKey === ""
) {
    throw new RuntimeException(
        "Konfigurasi Midtrans belum lengkap."
    );
}

// Mode Sandbox secara default
$isProductionValue = getenv("MIDTRANS_IS_PRODUCTION");

$isProduction = (
    $isProductionValue !== false
)
    ? filter_var(
        $isProductionValue,
        FILTER_VALIDATE_BOOLEAN
    )
    : false;

// Konfigurasi SDK Midtrans
\Midtrans\Config::$serverKey = $serverKey;
\Midtrans\Config::$clientKey = $clientKey;
\Midtrans\Config::$isProduction = $isProduction;
\Midtrans\Config::$isSanitized = true;
\Midtrans\Config::$is3ds = true;

// Digunakan untuk validasi webhook
$midtransSignatureSecretKey = $signatureSecretKey;
