<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

require_once __DIR__ . '/../config/koneksi.php';

// Cek apakah admin sudah login
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

// Fungsi helper format rupiah
function formatRupiah($number) {
    if ($number === null || $number === '') {
        return '0';
    }
    return number_format((float)$number, 0, ',', '.');
}

/* ================= STATISTIK DASHBOARD ================= */

// Total Buku
$resultBuku = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM buku");
$totalBuku = $resultBuku ? mysqli_fetch_assoc($resultBuku)['total'] : 0;

// Total User
$resultUser = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM users");
$totalUser = $resultUser ? mysqli_fetch_assoc($resultUser)['total'] : 0;

// Total Transaksi
$resultTransaksi = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM transaksi");
$totalTransaksi = $resultTransaksi ? mysqli_fetch_assoc($resultTransaksi)['total'] : 0;

// Total Pendapatan (DARI TABEL TRANSAKSI - SAMA DENGAN HALAMAN TRANSAKSI)
$resultPendapatan = mysqli_query($koneksi, "SELECT SUM(total) as total FROM transaksi WHERE status != 'Dibatalkan'");
$totalPendapatan = 0;
if ($resultPendapatan) {
    $row = mysqli_fetch_assoc($resultPendapatan);
    $totalPendapatan = $row['total'] ? $row['total'] : 0;
}

// Total Buku Terjual (DARI TABEL TRANSAKSI_DETAIL)
$resultTerjual = mysqli_query($koneksi, "SELECT SUM(qty) as total FROM transaksi_detail");
$totalTerjual = 0;
if ($resultTerjual) {
    $row = mysqli_fetch_assoc($resultTerjual);
    $totalTerjual = $row['total'] ? $row['total'] : 0;
}

// Total Stok
$resultStok = mysqli_query($koneksi, "SELECT SUM(stok) as total FROM buku");
$totalStok = 0;
if ($resultStok) {
    $row = mysqli_fetch_assoc($resultStok);
    $totalStok = $row['total'] ? $row['total'] : 0;
}

