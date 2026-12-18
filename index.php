<?php
session_start();
require_once "config.php";

// Fungsi pengalihan berdasarkan role
function halamanRole($role) {
    if ($role == "admin") {
        return "admin/";
    } elseif ($role == "ketua_rt") {
        return "ketua_rt/";
    } elseif ($role == "warga") {
        return "warga/";
    }

    return "index.php";
}

// Jika sudah login, langsung ke dashboard
if (isset($_SESSION['login']) && $_SESSION['login'] === true) {
    header("Location: " . halamanRole($_SESSION['role']));
    exit;
}

$error = "";

// Proses login
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $user = trim($_POST['tuser'] ?? '');
    $pass = $_POST['tpass'] ?? '';

    if ($user == "" || $pass == "") {

        $error = "Username dan password harus diisi!";

    } else {

        $sql = $pdo->prepare(
            "SELECT * FROM users WHERE user = :user LIMIT 1"
        );

        $sql->execute([
            ':user' => $user
        ]);

        $data = $sql->fetch(PDO::FETCH_ASSOC);

        if ($data && password_verify($pass, $data['pass'])) {

            // Memastikan role yang digunakan valid
            if (!in_array($data['role'], ['admin', 'ketua_rt', 'warga'])) {
                $error = "Hak akses akun tidak valid!";
            } else {

                session_regenerate_id(true);

                $_SESSION['login']   = true;
                $_SESSION['user_id'] = $data['id'];
                $_SESSION['user']    = $data['user'];
                $_SESSION['role']    = $data['role'];

                header("Location: " . halamanRole($data['role']));
                exit;
            }

        } else {

            $error = "Username atau password salah!";

        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | SIAGA RT</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #e8f5e9, #f1f8e9);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
        }

        .login-box {
            background: white;
            padding: 35px;
            width: 380px;
            max-width: calc(100% - 30px);
            border-radius: 15px;
            box-shadow: 0 8px 25px #0002;
        }

        .logo {
            text-align: center;
            font-size: 48px;
            margin-bottom: 10px;
        }

        h2 {
            text-align: center;
            color: #1b5e20;
            margin-bottom: 8px;
            font-size: 27px;
        }

        .subtitle {
            text-align: center;
            color: #777;
            margin-bottom: 28px;
            font-size: 14px;
            line-height: 1.5;
        }

        input {
            width: 100%;
            padding: 13px;
            margin: 10px 0;
            border: 1px solid #ccc;
            border-radius: 7px;
            outline: none;
            font-size: 14px;
        }

        input:focus {
            border-color: #2e7d32;
        }

        .password-wrapper {
            position: relative;
        }

        .password-wrapper input {
            padding-right: 45px;
        }

        .toggle-password {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            background: transparent;
            border: none;
            color: #2e7d32;
            cursor: pointer;
        }

        .login-button {
            width: 100%;
            padding: 13px;
            background: #2e7d32;
            color: white;
            border: none;
            border-radius: 7px;
            cursor: pointer;
            font-size: 15px;
            font-weight: bold;
            margin-top: 15px;
            transition: 0.3s;
        }

        .login-button:hover {
            background: #1b5e20;
        }

        .error {
            color: #d93025;
            background: #fdecea;
            padding: 10px;
            border-radius: 6px;
            text-align: center;
            font-size: 13px;
            margin-bottom: 15px;
        }

        .footer {
            text-align: center;
            font-size: 12px;
            color: #888;
            margin-top: 25px;
            line-height: 1.6;
        }
    </style>
</head>

<body>

    <div class="login-box">

        <div class="logo">🛡️</div>

        <h2>SIAGA RT</h2>

        <p class="subtitle">
            Sistem Informasi Jadwal dan Pengelolaan Ronda RT
            <br>
            Silakan login untuk melanjutkan
        </p>

        <?php if ($error != ""): ?>
            <p class="error">
                <?= htmlspecialchars($error) ?>
            </p>
        <?php endif; ?>

        <form method="POST">

            <input
                type="text"
                name="tuser"
                placeholder="NIK"
                autocomplete="username"
                required
            >

            <div class="password-wrapper">

                <input
                    type="password"
                    name="tpass"
                    id="password"
                    placeholder="Password"
                    autocomplete="current-password"
                    required
                >

                <button
                    type="button"
                    class="toggle-password"
                    id="togglePassword"
                    onclick="lihatPassword()"
                    aria-label="Lihat password"
                >
                    <svg
                        id="eyeIcon"
                        xmlns="http://www.w3.org/2000/svg"
                        width="21"
                        height="21"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>
                </button>

            </div>

            <button type="submit" class="login-button">
                LOGIN
            </button>

        </form>

        <p style="text-align:center; margin:18px 0 0; font-size:14px; color:#666;">
            Belum punya akun?
            <a href="daftar.php" style="color:#2e7d32; font-weight:bold; text-decoration:none;">
                Daftar sebagai warga
            </a>
        </p>

        <div class="footer">
            SIAGA RT &copy; 2026
            <br>
            Bersama Menjaga Keamanan Lingkungan
        </div>

    </div>

    <script>
        function lihatPassword() {

            const password = document.getElementById("password");
            const icon = document.getElementById("eyeIcon");
            const tombol = document.getElementById("togglePassword");

            if (password.type === "password") {

                password.type = "text";

                icon.innerHTML = `
                    <path d="M3 3l18 18"/>
                    <path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/>
                    <path d="M9.9 5.2A10.5 10.5 0 0 1 12 5c6.4 0 10 7 10 7a15.8 15.8 0 0 1-4 4.8"/>
                    <path d="M6.6 6.6C3.7 8.4 2 12 2 12s3.6 7 10 7a10.5 10.5 0 0 0 2.1-.2"/>
                `;

                tombol.setAttribute("aria-label", "Sembunyikan password");

            } else {

                password.type = "password";

                icon.innerHTML = `
                    <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z"/>
                    <circle cx="12" cy="12" r="3"/>
                `;

                tombol.setAttribute("aria-label", "Lihat password");
            }
        }
    </script>

</body>
</html>
