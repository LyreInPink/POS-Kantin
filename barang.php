<?php
session_start();
require_once 'koneksi.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
mysqli_set_charset($koneksi, 'utf8mb4');

// ==========================================
// 1. AUTENTIKASI ADMIN
// ==========================================
if (
    !isset($_SESSION['id_user']) ||
    ($_SESSION['role'] ?? '') !== 'admin'
) {
    header('Location: login.php');
    exit;
}

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function go_barang($params = []) {
    $query = http_build_query($params);
    header('Location: barang.php' . ($query ? '?' . $query : ''));
    exit;
}

// ==========================================
// 2. CSRF TOKEN
// ==========================================
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$pesan = '';
$jenis_pesan = 'success';

// ==========================================
// 3. PROSES CRUD BARANG
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        $pesan = 'Permintaan tidak valid. Silakan muat ulang halaman.';
        $jenis_pesan = 'error';
    } else {
        $aksi = $_POST['aksi'] ?? '';

        // TAMBAH / EDIT BARANG
        if ($aksi === 'simpan') {
            $id_barang   = filter_input(INPUT_POST, 'id_barang', FILTER_VALIDATE_INT) ?: 0;
            $id_kategori = filter_input(INPUT_POST, 'id_kategori', FILTER_VALIDATE_INT) ?: 0;
            $kode_barang = strtoupper(trim($_POST['kode_barang'] ?? ''));
            $nama_barang = trim($_POST['nama_barang'] ?? '');
            $harga       = filter_var($_POST['harga'] ?? -1, FILTER_VALIDATE_FLOAT);
            $stok        = filter_input(INPUT_POST, 'stok', FILTER_VALIDATE_INT);

            if ($id_kategori <= 0) {
                $pesan = 'Silakan pilih kategori barang terlebih dahulu.';
                $jenis_pesan = 'error';
            } elseif ($kode_barang === '' || strlen($kode_barang) > 30) {
                $pesan = 'Kode barang wajib diisi (maksimal 30 karakter).';
                $jenis_pesan = 'error';
            } elseif ($nama_barang === '' || strlen($nama_barang) > 150) {
                $pesan = 'Nama barang wajib diisi (maksimal 150 karakter).';
                $jenis_pesan = 'error';
            } elseif ($harga === false || $harga < 0) {
                $pesan = 'Harga barang tidak boleh bernilai negatif.';
                $jenis_pesan = 'error';
            } elseif ($stok === false || $stok === null || $stok < 0) {
                $pesan = 'Stok barang tidak boleh bernilai negatif.';
                $jenis_pesan = 'error';
            } else {
                try {
                    if ($id_barang > 0) {
                        $stmt = mysqli_prepare(
                            $koneksi,
                            'UPDATE barang
                             SET id_kategori = ?, kode_barang = ?, nama_barang = ?, harga = ?, stok = ?
                             WHERE id_barang = ?'
                        );
                        mysqli_stmt_bind_param(
                            $stmt,
                            'issdii',
                            $id_kategori,
                            $kode_barang,
                            $nama_barang,
                            $harga,
                            $stok,
                            $id_barang
                        );
                        mysqli_stmt_execute($stmt);
                        mysqli_stmt_close($stmt);

                        go_barang(['status' => 'updated']);
                    } else {
                        $stmt = mysqli_prepare(
                            $koneksi,
                            'INSERT INTO barang (id_kategori, kode_barang, nama_barang, harga, stok)
                             VALUES (?, ?, ?, ?, ?)'
                        );
                        mysqli_stmt_bind_param(
                            $stmt,
                            'issdi',
                            $id_kategori,
                            $kode_barang,
                            $nama_barang,
                            $harga,
                            $stok
                        );
                        mysqli_stmt_execute($stmt);
                        mysqli_stmt_close($stmt);

                        go_barang(['status' => 'created']);
                    }
                } catch (mysqli_sql_exception $ex) {
                    if ($ex->getCode() == 1062) {
                        $pesan = 'Kode barang sudah digunakan. Gunakan kode barang lain.';
                    } else {
                        $pesan = 'Gagal menyimpan data barang: ' . $ex->getMessage();
                    }
                    $jenis_pesan = 'error';
                }
            }
        }

        // HAPUS BARANG
        elseif ($aksi === 'hapus') {
            $id_barang = filter_input(INPUT_POST, 'id_barang', FILTER_VALIDATE_INT) ?: 0;

            if ($id_barang > 0) {
                try {
                    $stmt = mysqli_prepare($koneksi, 'DELETE FROM barang WHERE id_barang = ?');
                    mysqli_stmt_bind_param($stmt, 'i', $id_barang);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);

                    go_barang(['status' => 'deleted']);
                } catch (mysqli_sql_exception $ex) {
                    if ($ex->getCode() == 1451) {
                        $pesan = 'Barang tidak dapat dihapus karena sudah tercatat pada riwayat transaksi.';
                    } else {
                        $pesan = 'Gagal menghapus barang: ' . $ex->getMessage();
                    }
                    $jenis_pesan = 'error';
                }
            }
        }
    }
}

