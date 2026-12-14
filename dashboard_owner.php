
<?php
session_start();
require_once 'koneksi.php';

if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'owner') {
    header('Location: login.php');
    exit;
}

mysqli_set_charset($koneksi, 'utf8mb4');

function e($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

$nama = $_SESSION['nama'] ?? $_SESSION['nama_lengkap'] ?? 'Owner';
$today = date('Y-m-d');

$today_data = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) n,COALESCE(SUM(total_bayar),0) omzet FROM transaksi WHERE DATE(tanggal)='$today'")) ?: ['n'=>0,'omzet'=>0];

$all = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) n,COALESCE(SUM(total_bayar),0) omzet FROM transaksi")) ?: ['n'=>0,'omzet'=>0];

$products = (int)(mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) n FROM barang"))['n'] ?? 0);

$low = (int)(mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) n FROM barang WHERE stok<=5"))['n'] ?? 0);

$recent = mysqli_query($koneksi, "SELECT t.no_nota,t.tanggal,t.total_bayar,u.nama_lengkap FROM transaksi t JOIN users u ON t.id_user=u.id_user ORDER BY t.tanggal DESC LIMIT 8");

$days = [];
for ($i=6; $i>=0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $days[$d] = 0;
}

$q = mysqli_query($koneksi, "SELECT DATE(tanggal) hari, SUM(total_bayar) omzet FROM transaksi WHERE tanggal>=DATE_SUB(CURDATE(),INTERVAL 6 DAY) GROUP BY DATE(tanggal)");

while ($r = mysqli_fetch_assoc($q)) {
    if (isset($days[$r['hari']])) {
        $days[$r['hari']] = (float)$r['omzet'];
    }
}

$max = max(1, ...array_values($days));
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Dashboard Owner | POS Kantin</title>
<link rel="stylesheet" href="dashboard.css">
</head>
<body>
<div class="layout">

<aside class="sidebar">
    <div class="brand">
        <div class="brand-mark">K</div>
        <div><strong>Kantin POS</strong><small>Owner workspace</small></div>
    </div>

    <div class="nav-label">Menu pemilik</div>
    <nav class="nav">
        <a class="active" href="dashboard_owner.php"><span class="ico">▦</span>Ringkasan</a>
    </nav>

    <div class="side-bottom">
        <a href="logout.php">↪ Keluar dari akun</a>
    </div>
</aside>

<main class="main">
<header class="topbar">
    <div>
        <div class="eyebrow">Business overview</div>
        <h1>Dashboard Owner</h1>
    </div>
    <div class="welcome">
        <div class="avatar">O</div>
        <div><small>Pemilik kantin</small><strong><?=e($nama)?></strong></div>
    </div>
</header>

<section class="hero">
    <h2>Selamat datang, <?=e($nama)?>.</h2>
    <p>Ringkasan performa penjualan, aktivitas transaksi, dan kondisi stok kantin.</p>
</section>

<div class="section-head">
    <div><h2>Performa bisnis</h2><p>Angka dihitung langsung dari data transaksi dan inventaris.</p></div>
</div>

<section class="stats">
    <article class="stat">
        <div class="stat-top">Omzet hari ini <span class="stat-icon">↗</span></div>
        <strong style="font-size:22px">Rp <?=number_format((float)$today_data['omzet'],0,',','.')?></strong>
        <small><?=number_format((int)$today_data['n'])?> transaksi hari ini</small>
    </article>
    <article class="stat">
        <div class="stat-top">Total omzet <span class="stat-icon">▤</span></div>
        <strong style="font-size:22px">Rp <?=number_format((float)$all['omzet'],0,',','.')?></strong>
        <small>Akumulasi seluruh transaksi</small>
    </article>
    <article class="stat">
        <div class="stat-top">Transaksi <span class="stat-icon">▥</span></div>
        <strong><?=number_format((int)$all['n'])?></strong>
        <small>Total transaksi tersimpan</small>
    </article>
    <article class="stat">
        <div class="stat-top">Stok menipis <span class="stat-icon">⚑</span></div>
        <strong><?=number_format($low)?></strong>
        <small>Dari <?=number_format($products)?> produk · batas ≤ 5</small>
    </article>
</section>

<div class="section-head">
    <div><h2>Tren omzet 7 hari</h2><p>Ringkasan nilai penjualan per hari.</p></div>
</div>

<section class="panel">
    <h2>Omzet harian</h2>
    <?php foreach ($days as $d=>$v): ?>
    <div class="bar-row">
        <span><?=date('d M', strtotime($d))?></span>
        <div class="bar"><span style="width:<?=round($v/$max*100)?>%"></span></div>
        <strong style="font-size:12px;text-align:right"><?=number_format($v/1000,0)?>k</strong>
    </div>
    <?php endforeach; ?>
    <div class="muted" style="font-size:11px;margin-top:10px">Nilai pada grafik ditampilkan dalam ribuan rupiah.</div>
</section>

<div class="section-head">
    <div><h2>Transaksi terbaru</h2><p>Aktivitas penjualan dari seluruh kasir.</p></div>
</div>

<section class="panel">
<div class="table-wrap">
<table>
<thead>
<tr><th>No. Nota</th><th>Kasir</th><th>Tanggal</th><th>Total transaksi</th></tr>
</thead>
<tbody>
<?php if (!$recent || mysqli_num_rows($recent) === 0): ?>
<tr><td colspan="4" class="empty">Belum ada transaksi yang tercatat.</td></tr>
<?php else: while ($r = mysqli_fetch_assoc($recent)): ?>
<tr>
    <td><strong><?=e($r['no_nota'])?></strong></td>
    <td><?=e($r['nama_lengkap'])?></td>
    <td><?=e(date('d/m/Y H:i', strtotime($r['tanggal'])))?></td>
    <td>Rp <?=number_format((float)$r['total_bayar'],0,',','.')?></td>
</tr>
<?php endwhile; endif; ?>
</tbody>
</table>
</div>
</section>

<div class="footer-note">POS Kantin Digital · Panel Pemilik</div>
</main>
</div>
</body>
</html>
