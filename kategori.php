
<?php
session_start();
require_once 'koneksi.php';

mysqli_set_charset($koneksi, 'utf8mb4');

// ==========================================
// 1. AUTENTIKASI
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

function go_kategori($params = []) {
    $query = http_build_query($params);
    header('Location: kategori.php' . ($query ? '?' . $query : ''));
    exit;
}

// ==========================================
// 2. CSRF TOKEN
// ==========================================

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$pesan = '';
$error = false;

// ==========================================
// 3. PROSES CRUD
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        $pesan = 'Permintaan tidak valid. Muat ulang halaman.';
        $error = true;

    } else {

        $aksi = $_POST['aksi'] ?? '';

        // TAMBAH / EDIT KATEGORI
        if ($aksi === 'simpan') {

            $id = filter_input(INPUT_POST, 'id_kategori', FILTER_VALIDATE_INT) ?: 0;
            $nama = trim($_POST['nama_kategori'] ?? '');
            $deskripsi = trim($_POST['deskripsi'] ?? '');

            if ($nama === '') {
                $pesan = 'Nama kategori wajib diisi.';
                $error = true;

            } else {

                if ($id > 0) {

                    $stmt = mysqli_prepare(
                        $koneksi,
                        'UPDATE kategori
                         SET nama_kategori = ?, deskripsi = ?
                         WHERE id_kategori = ?'
                    );

                    mysqli_stmt_bind_param(
                        $stmt,
                        'ssi',
                        $nama,
                        $deskripsi,
                        $id
                    );

                } else {

                    $stmt = mysqli_prepare(
                        $koneksi,
                        'INSERT INTO kategori (nama_kategori, deskripsi)
                         VALUES (?, ?)'
                    );

                    mysqli_stmt_bind_param(
                        $stmt,
                        'ss',
                        $nama,
                        $deskripsi
                    );
                }

                if (mysqli_stmt_execute($stmt)) {
                    mysqli_stmt_close($stmt);

                    go_kategori([
                        'status' => $id > 0 ? 'updated' : 'created'
                    ]);

                } else {

                    $pesan = mysqli_errno($koneksi) == 1062
                        ? 'Nama kategori sudah digunakan.'
                        : 'Gagal menyimpan kategori.';

                    $error = true;
                    mysqli_stmt_close($stmt);
                }
            }

        }

        // HAPUS KATEGORI
        elseif ($aksi === 'hapus') {

            $id = filter_input(INPUT_POST, 'id_kategori', FILTER_VALIDATE_INT);

            if ($id) {

                $stmt = mysqli_prepare(
                    $koneksi,
                    'DELETE FROM kategori WHERE id_kategori = ?'
                );

                mysqli_stmt_bind_param($stmt, 'i', $id);

                if (mysqli_stmt_execute($stmt)) {
                    mysqli_stmt_close($stmt);

                    go_kategori(['status' => 'deleted']);

                } else {

                    $pesan = 'Kategori tidak dapat dihapus karena masih digunakan oleh data barang. Pindahkan atau hapus barang terkait terlebih dahulu.';
                    $error = true;

                    mysqli_stmt_close($stmt);
                }
            }
        }
    }
}

// ==========================================
// 4. NOTIFIKASI
// ==========================================

$status = $_GET['status'] ?? '';

$notifikasi = [
    'created' => 'Kategori berhasil ditambahkan.',
    'updated' => 'Kategori berhasil diperbarui.',
    'deleted' => 'Kategori berhasil dihapus.'
];

if (isset($notifikasi[$status])) {
    $pesan = $notifikasi[$status];
}

// ==========================================
// 5. DATA EDIT
// ==========================================

$edit = null;

if (isset($_GET['edit']) && ctype_digit($_GET['edit'])) {

    $id = (int) $_GET['edit'];

    $stmt = mysqli_prepare(
        $koneksi,
        'SELECT * FROM kategori WHERE id_kategori = ?'
    );

    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);

    $edit = mysqli_fetch_assoc(
        mysqli_stmt_get_result($stmt)
    );

    mysqli_stmt_close($stmt);
}

// ==========================================
// 6. PENCARIAN DAN PAGINATION
// ==========================================

$kata = trim($_GET['cari'] ?? '');
$hal = max(1, (int) ($_GET['hal'] ?? 1));

$limit = 5;
$offset = ($hal - 1) * $limit;