// ==========================================
// 4. NOTIFIKASI STATUS
// ==========================================
$status = $_GET['status'] ?? '';
$notifikasi = [
    'created' => 'Data barang berhasil ditambahkan.',
    'updated' => 'Data barang berhasil diperbarui.',
    'deleted' => 'Data barang berhasil dihapus.',
];
if (isset($notifikasi[$status])) {
    $pesan = $notifikasi[$status];
    $jenis_pesan = 'success';
}

// ==========================================
// 5. DATA EDIT & OPSI KATEGORI
// ==========================================
$edit = null;
if (isset($_GET['edit']) && ctype_digit((string) $_GET['edit'])) {
    $id_edit = (int) $_GET['edit'];
    $stmt_edit = mysqli_prepare($koneksi, 'SELECT * FROM barang WHERE id_barang = ?');
    mysqli_stmt_bind_param($stmt_edit, 'i', $id_edit);
    mysqli_stmt_execute($stmt_edit);
    $edit = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_edit));
    mysqli_stmt_close($stmt_edit);
}

$kategori_options = [];
$res_kat = mysqli_query($koneksi, 'SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori ASC');
while ($row_kat = mysqli_fetch_assoc($res_kat)) {
    $kategori_options[] = $row_kat;
}
$total_kategori = count($kategori_options);

// ==========================================
// 6. PENCARIAN, STATISTIK & PAGINATION
// ==========================================
$kata = trim($_GET['cari'] ?? '');
$halaman = max(1, (int) ($_GET['hal'] ?? 1));
$per_halaman = 5;

if ($kata !== '') {
    $like = '%' . $kata . '%';

    $stmt_cnt = mysqli_prepare(
        $koneksi,
        'SELECT COUNT(*) AS total_data, COALESCE(SUM(b.stok), 0) AS total_stok
         FROM barang b
         JOIN kategori k ON b.id_kategori = k.id_kategori
         WHERE b.kode_barang LIKE ?
            OR b.nama_barang LIKE ?
            OR k.nama_kategori LIKE ?'
    );
    mysqli_stmt_bind_param($stmt_cnt, 'sss', $like, $like, $like);
    mysqli_stmt_execute($stmt_cnt);
    $stat_row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_cnt));
    mysqli_stmt_close($stmt_cnt);

    $total_data = (int) ($stat_row['total_data'] ?? 0);
    $total_stok = (int) ($stat_row['total_stok'] ?? 0);
    $total_halaman = max(1, (int) ceil($total_data / $per_halaman));
    if ($halaman > $total_halaman) {
        $halaman = $total_halaman;
    }
    $offset = ($halaman - 1) * $per_halaman;

    $stmt = mysqli_prepare(
        $koneksi,
        'SELECT b.*, k.nama_kategori
         FROM barang b
         JOIN kategori k ON b.id_kategori = k.id_kategori
         WHERE b.kode_barang LIKE ?
            OR b.nama_barang LIKE ?
            OR k.nama_kategori LIKE ?
         ORDER BY b.id_barang DESC
         LIMIT ? OFFSET ?'
    );
    mysqli_stmt_bind_param($stmt, 'sssii', $like, $like, $like, $per_halaman, $offset);
} else {
    $res_cnt = mysqli_query($koneksi, 'SELECT COUNT(*) AS total_data, COALESCE(SUM(stok), 0) AS total_stok FROM barang');
    $stat_row = mysqli_fetch_assoc($res_cnt);

    $total_data = (int) ($stat_row['total_data'] ?? 0);
    $total_stok = (int) ($stat_row['total_stok'] ?? 0);
    $total_halaman = max(1, (int) ceil($total_data / $per_halaman));
    if ($halaman > $total_halaman) {
        $halaman = $total_halaman;
    }
    $offset = ($halaman - 1) * $per_halaman;

    $stmt = mysqli_prepare(
        $koneksi,
        'SELECT b.*, k.nama_kategori
         FROM barang b
         JOIN kategori k ON b.id_kategori = k.id_kategori
         ORDER BY b.id_barang DESC
         LIMIT ? OFFSET ?'
    );
    mysqli_stmt_bind_param($stmt, 'ii', $per_halaman, $offset);
}

