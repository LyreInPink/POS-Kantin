<?php
session_start();
include "koneksi.php";

$error = "";
$success = "";

if (isset($_POST["register"])) {
    $nama = mysqli_real_escape_string($koneksi, $_POST["nama"]);
    $username = mysqli_real_escape_string($koneksi, $_POST["username"]);
    $password = $_POST["password"];
    $role = "pelanggan"; // Default role sebagai pelanggan

    // Cek apakah username sudah terdaftar di database
    $cek_user = mysqli_query($koneksi, "SELECT * FROM users WHERE username = '$username'");
    
    if (mysqli_num_rows($cek_user) > 0) {
        $error = "Username sudah digunakan! Silakan gunakan username lain.";
    } else {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        
        // Query insert tanpa kolom email
        $query = "INSERT INTO users (nama, username, password, role) VALUES ('$nama', '$username', '$password_hash', '$role')";
        
        if (mysqli_query($koneksi, $query)) {
            $success = "Registrasi berhasil! Silakan login.";
        } else {
            $error = "Terjadi kesalahan sistem: " . mysqli_error($koneksi);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - POS Kantin Digital</title>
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
            width: 950px;
            max-width: 100%;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            display: flex;
            overflow: hidden;
        }

        .login-form-side {
            flex: 1;
            padding: 40px;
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
            font-size: 26px;
            color: #1f2937;
            margin-bottom: 5px;
            font-weight: 700;
        }

        .subtitle {
            color: #6b7280;
            font-size: 13px;
            margin-bottom: 20px;
        }

        .alert {
            background: #fee2e2;
            color: #991b1b;
            padding: 10px;
            border-radius: 6px;
            font-size: 13px;
            margin-bottom: 15px;
        }

        .alert-success {
            background: #dcfce7;
            color: #166534;
            padding: 10px;
            border-radius: 6px;
            font-size: 13px;
            margin-bottom: 15px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            color: #374151;
            margin-bottom: 4px;
        }

        .form-group input {
            width: 100%;
            padding: 10px 12px;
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
            padding: 11px;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
            margin-top: 5px;
        }

        .btn-submit:hover {
            background: #1d4ed8;
        }

        .register-link {
            text-align: center;
            margin-top: 20px;
            font-size: 13px;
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
                height: 180px;
            }
        }
    </style>
</head>
<body>

<div class="login-card">
    <div class="login-form-side">
        <h2>Create Account</h2>
        <p class="subtitle">Daftarkan akun pelanggan baru Anda.</p>

        <?php if (!empty($error)): ?>
            <div class="alert"><?= htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="alert-success">
                <?= htmlspecialchars($success); ?> 
                <a href="login.php" style="color: #166534; font-weight: bold; text-decoration: underline;">Login di sini</a>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label>Nama Lengkap</label>
                <input type="text" name="nama" placeholder="Masukkan nama lengkap..." required>
            </div>

            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" placeholder="Masukkan username..." required>
            </div>

            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="Buat password..." required>
            </div>

            <button type="submit" name="register" class="btn-submit">Sign Up</button>
        </form>

        <div class="register-link">
            Sudah punya akun? <a href="login.php">Sign In</a>
        </div>
    </div>

    <!-- Sisi Gambar / Ilustrasi -->
    <div class="login-image-side">
        <img src="assets/img/register-bg.jpg" alt="Ilustrasi Kantin" onerror="this.src='https://images.unsplash.com/photo-1504674900247-0877df9cc836?auto=format&fit=crop&w=800&q=80'">
    </div>
</div>

</body>
</html>