if ($kata !== '') {

    $like = '%' . $kata . '%';

    // Hitung hasil pencarian
    $stmt = mysqli_prepare(
        $koneksi,
        'SELECT COUNT(*) AS total
         FROM kategori
         WHERE nama_kategori LIKE ?
         OR deskripsi LIKE ?'
    );

    mysqli_stmt_bind_param($stmt, 'ss', $like, $like);
    mysqli_stmt_execute($stmt);

    $total = (int) mysqli_fetch_assoc(
        mysqli_stmt_get_result($stmt)
    )['total'];

    mysqli_stmt_close($stmt);

    // Ambil data kategori
    $stmt = mysqli_prepare(
        $koneksi,
        'SELECT k.*, COUNT(b.id_barang) AS jumlah_barang
         FROM kategori k
         LEFT JOIN barang b ON b.id_kategori = k.id_kategori
         WHERE k.nama_kategori LIKE ?
         OR k.deskripsi LIKE ?
         GROUP BY k.id_kategori
         ORDER BY k.id_kategori DESC
         LIMIT ? OFFSET ?'
    );

    mysqli_stmt_bind_param(
        $stmt,
        'ssii',
        $like,
        $like,
        $limit,
        $offset
    );

} else {

    // Hitung seluruh kategori
    $result = mysqli_query(
        $koneksi,
        'SELECT COUNT(*) AS total FROM kategori'
    );

    $total = (int) mysqli_fetch_assoc($result)['total'];

    // Ambil seluruh kategori
    $stmt = mysqli_prepare(
        $koneksi,
        'SELECT k.*, COUNT(b.id_barang) AS jumlah_barang
         FROM kategori k
         LEFT JOIN barang b ON b.id_kategori = k.id_kategori
         GROUP BY k.id_kategori
         ORDER BY k.id_kategori DESC
         LIMIT ? OFFSET ?'
    );

    mysqli_stmt_bind_param(
        $stmt,
        'ii',
        $limit,
        $offset
    );
}

mysqli_stmt_execute($stmt);
$hasil = mysqli_stmt_get_result($stmt);

$jumlah_hasil = mysqli_num_rows($hasil);
$pages = max(1, (int) ceil($total / $limit));

// ==========================================
// 7. DATA DASHBOARD
// ==========================================

$nama_admin = $_SESSION['nama']
    ?? $_SESSION['nama_lengkap']
    ?? 'Admin';

$result_barang = mysqli_query(
    $koneksi,
    'SELECT COUNT(*) AS total FROM barang'
);

