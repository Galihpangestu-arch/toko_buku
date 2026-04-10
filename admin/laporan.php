<?php
session_start();
// Proteksi halaman admin
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit;
}
include '../config/koneksi.php';

// Inisialisasi variabel tanggal (Default: Bulan Berjalan)
$tgl_mulai = isset($_GET['tgl_mulai']) ? $_GET['tgl_mulai'] : date('Y-m-01');
$tgl_selesai = isset($_GET['tgl_selesai']) ? $_GET['tgl_selesai'] : date('Y-m-d');

// Query Utama: Data pesanan selesai
$query = mysqli_query($conn, "SELECT pesanan.*, users.nama_lengkap 
                              FROM pesanan 
                              JOIN users ON pesanan.id_user = users.id 
                              WHERE DATE(pesanan.tanggal) BETWEEN '$tgl_mulai' AND '$tgl_selesai'
                              AND pesanan.status = 'Selesai'
                              ORDER BY pesanan.tanggal DESC");

// Query Statistik Tambahan
$stat_omzet = mysqli_query($conn, "SELECT SUM(total_bayar) as total, COUNT(id) as jml_order FROM pesanan WHERE status='Selesai' AND DATE(tanggal) BETWEEN '$tgl_mulai' AND '$tgl_selesai'");
$data_stat = mysqli_fetch_assoc($stat_omzet);

$total_pendapatan = $data_stat['total'] ?? 0;
$total_transaksi = $data_stat['jml_order'] ?? 0;
$rata_rata = ($total_transaksi > 0) ? ($total_pendapatan / $total_transaksi) : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Penjualan | BookStore Pro</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #6366f1;
            --primary-glow: rgba(99, 102, 241, 0.4);
            --sidebar-grad: linear-gradient(180deg, #0f172a 0%, #020617 100%);
            --sidebar-width: 280px;
            
            /* Light Mode */
            --bg-main: #f8fafc;
            --white: #ffffff;
            --text-dark: #0f172a;
            --text-muted: #64748b;
            --border: #e2e8f0;
            --card-bg: #ffffff;
        }

        [data-theme="dark"] {
            --bg-main: #020617;
            --white: #1e293b;
            --text-dark: #f8fafc;
            --text-muted: #94a3b8;
            --border: #334155;
            --card-bg: #0f172a;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; transition: background 0.3s, color 0.3s, width 0.3s; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--bg-main); color: var(--text-dark); display: flex; min-height: 100vh; overflow-x: hidden; }

        /* --- SIDEBAR ELITE (KONSISTEN) --- */
        .sidebar { width: var(--sidebar-width); background: var(--sidebar-grad); position: fixed; height: 100vh; display: flex; flex-direction: column; z-index: 1000; overflow: hidden; }
        .sidebar-header { padding: 40px 30px; border-bottom: 1px solid rgba(255,255,255,0.05); white-space: nowrap; }
        .logo { font-size: 1.5rem; font-weight: 800; color: white; text-decoration: none; letter-spacing: -1px; }
        .logo span { color: #38bdf8; }
        .sidebar-menu { padding: 30px 18px; flex-grow: 1; }
        .menu-item { display: flex; align-items: center; padding: 14px 20px; color: rgba(255, 255, 255, 0.4); text-decoration: none; border-radius: 18px; margin-bottom: 8px; font-weight: 500; font-size: 0.95rem; white-space: nowrap; }
        .menu-item i { width: 32px; font-size: 1.1rem; }
        .menu-item:hover { background: rgba(255, 255, 255, 0.05); color: white; }
        .menu-item.active { background: var(--primary); color: white; font-weight: 700; box-shadow: 0 10px 20px -5px var(--primary-glow); }
        .sidebar-footer { padding: 25px; border-top: 1px solid rgba(255,255,255,0.05); }

        /* --- MAIN CONTENT --- */
        .main-content { margin-left: var(--sidebar-width); width: calc(100% - var(--sidebar-width)); flex-grow: 1; min-width: 0; }
        .top-nav { background: var(--card-bg); opacity: 0.95; backdrop-filter: blur(15px); padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border); position: sticky; top: 0; z-index: 100; }

        .nav-right { display: flex; align-items: center; gap: 15px; }
        .clock-container { text-align: right; border-right: 1px solid var(--border); padding-right: 15px; display: none; }
        #real-clock { font-weight: 800; font-size: 1rem; color: var(--text-dark); display: block; }
        .theme-toggle { cursor: pointer; width: 40px; height: 40px; border-radius: 12px; display: flex; align-items: center; justify-content: center; background: var(--bg-main); border: 1px solid var(--border); color: var(--text-dark); }

        /* --- CONTENT BODY --- */
        .content-body { padding: 20px; }
        
        /* Stats Grid */
        .report-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-box { background: var(--card-bg); padding: 20px; border-radius: 24px; border: 1px solid var(--border); }
        .stat-box p { font-size: 0.7rem; color: var(--text-muted); font-weight: 800; text-transform: uppercase; margin-bottom: 5px; }
        .stat-box h4 { font-size: 1.2rem; font-weight: 900; color: var(--text-dark); }
        .stat-box.highlight h4 { color: #10b981; }

        /* Filter Card */
        .filter-card { background: var(--card-bg); padding: 25px; border-radius: 28px; border: 1px solid var(--border); margin-bottom: 30px; }
        .filter-form { display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap; }
        .input-group label { display: block; font-size: 0.75rem; font-weight: 800; color: var(--text-muted); margin-bottom: 5px; text-transform: uppercase; }
        input[type="date"] { padding: 10px 15px; border-radius: 12px; border: 1.5px solid var(--border); background: var(--bg-main); color: var(--text-dark); font-family: inherit; outline: none; }

        .btn { padding: 12px 20px; border-radius: 12px; font-weight: 700; cursor: pointer; border: none; display: inline-flex; align-items: center; gap: 8px; transition: 0.3s; font-size: 0.85rem; }
        .btn-filter { background: var(--primary); color: white; }
        .btn-print { background: var(--white); color: var(--text-dark); border: 1px solid var(--border); }

        /* Table Responsive */
        .card-table { background: var(--card-bg); border-radius: 28px; border: 1px solid var(--border); overflow: hidden; box-shadow: 0 10px 25px rgba(0,0,0,0.02); }
        .table-responsive { width: 100%; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 800px; }
        th { background: rgba(0,0,0,0.02); padding: 20px 25px; text-align: left; font-size: 0.7rem; text-transform: uppercase; color: var(--text-muted); border-bottom: 2px solid var(--border); font-weight: 800; }
        td { padding: 18px 25px; border-bottom: 1px solid var(--border); font-size: 0.9rem; }
        .total-row { background: rgba(16, 185, 129, 0.05); font-weight: 900; }

        /* Responsive Media */
        @media (min-width: 768px) { .content-body { padding: 40px; } .clock-container { display: block; } }
        @media (max-width: 1024px) {
            :root { --sidebar-width: 80px; }
            .logo span, .menu-item span, .sidebar-footer span { display: none; }
            .menu-item { justify-content: center; }
            .main-content { margin-left: 80px; width: calc(100% - 80px); }
        }
        @media (max-width: 600px) { .sidebar { width: 0; } .main-content { margin-left: 0; width: 100%; } }

        @media print { 
            .sidebar, .filter-card, .top-nav, .btn-filter, .theme-toggle { display: none !important; } 
            .main-content { margin-left: 0 !important; width: 100% !important; padding: 0 !important; } 
            body { background: white !important; color: black !important; } 
            .card-table, .stat-box { border: 1px solid #ccc !important; box-shadow: none !important; border-radius: 0 !important; } 
        }
    </style>
</head>
<body>

    <aside class="sidebar">
        <div class="sidebar-header"><a href="dashboard.php" class="logo">ADMIN<span>PRO.</span></a></div>
        <nav class="sidebar-menu">
            <a href="dashboard.php" class="menu-item"><i class="fas fa-chart-pie"></i> <span>Dashboard</span></a>
            <a href="kelola_buku.php" class="menu-item"><i class="fas fa-book-bookmark"></i> <span>Koleksi Buku</span></a>
            <a href="kelola_pelanggan.php" class="menu-item"><i class="fas fa-users"></i> <span>Data Pelanggan</span></a>
            <a href="pesanan.php" class="menu-item"><i class="fas fa-shopping-bag"></i> <span>Pesanan Toko</span></a>
            <a href="laporan.php" class="menu-item active"><i class="fas fa-chart-line"></i> <span>Laporan Omzet</span></a>
            <a href="pengaturan.php" class="menu-item"><i class="fas fa-cog"></i> <span>Pengaturan</span></a>
        </nav>
        <div class="sidebar-footer">
            <a href="../logout.php" class="menu-item" style="color: #f87171;"><i class="fas fa-power-off"></i> <span>Logout</span></a>
        </div>
    </aside>

    <main class="main-content">
        <header class="top-nav">
            <div class="header-sapaan">
                <span id="greeting-text" style="font-weight: 600; color: var(--text-muted);">Selamat...</span>, 
                <b style="color: var(--primary);">Admin</b>
            </div>
            
            <div class="nav-right">
                <div class="clock-container"><span id="real-clock">00:00:00</span></div>
                <div class="theme-toggle" id="themeSwitcher"><i class="fas fa-moon"></i></div>
                <button onclick="window.print()" class="btn btn-print"><i class="fas fa-print"></i> Print</button>
            </div>
        </header>

        <div class="content-body">
            <h1 style="font-size: 1.8rem; font-weight: 900; letter-spacing: -1px; margin-bottom: 25px;">Rekapitulasi Omzet</h1>

            <div class="report-stats">
                <div class="stat-box highlight">
                    <p>Total Pendapatan</p>
                    <h4>Rp <?= number_format($total_pendapatan, 0, ',', '.') ?></h4>
                </div>
                <div class="stat-box">
                    <p>Total Pesanan</p>
                    <h4><?= number_format($total_transaksi) ?> Order</h4>
                </div>
                <div class="stat-box">
                    <p>Avg. Per Transaksi</p>
                    <h4>Rp <?= number_format($rata_rata, 0, ',', '.') ?></h4>
                </div>
                <div class="stat-box">
                    <p>Periode</p>
                    <h4 style="font-size: 0.85rem;"><?= date('d M', strtotime($tgl_mulai)) ?> - <?= date('d M Y', strtotime($tgl_selesai)) ?></h4>
                </div>
            </div>

            <div class="filter-card">
                <form method="GET" class="filter-form">
                    <div class="input-group">
                        <label>Mulai Tanggal</label>
                        <input type="date" name="tgl_mulai" value="<?= $tgl_mulai ?>">
                    </div>
                    <div class="input-group">
                        <label>Sampai Tanggal</label>
                        <input type="date" name="tgl_selesai" value="<?= $tgl_selesai ?>">
                    </div>
                    <button type="submit" class="btn btn-filter"><i class="fas fa-filter"></i> Filter Data</button>
                    <a href="laporan.php" style="font-size: 0.8rem; color: var(--text-muted); text-decoration: none; font-weight: 700;">Reset</a>
                </form>
            </div>

            <div class="card-table">
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th width="60">NO</th>
                                <th>TANGGAL</th>
                                <th>INVOICE</th>
                                <th>PELANGGAN</th>
                                <th style="text-align: right;">TOTAL BAYAR</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $no = 1;
                            if(mysqli_num_rows($query) > 0):
                                while($row = mysqli_fetch_assoc($query)): 
                            ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= date('d M Y', strtotime($row['tanggal'])) ?></td>
                                <td><b style="color: var(--primary);">#<?= $row['id'] ?></b></td>
                                <td><b><?= htmlspecialchars($row['nama_lengkap']) ?></b></td>
                                <td style="text-align: right; font-weight: 800;">Rp <?= number_format($row['total_bayar'], 0, ',', '.') ?></td>
                            </tr>
                            <?php endwhile; else: ?>
                            <tr><td colspan="5" style="text-align: center; padding: 50px; color: var(--text-muted);">Tidak ada transaksi pada periode ini.</td></tr>
                            <?php endif; ?>
                            <tr class="total-row">
                                <td colspan="4" style="text-align: right; letter-spacing: 1px;">TOTAL AKUMULASI :</td>
                                <td style="text-align: right; color: #10b981; font-size: 1.1rem;">Rp <?= number_format($total_pendapatan, 0, ',', '.') ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <script>
        // 1. CLOCK & GREETINGS
        function runClock() {
            const now = new Date();
            const hour = now.getHours();
            document.getElementById('real-clock').innerText = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
            let greet = (hour < 12) ? "Selamat Pagi" : (hour < 17) ? "Selamat Siang" : (hour < 20) ? "Selamat Sore" : "Selamat Malam";
            document.getElementById('greeting-text').innerText = greet;
        }
        setInterval(runClock, 1000); runClock();

        // 2. THEME SWITCHER
        const themeSwitcher = document.getElementById('themeSwitcher');
        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.setAttribute('data-theme', 'dark');
            themeSwitcher.innerHTML = '<i class="fas fa-sun"></i>';
        }
        themeSwitcher.addEventListener('click', () => {
            if (document.documentElement.getAttribute('data-theme') === 'dark') {
                document.documentElement.removeAttribute('data-theme');
                localStorage.setItem('theme', 'light');
                themeSwitcher.innerHTML = '<i class="fas fa-moon"></i>';
            } else {
                document.documentElement.setAttribute('data-theme', 'dark');
                localStorage.setItem('theme', 'dark');
                themeSwitcher.innerHTML = '<i class="fas fa-sun"></i>';
            }
        });
    </script>
</body>
</html>