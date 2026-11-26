
<?php
require_once "../includes/functions.php";
requireAdmin();

$id = filter_input(
    INPUT_GET,
    "id",
    FILTER_VALIDATE_INT
);

if (!$id) {
    http_response_code(400);
    exit("ID pembayaran tidak valid.");
}

$stmt = $pdo->prepare(
    "SELECT proof_image
     FROM payments
     WHERE id = ?"
);

$stmt->execute([$id]);

$payment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$payment || !$payment["proof_image"]) {
    http_response_code(404);
    exit("Bukti tidak ditemukan.");
}

$filename = $payment["proof_image"];

if (!preg_match(
    '/^[a-f0-9]{32}\.(jpg|png|webp)$/',
    $filename
)) {
    http_response_code(400);
    exit("Nama file tidak valid.");
}

$path = __DIR__ .
    "/../storage/proofs/" .
    $filename;

if (!is_file($path)) {
    http_response_code(404);
    exit("File tidak ditemukan.");
}

$mime = (new finfo(
    FILEINFO_MIME_TYPE
))->file($path);

if (!in_array(
    $mime,
    [
        "image/jpeg",
        "image/png",
        "image/webp"
    ],
    true
)) {
    http_response_code(415);
    exit("Format file tidak valid.");
}

header("Content-Type: " . $mime);
header("Content-Disposition: inline");
header("X-Content-Type-Options: nosniff");
header("Cache-Control: no-store");

readfile($path);
exit;
