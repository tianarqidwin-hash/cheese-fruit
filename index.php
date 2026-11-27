
<?php
require_once "includes/functions.php";

if (isLoggedIn()) {
    if (isAdmin()) {
        header("Location: admin/index.php");
    } else {
        header("Location: customer/index.php");
    }
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cheese Suit</title>
</head>
<body>

    <h1>Selamat Datang di Cheese Fruit</h1>

    <p>Pesan produk Cheese Fruit dengan mudah.</p>

    <a href="login.php">Login</a>
    |
    <a href="register.php">Daftar Pelanggan</a>

</body>
</html>
