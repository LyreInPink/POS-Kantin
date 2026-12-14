
<?php
session_start();
require_once 'koneksi.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
mysqli_set_charset($koneksi, 'utf8mb4');

// Proteksi halaman
if (
    !isset($_SESSION['id_user']) ||
    ($_SESSION['role'] ?? '') !== 'pelanggan'
) {
    header('Location: login.php');
    exit;
}

$id_user = (int) $_SESSION['id_user'];
$nama = $_SESSION['nama'] ?? $_SESSION['nama_lengkap'] ?? 'Pelanggan';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function rupiah($value) {
    return 'Rp ' . number_format((float) $value, 0, ',', '.');
}

// Pesan notifikasi
$error_msg = $_SESSION['flash_error'] ?? '';
$success_msg = $_SESSION['flash_success'] ?? '';

unset($_SESSION['flash_error'], $_SESSION['flash_success']);

// TAMBAH BARANG KE KERANJANG
if (isset($_GET['action']) && $_GET['action'] === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_barang = (int) ($_GET['id'] ?? 0);
    $qty = (int) ($_POST['qty'] ?? 1);

    try {
        if ($id_barang <= 0 || $qty <= 0) {
            throw new Exception('Jumlah barang tidak valid.');
        }

        $stmt = mysqli_prepare(
            $koneksi,
            "SELECT nama_barang, stok FROM barang WHERE id_barang = ?"
        );

        mysqli_stmt_bind_param($stmt, 'i', $id_barang);
        mysqli_stmt_execute($stmt);

        $barang = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$barang) {
            throw new Exception('Barang tidak ditemukan.');
        }

        $jumlah_lama = (int) ($_SESSION['cart'][$id_barang] ?? 0);
        $jumlah_baru = $jumlah_lama + $qty;

        if ($jumlah_baru > (int) $barang['stok']) {
            throw new Exception('Stok ' . $barang['nama_barang'] . ' tidak mencukupi.');
        }

        $_SESSION['cart'][$id_barang] = $jumlah_baru;
        $_SESSION['flash_success'] = 'Barang berhasil ditambahkan ke keranjang.';

    } catch (Throwable $e) {
        $_SESSION['flash_error'] = $e->getMessage();
    }

    header('Location: dashboard_pelanggan.php');
    exit;
}

// HAPUS BARANG DARI KERANJANG
if (isset($_GET['action']) && $_GET['action'] === 'remove') {
    $id_barang = (int) ($_GET['id'] ?? 0);

    if (isset($_SESSION['cart'][$id_barang])) {
        unset($_SESSION['cart'][$id_barang]);
        $_SESSION['flash_success'] = 'Barang berhasil dihapus dari keranjang.';
    }

    header('Location: dashboard_pelanggan.php');
    exit;
}


