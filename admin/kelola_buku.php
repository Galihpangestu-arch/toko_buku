<?php
session_status() === PHP_SESSION_NONE ? session_start() : null;

// Proteksi: Hanya Admin yang bisa masuk
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit;
}
include '../config/koneksi.php';

// --- LOGIKA TAMBAH BUKU ---
if (isset($_POST['tambah_buku'])) {
    $judul = mysqli_real_escape_string($conn, $_POST['judul']);
    $penulis = mysqli_real_escape_string($conn, $_POST['penulis']);
    $kategori = mysqli_real_escape_string($conn, $_POST['kategori']); 
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    $harga = $_POST['harga'];
    $stok = $_POST['stok'];
    
    $nama_asli = $_FILES['gambar']['name'];
    $source = $_FILES['gambar']['tmp_name'];
    $nama_file_baru = time() . "_" . str_replace(' ', '_', $nama_asli); 
    $folder = '../uploads/';
    
    if (!is_dir($folder)) mkdir($folder, 0777, true);

    if (move_uploaded_file($source, $folder . $nama_file_baru)) {
        $insert = mysqli_query($conn, "INSERT INTO buku (judul, penulis, kategori, deskripsi, harga, stok, gambar) 
                                       VALUES ('$judul', '$penulis', '$kategori', '$deskripsi', '$harga', '$stok', '$nama_file_baru')");
        if ($insert) {
            echo "<script>alert('Buku Berhasil Ditambahkan!'); window.location='kelola_buku.php';</script>";
        }
    }
}

// --- LOGIKA HAPUS BUKU ---
if (isset($_GET['hapus'])) {
    $id_hapus = $_GET['hapus'];
    $cek_gambar = mysqli_query($conn, "SELECT gambar FROM buku WHERE id = '$id_hapus'");
    $data_gambar = mysqli_fetch_assoc($cek_gambar);
    if ($data_gambar['gambar'] && file_exists("../uploads/" . $data_gambar['gambar'])) {
        unlink("../uploads/" . $data_gambar['gambar']);
    }
    mysqli_query($conn, "DELETE FROM buku WHERE id = '$id_hapus'");
    header("Location: kelola_buku.php");
}

// --- LOGIKA PENCARIAN ---
$search = isset($_GET['search_kat']) ? mysqli_real_escape_string($conn, $_GET['search_kat']) : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Koleksi | Admin Pro</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #6366f1;
            --primary-glow: rgba(99, 102, 241, 0.4);
            --sidebar-grad: linear-gradient(180deg, #0f172a 0%, #020617 100%);
            --sidebar-width: 280px;
            --bg-main: #f8fafc;
            --white: #ffffff;
            --text-dark: #0f172a;
            --text-muted: #64748b;
            --border: #e2e8f0;
            --card-bg: #ffffff;
            --input-bg: #fcfcfc;
        }

        [data-theme="dark"] {
            --bg-main: #020617; --white: #1e293b; --text-dark: #f8fafc;
            --text-muted: #94a3b8; --border: #334155; --card-bg: #0f172a; --input-bg: #020617;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; transition: background 0.3s, color 0.3s; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--bg-main); color: var(--text-dark); display: flex; min-height: 100vh; overflow-x: hidden; }

        .sidebar { width: var(--sidebar-width); background: var(--sidebar-grad); position: fixed; height: 100vh; display: flex; flex-direction: column; z-index: 1000; overflow: hidden; }
        .sidebar-header { padding: 45px 30px; border-bottom: 1px solid rgba(255,255,255,0.05); }
        .logo { font-size: 1.5rem; font-weight: 800; color: white; text-decoration: none; letter-spacing: -1px; text-transform: uppercase; }
        .logo span { color: #38bdf8; }
        .sidebar-menu { padding: 30px 18px; flex-grow: 1; }
        .menu-item { display: flex; align-items: center; padding: 14px 20px; color: rgba(255, 255, 255, 0.4); text-decoration: none; border-radius: 18px; margin-bottom: 8px; font-weight: 500; font-size: 0.95rem; white-space: nowrap; }
        .menu-item i { width: 32px; font-size: 1.1rem; }
        .menu-item:hover { background: rgba(255, 255, 255, 0.05); color: white; }
        .menu-item.active { background: var(--primary); color: white; font-weight: 700; box-shadow: 0 10px 20px -5px var(--primary-glow); }
        .sidebar-footer { padding: 25px; border-top: 1px solid rgba(255,255,255,0.05); }

        .main-content { margin-left: var(--sidebar-width); width: calc(100% - var(--sidebar-width)); flex-grow: 1; min-width: 0; }
        .top-nav { background: var(--card-bg); opacity: 0.95; backdrop-filter: blur(15px); padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border); position: sticky; top: 0; z-index: 100; }

        .nav-right { display: flex; align-items: center; gap: 15px; }
        #real-clock { font-weight: 800; font-size: 1rem; color: var(--text-dark); }
        .theme-toggle { cursor: pointer; width: 40px; height: 40px; border-radius: 12px; display: flex; align-items: center; justify-content: center; background: var(--bg-main); border: 1px solid var(--border); color: var(--text-dark); }

        .content-body { padding: 40px; max-width: 1200px; margin: 0 auto; }
        .card { background: var(--card-bg); padding: 30px; border-radius: 32px; border: 1px solid var(--border); margin-bottom: 30px; box-shadow: 0 10px 25px rgba(0,0,0,0.02); }
        .card h3 { font-size: 1.3rem; font-weight: 800; margin-bottom: 25px; color: var(--primary); display: flex; align-items: center; gap: 12px; }

        /* Pencarian Styling */
        .search-container { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; gap: 15px; flex-wrap: wrap; }
        .search-box { display: flex; align-items: center; background: var(--input-bg); border: 1.5px solid var(--border); border-radius: 14px; padding: 5px 15px; width: 100%; max-width: 400px; }
        .search-box input { border: none; background: transparent; padding: 10px; width: 100%; outline: none; color: var(--text-dark); font-weight: 600; }
        .search-box i { color: var(--text-muted); }

        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; }
        .full-width { grid-column: 1 / -1; }
        label { display: block; font-size: 0.75rem; font-weight: 800; margin-bottom: 8px; color: var(--text-muted); text-transform: uppercase; letter-spacing: 1px; }
        input, textarea, select { width: 100%; padding: 14px 15px; border-radius: 14px; border: 1.5px solid var(--border); background: var(--input-bg); color: var(--text-dark); outline: none; font-family: inherit; font-size: 0.95rem; }
        
        .btn-submit { background: var(--primary); color: white; border: none; padding: 16px; border-radius: 14px; font-weight: 700; cursor: pointer; width: 100%; transition: 0.3s; margin-top: 10px; }
        .btn-submit:hover { transform: translateY(-3px); box-shadow: 0 10px 20px var(--primary-glow); }

        .badge-kategori { background: rgba(99, 102, 241, 0.1); color: var(--primary); padding: 4px 10px; border-radius: 8px; font-size: 0.7rem; font-weight: 700; display: inline-block; margin-top: 5px; }

        .table-responsive { width: 100%; overflow-x: auto; margin-top: 10px; }
        .custom-table { width: 100%; border-collapse: collapse; min-width: 800px; }
        .custom-table th { text-align: left; padding: 18px 25px; color: var(--text-muted); font-size: 0.7rem; text-transform: uppercase; border-bottom: 2px solid var(--border); font-weight: 800; }
        .custom-table td { padding: 18px 25px; border-bottom: 1px solid var(--border); font-size: 0.9rem; }
        
        .img-thumb { width: 50px; height: 70px; object-fit: cover; border-radius: 10px; border: 1px solid var(--border); box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        .btn-action { padding: 8px 15px; border-radius: 10px; text-decoration: none; font-size: 0.8rem; font-weight: 700; margin-right: 5px; display: inline-flex; align-items: center; gap: 5px; }
        .btn-edit { background: rgba(99, 102, 241, 0.1); color: var(--primary); }
        .btn-delete { background: rgba(239, 68, 68, 0.1); color: #ef4444; }
        .btn-search { background: var(--primary); color: white; border: none; padding: 10px 20px; border-radius: 10px; font-weight: 700; cursor: pointer; }

        @media (max-width: 1024px) {
            :root { --sidebar-width: 80px; }
            .logo span, .menu-item span, .sidebar-footer span { display: none; }
            .main-content { margin-left: 80px; width: calc(100% - 80px); }
        }
    </style>
</head>
<body>

    <aside class="sidebar">
        <div class="sidebar-header"><a href="dashboard.php" class="logo">ADMIN<span>PRO.</span></a></div>
        <nav class="sidebar-menu">
            <a href="dashboard.php" class="menu-item"><i class="fas fa-chart-pie"></i> <span>Dashboard</span></a>
            <a href="kategori.php" class="menu-item"><i class="fas fa-tags"></i> <span>Kategori Buku</span></a>
            <a href="kelola_buku.php" class="menu-item active"><i class="fas fa-book-bookmark"></i> <span>Koleksi Buku</span></a>
            <a href="kelola_pelanggan.php" class="menu-item"><i class="fas fa-users"></i> <span>Database User</span></a>
            <a href="pesanan.php" class="menu-item"><i class="fas fa-shopping-bag"></i> <span>Order Masuk</span></a>
            <a href="laporan.php" class="menu-item"><i class="fas fa-chart-line"></i> <span>Laporan Omzet</span></a>
            <a href="pengaturan.php" class="menu-item"><i class="fas fa-cog"></i> <span>Settings</span></a>
        </nav>
        <div class="sidebar-footer">
            <a href="../logout.php" class="menu-item" style="color: #f87171;"><i class="fas fa-power-off"></i> <span>Logout</span></a>
        </div>
    </aside>

    <main class="main-content">
        <header class="top-nav">
            <div style="font-weight: 600;"><span id="greeting-text" style="color: var(--text-muted);">Halo</span>, <b style="color: var(--primary);">Admin</b></div>
            <div class="nav-right">
                <div id="real-clock">00:00:00</div>
                <div class="theme-toggle" id="themeSwitcher"><i class="fas fa-moon"></i></div>
                <img src="https://ui-avatars.com/api/?name=Admin&background=6366f1&color=fff&bold=true" style="width: 35px; border-radius: 10px; border: 2px solid var(--border);">
            </div>
        </header>

        <div class="content-body">
            <div class="card">
                <h3><i class="fas fa-plus-circle"></i> Tambah Koleksi Baru</h3>
                <form method="POST" enctype="multipart/form-data" class="form-grid">
                    <div class="full-width">
                        <label>Judul Lengkap</label>
                        <input type="text" name="judul" placeholder="Masukkan judul buku" required>
                    </div>
                    <div>
                        <label>Penulis</label>
                        <input type="text" name="penulis" placeholder="Nama penulis" required>
                    </div>
                    <div>
                        <label>Kategori</label>
                        <select name="kategori" required>
                            <option value="">Pilih Kategori</option>
                            <?php
                            $kat_query = mysqli_query($conn, "SELECT * FROM kategori ORDER BY nama_kategori ASC");
                            while($k = mysqli_fetch_assoc($kat_query)) {
                                echo "<option value='".$k['nama_kategori']."'>".$k['nama_kategori']."</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div><label>Harga Jual (Rp)</label><input type="number" name="harga" placeholder="150000" required></div>
                    <div><label>Stok Barang</label><input type="number" name="stok" placeholder="Jumlah unit" required></div>
                    <div><label>Cover Gambar</label><input type="file" name="gambar" required style="padding: 10px;"></div>
                    <div class="full-width"><label>Deskripsi / Sinopsis</label><textarea name="deskripsi" rows="3" placeholder="Tuliskan gambaran singkat buku..." required></textarea></div>
                    <button type="submit" name="tambah_buku" class="btn-submit">Daftarkan Buku ke Katalog</button>
                </form>
            </div>

            <div class="card">
                <div class="search-container">
                    <h3 style="margin-bottom:0;"><i class="fas fa-list-ul"></i> Katalog Saat Ini</h3>
                    <form method="GET" class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" name="search_kat" placeholder="Cari kategori..." value="<?= htmlspecialchars($search) ?>">
                        <button type="submit" class="btn-search">Cari</button>
                        <?php if($search != ''): ?>
                            <a href="kelola_buku.php" style="margin-left:10px; color:var(--text-muted); text-decoration:none; font-size:0.8rem;">Reset</a>
                        <?php endif; ?>
                    </form>
                </div>

                <div class="table-responsive">
                    <table class="custom-table">
                        <thead>
                            <tr>
                                <th width="80">Cover</th>
                                <th>Informasi Buku</th>
                                <th>Harga</th>
                                <th>Stok</th>
                                <th style="text-align: center;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            // Query SQL dengan Filter Pencarian Kategori
                            $sql = "SELECT * FROM buku";
                            if ($search != '') {
                                $sql .= " WHERE kategori LIKE '%$search%'";
                            }
                            $sql .= " ORDER BY id DESC";
                            
                            $q = mysqli_query($conn, $sql);
                            if(mysqli_num_rows($q) > 0):
                                while($row = mysqli_fetch_assoc($q)) :
                            ?>
                            <tr>
                                <td><img src="../uploads/<?= $row['gambar'] ?>" class="img-thumb" onerror="this.src='https://placehold.co/100x150?text=Buku'"></td>
                                <td>
                                    <div style="font-weight: 800; font-size: 1rem;"><?= htmlspecialchars($row['judul']) ?></div>
                                    <div style="font-size: 0.8rem; color: var(--text-muted);"><?= htmlspecialchars($row['penulis']) ?></div>
                                    <div class="badge-kategori"><?= htmlspecialchars($row['kategori']) ?></div>
                                </td>
                                <td style="font-weight: 800; color: var(--primary);">Rp <?= number_format($row['harga'],0,',','.') ?></td>
                                <td><span style="font-weight: 700;"><?= $row['stok'] ?></span> <small style="color: var(--text-muted)">Unit</small></td>
                                <td style="text-align: center;">
                                    <a href="edit_buku.php?id=<?= $row['id'] ?>" class="btn-action btn-edit"><i class="fas fa-pen"></i></a>
                                    <a href="kelola_buku.php?hapus=<?= $row['id'] ?>" class="btn-action btn-delete" onclick="return confirm('Hapus buku?')"><i class="fas fa-trash-alt"></i></a>
                                </td>
                            </tr>
                            <?php endwhile; else: ?>
                            <tr><td colspan="5" style="text-align:center; padding: 40px; color:var(--text-muted);">Tidak ada buku dalam kategori "<?= htmlspecialchars($search) ?>"</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <script>
        function runClock() {
            const now = new Date();
            const hour = now.getHours();
            document.getElementById('real-clock').innerText = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
            let greet = (hour < 12) ? "Selamat Pagi" : (hour < 17) ? "Selamat Siang" : (hour < 20) ? "Selamat Sore" : "Selamat Malam";
            document.getElementById('greeting-text').innerText = greet;
        }
        setInterval(runClock, 1000); runClock();

        const themeSwitcher = document.getElementById('themeSwitcher');
        if (localStorage.getItem('theme') === 'dark') document.documentElement.setAttribute('data-theme', 'dark');
        themeSwitcher.addEventListener('click', () => {
            if (document.documentElement.getAttribute('data-theme') === 'dark') {
                document.documentElement.removeAttribute('data-theme');
                localStorage.setItem('theme', 'light');
            } else {
                document.documentElement.setAttribute('data-theme', 'dark');
                localStorage.setItem('theme', 'dark');
            }
        });
    </script>
</body>
</html>