$jumlah_barang = (int) mysqli_fetch_assoc($result_barang)['total'];

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Data Kategori | POS Kantin</title>

    <link rel="stylesheet" href="dashboard.css">

    <!-- ==================================
         STYLE FORM DAN TOMBOL
    =================================== -->

    <style>

        /* FORM */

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

        .field input {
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

        .field input::placeholder {
            color: #a0a7b5;
        }

        .field input:focus {
            border-color: #8b7cf6;
            box-shadow: 0 0 0 3px rgba(139, 124, 246, 0.12);
        }

        /* FORM ACTIONS */

        .form-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 22px;
        }

        /* SEMUA TOMBOL */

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

        /* TOMBOL UTAMA */

        .action-btn.primary {
            color: #fff;
            background: #7565df;
            border-color: #7565df;
        }

        .action-btn.primary:hover {
            background: #6252ca;
            border-color: #6252ca;
            transform: translateY(-1px);
        }

        /* TOMBOL BATAL */

        .action-btn.light {
            color: #596579;
            background: #f4f5f9;
            border-color: #e7e9f0;
        }

        .action-btn.light:hover {
            background: #e9ebf2;
        }

        /* TOMBOL EDIT */

        .action-btn.edit {
            min-height: 30px;
            color: #6958d3;
            background: #f0edff;
            border-color: #e5e0ff;
        }

        .action-btn.edit:hover {
            background: #e4dfff;
        }

        /* TOMBOL HAPUS */

        .action-btn.delete {
            min-height: 30px;
            color: #dc525b;
            background: #fff0f0;
            border-color: #ffe0e0;
        }

        .action-btn.delete:hover {
            background: #ffe1e1;
        }

        /* FORM PENCARIAN */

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
            border-color: #8b7cf6;
            box-shadow: 0 0 0 3px rgba(139, 124, 246, 0.10);
        }

        .search-form .action-btn {
            min-height: 36px;
        }

        /* AKSI TABEL */

        .table-actions {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .table-actions form {
            margin: 0;
        }

        /* RESPONSIVE */

        @media (max-width: 650px) {

            .form-grid.two {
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

            .form-actions {
                flex-wrap: wrap;
            }
        }

    </style>

</head>

<body>

<div class="layout">

    <!-- ==================================
         SIDEBAR
    =================================== -->

    <aside class="sidebar">

        <div class="brand">
            <div class="brand-mark">K</div>

            <div>
                <strong>Kantin POS</strong>
                <small>Management System</small>
            </div>
        </div>

        <div class="nav-label">Menu utama</div>

        <nav class="nav">

            <a href="dashboard_admin.php">
                <span class="ico">▦</span>
                Ringkasan
            </a>

            <a href="barang.php">
                <span class="ico">▣</span>
                Data Barang
            </a>

            <a class="active" href="kategori.php">
                <span class="ico">▤</span>
                Kategori
            </a>

        </nav>

        <div class="side-bottom">
            <a href="logout.php">↪ Keluar dari akun</a>
        </div>

    </aside>


    <!-- ==================================
         MAIN CONTENT
    =================================== -->

    <main class="main">

        <!-- HEADER -->

        <header class="topbar">

            <div>
                <div class="eyebrow">
                    Admin workspace / Klasifikasi
                </div>

                <h1>Data Kategori</h1>
            </div>

            <div class="welcome">

                <div class="avatar">A</div>

                <div>
                    <small>Selamat datang</small>
                    <strong><?= e($nama_admin) ?></strong>
                </div>

            </div>

        </header>


        <!-- HERO -->

        <section class="hero">

            <h2>Kelompokkan produk dengan rapi.</h2>

            <p>
                Kelola kategori agar data barang kantin lebih mudah dicari dan dikelola.
            </p>

        </section>


        <!-- STATISTIK -->

        <section class="stats">

            <article class="stat">

                <div class="stat-top">
                    Total kategori
                    <span class="stat-icon">▤</span>
                </div>

                <strong><?= number_format($total) ?></strong>

                <small>Kategori terdaftar<?= $kata !== '' ? ' dalam pencarian' : '' ?></small>

            </article>


            <article class="stat">

                <div class="stat-top">
                    Total barang
                    <span class="stat-icon">▣</span>
                </div>

                <strong><?= number_format($jumlah_barang) ?></strong>

                <small>Produk di inventaris</small>

            </article>


            <article class="stat">

                <div class="stat-top">
                    Halaman
                    <span class="stat-icon">▦</span>
                </div>

                <strong><?= $hal ?> / <?= $pages ?></strong>

                <small>Navigasi kategori</small>

            </article>


            <article class="stat">

                <div class="stat-top">
                    Data per halaman
                    <span class="stat-icon">☷</span>
                </div>

                <strong><?= $limit ?></strong>

                <small>Baris ditampilkan maksimal</small>

            </article>

        </section>


        <!-- NOTIFIKASI -->

        <?php if ($pesan): ?>

            <div class="notice <?= $error ? 'error' : 'success' ?>">
                <?= e($pesan) ?>
            </div>

        <?php endif; ?>


        <!-- ==================================
             FORM KATEGORI
        =================================== -->

        <div class="section-head">

            <div>

                <h2>
                    <?= $edit ? 'Edit kategori' : 'Tambah kategori' ?>
                </h2>

                <p>
                    <?= $edit
                        ? 'Perbarui informasi kategori yang dipilih.'
                        : 'Buat kelompok baru untuk mengatur produk.' ?>
                </p>

            </div>

        </div>


        <section class="panel">

            <form method="POST" action="kategori.php<?= $edit ? '?edit=' . (int) $edit['id_kategori'] : '' ?>">

                <input
                    type="hidden"
                    name="csrf"
                    value="<?= e($_SESSION['csrf']) ?>"
                >

                <input
                    type="hidden"
                    name="aksi"
                    value="simpan"
                >

                <input
                    type="hidden"
                    name="id_kategori"
                    value="<?= e($edit['id_kategori'] ?? '') ?>"
                >


                <div class="form-grid two">

                    <div class="field">

                        <label for="nama_kategori">
                            Nama Kategori
                        </label>

                        <input
                            type="text"
                            id="nama_kategori"
                            name="nama_kategori"
                            maxlength="100"
                            required
                            value="<?= e($edit['nama_kategori'] ?? '') ?>"
                            placeholder="Contoh: Makanan"
                        >

                    </div>


                    <div class="field">

                        <label for="deskripsi">
                            Deskripsi
                        </label>

                        <input
                            type="text"
                            id="deskripsi"
                            name="deskripsi"
                            maxlength="255"
                            value="<?= e($edit['deskripsi'] ?? '') ?>"
                            placeholder="Keterangan kategori"
                        >

                    </div>

                </div>


                <div class="form-actions">

                    <button
                        class="action-btn primary"
                        type="submit"
                    >
                        <?= $edit ? 'Simpan perubahan' : '+ Tambah kategori' ?>
                    </button>


                    <?php if ($edit): ?>

                        <a
                            class="action-btn light"
                            href="kategori.php"
                        >
                            Batal edit
                        </a>

                    <?php endif; ?>

                </div>

            </form>

        </section>


        <!-- ==================================
             DAFTAR KATEGORI
        =================================== -->

        <div class="section-head">

            <div>

                <h2>Daftar kategori</h2>

                <p>
                    Menampilkan <?= $jumlah_hasil ?> dari <?= $total ?> kategori
                    · <?= $limit ?> data per halaman
                </p>

            </div>


            <!-- PENCARIAN -->

            <form method="GET" class="search-form">

                <input
                    type="text"
                    name="cari"
                    value="<?= e($kata) ?>"
                    placeholder="Cari nama atau deskripsi..."
                >

                <button
                    class="action-btn primary"
                    type="submit"
                >
                    Cari
                </button>


                <?php if ($kata !== ''): ?>

                    <a
                        class="action-btn light"
                        href="kategori.php"
                    >
                        Reset
                    </a>

                <?php endif; ?>

            </form>

        </div>


        <!-- TABEL -->

        <section class="panel">

            <div class="table-wrap">

                <table>

                    <thead>

                        <tr>
                            <th>No.</th>
                            <th>Nama Kategori</th>
                            <th>Deskripsi</th>
                            <th>Jumlah Barang</th>
                            <th>Aksi</th>
                        </tr>

                    </thead>


                    <tbody>

                        <?php if ($jumlah_hasil === 0): ?>

                            <tr>
                                <td colspan="5" class="empty">
                                    Kategori tidak ditemukan.
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php
                            $no = $offset + 1;

                            while ($k = mysqli_fetch_assoc($hasil)):
                            ?>

                                <tr>

                                    <td><?= $no++ ?></td>


                                    <td>
                                        <strong>
                                            <?= e($k['nama_kategori']) ?>
                                        </strong>
                                    </td>


                                    <td>
                                        <?= e($k['deskripsi'] ?: '-') ?>
                                    </td>


                                    <td>
                                        <span class="pill neutral">
                                            <?= e($k['jumlah_barang']) ?> barang
                                        </span>
                                    </td>


                                    <td>

                                        <div class="table-actions">

                                            <a
                                                class="action-btn edit"
                                                href="kategori.php?edit=<?= (int) $k['id_kategori'] ?>"
                                            >
                                                Edit
                                            </a>


                                            <form
                                                method="POST"
                                                onsubmit="return confirm('Yakin ingin menghapus kategori ini?')"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="csrf"
                                                    value="<?= e($_SESSION['csrf']) ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="aksi"
                                                    value="hapus"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="id_kategori"
                                                    value="<?= (int) $k['id_kategori'] ?>"
                                                >

                                                <button
                                                    class="action-btn delete"
                                                    type="submit"
                                                >
                                                    Hapus
                                                </button>

                                            </form>

                                        </div>

                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>


            <!-- PAGINATION -->

            <div class="pagination">

                <?php for ($i = 1; $i <= $pages; $i++): ?>

                    <a
                        class="<?= $i === $hal ? 'current' : '' ?>"
                        href="?<?= http_build_query([
                            'cari' => $kata,
                            'hal' => $i
                        ]) ?>"
                    >
                        <?= $i ?>
                    </a>

                <?php endfor; ?>

            </div>

        </section>


        <!-- FOOTER -->

        <div class="footer-note">
            POS Kantin Digital · Panel Administrasi
        </div>

    </main>

</div>

</body>
</html>
