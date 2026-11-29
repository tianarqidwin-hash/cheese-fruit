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

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Daftar Pelanggan - Cheese Suit</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 30px 16px;
            background:
                radial-gradient(
                    circle at 15% 15%,
                    #fff0af 0,
                    transparent 35%
                ),
                linear-gradient(
                    135deg,
                    #fffaf0,
                    #f6ebd5
                );
            color: #252018;
            font-family: Arial, Helvetica, sans-serif;
        }

        .register-card {
            width: 100%;
            max-width: 440px;
            background: #ffffff;
            border: 1px solid #f0e3c9;
            border-radius: 22px;
            padding: 38px 34px;
            box-shadow:
                0 20px 55px rgba(82, 59, 20, 0.10);
        }

        .brand {
            display: block;
            text-align: center;
            font-size: 22px;
            font-weight: 900;
            letter-spacing: -1px;
            color: #201b14;
            margin-bottom: 28px;
        }

        h2 {
            margin: 0 0 30px;
            text-align: center;
            font-size: 26px;
            line-height: 1.25;
            letter-spacing: -0.7px;
        }

        .message {
            padding: 13px 14px;
            margin-bottom: 22px;
            border-radius: 10px;
            background: #fff1ec;
            border: 1px solid #f2cbbd;
            color: #9b3d26;
            font-size: 14px;
            line-height: 1.5;
        }

        .field {
            margin-bottom: 22px;
        }

        label {
            display: block;
            margin-bottom: 9px;
            font-size: 14px;
            font-weight: 700;
            color: #45392a;
        }

        input {
            display: block;
            width: 100%;
            min-height: 48px;
            padding: 12px 14px;
            border: 1px solid #d8cbb5;
            border-radius: 11px;
            background: #fffdf9;
            color: #201b14;
            font: inherit;
            font-size: 15px;
            transition:
                border-color 0.2s,
                box-shadow 0.2s;
        }

        input:focus {
            outline: none;
            border-color: #d9ac35;
            box-shadow:
                0 0 0 3px rgba(255, 205, 56, 0.2);
        }

        .register-button {
            display: block;
            width: 100%;
            min-height: 49px;
            padding: 13px 18px;
            border: none;
            border-radius: 11px;
            background: #ffcd38;
            color: #211b0d;
            font: inherit;
            font-size: 16px;
            font-weight: 800;
            cursor: pointer;
            transition:
                background 0.2s,
                transform 0.2s;
        }

        .register-button:hover {
            background: #efb92c;
            transform: translateY(-2px);
        }

        .register-button:focus-visible {
            outline: 3px solid #201b14;
            outline-offset: 3px;
        }

        .login-link {
            margin: 25px 0 0;
            text-align: center;
            font-size: 14px;
            color: #6c6051;
            line-height: 1.6;
        }

        .login-link a {
            color: #85560b;
            font-weight: 800;
            text-decoration: none;
        }

        .login-link a:hover {
            text-decoration: underline;
        }

        @media (max-width: 480px) {

            body {
                padding: 20px 14px;
            }

            .register-card {
                padding: 30px 22px;
                border-radius: 17px;
            }

            h2 {
                font-size: 23px;
            }

            .brand {
                font-size: 21px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .register-button,
            input {
                transition: none;
            }
        }


/* RESPONSIVE HALAMAN DAFTAR - HP */

@media screen and (max-width: 600px) {

    body {
        min-height: 100dvh;
        margin: 0;
        padding: 20px 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow-x: hidden;
    }

    .register-card {
        width: 100%;
        max-width: 420px;
        padding: 30px 22px;
        margin: 0 auto;
        border-radius: 18px;
    }

    .brand {
        font-size: 22px;
        margin-bottom: 24px;
    }

    h2 {
        font-size: 23px;
        line-height: 1.3;
        margin-bottom: 28px;
    }

    .field {
        margin-bottom: 20px;
    }

    label {
        font-size: 14px;
    }

    input {
        width: 100%;
        min-width: 0;
        min-height: 48px;
        font-size: 16px;
    }

    .register-button {
        width: 100%;
        min-height: 50px;
        font-size: 16px;
    }

    .login-link {
        font-size: 14px;
        margin-top: 24px;
    }
}

@media screen and (max-width: 360px) {

    .register-card {
        padding: 24px 18px;
    }

    h2 {
        font-size: 21px;
    }
}

    </style>

</head>

<body>

    <main class="register-card">

        <span class="brand">
            CHEESE FRUIT.
        </span>

        <h2>Daftar Pelanggan Cheese Fruit</h2>

        <?php if ($message !== ""): ?>

            <div class="message" role="alert">
                <?= registerE($message) ?>
            </div>

        <?php endif; ?>

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= registerE(csrfToken()) ?>"
            >

            <div class="field">

                <label for="name">Nama</label>

                <input
                    type="text"
                    id="name"
                    name="name"
                    value="<?= registerE($_POST["name"] ?? "") ?>"
                    autocomplete="name"
                    required
                >

            </div>

            <div class="field">

                <label for="email">Email</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?= registerE($_POST["email"] ?? "") ?>"
                    autocomplete="email"
                    required
                >

            </div>

            <div class="field">

                <label for="password">
                    Password (minimal 8 karakter)
                </label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    minlength="8"
                    autocomplete="new-password"
                    required
                >

            </div>

            <button
                type="submit"
                class="register-button"
            >
                Daftar
            </button>

        </form>

        <p class="login-link">

            Sudah punya akun?

            <a href="<?= registerE(baseUrl("login.php")) ?>">
                Login
            </a>

        </p>

    </main>

</body>
</html>
