
<?php
session_start();
require_once 'koneksi.php';

// Pastikan hanya akun kasir yang dapat membuka halaman ini
if (
    !isset($_SESSION['id_user']) ||
    ($_SESSION['role'] ?? '') !== 'kasir'
) {
    header('Location: login.php');
    exit;
}

mysqli_set_charset($koneksi, 'utf8mb4');

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$id_user = (int) $_SESSION['id_user'];
$nama = $_SESSION['nama'] ?? 'Kasir';
$tanggal_hari_ini = date('Y-m-d');

// Statistik transaksi hari ini
$query_hari_ini = mysqli_prepare(
    $koneksi,
    "SELECT COUNT(*) AS jumlah,
            COALESCE(SUM(total_bayar), 0) AS omzet
     FROM transaksi
     WHERE id_user = ?
     AND DATE(tanggal) = ?"
);

mysqli_stmt_bind_param(
    $query_hari_ini,
    'is',
    $id_user,
    $tanggal_hari_ini
);

mysqli_stmt_execute($query_hari_ini);
$result_hari_ini = mysqli_stmt_get_result($query_hari_ini);
$data_hari_ini = mysqli_fetch_assoc($result_hari_ini);

$jumlah_hari_ini = (int) ($data_hari_ini['jumlah'] ?? 0);
$omzet_hari_ini = (float) ($data_hari_ini['omzet'] ?? 0);

mysqli_stmt_close($query_hari_ini);

// Total seluruh transaksi kasir
$query_total = mysqli_prepare(
    $koneksi,
    "SELECT COUNT(*) AS jumlah
     FROM transaksi
     WHERE id_user = ?"
);

mysqli_stmt_bind_param($query_total, 'i', $id_user);
mysqli_stmt_execute($query_total);

$result_total = mysqli_stmt_get_result($query_total);
$data_total = mysqli_fetch_assoc($result_total);

$total_transaksi = (int) ($data_total['jumlah'] ?? 0);

mysqli_stmt_close($query_total);

// Riwayat transaksi terbaru
$query_riwayat = mysqli_prepare(
    $koneksi,
    "SELECT no_nota, tanggal, total_bayar,
            nominal_bayar, kembalian
     FROM transaksi
     WHERE id_user = ?
     ORDER BY tanggal DESC
     LIMIT 8"
);

mysqli_stmt_bind_param($query_riwayat, 'i', $id_user);
mysqli_stmt_execute($query_riwayat);

$riwayat = mysqli_stmt_get_result($query_riwayat);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard Kasir | POS Kantin</title>

    <link rel="stylesheet" href="dashboard.css">
</head>

<body>

