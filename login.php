<?php
session_start();
include "koneksi.php";

$error = "";

if (isset($_POST["login"])) {
    $username = mysqli_real_escape_string($koneksi, $_POST["username"]);
    $password = $_POST["password"];

    $query = mysqli_query($koneksi, "SELECT * FROM users WHERE username = '$username'");
    
    if (mysqli_num_rows($query) === 1) {
        $row = mysqli_fetch_assoc($query);
        
        // Verifikasi password (mendukung password_verify atau plain text sesuai database Anda)
        if (password_verify($password, $row["password"]) || $password === $row["password"]) {
            $_SESSION["id_user"] = $row["id_user"];
            $_SESSION["nama"] = $row["nama"] ?? $row["username"];
            $_SESSION["role"] = $row["role"];

            // Arahkan berdasarkan role
            if ($row["role"] === "pelanggan") {
                header("Location: dashboard_pelanggan.php");
            } else if ($row["role"] === "admin") {
                header("Location: dashboard_admin.php");
            } else if ($row["role"] === "kasir") {
                header("Location: dashboard_kasir.php");
            } else if ($row["role"] === "owner") {
                header("Location: dashboard_owner.php");
            } else {
                header("Location: index.php");
            }
            exit;
        } else {
            $error = "Password yang Anda masukkan salah!";
        }
    } else {
        $error = "Username atau Email tidak ditemukan!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - POS Kantin Digital</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .login-card {
            background: #ffffff;
            width: 900px;
            max-width: 100%;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            display: flex;
            overflow: hidden;
        }

        .login-form-side {
            flex: 1;
            padding: 50px 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .login-image-side {
            flex: 1;
            background: #2563eb;
            position: relative;
            overflow: hidden;
        }

        .login-image-side img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        h2 {
            font-size: 28px;
            color: #1f2937;
            margin-bottom: 8px;
            font-weight: 700;
        }

        .subtitle {
            color: #6b7280;
            font-size: 14px;
            margin-bottom: 30px;
        }

        .alert {
            background: #fee2e2;
            color: #991b1b;
            padding: 12px;
            border-radius: 8px;
            font-size: 14px;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #374151;
            margin-bottom: 6px;
        }

        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
        }

        .form-group input:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        .btn-submit {
            background: #2563eb;
            color: white;
            border: none;
            width: 100%;
            padding: 12px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
            margin-top: 10px;
        }

        .btn-submit:hover {
            background: #1d4ed8;
        }

        .register-link {
            text-align: center;
            margin-top: 25px;
            font-size: 14px;
            color: #6b7280;
        }

        .register-link a {
            color: #2563eb;
            text-decoration: none;
            font-weight: 600;
        }

        .register-link a:hover {
            text-decoration: underline;
        }

        @media (max-width: 768px) {
            .login-card {
                flex-direction: column;
            }
            .login-image-side {
                height: 200px;
            }
        }
    </style>
</head>
<body>

<div class="login-card">
    <div class="login-form-side">
        <h2>Hello Again!</h2>
        <p class="subtitle">Silakan masuk untuk melanjutkan ke akun Anda.</p>

        <?php if (!empty($error)): ?>
            <div class="alert"><?= htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label>Username / Email</label>
                <input type="text" name="username" placeholder="Masukkan username atau email..." required>
            </div>

            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="Masukkan password..." required>
            </div>

            <button type="submit" name="login" class="btn-submit">Sign In</button>
        </form>

        <div class="register-link">
            Belum punya akun? <a href="register.php">Buat akun baru</a>
        </div>
    </div>

    <!-- Sisi Gambar / Ilustrasi (Bisa langsung di-insert foto di sini) -->
    <div class="login-image-side">
        <!-- TIPS: Ganti 'assets/img/login-bg.jpg' dengan lokasi file foto/ilustrasi pilihan Anda -->
        <img src="assets/img/login-bg.jpg" alt="Ilustrasi Kantin" onerror="this.src='https://images.unsplash.com/photo-1555396273-367ea4eb4db5?auto=format&fit=crop&w=800&q=80'">
    </div>
</div>

</body>
</html>