// CHECKOUT
if (isset($_POST['checkout'])) {
    try {
        if (empty($_SESSION['cart'])) {
            throw new Exception('Keranjang belanja masih kosong.');
        }

        $nominal_bayar = (float) ($_POST['nominal_bayar'] ?? 0);

        if ($nominal_bayar <= 0) {
            throw new Exception('Masukkan nominal pembayaran yang valid.');
        }

        mysqli_begin_transaction($koneksi);

        $total_belanja = 0;
        $items = [];

        // Periksa stok terbaru dan kunci baris barang
        $stmt_barang = mysqli_prepare(
            $koneksi,
            "SELECT id_barang, nama_barang, harga, stok
             FROM barang
             WHERE id_barang = ?
             FOR UPDATE"
        );

        foreach ($_SESSION['cart'] as $id_barang => $jumlah) {
            $id_barang = (int) $id_barang;
            $jumlah = (int) $jumlah;

            if ($jumlah <= 0) {
                throw new Exception('Jumlah barang tidak valid.');
            }

            mysqli_stmt_bind_param($stmt_barang, 'i', $id_barang);
            mysqli_stmt_execute($stmt_barang);

            $barang = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_barang));

            if (!$barang) {
                throw new Exception('Salah satu barang tidak ditemukan.');
            }

            if ((int) $barang['stok'] < $jumlah) {
                throw new Exception(
                    'Stok ' . $barang['nama_barang'] . ' tidak mencukupi.'
                );
            }

            $subtotal = (float) $barang['harga'] * $jumlah;
            $total_belanja += $subtotal;

            $items[] = [
                'id_barang' => $id_barang,
                'harga' => (float) $barang['harga'],
                'jumlah' => $jumlah,
                'subtotal' => $subtotal
            ];
        }

        mysqli_stmt_close($stmt_barang);

        $diskon = 0;
        $total_bayar = $total_belanja - $diskon;

        if ($nominal_bayar < $total_bayar) {
            throw new Exception('Uang pembayaran kurang dari total belanja.');
        }

        $kembalian = $nominal_bayar - $total_bayar;
        $no_nota = 'NOTA-' . date('YmdHis') . '-' . random_int(100, 999);

        // Simpan transaksi utama
        $stmt_transaksi = mysqli_prepare(
            $koneksi,
            "INSERT INTO transaksi
            (id_user, no_nota, tanggal, total_belanja, diskon,
             total_bayar, nominal_bayar, kembalian)
            VALUES (?, ?, NOW(), ?, ?, ?, ?, ?)"
        );

        mysqli_stmt_bind_param(
            $stmt_transaksi,
            'isddddd',
            $id_user,
            $no_nota,
            $total_belanja,
            $diskon,
            $total_bayar,
            $nominal_bayar,
            $kembalian
        );

        mysqli_stmt_execute($stmt_transaksi);
        $id_transaksi = mysqli_insert_id($koneksi);
        mysqli_stmt_close($stmt_transaksi);

        // Simpan detail transaksi dan kurangi stok
        $stmt_detail = mysqli_prepare(
            $koneksi,
            "INSERT INTO detail_transaksi
            (id_transaksi, id_barang, harga_satuan, jumlah, subtotal)
            VALUES (?, ?, ?, ?, ?)"
        );

        $stmt_stok = mysqli_prepare(
            $koneksi,
            "UPDATE barang
             SET stok = stok - ?
             WHERE id_barang = ? AND stok >= ?"
        );

        foreach ($items as $item) {
            $id_b = $item['id_barang'];
            $harga = $item['harga'];
            $jumlah = $item['jumlah'];
            $subtotal = $item['subtotal'];

            mysqli_stmt_bind_param(
                $stmt_detail,
                'iidid',
                $id_transaksi,
                $id_b,
                $harga,
                $jumlah,
                $subtotal
            );

            mysqli_stmt_execute($stmt_detail);

            mysqli_stmt_bind_param(
                $stmt_stok,
                'iii',
                $jumlah,
                $id_b,
                $jumlah
            );

            mysqli_stmt_execute($stmt_stok);

            if (mysqli_stmt_affected_rows($stmt_stok) !== 1) {
                throw new Exception('Stok barang berubah. Silakan ulangi checkout.');
            }
        }

        mysqli_stmt_close($stmt_detail);
        mysqli_stmt_close($stmt_stok);

        mysqli_commit($koneksi);

        $_SESSION['cart'] = [];
        $_SESSION['flash_success'] =
            'Transaksi berhasil! Nomor nota: ' . $no_nota .
            '. Kembalian: ' . rupiah($kembalian);

    } catch (Throwable $e) {
        mysqli_rollback($koneksi);
        $_SESSION['flash_error'] = $e->getMessage();
    }

    header('Location: dashboard_pelanggan.php');
    exit;
}

// PENCARIAN KATALOG
$keyword = trim($_GET['keyword'] ?? '');

if ($keyword !== '') {
    $search = '%' . $keyword . '%';

    $stmt_katalog = mysqli_prepare(
        $koneksi,
        "SELECT barang.*, kategori.nama_kategori
         FROM barang
         JOIN kategori ON barang.id_kategori = kategori.id_kategori
         WHERE barang.nama_barang LIKE ?
            OR kategori.nama_kategori LIKE ?
         ORDER BY barang.nama_barang ASC"
    );

    mysqli_stmt_bind_param($stmt_katalog, 'ss', $search, $search);
} else {
    $stmt_katalog = mysqli_prepare(
        $koneksi,
        "SELECT barang.*, kategori.nama_kategori
         FROM barang
         JOIN kategori ON barang.id_kategori = kategori.id_kategori
         ORDER BY barang.nama_barang ASC"
    );
}

mysqli_stmt_execute($stmt_katalog);
$katalog = mysqli_stmt_get_result($stmt_katalog);

// DATA KERANJANG
$cart_items = [];
$total_keranjang = 0;

$stmt_cart = mysqli_prepare(
    $koneksi,
    "SELECT id_barang, nama_barang, harga, stok
     FROM barang WHERE id_barang = ?"
);

