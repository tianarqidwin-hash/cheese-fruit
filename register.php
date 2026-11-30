<?php

require_once __DIR__ . "/includes/functions.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    verifyCsrf();

    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if (
        $name === "" ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($password) < 8
    ) {

        $message = "Isi data dengan benar. Password minimal 8 karakter.";

    } else {

        $check = $pdo->prepare(
            "SELECT id FROM users WHERE email = ?"
        );

        $check->execute([$email]);

        if ($check->fetch()) {

            $message = "Email sudah terdaftar.";

        } else {

            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $stmt = $pdo->prepare(
                "INSERT INTO users (name, email, password, role)
                 VALUES (?, ?, ?, 'customer')"
            );

            $stmt->execute([
                $name,
                $email,
                $hashedPassword
            ]);

            header("Location: " . baseUrl("login.php"));
            exit;
        }
    }
}

function registerE($value) {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        "UTF-8"
    );
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Pelanggan | Cheese Fruit</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body class="auth-page">

    <div class="auth-shell">

        <aside class="auth-showcase">
            <span class="auth-logo">CHEESE FRUIT.</span>

            <div>
                <h2>Bergabunglah dengan para pecinta cheese.</h2>
                <p>
                    Daftar sekali, lalu nikmati kemudahan memesan
                    camilan favorit dan memantau pesananmu kapan saja.
                </p>
            </div>

            <div class="auth-highlights">
                <span>Katalog lengkap</span>
                <span>Checkout cepat</span>
                <span>Pembayaran aman</span>
            </div>
        </aside>

        <main class="auth-card">
            <div class="auth-heading">
                <span class="eyebrow">JOIN THE CLUB</span>
                <h1>Buat akun baru</h1>
                <p>Isi data singkat berikut untuk mulai berbelanja.</p>
            </div>

            <?php if ($message !== ""): ?>
                <div class="error-message" role="alert">
                    <?= registerE($message) ?>
                </div>
            <?php endif; ?>

            <form method="POST">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= registerE(csrfToken()) ?>"
                >

                <div class="form-field">
                    <label for="name">Nama Lengkap</label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        placeholder="Nama kamu"
                        value="<?= registerE($_POST["name"] ?? "") ?>"
                        autocomplete="name"
                        required
                    >
                </div>

                <div class="form-field">
                    <label for="email">Email</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="nama@email.com"
                        value="<?= registerE($_POST["email"] ?? "") ?>"
                        autocomplete="email"
                        required
                    >
                </div>

                <div class="form-field">
                    <label for="password">Password (minimal 8 karakter)</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Buat password"
                        minlength="8"
                        autocomplete="new-password"
                        required
                    >
                </div>

                <button type="submit" class="btn btn-block">
                    Daftar Sekarang →
                </button>

            </form>

            <p class="auth-switch">
                Sudah punya akun?
                <a href="<?= registerE(baseUrl("login.php")) ?>">Masuk</a>
            </p>

        </main>

    </div>

</body>
</html>
