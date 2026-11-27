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
    <title>Login - Cheese Fruit</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background: #fff8ec;
            color: #30271f;
            font-family: Arial, sans-serif;
        }

        .login-card {
            width: 100%;
            max-width: 430px;
            padding: 42px 36px;
            background: #ffffff;
            border: 1px solid #f0e5d3;
            border-radius: 24px;
            box-shadow: 0 14px 40px rgba(78, 55, 19, 0.08);
        }

        .brand {
            text-align: center;
            margin-bottom: 32px;
        }

        .brand-icon {
            font-size: 42px;
            margin-bottom: 12px;
        }

        .brand h1 {
            margin: 0 0 8px;
            font-size: 30px;
            font-weight: 800;
        }

        .brand p {
            margin: 0;
            color: #887b6d;
            line-height: 1.6;
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 9px;
            font-size: 14px;
            font-weight: 700;
        }

        input {
            width: 100%;
            padding: 14px 16px;
            border: 1px solid #e5dccf;
            border-radius: 12px;
            background: #fffdf9;
            color: #30271f;
            font-size: 15px;
            outline: none;
            transition: border-color 0.2s;
        }

        input:focus {
            border-color: #e9b94f;
            box-shadow: 0 0 0 3px rgba(233, 185, 79, 0.15);
        }

        .login-button {
            display: block;
            width: 100%;
            margin-top: 8px;
            padding: 15px;
            border: none;
            border-radius: 12px;
            background: #f7cb66;
            color: #30271f;
            font-size: 16px;
            font-weight: 800;
            cursor: pointer;
            transition: background 0.2s;
        }

        .login-button:hover {
            background: #edba48;
        }

        .error-message {
            padding: 12px 14px;
            margin-bottom: 22px;
            border-radius: 10px;
            background: #fff0ef;
            color: #b33b32;
            font-size: 14px;
        }

        .register-link {
            margin-top: 26px;
            text-align: center;
            color: #887b6d;
            font-size: 14px;
        }

        .register-link a {
            color: #a87516;
            text-decoration: none;
            font-weight: 700;
        }

        .register-link a:hover {
            text-decoration: underline;
        }

        @media (max-width: 480px) {
            .login-card {
                padding: 32px 24px;
            }

            .brand h1 {
                font-size: 26px;
            }
        }
    </style>
</head>

<body>
    <main class="login-card">
        <div class="brand">
            <div class="brand-icon">🧀</div>
            <h1>Cheese Fruit</h1>
            <p>Selamat datang kembali!<br>Masuk untuk melanjutkan pesananmu.</p>
        </div>

        <?php if ($message !== ""): ?>
            <div class="error-message" role="alert">
                <?= htmlspecialchars($message, ENT_QUOTES, "UTF-8") ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label for="email">Email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Masukkan email"
                    autocomplete="email"
                    required
                >
            </div>

            <div class="form-group">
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

            <button type="submit" class="login-button">
                Masuk Sekarang
            </button>
        </form>

        <p class="register-link">
            Belum punya akun?
            <a href="register.php">Daftar di sini</a>
        </p>
    </main>
</body>
</html>