foreach ($_SESSION['cart'] as $id_b => $qty) {
    $id_b = (int) $id_b;

    mysqli_stmt_bind_param($stmt_cart, 'i', $id_b);
    mysqli_stmt_execute($stmt_cart);

    $item = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_cart));

    if ($item) {
        $item['jumlah'] = (int) $qty;
        $item['subtotal'] = (float) $item['harga'] * (int) $qty;

        $cart_items[] = $item;
        $total_keranjang += $item['subtotal'];
    } else {
        unset($_SESSION['cart'][$id_b]);
    }
}

mysqli_stmt_close($stmt_cart);

// RIWAYAT TRANSAKSI
$stmt_riwayat = mysqli_prepare(
    $koneksi,
    "SELECT no_nota, tanggal, total_bayar
     FROM transaksi
     WHERE id_user = ?
     ORDER BY tanggal DESC
     LIMIT 5"
);

mysqli_stmt_bind_param($stmt_riwayat, 'i', $id_user);
mysqli_stmt_execute($stmt_riwayat);
$riwayat = mysqli_stmt_get_result($stmt_riwayat);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard Pelanggan | POS Kantin</title>

    <link rel="stylesheet" href="dashboard.css">

    <style>
        .catalog-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
        }

        .product-card {
            border: 1px solid var(--line);
            border-radius: 14px;
            padding: 16px;
            background: white;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .product-card h3 {
            font-size: 15px;
            margin: 0;
        }

        .category-tag {
            display: inline-block;
            width: fit-content;
            background: var(--primary-soft);
            color: var(--primary);
            padding: 4px 9px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
        }

        .product-price {
            color: var(--green);
            font-size: 17px;
            font-weight: 800;
        }

        .product-stock {
            color: var(--muted);
            font-size: 12px;
        }

        .product-form {
            display: flex;
            gap: 8px;
            margin-top: auto;
        }

        .product-form input,
        .search-input,
        .payment-input {
            min-width: 0;
            width: 100%;
            border: 1px solid var(--line);
            border-radius: 9px;
            padding: 10px;
            font: inherit;
            outline: none;
        }

        .product-form input {
            width: 68px;
        }

        .product-form button,
        .search-button,
        .checkout-button {
            border: 0;
            border-radius: 9px;
            padding: 10px 14px;
            background: var(--primary);
            color: white;
            font-weight: 700;
            cursor: pointer;
        }

        .product-form button {
            flex: 1;
        }

        .search-form {
            display: flex;
            gap: 8px;
            margin-bottom: 16px;
        }

        .search-button {
            white-space: nowrap;
        }

        .reset-link {
            display: flex;
            align-items: center;
            color: var(--muted);
            text-decoration: none;
            padding: 0 8px;
            font-size: 13px;
        }

        .cart-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            padding: 13px 0;
            border-bottom: 1px solid var(--line);
        }

        .cart-row:last-child {
            border-bottom: 0;
        }

        .cart-name {
            font-weight: 700;
            font-size: 13px;
        }

        .cart-detail {
            color: var(--muted);
            font-size: 12px;
        }

        .remove-link {
            color: var(--red);
            text-decoration: none;
            font-weight: 700;
            font-size: 12px;
        }

        .total-line {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            padding: 15px 0;
            border-top: 1px solid var(--line);
            font-weight: 800;
        }

        .checkout-button {
            width: 100%;
            margin-top: 12px;
            background: var(--green);
        }

        .checkout-button:disabled {
            opacity: .5;
            cursor: not-allowed;
        }

        .notice {
            padding: 13px 16px;
            border-radius: 12px;
            margin-bottom: 16px;
            font-size: 13px;
            font-weight: 600;
        }

        .notice.error {
            background: #fff0f0;
            color: #bd3434;
            border: 1px solid #ffd6d6;
        }

        .notice.success {
            background: #eaf8f1;
            color: #12845d;
            border: 1px solid #c9efdc;
        }

        .stock-empty {
            color: var(--red);
            font-size: 12px;
            font-weight: 700;
        }

        .customer-content {
            display: grid;
            grid-template-columns: minmax(0, 1.35fr) minmax(300px, .85fr);
            gap: 18px;
            align-items: start;
        }

        .panel {
            min-width: 0;
        }

        .panel-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 16px;
        }

        .panel-heading h2 {
            margin: 0;
            font-size: 17px;
        }

        .panel-heading span {
            color: var(--muted);
            font-size: 12px;
        }

        .cart-panel {
            position: sticky;
            top: 20px;
        }

        .history-panel {
            margin-top: 18px;
        }

        @media(max-width: 1050px) {
            .customer-content {
                grid-template-columns: 1fr;
            }

            .cart-panel {
                position: static;
            }
        }

        @media(max-width: 600px) {
            .catalog-grid {
                grid-template-columns: 1fr;
            }

            .search-form {
                flex-wrap: wrap;
            }

            .search-input {
                flex: 1 1 100%;
            }
        }
    </style>
