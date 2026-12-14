.search-form{display:flex;align-items:center;gap:8px}
.search-form input{width:230px;height:36px;padding:0 12px;font-family:inherit;font-size:12px;color:#344054;background:#fff;border:1px solid #e2e5ed;border-radius:8px;outline:none;transition:.2s}
.search-form input:focus{border-color:#8b7cf6;box-shadow:0 0 0 3px rgba(139,124,246,.10)}
.search-form .action-btn{min-height:36px}
.table-actions{display:flex;align-items:center;gap:6px}
.table-actions form{margin:0}
.helper-error{font-size:12px;color:#dc525b}
@media(max-width:650px){.form-grid{grid-template-columns:1fr}.section-head{flex-wrap:wrap;gap:14px}.search-form{width:100%}.search-form input{flex:1;min-width:0}}
</style>
</head>
<body>
<div class="layout">
    <aside class="sidebar">
        <div class="brand"><div class="brand-mark">K</div><div><strong>Kantin POS</strong><small>Management System</small></div></div>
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
                    <div class="field"><label for="id_kategori">Kategori</label><select id="id_kategori" name="id_kategori" required><option value="">-- Pilih kategori --</option><?php foreach ($kategori_options as $k): ?><option value="<?= e($k['id_kategori']) ?>" <?= (string)($edit['id_kategori'] ?? '') === (string)$k['id_kategori'] ? 'selected' : '' ?>><?= e($k['nama_kategori']) ?></option><?php endforeach; ?></select></div>
                    <div class="field"><label for="kode_barang">Kode Barang</label><input id="kode_barang" name="kode_barang" maxlength="30" required value="<?= e($edit['kode_barang'] ?? '') ?>" placeholder="Contoh: MKN-003"></div>
                    <div class="field"><label for="nama_barang">Nama Barang</label><input id="nama_barang" name="nama_barang" maxlength="150" required value="<?= e($edit['nama_barang'] ?? '') ?>" placeholder="Nama barang"></div>
                    <div class="field"><label for="harga">Harga (Rp)</label><input id="harga" type="number" name="harga" min="0" step="0.01" required value="<?= e($edit['harga'] ?? '') ?>" placeholder="0"></div>
                    <div class="field"><label for="stok">Stok</label><input id="stok" type="number" name="stok" min="0" step="1" required value="<?= e($edit['stok'] ?? '0') ?>"></div>
                </div>
                <div class="form-actions">
                    <button class="action-btn primary" type="submit"><?= $edit ? 'Simpan perubahan' : '+ Tambah barang' ?></button>
                    <?php if ($edit): ?><a class="action-btn light" href="barang.php">Batal edit</a><?php endif; ?>
                    <?php if (!$kategori_options): ?><span class="helper-error">Belum ada kategori. Tambahkan kategori terlebih dahulu.</span><?php endif; ?>
                </div>
            </form>
        </section>

        <div class="section-head">
            <div><h2>Daftar barang</h2><p>Menampilkan <?= mysqli_num_rows($hasil) ?> dari <?= $total_data ?> barang · <?= $per_halaman ?> data per halaman</p></div>
            <form method="get" class="search-form">
                <input type="text" name="cari" value="<?= e($kata) ?>" placeholder="Cari kode, nama, kategori...">
                <button class="action-btn primary" type="submit">Cari</button>
                <?php if ($kata !== ''): ?><a class="action-btn light" href="barang.php">Reset</a><?php endif; ?>
            </form>
        </div>

        <section class="panel">
            <div class="table-wrap">
                <table>
                    <thead><tr><th>No.</th><th>Kode Barang</th><th>Nama Barang</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Aksi</th></tr></thead>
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
                            <td><div class="table-actions">
                                <a class="action-btn edit" href="barang.php?edit=<?= (int)$b['id_barang'] ?>">Edit</a>
                                <form method="post" onsubmit="return confirm('Yakin ingin menghapus barang ini?')">
                                    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                                    <input type="hidden" name="aksi" value="hapus">
                                    <input type="hidden" name="id_barang" value="<?= (int)$b['id_barang'] ?>">
                                    <button class="action-btn delete" type="submit">Hapus</button>
                                </form>
                            </div></td>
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
if (isset($stmt) && $stmt instanceof mysqli_stmt) mysqli_stmt_close($stmt);
?>
.search-form{display:flex;align-items:center;gap:8px}
.search-form input{width:230px;height:36px;padding:0 12px;font-family:inherit;font-size:12px;color:#344054;background:#fff;border:1px solid #e2e5ed;border-radius:8px;outline:none;transition:.2s}
.search-form input:focus{border-color:#8b7cf6;box-shadow:0 0 0 3px rgba(139,124,246,.10)}
.search-form .action-btn{min-height:36px}
.table-actions{display:flex;align-items:center;gap:6px}
.table-actions form{margin:0}
.helper-error{font-size:12px;color:#dc525b}
@media(max-width:650px){.form-grid{grid-template-columns:1fr}.section-head{flex-wrap:wrap;gap:14px}.search-form{width:100%}.search-form input{flex:1;min-width:0}}
</style>
</head>
<body>
<div class="layout">
    <aside class="sidebar">
        <div class="brand"><div class="brand-mark">K</div><div><strong>Kantin POS</strong><small>Management System</small></div></div>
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
                    <div class="field"><label for="id_kategori">Kategori</label><select id="id_kategori" name="id_kategori" required><option value="">-- Pilih kategori --</option><?php foreach ($kategori_options as $k): ?><option value="<?= e($k['id_kategori']) ?>" <?= (string)($edit['id_kategori'] ?? '') === (string)$k['id_kategori'] ? 'selected' : '' ?>><?= e($k['nama_kategori']) ?></option><?php endforeach; ?></select></div>
                    <div class="field"><label for="kode_barang">Kode Barang</label><input id="kode_barang" name="kode_barang" maxlength="30" required value="<?= e($edit['kode_barang'] ?? '') ?>" placeholder="Contoh: MKN-003"></div>
                    <div class="field"><label for="nama_barang">Nama Barang</label><input id="nama_barang" name="nama_barang" maxlength="150" required value="<?= e($edit['nama_barang'] ?? '') ?>" placeholder="Nama barang"></div>
                    <div class="field"><label for="harga">Harga (Rp)</label><input id="harga" type="number" name="harga" min="0" step="0.01" required value="<?= e($edit['harga'] ?? '') ?>" placeholder="0"></div>
                    <div class="field"><label for="stok">Stok</label><input id="stok" type="number" name="stok" min="0" step="1" required value="<?= e($edit['stok'] ?? '0') ?>"></div>
                </div>
                <div class="form-actions">
                    <button class="action-btn primary" type="submit"><?= $edit ? 'Simpan perubahan' : '+ Tambah barang' ?></button>
                    <?php if ($edit): ?><a class="action-btn light" href="barang.php">Batal edit</a><?php endif; ?>
                    <?php if (!$kategori_options): ?><span class="helper-error">Belum ada kategori. Tambahkan kategori terlebih dahulu.</span><?php endif; ?>
                </div>
            </form>
        </section>

        <div class="section-head">
            <div><h2>Daftar barang</h2><p>Menampilkan <?= mysqli_num_rows($hasil) ?> dari <?= $total_data ?> barang · <?= $per_halaman ?> data per halaman</p></div>
            <form method="get" class="search-form">
                <input type="text" name="cari" value="<?= e($kata) ?>" placeholder="Cari kode, nama, kategori...">
                <button class="action-btn primary" type="submit">Cari</button>
                <?php if ($kata !== ''): ?><a class="action-btn light" href="barang.php">Reset</a><?php endif; ?>
            </form>
        </div>

        <section class="panel">
            <div class="table-wrap">
                <table>
                    <thead><tr><th>No.</th><th>Kode Barang</th><th>Nama Barang</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Aksi</th></tr></thead>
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
                            <td><div class="table-actions">
                                <a class="action-btn edit" href="barang.php?edit=<?= (int)$b['id_barang'] ?>">Edit</a>
                                <form method="post" onsubmit="return confirm('Yakin ingin menghapus barang ini?')">
                                    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                                    <input type="hidden" name="aksi" value="hapus">
                                    <input type="hidden" name="id_barang" value="<?= (int)$b['id_barang'] ?>">
                                    <button class="action-btn delete" type="submit">Hapus</button>
                                </form>
                            </div></td>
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
if (isset($stmt) && $stmt instanceof mysqli_stmt) mysqli_stmt_close($stmt);
?>
.search-form{display:flex;align-items:center;gap:8px}
.search-form input{width:230px;height:36px;padding:0 12px;font-family:inherit;font-size:12px;color:#344054;background:#fff;border:1px solid #e2e5ed;border-radius:8px;outline:none;transition:.2s}
.search-form input:focus{border-color:#8b7cf6;box-shadow:0 0 0 3px rgba(139,124,246,.10)}
.search-form .action-btn{min-height:36px}
.table-actions{display:flex;align-items:center;gap:6px}
.table-actions form{margin:0}
.helper-error{font-size:12px;color:#dc525b}
@media(max-width:650px){.form-grid{grid-template-columns:1fr}.section-head{flex-wrap:wrap;gap:14px}.search-form{width:100%}.search-form input{flex:1;min-width:0}}
</style>
</head>
<body>
<div class="layout">
    <aside class="sidebar">
        <div class="brand"><div class="brand-mark">K</div><div><strong>Kantin POS</strong><small>Management System</small></div></div>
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
                    <div class="field"><label for="id_kategori">Kategori</label><select id="id_kategori" name="id_kategori" required><option value="">-- Pilih kategori --</option><?php foreach ($kategori_options as $k): ?><option value="<?= e($k['id_kategori']) ?>" <?= (string)($edit['id_kategori'] ?? '') === (string)$k['id_kategori'] ? 'selected' : '' ?>><?= e($k['nama_kategori']) ?></option><?php endforeach; ?></select></div>
                    <div class="field"><label for="kode_barang">Kode Barang</label><input id="kode_barang" name="kode_barang" maxlength="30" required value="<?= e($edit['kode_barang'] ?? '') ?>" placeholder="Contoh: MKN-003"></div>
                    <div class="field"><label for="nama_barang">Nama Barang</label><input id="nama_barang" name="nama_barang" maxlength="150" required value="<?= e($edit['nama_barang'] ?? '') ?>" placeholder="Nama barang"></div>
                    <div class="field"><label for="harga">Harga (Rp)</label><input id="harga" type="number" name="harga" min="0" step="0.01" required value="<?= e($edit['harga'] ?? '') ?>" placeholder="0"></div>
                    <div class="field"><label for="stok">Stok</label><input id="stok" type="number" name="stok" min="0" step="1" required value="<?= e($edit['stok'] ?? '0') ?>"></div>
                </div>
                <div class="form-actions">
                    <button class="action-btn primary" type="submit"><?= $edit ? 'Simpan perubahan' : '+ Tambah barang' ?></button>
                    <?php if ($edit): ?><a class="action-btn light" href="barang.php">Batal edit</a><?php endif; ?>
                    <?php if (!$kategori_options): ?><span class="helper-error">Belum ada kategori. Tambahkan kategori terlebih dahulu.</span><?php endif; ?>
                </div>
            </form>
        </section>

        <div class="section-head">
            <div><h2>Daftar barang</h2><p>Menampilkan <?= mysqli_num_rows($hasil) ?> dari <?= $total_data ?> barang · <?= $per_halaman ?> data per halaman</p></div>
            <form method="get" class="search-form">
                <input type="text" name="cari" value="<?= e($kata) ?>" placeholder="Cari kode, nama, kategori...">
                <button class="action-btn primary" type="submit">Cari</button>
                <?php if ($kata !== ''): ?><a class="action-btn light" href="barang.php">Reset</a><?php endif; ?>
            </form>
        </div>

        <section class="panel">
            <div class="table-wrap">
                <table>
                    <thead><tr><th>No.</th><th>Kode Barang</th><th>Nama Barang</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Aksi</th></tr></thead>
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
                            <td><div class="table-actions">
                                <a class="action-btn edit" href="barang.php?edit=<?= (int)$b['id_barang'] ?>">Edit</a>
                                <form method="post" onsubmit="return confirm('Yakin ingin menghapus barang ini?')">
                                    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                                    <input type="hidden" name="aksi" value="hapus">
                                    <input type="hidden" name="id_barang" value="<?= (int)$b['id_barang'] ?>">
                                    <button class="action-btn delete" type="submit">Hapus</button>
                                </form>
                            </div></td>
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
if (isset($stmt) && $stmt instanceof mysqli_stmt) mysqli_stmt_close($stmt);
?>
