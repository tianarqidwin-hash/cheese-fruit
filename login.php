<?php
require_once __DIR__ . "/includes/functions.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    $stmt = $pdo->prepare(
        "SELECT * FROM users WHERE email = ? LIMIT 1"
    );

    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user["password"])) {
        session_regenerate_id(true);

        $_SESSION["user"] = [
            "id" => $user["id"],
            "name" => $user["name"],
            "email" => $user["email"],
            "role" => $user["role"]
        ];

        if ($user["role"] === "admin") {
            header("Location: admin/index.php");
        } else {
            header("Location: customer/index.php");
        }

        exit;
    }

    $message = "Email atau password salah.";
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk | Cheese Fruit</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body class="auth-page">

    <div class="auth-shell">

        <aside class="auth-showcase">
            <span class="auth-logo">CHEESE FRUIT.</span>

            <div>
                <h2>Manisnya satu gigi, hangatnya satu hari.</h2>
                <p>
                    Camilan cheese pilihan kami dibuat untuk
                    menemani momen kecilmu—dari istirahat singkat
                    sampai kumpul bareng orang tersayang.
                </p>
            </div>

            <div class="auth-highlights">
                <span>Dibuat dengan susu pilihan</span>
                <span>Rasa gurih & manis</span>
                <span>Pesanan mudah</span>
            </div>
        </aside>

        <main class="auth-card">
            <div class="auth-heading">
                <span class="eyebrow">WELCOME BACK</span>
                <h1>Selamat datang kembali</h1>
                <p>Masuk untuk melanjutkan pesananmu.</p>
            </div>

            <?php if ($message !== ""): ?>
                <div class="error-message" role="alert">
                    <?= htmlspecialchars($message, ENT_QUOTES, "UTF-8") ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-field">
                    <label for="email">Email</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="nama@email.com"
                        autocomplete="email"
                        required
                    >
                </div>

                <div class="form-field">
                    <label for="password">Password</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Masukkan password"
                        autocomplete="current-password"
                        required
                    >
                </div>

                <button type="submit" class="btn btn-block">
                    Masuk Sekarang →
                </button>
            </form>

            <p class="auth-switch">
                Belum punya akun?
                <a href="register.php">Daftar di sini</a>
            </p>
        </main>

    </div>

</body>
</html>
