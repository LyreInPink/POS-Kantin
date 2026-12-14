
<?php
session_start();
require_once 'koneksi.php';

if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}

mysqli_set_charset($koneksi, 'utf8mb4');

function e($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

$barang = (int)(mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) n FROM barang"))['n'] ?? 0);
$kategori = (int)(mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) n FROM kategori"))['n'] ?? 0);
$users = (int)(mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) n FROM users"))['n'] ?? 0);
$stok = (int)(mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COALESCE(SUM(stok),0) n FROM barang"))['n'] ?? 0);
$nama = $_SESSION['nama'] ?? $_SESSION['nama_lengkap'] ?? 'Admin';
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Dashboard Admin | POS Kantin</title>
<link rel="stylesheet" href="dashboard.css">
</head>
<body>
<div class="layout">

<aside class="sidebar">
    <div class="brand">
        <div class="brand-mark">K</div>
        <div><strong>Kantin POS</strong><small>Management System</small></div>
    </div>

    <div class="nav-label">Menu utama</div>
    <nav class="nav">
        <a class="active" href="dashboard_admin.php"><span class="ico">▦</span>Ringkasan</a>
        <a href="barang.php"><span class="ico">▣</span>Data Barang</a>
        <a href="kategori.php"><span class="ico">▤</span>Kategori</a>
    </nav>

    <div class="side-bottom">
        <a href="logout.php">↪ Keluar dari akun</a>
    </div>
</aside>

<main class="main">
<header class="topbar">
    <div>
        <div class="eyebrow">Admin workspace</div>
        <h1>Dashboard Admin</h1>
    </div>
    <div class="welcome">
        <div class="avatar">A</div>
        <div><small>Selamat datang</small><strong><?=e($nama)?></strong></div>
    </div>
</header>

<section class="hero">
    <h2>Kelola kantin lebih mudah.</h2>
    <p>Pantau data utama dan akses pengelolaan barang serta kategori dari satu tempat.</p>
</section>

<div class="section-head">
    <div><h2>Ringkasan data</h2><p>Informasi terkini dari database kantin.</p></div>
</div>

<section class="stats">
    <article class="stat">
        <div class="stat-top">Total barang <span class="stat-icon">▣</span></div>
        <strong><?=number_format($barang)?></strong>
        <small>Produk terdaftar</small>
    </article>
    <article class="stat">
        <div class="stat-top">Kategori <span class="stat-icon">▤</span></div>
        <strong><?=number_format($kategori)?></strong>
        <small>Kelompok produk</small>
    </article>
    <article class="stat">
        <div class="stat-top">Pengguna <span class="stat-icon">♙</span></div>
        <strong><?=number_format($users)?></strong>
        <small>Akun terdaftar</small>
    </article>
    <article class="stat">
        <div class="stat-top">Total stok <span class="stat-icon">▥</span></div>
        <strong><?=number_format($stok)?></strong>
        <small>Unit barang tersedia</small>
    </article>
</section>

<div class="section-head">
    <div><h2>Akses cepat</h2><p>Pilih bagian yang ingin dikelola.</p></div>
</div>

<section class="quick-grid">
    <a class="quick" href="barang.php">
        <span class="stat-icon">▣</span>
        <strong>Kelola Barang →</strong>
        <p>Tambah, ubah, cari, dan hapus data produk.</p>
    </a>
    <a class="quick" href="kategori.php">
        <span class="stat-icon">▤</span>
        <strong>Kelola Kategori →</strong>
        <p>Atur kelompok dan deskripsi kategori produk.</p>
    </a>
    <a class="quick" href="logout.php">
        <span class="stat-icon">↪</span>
        <strong>Keluar</strong>
        <p>Akhiri sesi akun dengan aman.</p>
    </a>
</section>

<div class="footer-note">POS Kantin Digital · Panel Administrasi</div>
</main>
</div>
</body>
</html>