mysqli_stmt_execute($stmt);
$hasil = mysqli_stmt_get_result($stmt);
$jumlah_tampil = mysqli_num_rows($hasil);

$nama_admin = $_SESSION['nama'] ?? $_SESSION['nama_lengkap'] ?? 'Admin';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Barang | POS Kantin</title>
    <link rel="stylesheet" href="dashboard.css">
    <style>
        .form-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
        }
        .panel .field {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .field label {
            font-size: 13px;
            font-weight: 600;
            color: #344054;
        }
        .field input,
        .field select {
            width: 100%;
            height: 44px;
            padding: 0 14px;
            font-family: inherit;
            font-size: 13px;
            color: #344054;
            background: #fff;
            border: 1px solid #e2e5ed;
            border-radius: 9px;
            outline: none;
            transition: 0.2s;
        }
        .field input:focus,
        .field select:focus {
            border-color: #8b7cf6;
            box-shadow: 0 0 0 3px rgba(139, 124, 246, 0.12);
        }
        .form-actions {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 20px;
        }
        .action-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 36px;
            padding: 0 15px;
            font-family: inherit;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            white-space: nowrap;
            border: 1px solid transparent;
            border-radius: 8px;
            cursor: pointer;
            transition: 0.2s;
        }
        .action-btn.primary {
            color: #fff;
            background: #3867e8;
            border-color: #3867e8;
        }
        .action-btn.primary:hover {
            background: #2855d1;
            border-color: #2855d1;
        }
        .action-btn.light {
            color: #596579;
            background: #f4f5f9;
            border-color: #e7e9f0;
        }
        .action-btn.light:hover {
            background: #e9ebf2;
        }
        .action-btn.edit {
            min-height: 30px;
            padding: 0 11px;
            color: #3867e8;
            background: #edf2ff;
            border-color: #d7e2ff;
        }
        .action-btn.edit:hover {
            background: #dce7ff;
        }
        .action-btn.delete {
            min-height: 30px;
            padding: 0 11px;
            color: #dc525b;
            background: #fff0f0;
            border-color: #ffe0e0;
        }
        .action-btn.delete:hover {
            background: #ffe1e1;
        }
        .search-form {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .search-form input {
            width: 230px;
            height: 36px;
            padding: 0 12px;
            font-family: inherit;
            font-size: 12px;
            color: #344054;
            background: #fff;
            border: 1px solid #e2e5ed;
            border-radius: 8px;
            outline: none;
            transition: 0.2s;
        }
        .search-form input:focus {
            border-color: #3867e8;
            box-shadow: 0 0 0 3px rgba(56, 103, 232, 0.12);
        }
        .search-form .action-btn {
            min-height: 36px;
        }
        .table-actions {
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .table-actions form {
            margin: 0;
        }
        .helper-error {
            font-size: 12px;
            color: #dc525b;
        }
        .notice {
            padding: 13px 16px;
            border-radius: 12px;
            margin-top: 16px;
            font-size: 13px;
            font-weight: 600;
        }
        .notice.success {
            background: #eaf8f1;
            color: #12845d;
            border: 1px solid #c9efdc;
        }
        .notice.error {
            background: #fff0f0;
            color: #bd3434;
            border: 1px solid #ffd6d6;
        }
        .pagination {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
            margin-top: 16px;
        }
        .pagination a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 34px;
            height: 34px;
            padding: 0 10px;
            border: 1px solid var(--line);
            border-radius: 8px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            color: var(--ink);
            background: #fff;
        }
        .pagination a.current {
            background: var(--primary);
            color: #fff;
            border-color: var(--primary);
        }
        @media (max-width: 900px) {
            .form-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        @media (max-width: 650px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
            .section-head {
                flex-wrap: wrap;
                gap: 14px;
            }
            .search-form {
                width: 100%;
            }
            .search-form input {
                flex: 1;
                min-width: 0;
            }
        }
    </style>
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
            <a href="dashboard_admin.php"><span class="ico">▦</span>Ringkasan</a>
            <a class="active" href="barang.php"><span class="ico">▣</span>Data Barang</a>
            <a href="kategori.php"><span class="ico">▤</span>Kategori</a>
        </nav>
        <div class="side-bottom"><a href="logout.php">↪ Keluar dari akun</a></div>
    </aside>

    <main class="main">
        <header class="topbar">
            <div><div class="eyebrow">Admin workspace / Inventaris</div><h1>Data Barang</h1></div>
            <div class="welcome"><div class="avatar">A</div><div><small>Selamat datang</small><strong><?= e($nama_admin) ?></strong></div></div>
        </header>

        <section class="hero">
            <h2>Kelola inventaris kantin.</h2>
            <p>Atur kode, nama, kategori, harga, dan ketersediaan stok barang dari satu halaman.</p>
        </section>

        <section class="stats">
            <article class="stat"><div class="stat-top">Total barang <span class="stat-icon">▣</span></div><strong><?= number_format($total_data) ?></strong><small>Produk terdaftar<?= $kata !== '' ? ' dalam pencarian' : '' ?></small></article>
            <article class="stat"><div class="stat-top">Kategori <span class="stat-icon">▤</span></div><strong><?= number_format($total_kategori) ?></strong><small>Kelompok produk</small></article>
            <article class="stat"><div class="stat-top">Total stok <span class="stat-icon">▥</span></div><strong><?= number_format($total_stok) ?></strong><small>Unit barang tersedia</small></article>
            <article class="stat"><div class="stat-top">Halaman <span class="stat-icon">▤</span></div><strong><?= $halaman ?> / <?= $total_halaman ?></strong><small>Navigasi daftar barang</small></article>
        </section>

        <?php if ($pesan): ?><div class="notice <?= e($jenis_pesan) ?>"><?= e($pesan) ?></div><?php endif; ?>

        <div class="section-head">
            <div><h2><?= $edit ? 'Edit data barang' : 'Tambah barang' ?></h2><p><?= $edit ? 'Perbarui informasi produk yang dipilih.' : 'Masukkan informasi produk baru ke inventaris.' ?></p></div>
        </div>

        <section class="panel">
            <form method="post" action="barang.php<?= $edit ? '?edit=' . (int)$edit['id_barang'] : '' ?>">
                <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                <input type="hidden" name="aksi" value="simpan">
                <input type="hidden" name="id_barang" value="<?= e($edit['id_barang'] ?? '') ?>">
                <div class="form-grid">
                    <div class="field">
                        <label for="id_kategori">Kategori</label>
                        <select id="id_kategori" name="id_kategori" required>
                            <option value="">-- Pilih kategori --</option>
                            <?php foreach ($kategori_options as $k): ?>
                                <option value="<?= e($k['id_kategori']) ?>" <?= (string)($edit['id_kategori'] ?? '') === (string)$k['id_kategori'] ? 'selected' : '' ?>>
                                    <?= e($k['nama_kategori']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label for="kode_barang">Kode Barang</label>
                        <input id="kode_barang" name="kode_barang" maxlength="30" required value="<?= e($edit['kode_barang'] ?? '') ?>" placeholder="Contoh: MKN-003">
                    </div>
                    <div class="field">
                        <label for="nama_barang">Nama Barang</label>
                        <input id="nama_barang" name="nama_barang" maxlength="150" required value="<?= e($edit['nama_barang'] ?? '') ?>" placeholder="Nama barang">
                    </div>
                    <div class="field">
                        <label for="harga">Harga (Rp)</label>
                        <input id="harga" type="number" name="harga" min="0" step="0.01" required value="<?= e($edit['harga'] ?? '') ?>" placeholder="0">
                    </div>
                    <div class="field">
                        <label for="stok">Stok</label>
                        <input id="stok" type="number" name="stok" min="0" step="1" required value="<?= e($edit['stok'] ?? '0') ?>">
                    </div>
                </div>
                <div class="form-actions">
                    <button class="action-btn primary" type="submit"><?= $edit ? 'Simpan perubahan' : '+ Tambah barang' ?></button>
                    <?php if ($edit): ?><a class="action-btn light" href="barang.php">Batal edit</a><?php endif; ?>
                    <?php if (!$kategori_options): ?><span class="helper-error">Belum ada kategori. Tambahkan kategori terlebih dahulu.</span><?php endif; ?>
                </div>
            </form>
        </section>

        <div class="section-head">
            <div><h2>Daftar barang</h2><p>Menampilkan <?= $jumlah_tampil ?> dari <?= $total_data ?> barang · <?= $per_halaman ?> data per halaman</p></div>
            <form method="get" class="search-form">
                <input type="text" name="cari" value="<?= e($kata) ?>" placeholder="Cari kode, nama, kategori...">
                <button class="action-btn primary" type="submit">Cari</button>
                <?php if ($kata !== ''): ?><a class="action-btn light" href="barang.php">Reset</a><?php endif; ?>
            </form>
        </div>

        <section class="panel">
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>No.</th><th>Kode Barang</th><th>Nama Barang</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                    <?php if ($total_data === 0): ?>
                        <tr><td colspan="7" class="empty">Barang tidak ditemukan.</td></tr>
                    <?php else: $no = $offset + 1; while ($b = mysqli_fetch_assoc($hasil)): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= e($b['kode_barang']) ?></td>
                            <td><strong><?= e($b['nama_barang']) ?></strong></td>
                            <td><?= e($b['nama_kategori']) ?></td>
                            <td>Rp <?= number_format((float)$b['harga'], 0, ',', '.') ?></td>
                            <td><span class="pill neutral"><?= number_format((int)$b['stok']) ?> unit</span></td>
                            <td>
                                <div class="table-actions">
                                    <a class="action-btn edit" href="barang.php?edit=<?= (int)$b['id_barang'] ?>">Edit</a>
                                    <form method="post" onsubmit="return confirm('Yakin ingin menghapus barang ini?')">
                                        <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                                        <input type="hidden" name="aksi" value="hapus">
                                        <input type="hidden" name="id_barang" value="<?= (int)$b['id_barang'] ?>">
                                        <button class="action-btn delete" type="submit">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="pagination">
                <?php for ($i = 1; $i <= $total_halaman; $i++): ?>
                    <a class="<?= $i === $halaman ? 'current' : '' ?>" href="?<?= http_build_query(['cari' => $kata, 'hal' => $i]) ?>"><?= $i ?></a>
                <?php endfor; ?>
            </div>
        </section>

        <div class="footer-note">POS Kantin Digital · Panel Administrasi</div>
    </main>
</div>
</body>
</html>
<?php
if (isset($stmt) && $stmt instanceof mysqli_stmt) {
    mysqli_stmt_close($stmt);
}
?>