</head>

<body>

<div class="layout">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <div class="brand">
            <div class="brand-mark">K</div>

            <div>
                <strong>Kantin POS</strong>
                <small>Customer workspace</small>
            </div>
        </div>

        <div class="nav-label">Menu Pelanggan</div>

        <nav class="nav">
            <a class="active" href="dashboard_pelanggan.php">
                <span class="ico">▦</span>
                Beranda
            </a>

            <a href="#katalog">
                <span class="ico">▤</span>
                Katalog Barang
            </a>

            <a href="#keranjang">
                <span class="ico">🛒</span>
                Keranjang
            </a>

            <a href="#riwayat">
                <span class="ico">◷</span>
                Riwayat Transaksi
            </a>
        </nav>

        <div class="side-bottom">
            <a href="logout.php">↪ Keluar dari akun</a>
        </div>

    </aside>

    <!-- KONTEN -->
    <main class="main">

        <header class="topbar">

            <div>
                <div class="eyebrow">Customer workspace</div>
                <h1>Dashboard Pelanggan</h1>
            </div>

            <div class="welcome">
                <div class="avatar">P</div>

                <div>
                    <small>Selamat datang</small>
                    <strong><?= e($nama) ?></strong>
                </div>
            </div>

        </header>

        <section class="hero">
            <h2>Selamat datang, <?= e($nama) ?>!</h2>

            <p>
                Temukan makanan, minuman, dan kebutuhan lainnya.
                Pilih barang favoritmu, masukkan ke keranjang,
                lalu selesaikan pembayaran dengan mudah.
            </p>
        </section>

        <?php if ($error_msg): ?>
            <div class="notice error"><?= e($error_msg) ?></div>
        <?php endif; ?>

        <?php if ($success_msg): ?>
            <div class="notice success"><?= e($success_msg) ?></div>
        <?php endif; ?>

        <!-- RINGKASAN -->
        <section class="stats">

            <article class="stat">
                <div class="stat-top">
                    Barang di Keranjang
                    <span class="stat-icon">🛒</span>
                </div>

                <strong><?= count($cart_items) ?></strong>
                <small>Jenis barang dipilih</small>
            </article>

            <article class="stat">
                <div class="stat-top">
                    Total Belanja
                    <span class="stat-icon">💳</span>
                </div>

                <strong style="font-size:21px">
                    <?= rupiah($total_keranjang) ?>
                </strong>

                <small>Total sementara keranjang</small>
            </article>

            <article class="stat">
                <div class="stat-top">
                    Jumlah Item
                    <span class="stat-icon">▤</span>
                </div>

                <strong>
                    <?php
                    $jumlah_item = 0;
                    foreach ($cart_items as $item) {
                        $jumlah_item += $item['jumlah'];
                    }
                    echo $jumlah_item;
                    ?>
                </strong>

                <small>Total kuantitas barang</small>
            </article>

            <article class="stat">
                <div class="stat-top">
                    Tanggal
                    <span class="stat-icon">◷</span>
                </div>

                <strong style="font-size:20px">
                    <?= date('d/m/Y') ?>
                </strong>

                <small>Hari ini</small>
            </article>

        </section>

        <!-- KATALOG DAN KERANJANG -->
        <div class="section-head" id="katalog">
            <div>
                <h2>Belanja Kantin</h2>
                <p>Pilih barang yang ingin kamu beli.</p>
            </div>
        </div>

        <div class="customer-content">

            <!-- KATALOG -->
            <section class="panel">

                <div class="panel-heading">
                    <h2>Katalog Barang</h2>
                    <span><?= mysqli_num_rows($katalog) ?> hasil</span>
                </div>

                <form method="GET" class="search-form">

                    <input
                        type="text"
                        name="keyword"
                        class="search-input"
                        placeholder="Cari nama barang atau kategori..."
                        value="<?= e($keyword) ?>"
                    >

                    <button type="submit" class="search-button">
                        Cari
                    </button>

                    <?php if ($keyword !== ''): ?>
                        <a href="dashboard_pelanggan.php" class="reset-link">
                            Reset
                        </a>
                    <?php endif; ?>

                </form>

                <div class="catalog-grid">

                    <?php if (mysqli_num_rows($katalog) > 0): ?>

                        <?php while ($barang = mysqli_fetch_assoc($katalog)): ?>

                            <article class="product-card">

                                <span class="category-tag">
                                    <?= e($barang['nama_kategori']) ?>
                                </span>

                                <h3><?= e($barang['nama_barang']) ?></h3>

                                <div class="product-price">
                                    <?= rupiah($barang['harga']) ?>
                                </div>

                                <div class="product-stock">
                                    Stok tersedia: <?= (int) $barang['stok'] ?>
                                </div>

                                <?php if ((int) $barang['stok'] > 0): ?>

                                    <form
                                        method="POST"
                                        action="dashboard_pelanggan.php?action=add&id=<?= (int) $barang['id_barang'] ?>"
                                        class="product-form"
                                    >

                                        <input
                                            type="number"
                                            name="qty"
                                            value="1"
                                            min="1"
                                            max="<?= (int) $barang['stok'] ?>"
                                            required
                                        >

                                        <button type="submit">
                                            + Keranjang
                                        </button>

                                    </form>

                                <?php else: ?>

                                    <span class="stock-empty">Stok habis</span>

                                <?php endif; ?>

                            </article>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <div class="empty">
                            Barang tidak ditemukan.
                        </div>

                    <?php endif; ?>

                </div>

            </section>

            <!-- KERANJANG -->
            <div>

                <section class="panel cart-panel" id="keranjang">

                    <div class="panel-heading">
                        <h2>Keranjang Belanja</h2>
                        <span><?= $jumlah_item ?> item</span>
                    </div>

                    <?php if (!empty($cart_items)): ?>

                        <?php foreach ($cart_items as $item): ?>

                            <div class="cart-row">

                                <div>
                                    <div class="cart-name">
                                        <?= e($item['nama_barang']) ?>
                                    </div>

                                    <div class="cart-detail">
                                        <?= $item['jumlah'] ?> × <?= rupiah($item['harga']) ?>
                                    </div>

                                    <strong>
                                        <?= rupiah($item['subtotal']) ?>
                                    </strong>
                                </div>

                                <a
                                    class="remove-link"
                                    href="dashboard_pelanggan.php?action=remove&id=<?= (int) $item['id_barang'] ?>"
                                    onclick="return confirm('Hapus barang ini dari keranjang?')"
                                >
                                    Hapus
                                </a>

                            </div>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <div class="empty">
                            Keranjang masih kosong.
                            <br>
                            Silakan pilih barang dari katalog.
                        </div>

                    <?php endif; ?>

                    <div class="total-line">
                        <span>Total Belanja</span>
                        <span><?= rupiah($total_keranjang) ?></span>
                    </div>

                    <form method="POST">

                        <label for="nominal_bayar">
                            Nominal Pembayaran (Rp)
                        </label>

                        <input
                            type="number"
                            id="nominal_bayar"
                            name="nominal_bayar"
                            class="payment-input"
                            min="<?= (int) ceil($total_keranjang) ?>"
                            placeholder="Masukkan uang pembayaran"
                            required
                            <?= empty($cart_items) ? 'disabled' : '' ?>
                        >

                        <button
                            type="submit"
                            name="checkout"
                            class="checkout-button"
                            <?= empty($cart_items) ? 'disabled' : '' ?>
                        >
                            Proses Checkout →
                        </button>

                    </form>

                </section>

                <!-- RIWAYAT -->
                <section class="panel history-panel" id="riwayat">

                    <div class="panel-heading">
                        <h2>Riwayat Transaksi</h2>
                        <span>5 transaksi terakhir</span>
                    </div>

                    <div class="table-wrap">

                        <table>
                            <thead>
                                <tr>
                                    <th>No. Nota</th>
                                    <th>Tanggal</th>
                                    <th>Total</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if (mysqli_num_rows($riwayat) > 0): ?>

                                    <?php while ($row = mysqli_fetch_assoc($riwayat)): ?>

                                        <tr>
                                            <td>
                                                <strong><?= e($row['no_nota']) ?></strong>
                                            </td>

                                            <td>
                                                <?= e(date(
                                                    'd/m/Y',
                                                    strtotime($row['tanggal'])
                                                )) ?>
                                            </td>

                                            <td>
                                                <?= rupiah($row['total_bayar']) ?>
                                            </td>
                                        </tr>

                                    <?php endwhile; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="3" class="empty">
                                            Belum ada transaksi.
                                        </td>
                                    </tr>

                                <?php endif; ?>

                            </tbody>
                        </table>

                    </div>

                </section>

            </div>

        </div>

        <div class="footer-note">
            POS Kantin Digital · Panel Pelanggan
        </div>

    </main>

</div>

</body>
</html>

<?php
mysqli_stmt_close($stmt_katalog);
mysqli_stmt_close($stmt_riwayat);
?>