/* ================= TOP 5 BUKU TERLARIS ================= */
$queryTopBuku = mysqli_query($koneksi, "
    SELECT 
        b.id,
        b.judul,
        b.gambar,
        SUM(td.qty) as total_terjual,
        SUM(td.subtotal) as total_pendapatan
    FROM transaksi_detail td
    JOIN buku b ON td.buku_id = b.id
    GROUP BY b.id
    ORDER BY total_terjual DESC
    LIMIT 5
");

$topBuku = [];
if ($queryTopBuku) {
    while ($row = mysqli_fetch_assoc($queryTopBuku)) {
        $topBuku[] = $row;
    }
}

/* ================= DATA TRANSAKSI TERBARU ================= */
$queryTransaksi = mysqli_query($koneksi, "
    SELECT t.*, u.nama as user_nama 
    FROM transaksi t
    JOIN users u ON t.user_id = u.id
    ORDER BY t.created_at DESC
    LIMIT 5
");

/* ================= DATA STOK MENIPIS ================= */
$queryStokMenipis = mysqli_query($koneksi, "
    SELECT id, judul, stok 
    FROM buku 
    WHERE stok > 0 AND stok <= 5 
    ORDER BY stok ASC 
    LIMIT 5
");
$stokMenipis = [];
if ($queryStokMenipis) {
    while ($row = mysqli_fetch_assoc($queryStokMenipis)) {
        $stokMenipis[] = $row;
    }
}
$totalStokMenipis = count($stokMenipis);

// Hitung total pesan belum dibaca untuk badge
$total_unread = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM contact_messages WHERE status = 'unread'"))['total'] ?? 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | BookStore</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400..900;1,400..900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #e9ecef 100%);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* ========== NAVBAR ELEGAN & MINIMALIS ========== */
        .navbar {
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(10px);
            padding: 0 6%;
            height: 70px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 1000;
            border-bottom: 1px solid rgba(0, 0, 0, 0.06);
            transition: all 0.3s ease;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.02);
        }

        .navbar.scrolled {
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            background: rgba(255, 255, 255, 0.98);
        }

        /* Logo Section */
        .nav-left {
            display: flex;
            align-items: center;
            gap: 2rem;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            position: relative;
        }

        .logo-icon {
            width: 36px;
            height: 36px;
            background: linear-gradient(135deg, #2c3e50 0%, #1a252f 100%);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 18px;
            transition: transform 0.3s ease;
        }

        .logo:hover .logo-icon {
            transform: scale(1.05);
        }

        .logo span {
            font-family: 'Playfair Display', serif;
            font-size: 1.3rem;
            font-weight: 700;
            background: linear-gradient(135deg, #2c3e50 0%, #1a252f 100%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            letter-spacing: -0.3px;
        }

        /* Navigation Menu */
        .nav-menu {
            display: flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            color: #4a5568;
            font-size: 0.85rem;
            font-weight: 500;
            padding: 8px 18px;
            border-radius: 40px;
            transition: all 0.3s ease;
            position: relative;
        }

        .nav-menu i {
            font-size: 1rem;
            transition: transform 0.2s ease;
        }

        .nav-menu:hover {
            background: #f1f5f9;
            color: #1a252f;
        }

        .nav-menu:hover i {
            transform: translateY(-2px);
        }

        .nav-menu.active {
            background: linear-gradient(135deg, #2c3e50 0%, #1a252f 100%);
            color: white;
            box-shadow: 0 4px 12px rgba(44, 62, 80, 0.2);
        }

        .nav-menu.active i {
            color: white;
        }

        /* Notification Badge */
        .notification-badge {
            position: relative;
        }

        .badge-count {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #dc2626;
            color: white;
            font-size: 0.6rem;
            font-weight: 600;
            padding: 2px 6px;
            border-radius: 20px;
            min-width: 18px;
            text-align: center;
        }

        /* User Badge */
        .user-badge {
            display: flex;
            align-items: center;
            gap: 10px;
            background: linear-gradient(135deg, #f1f5f9 0%, #e9ecef 100%);
            padding: 6px 16px 6px 12px;
            border-radius: 40px;
            font-size: 0.85rem;
            font-weight: 500;
            color: #2c3e50;
            transition: all 0.3s ease;
            border: 1px solid rgba(0, 0, 0, 0.04);
        }

        .user-badge i {
            font-size: 1rem;
            color: #2c3e50;
        }

        .user-badge:hover {
            background: #e9ecef;
            transform: translateY(-1px);
        }

        /* Logout Button */
        .logout-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            color: #dc2626;
            font-size: 0.85rem;
            font-weight: 500;
            padding: 8px 18px;
            border-radius: 40px;
            transition: all 0.3s ease;
            background: rgba(220, 38, 38, 0.08);
        }

        .logout-btn:hover {
            background: #dc2626;
            color: white;
            transform: translateY(-2px);
        }

        .logout-btn:hover i {
            color: white;
        }

        .nav-right {
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }

        /* ========== CONTAINER ========== */
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem 5%;
            flex: 1;
        }

        /* ========== WELCOME SECTION ========== */
        .welcome-section {
            margin-bottom: 2rem;
        }

        .welcome-section h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            font-weight: 600;
            color: #1a252f;
            margin-bottom: 0.5rem;
        }

        .welcome-section p {
            color: #64748b;
            font-size: 0.95rem;
        }

        /* ========== ALERT STOK MENIPIS ========== */
        .alert-stock {
            background: #fef3c7;
            border-left: 4px solid #f59e0b;
            padding: 1rem 1.5rem;
            border-radius: 16px;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .alert-stock-content {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .alert-stock-icon {
            font-size: 1.3rem;
        }

        .alert-stock-text {
            color: #d97706;
            font-weight: 500;
            font-size: 0.85rem;
        }

        .alert-stock-list {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .alert-stock-item {
            background: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            color: #1a252f;
        }

        .btn-warning {
            background: #f59e0b;
            color: white;
            padding: 6px 18px;
            border-radius: 30px;
            text-decoration: none;
            font-size: 0.8rem;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .btn-warning:hover {
            background: #d97706;
        }

        /* ========== STATS GRID ========== */
        .dashboard-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 1.2rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            border: 1px solid #e2e8f0;
            transition: all 0.3s ease;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 25px -12px rgba(0, 0, 0, 0.15);
        }

        .stat-icon {
            width: 55px;
            height: 55px;
            background: #f1f5f9;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.6rem;
        }

        .stat-info h3 {
            font-size: 1.5rem;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 0.25rem;
        }

        .stat-info p {
            font-size: 0.75rem;
            color: #64748b;
        }

        /* ========== TWO COLUMN LAYOUT ========== */
        .dashboard-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        /* ========== CARDS ========== */
        .card {
            background: white;
            border-radius: 20px;
            border: 1px solid #e2e8f0;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }

        .card-header {
            padding: 1rem 1.5rem;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card-header i {
            font-size: 1.2rem;
            color: #2c3e50;
        }

        .card-header h3 {
            font-family: 'Playfair Display', serif;
            font-size: 1.1rem;
            font-weight: 600;
            color: #1a252f;
        }

        .card-body {
            padding: 1rem 1.5rem;
        }

        /* Top Books List */
        .top-book-list {
            width: 100%;
        }

        .top-book-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 0.75rem 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .top-book-item:last-child {
            border-bottom: none;
        }

        .top-book-rank {
            width: 30px;
            height: 30px;
            background: #f1f5f9;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.85rem;
            color: #2c3e50;
        }

        .top-book-rank.rank-1 { background: #fef3c7; color: #d97706; }
        .top-book-rank.rank-2 { background: #e2e8f0; color: #64748b; }
        .top-book-rank.rank-3 { background: #d1fae5; color: #059669; }

        .top-book-info {
            flex: 1;
        }

        .top-book-title {
            font-weight: 600;
            color: #1a252f;
            font-size: 0.85rem;
            margin-bottom: 0.2rem;
        }

        .top-book-stats {
            font-size: 0.7rem;
            color: #64748b;
        }

        .top-book-sales {
            text-align: right;
        }

        .top-book-qty {
            font-weight: 700;
            color: #2c3e50;
            font-size: 0.9rem;
        }

        .top-book-revenue {
            font-size: 0.7rem;
            color: #64748b;
        }

        .empty-top {
            text-align: center;
            padding: 2rem;
            color: #64748b;
        }

        /* Transaction Table */
        .transaction-table {
            width: 100%;
            border-collapse: collapse;
        }

        .transaction-table th {
            text-align: left;
            padding: 0.75rem 0.5rem;
            color: #64748b;
            font-weight: 500;
            font-size: 0.75rem;
            border-bottom: 1px solid #e2e8f0;
        }

        .transaction-table td {
            padding: 0.75rem 0.5rem;
            border-bottom: 1px solid #e2e8f0;
            font-size: 0.8rem;
        }

        .transaction-table tr:last-child td {
            border-bottom: none;
        }

        .status-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 30px;
            font-size: 0.65rem;
            font-weight: 600;
        }

        .status-menunggu-pembayaran {
            background: #fef3c7;
            color: #d97706;
        }

        .status-diproses {
            background: #fef3c7;
            color: #d97706;
        }

        .status-dikirim {
            background: #dbeafe;
            color: #2563eb;
        }

        .status-selesai {
            background: #d1fae5;
            color: #059669;
        }

        .status-dibatalkan {
            background: #fee2e2;
            color: #dc2626;
        }

        .view-all {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            margin-top: 1rem;
            color: #2c3e50;
            text-decoration: none;
            font-size: 0.8rem;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .view-all:hover {
            gap: 10px;
            color: #1a252f;
        }

        /* ========== FOOTER ========== */
        .footer {
            background: #1a252f;
            color: #94a3b8;
            margin-top: 4rem;
        }

        .footer-top {
            padding: 3rem 8% 2rem;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .footer-section h4 {
            font-family: 'Playfair Display', serif;
            color: white;
            font-size: 1.1rem;
            margin-bottom: 1.2rem;
            position: relative;
            display: inline-block;
        }

        .footer-section h4::after {
            content: '';
            position: absolute;
            bottom: -6px;
            left: 0;
            width: 40px;
            height: 2px;
            background: #2c3e50;
        }

        .footer-section p {
            font-size: 0.85rem;
            line-height: 1.6;
            margin-bottom: 0.5rem;
        }

        .footer-section ul {
            list-style: none;
        }

        .footer-section ul li {
            margin-bottom: 0.75rem;
        }

        .footer-section ul li a {
            color: #94a3b8;
            text-decoration: none;
            font-size: 0.85rem;
            transition: all 0.2s ease;
        }

        .footer-section ul li a:hover {
            color: white;
            padding-left: 5px;
        }

        .social-links {
            display: flex;
            gap: 15px;
            margin-top: 1rem;
        }

        .social-links a {
            width: 36px;
            height: 36px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #94a3b8;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .social-links a:hover {
            background: #2c3e50;
            color: white;
            transform: translateY(-3px);
        }

        .footer-bottom {
            padding: 1.5rem 8%;
            text-align: center;
            font-size: 0.75rem;
        }

        .footer-brand-bottom {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-bottom: 0.75rem;
        }

        .footer-brand-bottom .logo-icon {
            width: 28px;
            height: 28px;
            background: #2c3e50;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 12px;
        }

        /* ========== RESPONSIVE ========== */
        @media (max-width: 1024px) {
            .nav-menu span {
                display: none;
            }
            .nav-menu i {
                font-size: 1.2rem;
            }
            .nav-menu {
                padding: 10px 14px;
            }
        }

        @media (max-width: 900px) {
            .navbar {
                flex-wrap: wrap;
                height: auto;
                padding: 0.8rem 5%;
                gap: 1rem;
            }
            
            .nav-left, .nav-right {
                flex-wrap: wrap;
            }
            
            .dashboard-stats {
                grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
                gap: 1rem;
            }
            
            .dashboard-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            
            .stat-card {
                padding: 1rem;
            }
            
            .stat-icon {
                width: 45px;
                height: 45px;
                font-size: 1.3rem;
            }
            
            .stat-info h3 {
                font-size: 1.2rem;
            }

            .footer-top {
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            }
        }

        @media (max-width: 600px) {
            .dashboard-stats {
                grid-template-columns: 1fr 1fr;
            }
            
            .alert-stock {
                flex-direction: column;
                align-items: flex-start;
            }

            .footer-top {
                grid-template-columns: 1fr;
                text-align: center;
            }

            .footer-section h4::after {
                left: 50%;
                transform: translateX(-50%);
            }

            .social-links {
                justify-content: center;
            }
            
            .user-badge span {
                display: none;
            }
            
            .user-badge {
                padding: 8px 12px;
            }
        }
    </style>
</head>
<body>

<!-- ========== NAVBAR ELEGAN & MINIMALIS ========== -->
<nav class="navbar">
    <div class="nav-left">
        <a href="index.php" class="logo">
            <div class="logo-icon"><i class="fas fa-book-open"></i></div>
            <span>BookStore</span>
        </a>
        <a href="index.php" class="nav-menu active">
            <i class="fas fa-chart-line"></i>
            <span>Dashboard</span>
        </a>
        <a href="stok.php" class="nav-menu">
            <i class="fas fa-boxes"></i>
            <span>Stok</span>
        </a>
        <a href="transaksi.php" class="nav-menu">
            <i class="fas fa-receipt"></i>
            <span>Transaksi</span>
        </a>
        <a href="list_user.php" class="nav-menu">
            <i class="fas fa-users"></i>
            <span>User</span>
        </a>
        <a href="chat_user.php" class="nav-menu">
            <i class="fas fa-comments"></i>
            <span>Pesan</span>
            <?php if ($total_unread > 0): ?>
                <span class="badge-count"><?= $total_unread; ?></span>
            <?php endif; ?>
        </a>
    </div>
    <div class="nav-right">
        <div class="user-badge">
            <i class="fas fa-crown"></i>
            <span><?= htmlspecialchars($_SESSION['user']['nama']); ?></span>
        </div>
        <a href="logout.php" class="logout-btn" onclick="return confirm('Yakin ingin logout?')">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>
    </div>
</nav>

<!-- ========== MAIN CONTENT ========== -->
<section class="container">
    <div class="welcome-section">
        <h2><i class="fas fa-chart-line"></i> Admin Dashboard</h2>
        <p>Selamat datang kembali, <strong><?= htmlspecialchars($_SESSION['user']['nama']); ?></strong>! Berikut ringkasan toko buku Anda</p>
    </div>

    <!-- ⚠️ ALERT STOK MENIPIS -->
    <?php if ($totalStokMenipis > 0): ?>
    <div class="alert-stock">
        <div class="alert-stock-content">
            <div class="alert-stock-icon"><i class="fas fa-exclamation-triangle"></i></div>
            <div class="alert-stock-text">
                <strong>Peringatan Stok!</strong> Terdapat <?= $totalStokMenipis; ?> buku dengan stok menipis (≤5):
            </div>
            <div class="alert-stock-list">
                <?php foreach ($stokMenipis as $stok): ?>
                    <span class="alert-stock-item">
                        <?= htmlspecialchars($stok['judul']); ?> (Sisa: <?= $stok['stok']; ?>)
                    </span>
                <?php endforeach; ?>
            </div>
        </div>
        <a href="stok.php?filter_stok=menipis" class="btn-warning"><i class="fas fa-boxes"></i> Kelola Stok →</a>
    </div>
    <?php endif; ?>

    <!-- 📊 STATISTIK -->
    <div class="dashboard-stats">
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-book"></i></div>
            <div class="stat-info">
                <h3><?= number_format($totalBuku); ?></h3>
                <p>Total Buku</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-users"></i></div>
            <div class="stat-info">
                <h3><?= number_format($totalUser); ?></h3>
                <p>Total User</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-chart-simple"></i></div>
            <div class="stat-info">
                <h3><?= number_format($totalTerjual); ?></h3>
                <p>Buku Terjual</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-boxes"></i></div>
            <div class="stat-info">
                <h3><?= number_format($totalStok); ?></h3>
                <p>Total Stok</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-receipt"></i></div>
            <div class="stat-info">
                <h3><?= number_format($totalTransaksi); ?></h3>
                <p>Total Transaksi</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-money-bill-wave"></i></div>
            <div class="stat-info">
                <h3>Rp <?= formatRupiah($totalPendapatan); ?></h3>
                <p>Total Pendapatan</p>
            </div>
        </div>
    </div>

    <!-- 📊 TWO COLUMN GRID -->
    <div class="dashboard-grid">
        <!-- 🏆 TOP 5 BUKU TERLARIS -->
        <div class="card">
            <div class="card-header">
                <i class="fas fa-trophy"></i>
                <h3>Top 5 Buku Terlaris</h3>
            </div>
            <div class="card-body">
                <?php if (!empty($topBuku)): ?>
                    <div class="top-book-list">
                        <?php $rank = 1; foreach ($topBuku as $buku): ?>
                            <div class="top-book-item">
                                <div class="top-book-rank rank-<?= $rank; ?>">
                                    <?= $rank; ?>
                                </div>
                                <div class="top-book-info">
                                    <div class="top-book-title"><?= htmlspecialchars($buku['judul']); ?></div>
                                    <div class="top-book-stats">
                                        <i class="fas fa-chart-line"></i> <?= number_format($buku['total_terjual']); ?> terjual
                                    </div>
                                </div>
                                <div class="top-book-sales">
                                    <div class="top-book-qty"><?= number_format($buku['total_terjual']); ?>x</div>
                                    <div class="top-book-revenue">Rp <?= formatRupiah($buku['total_pendapatan']); ?></div>
                                </div>
                            </div>
                        <?php $rank++; endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-top">
                        <i class="fas fa-chart-line" style="font-size: 2rem; margin-bottom: 0.5rem; display: block;"></i>
                        <p>Belum ada data penjualan</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- 🧾 TRANSAKSI TERBARU -->
        <div class="card">
            <div class="card-header">
                <i class="fas fa-clock"></i>
                <h3>Transaksi Terbaru</h3>
            </div>
            <div class="card-body">
                <?php if ($queryTransaksi && mysqli_num_rows($queryTransaksi) > 0): ?>
                    <table class="transaction-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Customer</th>
                                <th>Total</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($tr = mysqli_fetch_assoc($queryTransaksi)): ?>
                                <tr>
                                    <td><strong>#<?= $tr['id']; ?></strong></td>
                                    <td><?= htmlspecialchars($tr['user_nama']); ?></td>
                                    <td>Rp <?= formatRupiah($tr['total'] ?? 0); ?></td>
                                    <td>
                                        <span class="status-badge status-<?= strtolower($tr['status']); ?>">
                                            <?= $tr['status']; ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                    <a href="transaksi.php" class="view-all">
                        <i class="fas fa-arrow-right"></i> Lihat Semua Transaksi
                    </a>
                <?php else: ?>
                    <div class="empty-top">
                        <i class="fas fa-inbox" style="font-size: 2rem; margin-bottom: 0.5rem; display: block;"></i>
                        <p>Belum ada transaksi</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- ========== FOOTER ELEGAN ========== -->
<footer class="footer">
    <div class="footer-top">
        <div class="footer-section">
            <h4><i class="fas fa-book-open"></i> BookStore Admin</h4>
            <p>Panel administrator untuk mengelola toko buku online.</p>
            <p><i class="fas fa-map-marker-alt"></i> Jakarta, Indonesia</p>
            <p><i class="fas fa-envelope"></i> admin@bookstore.com</p>
            <p><i class="fas fa-phone"></i> (021) 1234-5678</p>
        </div>

        <div class="footer-section">
            <h4>Menu</h4>
            <ul>
                <li><a href="index.php"><i class="fas fa-chevron-right"></i> Dashboard</a></li>
                <li><a href="stok.php"><i class="fas fa-chevron-right"></i> Manajemen Stok</a></li>
                <li><a href="transaksi.php"><i class="fas fa-chevron-right"></i> Transaksi</a></li>
                <li><a href="list_user.php"><i class="fas fa-chevron-right"></i> User</a></li>
                <li><a href="chat_user.php"><i class="fas fa-chevron-right"></i> Pesan Customer</a></li>
            </ul>
        </div>

        <div class="footer-section">
            <h4>Informasi</h4>
            <ul>
                <li><a href="#"><i class="fas fa-chevron-right"></i> Tentang Kami</a></li>
                <li><a href="#"><i class="fas fa-chevron-right"></i> Kebijakan Privasi</a></li>
                <li><a href="#"><i class="fas fa-chevron-right"></i> Syarat & Ketentuan</a></li>
            </ul>
        </div>

        <div class="footer-section">
            <h4>Ikuti Kami</h4>
            <p>Dapatkan info terbaru</p>
            <div class="social-links">
                <a href="#"><i class="fab fa-facebook-f"></i></a>
                <a href="#"><i class="fab fa-twitter"></i></a>
                <a href="#"><i class="fab fa-instagram"></i></a>
            </div>
        </div>
    </div>
    <div class="footer-bottom">
        <div class="footer-brand-bottom">
            <div class="logo-icon"><i class="fas fa-book-open"></i></div>
            <span style="font-family:'Playfair Display',serif;font-weight:600;">BookStore Admin</span>
        </div>
        <p>&copy; <?= date('Y'); ?> BookStore. All rights reserved.</p>
    </div>
</footer>

<script>
    // Scroll effect navbar
    window.addEventListener("scroll", function () {
        const navbar = document.querySelector(".navbar");
        if (window.scrollY > 60) {
            navbar.classList.add("scrolled");
        } else {
            navbar.classList.remove("scrolled");
        }
    });
</script>

</body>
</html>