<div class="layout">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <div class="brand">
            <div class="brand-mark">K</div>

            <div>
                <strong>Kantin POS</strong>
                <small>Cashier workspace</small>
            </div>
        </div>

        <div class="nav-label">Menu Kasir</div>

        <nav class="nav">
            <a class="active" href="dashboard_kasir.php">
                <span class="ico">▦</span>
                Ringkasan
            </a>

            <a href="dashboard_pelanggan.php">
                <span class="ico">＋</span>
                Halaman Penjualan
            </a>
        </nav>

        <div class="side-bottom">
            <a href="logout.php">↪ Keluar dari akun</a>
        </div>

    </aside>

    <!-- KONTEN UTAMA -->
    <main class="main">

        <!-- HEADER -->
        <header class="topbar">

            <div>
                <div class="eyebrow">Cashier workspace</div>
                <h1>Dashboard Kasir</h1>
            </div>

            <div class="welcome">
                <div class="avatar">K</div>

                <div>
                    <small>Petugas kasir</small>
                    <strong><?= e($nama) ?></strong>
                </div>
            </div>

        </header>

        <!-- SAMBUTAN -->
        <section class="hero">
            <h2>Selamat bertugas, <?= e($nama) ?>!</h2>

            <p>
                Pantau aktivitas transaksi dan lanjutkan melayani
                pembelian pelanggan melalui halaman penjualan.
            </p>
        </section>

        <!-- STATISTIK -->
        <div class="section-head">
            <div>
                <h2>Aktivitas Transaksi</h2>
                <p>Ringkasan transaksi yang tercatat pada akunmu.</p>
            </div>
        </div>

        <section class="stats">

            <article class="stat">
                <div class="stat-top">
                    Transaksi Hari Ini
                    <span class="stat-icon">▤</span>
                </div>

                <strong>
                    <?= number_format($jumlah_hari_ini, 0, ',', '.') ?>
                </strong>

                <small>Transaksi tercatat hari ini</small>
            </article>

            <article class="stat">
                <div class="stat-top">
                    Omzet Hari Ini
                    <span class="stat-icon">↗</span>
                </div>

                <strong style="font-size:22px">
                    Rp <?= number_format($omzet_hari_ini, 0, ',', '.') ?>
                </strong>

                <small>Total penjualan hari ini</small>
            </article>

            <article class="stat">
                <div class="stat-top">
                    Total Transaksi
                    <span class="stat-icon">▥</span>
                </div>

                <strong>
                    <?= number_format($total_transaksi, 0, ',', '.') ?>
                </strong>

                <small>Seluruh transaksi akun ini</small>
            </article>

            <article class="stat">
                <div class="stat-top">
                    Tanggal
                    <span class="stat-icon">◷</span>
                </div>

                <strong style="font-size:20px">
                    <?= date('d/m/Y') ?>
                </strong>

                <small>Hari operasional</small>
            </article>

        </section>

        <!-- RIWAYAT TRANSAKSI -->
        <div class="section-head">
            <div>
                <h2>Riwayat Transaksi Terbaru</h2>
                <p>Maksimal 8 transaksi terakhir dari akun kasir ini.</p>
            </div>
        </div>

        <section class="panel">

            <div class="table-wrap">

                <table>
                    <thead>
                        <tr>
                            <th>No. Nota</th>
                            <th>Tanggal</th>
                            <th>Total</th>
                            <th>Dibayar</th>
                            <th>Kembalian</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (!$riwayat || mysqli_num_rows($riwayat) === 0): ?>

                        <tr>
                            <td colspan="5" class="empty">
                                Belum ada transaksi yang tercatat.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php while ($row = mysqli_fetch_assoc($riwayat)): ?>

                            <tr>
                                <td>
                                    <strong><?= e($row['no_nota']) ?></strong>
                                </td>

                                <td>
                                    <?= e(date(
                                        'd/m/Y H:i',
                                        strtotime($row['tanggal'])
                                    )) ?>
                                </td>

                                <td>
                                    Rp <?= number_format(
                                        (float) $row['total_bayar'],
                                        0,
                                        ',',
                                        '.'
                                    ) ?>
                                </td>

                                <td>
                                    Rp <?= number_format(
                                        (float) $row['nominal_bayar'],
                                        0,
                                        ',',
                                        '.'
                                    ) ?>
                                </td>

                                <td>
                                    Rp <?= number_format(
                                        (float) $row['kembalian'],
                                        0,
                                        ',',
                                        '.'
                                    ) ?>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php endif; ?>

                    </tbody>
                </table>

            </div>

        </section>

        <!-- AKSI CEPAT -->
        <div class="section-head">
            <div>
                <h2>Aksi Cepat</h2>
                <p>Akses fitur yang sering digunakan.</p>
            </div>
        </div>

        <section class="quick-grid">

            <a class="quick" href="dashboard_pelanggan.php">
                <span class="stat-icon">＋</span>

                <strong>Buka Halaman Penjualan →</strong>

                <p>
                    Buka katalog barang, keranjang, dan proses checkout.
                </p>
            </a>

            <a class="quick" href="logout.php">
                <span class="stat-icon">↪</span>

                <strong>Keluar dari Akun</strong>

                <p>
                    Akhiri sesi akun kasir dengan aman.
                </p>
            </a>

        </section>

        <div class="footer-note">
            POS Kantin Digital · Panel Kasir
        </div>

    </main>

</div>

</body>
</html>

<?php
mysqli_stmt_close($query_riwayat);
?>
