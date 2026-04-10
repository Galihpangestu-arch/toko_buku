<?php
session_status() === PHP_SESSION_NONE ? session_start() : null;

// Proteksi: Hanya Admin yang bisa masuk
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit;
}
include '../config/koneksi.php';

// --- LOGIKA HAPUS BUKU (DENGAN PROTEKSI STOK) ---
if (isset($_GET['hapus'])) {
    $id_hapus = mysqli_real_escape_string($conn, $_GET['hapus']);
    $cek_stok = mysqli_query($conn, "SELECT stok, gambar FROM buku WHERE id = '$id_hapus'");
    $data_buku = mysqli_fetch_assoc($cek_stok);

    if ($data_buku['stok'] > 0) {
        echo "<script>alert('Gagal! Buku masih memiliki stok.'); window.location='data_buku.php';</script>";
    } else {
        if ($data_buku['gambar'] && file_exists("../uploads/" . $data_buku['gambar'])) {
            unlink("../uploads/" . $data_buku['gambar']);
        }
        mysqli_query($conn, "DELETE FROM buku WHERE id = '$id_hapus'");
        header("Location: data_buku.php");
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Inventaris Buku | Admin Pro</title>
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
        }

        [data-theme="dark"] {
            --bg-main: #020617; --white: #1e293b; --text-dark: #f8fafc;
            --text-muted: #94a3b8; --border: #334155; --card-bg: #0f172a;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; transition: background 0.3s, color 0.3s, width 0.3s; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--bg-main); color: var(--text-dark); display: flex; min-height: 100vh; overflow-x: hidden; }

        /* --- SIDEBAR --- */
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

        /* --- MAIN CONTENT --- */
        .main-content { margin-left: var(--sidebar-width); width: calc(100% - var(--sidebar-width)); flex-grow: 1; min-width: 0; }
        .top-nav { background: var(--card-bg); opacity: 0.95; backdrop-filter: blur(15px); padding: 15px 50px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border); position: sticky; top: 0; z-index: 100; }

        .nav-right { display: flex; align-items: center; gap: 15px; }
        .clock-container { text-align: right; border-right: 1px solid var(--border); padding-right: 15px; }
        #real-clock { font-weight: 800; font-size: 1rem; color: var(--text-dark); }
        .theme-toggle { cursor: pointer; width: 40px; height: 40px; border-radius: 12px; display: flex; align-items: center; justify-content: center; background: var(--bg-main); border: 1px solid var(--border); color: var(--text-dark); }

        .content-body { padding: 40px; max-width: 1400px; margin: 0 auto; }
        .page-header { margin-bottom: 35px; display: flex; justify-content: space-between; align-items: center; }
        .page-header h1 { font-size: 2rem; font-weight: 800; letter-spacing: -1px; }
        .btn-add-new { background: var(--primary); color: white; text-decoration: none; padding: 12px 25px; border-radius: 15px; font-weight: 700; font-size: 0.9rem; box-shadow: 0 10px 20px var(--primary-glow); transition: 0.3s; }
        .btn-add-new:hover { transform: translateY(-3px); filter: brightness(1.1); }

        .card { background: var(--card-bg); padding: 35px; border-radius: 35px; border: 1px solid var(--border); box-shadow: 0 10px 25px rgba(0,0,0,0.02); }

        /* --- TABLE STYLING --- */
        .table-container { overflow-x: auto; border-radius: 20px; }
        .custom-table { width: 100%; border-collapse: separate; border-spacing: 0; }
        .custom-table thead th { background: rgba(0,0,0,0.02); padding: 20px 15px; text-align: left; font-size: 0.75rem; text-transform: uppercase; color: var(--text-muted); font-weight: 800; border-bottom: 2px solid var(--border); }
        .custom-table tbody td { padding: 20px 15px; border-bottom: 1px solid var(--border); vertical-align: middle; }
        .custom-table tbody tr:hover { background: rgba(99, 102, 241, 0.02); }
        
        .book-info-cell { display: flex; align-items: center; gap: 20px; }
        .img-thumb { width: 60px; height: 85px; object-fit: cover; border-radius: 12px; border: 2px solid var(--border); box-shadow: 0 5px 15px rgba(0,0,0,0.08); }
        
        .cat-badge { background: rgba(99, 102, 241, 0.12); color: var(--primary); padding: 5px 12px; border-radius: 10px; font-size: 0.7rem; font-weight: 800; display: inline-block; margin-top: 5px; }
        
        .stok-indicator { font-weight: 700; font-size: 0.95rem; }
        .stok-low { color: #ef4444; }
        .stok-safe { color: #10b981; }

        .price-text { font-weight: 800; font-size: 1.05rem; color: var(--text-dark); }
        
        /* --- ACTION BUTTONS --- */
        .action-btns { display: flex; gap: 12px; justify-content: flex-end; }
        .action-icon { width: 44px; height: 44px; border-radius: 14px; display: flex; align-items: center; justify-content: center; text-decoration: none; transition: 0.3s; font-size: 1.1rem; border: 1.5px solid transparent; }
        
        .btn-edit { background: rgba(99, 102, 241, 0.15); color: #4f46e5; border-color: rgba(99, 102, 241, 0.2); }
        .btn-edit:hover { background: #4f46e5; color: white; transform: translateY(-3px); box-shadow: 0 8px 15px rgba(79, 70, 229, 0.3); }

        .btn-delete { background: rgba(239, 68, 68, 0.15); color: #dc2626; border-color: rgba(239, 68, 68, 0.2); }
        .btn-delete:hover { background: #dc2626; color: white; transform: translateY(-3px); box-shadow: 0 8px 15px rgba(220, 38, 38, 0.3); }

        .btn-disabled { background: #f1f5f9; color: #cbd5e1; cursor: not-allowed; opacity: 0.6; }

        @media (max-width: 1024px) {
            .sidebar { width: 80px; } .sidebar span, .sidebar-header { display: none; }
            .main-content { margin-left: 80px; width: calc(100% - 80px); }
        }
    </style>
</head>
<body>

    <aside class="sidebar">
        <div class="sidebar-header"><a href="dashboard.php" class="logo">ADMIN<span>PRO.</span></a></div>
        <nav class="sidebar-menu">
            <a href="dashboard.php" class="menu-item"><i class="fas fa-chart-pie"></i> <span>Dashboard</span></a>
            <a href="kelola_buku.php" class="menu-item"><i class="fas fa-plus-circle"></i> <span>Tambah Buku</span></a>
            <a href="data_buku.php" class="menu-item active"><i class="fas fa-book-bookmark"></i> <span>Data Buku</span></a>
            <a href="kelola_pelanggan.php" class="menu-item"><i class="fas fa-users"></i> <span>Data Pelanggan</span></a>
            <a href="pesanan.php" class="menu-item"><i class="fas fa-shopping-bag"></i> <span>Pesanan Toko</span></a>
            <a href="laporan.php" class="menu-item"><i class="fas fa-chart-line"></i> <span>Laporan Omzet</span></a>
            <a href="pengaturan.php" class="menu-item"><i class="fas fa-cog"></i> <span>Pengaturan</span></a>
        </nav>
        <div class="sidebar-footer">
            <a href="../logout.php" class="menu-item" style="color: #f87171;"><i class="fas fa-power-off"></i> <span>Logout</span></a>
        </div>
    </aside>

    <main class="main-content">
        <header class="top-nav">
            <div style="font-weight: 600;">
                <span id="greeting-text" style="color: var(--text-muted);">Inventaris</span> / <b style="color: var(--primary);">Data Koleksi</b>
            </div>
            <div class="nav-right">
                <div class="clock-container"><span id="real-clock">00.00.00</span></div>
                <div class="theme-toggle" id="themeSwitcher"><i class="fas fa-moon"></i></div>
                <img src="https://ui-avatars.com/api/?name=Admin&background=6366f1&color=fff&bold=true" style="width: 35px; border-radius: 10px;">
            </div>
        </header>

        <div class="content-body">
            <div class="page-header">
                <div>
                    <h1>Daftar Buku Terdaftar</h1>
                    <p style="color: var(--text-muted);">Pantau ketersediaan stok dan kelola informasi buku digital.</p>
                </div>
                <a href="kelola_buku.php" class="btn-add-new"><i class="fas fa-plus"></i> Tambah Koleksi</a>
            </div>

            <div class="card">
                <div class="table-container">
                    <table class="custom-table">
                        <thead>
                            <tr>
                                <th>Informasi Buku</th>
                                <th>Stok</th>
                                <th>Harga</th>
                                <th style="text-align: right;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $q = mysqli_query($conn, "SELECT * FROM buku ORDER BY id DESC");
                            while($row = mysqli_fetch_assoc($q)) :
                                $stok_class = ($row['stok'] <= 5) ? 'stok-low' : 'stok-safe';
                            ?>
                            <tr>
                                <td>
                                    <div class="book-info-cell">
                                        <img src="../uploads/<?= $row['gambar'] ?>" class="img-thumb" onerror="this.src='https://placehold.co/100x150'">
                                        <div>
                                            <div style="font-weight: 800; font-size: 1rem; color: var(--text-dark);"><?= htmlspecialchars($row['judul']) ?></div>
                                            <div style="font-size: 0.85rem; color: var(--text-muted);">Penulis: <?= htmlspecialchars($row['penulis']) ?></div>
                                            <span class="cat-badge"><?= $row['kategori'] ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="stok-indicator <?= $stok_class ?>">
                                        <i class="fas fa-cubes"></i> <?= $row['stok'] ?> <small>Unit</small>
                                    </div>
                                    <small style="font-size: 0.7rem; color: var(--text-muted); text-transform: uppercase;">Status Gudang</small>
                                </td>
                                <td>
                                    <div class="price-text">Rp <?= number_format($row['harga'],0,',','.') ?></div>
                                    <small style="font-size: 0.7rem; color: var(--text-muted); text-transform: uppercase;">Harga Jual</small>
                                </td>
                                <td>
                                    <div class="action-btns">
                                        <a href="edit_buku.php?id=<?= $row['id'] ?>" class="action-icon btn-edit" title="Edit Data"><i class="fas fa-pen"></i></a>
                                        
                                        <?php if($row['stok'] > 0): ?>
                                            <div class="action-icon btn-disabled" title="Ada stok, tidak bisa hapus"><i class="fas fa-trash-alt"></i></div>
                                        <?php else: ?>
                                            <a href="?hapus=<?= $row['id'] ?>" class="action-icon btn-delete" onclick="return confirm('Hapus buku ini?')" title="Hapus Permanen"><i class="fas fa-trash-alt"></i></a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <script>
        function runClock() {
            const now = new Date();
            document.getElementById('real-clock').innerText = now.toLocaleTimeString('id-ID', { hour12: false }).replace(/:/g, '.');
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