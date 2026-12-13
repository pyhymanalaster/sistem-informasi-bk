<?php
session_start();
require_once "koneksi.php";

if (isset($_SESSION["id_user"], $_SESSION["role"])) {
    if ($_SESSION["role"] === "super_admin") {
        header("Location: dashboard_super_admin.php");
    } elseif ($_SESSION["role"] === "admin") {
        header("Location: dashboard_admin.php");
    }
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($username === "" || $password === "") {
        $error = "Username dan password wajib diisi.";
    } else {
        $stmt = $pdo->prepare(
            "SELECT id_user, nama, username, password, role, status
             FROM users
             WHERE username = ?
             LIMIT 1"
        );

        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if (
            $user &&
            password_verify($password, $user["password"]) &&
            $user["status"] === "aktif" &&
            in_array($user["role"], ["super_admin", "admin"], true)
        ) {
            session_regenerate_id(true);

            $_SESSION["id_user"] = $user["id_user"];
            $_SESSION["nama"] = $user["nama"];
            $_SESSION["username"] = $user["username"];
            $_SESSION["role"] = $user["role"];

            if ($user["role"] === "super_admin") {
                header("Location: dashboard_super_admin.php");
            } else {
                header("Location: dashboard_admin.php");
            }
            exit;
        }

        $error = "Username atau password salah, atau akun tidak aktif.";
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login - Sistem Informasi BK</title>

    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background:
                linear-gradient(135deg, #17365D, #2563EB);
        }

        .login-container {
            width: 100%;
            max-width: 430px;
        }

        .login-card {
            background: #FFFFFF;
            padding: 40px;
            border-radius: 18px;
            box-shadow: 0 15px 40px rgba(0,0,0,0.2);
            border-top: 5px solid #DC3545;
        }

        .login-logo {
            width: 65px;
            height: 65px;
            margin: 0 auto 18px;
            border-radius: 16px;
            background: #17365D;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 25px;
            font-weight: bold;
        }

        .login-header {
            text-align: center;
            margin-bottom: 28px;
        }

        .login-header h1 {
            font-size: 23px;
            margin-bottom: 5px;
            color: #17365D;
        }

        .login-header p {
            font-size: 13px;
            color: #64748B;
        }

        .login-card label {
            display: block;
            font-weight: bold;
            font-size: 14px;
            color: #334155;
        }

        .login-card input {
            width: 100%;
            padding: 13px;
            border: 1px solid #CBD5E1;
            border-radius: 8px;
            margin-top: 7px;
            margin-bottom: 18px;
        }

        .login-card input:focus {
            outline: none;
            border-color: #2563EB;
            box-shadow: 0 0 0 3px rgba(37,99,235,0.12);
        }

        .login-button {
            width: 100%;
            padding: 13px;
            background: #2563EB;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
            transition: 0.2s;
        }

        .login-button:hover {
            background: #17365D;
        }

        .login-error {
            background: #FEE2E2;
            color: #B91C1C;
            border-left: 4px solid #DC3545;
            padding: 12px;
            border-radius: 6px;
            font-size: 13px;
            margin-bottom: 20px;
        }

        .login-footer {
            text-align: center;
            color: #64748B;
            font-size: 12px;
            margin-top: 25px;
        }

        .login-footer span {
            color: #DC3545;
            font-weight: bold;
        }

        @media (max-width: 480px) {
            .login-card {
                padding: 28px 22px;
            }

            .login-header h1 {
                font-size: 20px;
            }
        }
    </style>
</head>

<body>

    <div class="login-container">

        <div class="login-card">

            <div class="login-header">

                <div class="login-logo">
                    BK
                </div>

                <h1>Sistem Informasi BK</h1>

                <p>
                    Layanan Bimbingan Konseling
                    & Pelanggaran Siswa
                </p>

            </div>

            <?php if ($error !== ""): ?>

                <div class="login-error">
                    <?= htmlspecialchars(
                        $error,
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>
                </div>

            <?php endif; ?>

            <form method="POST" action="">

                <label for="username">
                    Username
                </label>

                <input
                    type="text"
                    id="username"
                    name="username"
                    placeholder="Masukkan username"
                    autocomplete="username"
                    required
                >

                <label for="password">
                    Password
                </label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Masukkan password"
                    autocomplete="current-password"
                    required
                >

                <button type="submit" class="login-button">
                    Masuk ke Sistem
                </button>

            </form>

            <div class="login-footer">
                <span>BK MANAGEMENT SYSTEM</span>
                <br>
                Sistem Informasi Sekolah
            </div>

        </div>

    </div>

</body>
</html>