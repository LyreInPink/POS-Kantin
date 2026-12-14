<?php
// Memanggil file koneksi database
include 'koneksi.php';

$pesan = "";

// Jika tombol daftar diklik
if (isset($_POST['register'])) {
    $nama_lengkap = trim($_POST['nama_lengkap']);
    $username     = trim($_POST['username']);
    $password     = $_POST['password'];
    $role         = $_POST['role'];

    // Validasi sederhana agar tidak kosong
    if (empty($nama_lengkap) || empty($username) || empty($password) || empty($role)) {
        $pesan = "Semua kolom wajib diisi!";
    } else {
        // 1. Cek apakah username sudah ada menggunakan prepared statement
        $stmt_cek = mysqli_prepare($koneksi, "SELECT id_user FROM users WHERE username = ?");
        mysqli_stmt_bind_param($stmt_cek, "s", $username);
        mysqli_stmt_execute($stmt_cek);
        mysqli_stmt_store_result($stmt_cek);

        if (mysqli_stmt_num_rows($stmt_cek) > 0) {
            $pesan = "Username sudah digunakan, silakan pilih username lain.";
        } else {
            // 2. Amankan password menggunakan password_hash()
            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            // 3. Masukkan data ke database menggunakan prepared statement
            $stmt_insert = mysqli_prepare($koneksi, "INSERT INTO users (nama_lengkap, username, password_hash, role) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt_insert, "ssss", $nama_lengkap, $username, $password_hash, $role);

            if (mysqli_stmt_execute($stmt_insert)) {
                $pesan = "Pendaftaran berhasil! Silakan <a href='login.php'>Login</a>";
            } else {
                $pesan = "Gagal mendaftar: " . mysqli_error($koneksi);
            }

            mysqli_stmt_close($stmt_insert);
        }
        mysqli_stmt_close($stmt_cek);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Register - POS Kantin</title>
</head>
<body>

    <h3>Form Register POS Kantin</h3>
    
    <?php if($pesan != "") { echo "<p><b>$pesan</b></p>"; } ?>

    <form action="" method="POST">
        <label>Nama Lengkap:</label><br>
        <input type="text" name="nama_lengkap" required><br><br>

        <label>Username:</label><br>
        <input type="text" name="username" required><br><br>

        <label>Password:</label><br>
        <input type="password" name="password" required><br><br>

        <label>Role (Hak Akses):</label><br>
        <select name="role">
            <option value="kasir">Kasir</option>
            <option value="owner">Owner</option>
            <option value="admin">Admin</option>
        </select><br><br>

        <button type="submit" name="register">Daftar</button>
    </form>
    
    <p>Sudah punya akun? <a href="login.php">Login</a></p>

</body>
</html>