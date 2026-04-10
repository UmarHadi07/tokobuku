<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

require_once __DIR__ . '/config/koneksi.php';

/* ======================
   WAJIB LOGIN
====================== */
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION['user']['id'];
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// Hitung cart count untuk badge
$cartCount = 0;
if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $qty) {
        $cartCount += (int)$qty;
    }
}

// ambil transaksi
$qTransaksi = mysqli_query(
    $koneksi,
    "SELECT * FROM transaksi
     WHERE id = $id AND user_id = $user_id"
);

$transaksi = mysqli_fetch_assoc($qTransaksi);

if (!$transaksi) {
    die("Pesanan tidak ditemukan");
}

// ambil detail transaksi
$qDetail = mysqli_query(
    $koneksi,
    "SELECT td.*, b.judul, b.gambar
     FROM transaksi_detail td
     JOIN buku b ON td.buku_id = b.id
     WHERE td.transaksi_id = $id"
);

// Fungsi untuk mendapatkan path gambar
function getImagePath($gambar) {
    if (empty($gambar)) {
        return 'uploads/default.jpg';
    }
    $uploadPath = __DIR__ . '/uploads/' . $gambar;
    if (file_exists($uploadPath)) {
        return 'uploads/' . $gambar;
    }
    return 'uploads/default.jpg';
}

/* ======================
   STATUS PROGRESS
====================== */
$status = strtolower($transaksi['status'] ?? 'menunggu konfirmasi');

$step1 = $step2 = $step3 = $step4 = '';

if($status == 'menunggu konfirmasi') {
    $step1 = 'active';
} elseif($status == 'diproses'){ 
    $step1 = 'done'; 
    $step2 = 'active';
} elseif($status == 'dikirim'){ 
    $step1 = 'done'; 
    $step2 = 'done'; 
    $step3 = 'active';
} elseif($status == 'selesai'){ 
    $step1 = 'done'; 
    $step2 = 'done'; 
    $step3 = 'done'; 
    $step4 = 'active';
}

// Hitung persentase progress untuk fill bar
$progressPercentage = 0;
if($status == 'menunggu konfirmasi') $progressPercentage = 10;
elseif($status == 'diproses') $progressPercentage = 35;
elseif($status == 'dikirim') $progressPercentage = 70;
elseif($status == 'selesai') $progressPercentage = 100;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pesanan #<?= $transaksi['id']; ?> | BookStore</title>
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

        /* ========== NAVBAR SAMA DENGAN HALAMAN LAIN ========== */
        .navbar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(12px);
            padding: 0 8%;
            height: 72px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 1000;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
        }

        .navbar.scrolled {
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
        }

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
        }

        .logo-icon {
            width: 32px;
            height: 32px;
            background: #2c3e50;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 16px;
        }

        .logo span {
            font-family: 'Playfair Display', serif;
            font-size: 1.4rem;
            font-weight: 600;
            background: linear-gradient(135deg, #2c3e50 0%, #1a252f 100%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .nav-menu {
            display: flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            color: #4a5568;
            font-size: 0.9rem;
            font-weight: 500;
            padding: 8px 16px;
            border-radius: 40px;
            transition: all 0.3s ease;
        }

        .nav-menu:hover {
            background: #f1f5f9;
            color: #1a252f;
        }

        .nav-menu.active {
            background: #2c3e50;
            color: white;
        }

        .cart-badge {
            background: #2c3e50;
            color: white;
            font-size: 0.7rem;
            font-weight: 600;
            padding: 2px 6px;
            border-radius: 20px;
            margin-left: 4px;
        }

        .user-badge {
            display: flex;
            align-items: center;
            gap: 8px;
            background: #f1f5f9;
            padding: 6px 14px;
            border-radius: 40px;
            font-size: 0.85rem;
            font-weight: 500;
            color: #2c3e50;
        }

        .nav-center {
            flex: 1;
            max-width: 400px;
            margin: 0 2rem;
        }

        .search-form input {
            width: 100%;
            padding: 10px 18px;
            border: 1.5px solid #e2e8f0;
            border-radius: 40px;
            font-size: 0.85rem;
            font-family: 'Inter', sans-serif;
            background: white;
            transition: all 0.2s ease;
        }

        .search-form input:focus {
            outline: none;
            border-color: #2c3e50;
            box-shadow: 0 0 0 3px rgba(44, 62, 80, 0.1);
        }

        .nav-right {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-daftar-pro {
            background: #2c3e50;
            color: white !important;
        }

        .btn-daftar-pro:hover {
            background: #1a252f;
            transform: translateY(-1px);
        }

        /* ========== CONTAINER ========== */
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem 5%;
            flex: 1;
        }

        /* ========== PAGE HEADER ========== */
        .page-header {
            margin-bottom: 2rem;
        }

        .page-header h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.6rem;
            font-weight: 600;
            color: #1a252f;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .page-header p {
            color: #64748b;
            font-size: 0.85rem;
        }

        /* ========== ORDER INFO CARD ========== */
        .info-card {
            background: white;
            border-radius: 24px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            border: 1px solid #eef2f6;
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1.5rem;
        }

        .info-item {
            flex: 1;
        }

        .info-label {
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #94a3b8;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .info-value {
            font-size: 0.95rem;
            font-weight: 600;
            color: #1a252f;
        }

        .status-badge {
            display: inline-block;
            padding: 5px 14px;
            border-radius: 30px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .status-menunggu-konfirmasi {
            background: #fef3c7;
            color: #d97706;
        }

        .status-diproses {
            background: #dbeafe;
            color: #2563eb;
        }

        .status-dikirim {
            background: #c7d2fe;
            color: #4338ca;
        }

        .status-selesai {
            background: #d1fae5;
            color: #059669;
        }

        /* ========== PROGRESS BAR - ELEGAN ========== */
        .progress-container {
            background: white;
            border-radius: 24px;
            padding: 2rem;
            margin-bottom: 2rem;
            border: 1px solid #eef2f6;
        }

        .progress-steps {
            display: flex;
            justify-content: space-between;
            position: relative;
        }

        .progress-steps::before {
            content: '';
            position: absolute;
            top: 28px;
            left: 0;
            right: 0;
            height: 3px;
            background: #e2e8f0;
            border-radius: 3px;
            z-index: 1;
        }

        .progress-fill {
            position: absolute;
            top: 28px;
            left: 0;
            height: 3px;
            background: linear-gradient(90deg, #059669, #34d399);
            border-radius: 3px;
            z-index: 2;
            transition: width 0.5s ease;
        }

        .step {
            flex: 1;
            text-align: center;
            position: relative;
            z-index: 3;
        }

        .step-circle {
            width: 56px;
            height: 56px;
            background: white;
            border: 2px solid #e2e8f0;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 12px;
            font-size: 1.2rem;
            color: #94a3b8;
            transition: all 0.3s ease;
            background: white;
        }

        .step-title {
            font-size: 0.75rem;
            font-weight: 600;
            color: #64748b;
            margin-bottom: 4px;
        }

        .step-desc {
            font-size: 0.65rem;
            color: #94a3b8;
        }

        /* Active Step */
        .step.active .step-circle {
            background: #2c3e50;
            border-color: #2c3e50;
            color: white;
            box-shadow: 0 0 0 4px rgba(44, 62, 80, 0.15);
        }

        .step.active .step-title {
            color: #2c3e50;
        }

        .step.active .step-desc {
            color: #2c3e50;
        }

        /* Done Step */
        .step.done .step-circle {
            background: #059669;
            border-color: #059669;
            color: white;
            box-shadow: 0 0 0 4px rgba(5, 150, 105, 0.15);
        }

        .step.done .step-title {
            color: #059669;
        }

        .step.done .step-desc {
            color: #059669;
        }

        /* ========== ESTIMATION BOX ========== */
        .estimation-box {
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            border-radius: 20px;
            padding: 1rem 1.5rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 14px;
            border: 1px solid #bae6fd;
        }

        .estimation-box i {
            font-size: 1.5rem;
            color: #0284c7;
        }

        .estimation-box p {
            color: #0369a1;
            font-size: 0.85rem;
        }

        /* ========== PRODUCT TABLE ========== */
        .section-title {
            font-size: 1rem;
            font-weight: 600;
            color: #1a252f;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .product-table {
            width: 100%;
            background: white;
            border-radius: 20px;
            border-collapse: collapse;
            overflow: hidden;
            border: 1px solid #eef2f6;
            margin-bottom: 1.5rem;
        }

        .product-table th {
            background: #f8fafc;
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: #1a252f;
            font-size: 0.8rem;
            border-bottom: 1px solid #eef2f6;
        }

        .product-table td {
            padding: 1rem;
            border-bottom: 1px solid #eef2f6;
            font-size: 0.85rem;
            vertical-align: middle;
        }

        .product-table tr:last-child td {
            border-bottom: none;
        }

        .product-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .product-img {
            width: 50px;
            height: 65px;
            border-radius: 10px;
            object-fit: cover;
            background: #f1f5f9;
        }

        .product-title {
            font-weight: 600;
            color: #1a252f;
        }

        /* Total Summary */
        .total-summary {
            background: white;
            border-radius: 20px;
            padding: 1.2rem 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border: 1px solid #eef2f6;
            margin-bottom: 1.5rem;
        }

        .total-summary span {
            font-size: 0.9rem;
            color: #64748b;
        }

        .total-summary strong {
            font-size: 1.4rem;
            font-weight: 700;
            color: #2c3e50;
        }

        /* Rating Box */
        .rating-box {
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            border-radius: 20px;
            padding: 1.2rem 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1rem;
            border: 1px solid #fcd34d;
        }

        .rating-box p {
            font-size: 0.85rem;
            color: #92400e;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .btn-rating {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #f59e0b;
            color: white;
            padding: 8px 20px;
            border-radius: 40px;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.8rem;
            transition: all 0.3s ease;
        }

        .btn-rating:hover {
            background: #d97706;
            transform: translateY(-2px);
        }

        /* Back Button */
        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: transparent;
            color: #64748b;
            padding: 10px 20px;
            border-radius: 40px;
            text-decoration: none;
            font-size: 0.8rem;
            font-weight: 500;
            transition: all 0.2s ease;
            margin-top: 1rem;
            border: 1px solid #e2e8f0;
        }

        .btn-back:hover {
            background: #f1f5f9;
            color: #2c3e50;
            gap: 12px;
        }

        /* ========== FOOTER SAMA DENGAN HALAMAN LAIN ========== */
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

            .nav-center {
                order: 3;
                width: 100%;
                max-width: none;
                margin: 0;
            }
        }

        @media (max-width: 768px) {
            .container {
                padding: 1rem;
            }

            .progress-steps {
                flex-direction: column;
                gap: 1rem;
            }

            .progress-steps::before,
            .progress-fill {
                display: none;
            }

            .step {
                display: flex;
                align-items: center;
                gap: 1rem;
                text-align: left;
            }

            .step-circle {
                width: 45px;
                height: 45px;
                margin: 0;
                font-size: 1rem;
            }

            .step-content {
                flex: 1;
            }

            .info-card {
                flex-direction: column;
                gap: 1rem;
            }

            .product-table th:nth-child(2),
            .product-table td:nth-child(2) {
                display: none;
            }

            .product-info {
                flex-direction: column;
                text-align: center;
            }

            .total-summary {
                flex-direction: column;
                gap: 0.5rem;
                text-align: center;
            }

            .rating-box {
                flex-direction: column;
                text-align: center;
            }

            .footer-top {
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            }
        }

        @media (max-width: 600px) {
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
        }
    </style>
</head>
<body>

<!-- ========== NAVBAR SAMA DENGAN HALAMAN LAIN ========== -->
<nav class="navbar">
    <div class="nav-left">
        <a href="index.php" class="logo">
            <div class="logo-icon"><i class="fas fa-book-open"></i></div>
            <span>BookStore</span>
        </a>
        <a href="buku.php" class="nav-menu">
            <i class="fas fa-book"></i>
            <span>Buku</span>
        </a>
    </div>

    <div class="nav-center">
        <form action="buku.php" method="get" class="search-form">
            <input type="text" name="q" placeholder="Cari judul buku atau penulis..." value="">
        </form>
    </div>

    <div class="nav-right">
        <a href="cart.php" class="nav-menu">
            <i class="fas fa-shopping-cart"></i>
            <span>Keranjang</span>
            <?php if ($cartCount > 0): ?>
                <span class="cart-badge"><?= $cartCount; ?></span>
            <?php endif; ?>
        </a>

        <?php if (isset($_SESSION['user'])): ?>
            <a href="riwayat.php" class="nav-menu active">
                <i class="fas fa-history"></i>
                <span>Riwayat</span>
            </a>
            <div class="user-badge">
                <i class="fas fa-user-circle"></i>
                <span><?= htmlspecialchars($_SESSION['user']['nama']); ?></span>
            </div>
            <a href="logout.php" class="nav-menu" onclick="return confirm('Yakin ingin logout?')">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        <?php else: ?>
            <a href="login.php" class="nav-menu">
                <i class="fas fa-lock"></i>
                <span>Masuk</span>
            </a>
            <a href="register.php" class="nav-menu btn-daftar-pro">
                <i class="fas fa-user-plus"></i>
                <span>Daftar</span>
            </a>
        <?php endif; ?>
    </div>
</nav>

<!-- ========== MAIN CONTENT ========== -->
<section class="container">
    <div class="page-header">
        <h2>
            <i class="fas fa-receipt"></i> 
            Detail Pesanan
            <span style="font-size: 1rem; color: #64748b;">#<?= $transaksi['id']; ?></span>
        </h2>
        <p>Informasi lengkap pesanan Anda</p>
    </div>

    <!-- Info Card -->
    <div class="info-card">
        <div class="info-item">
            <div class="info-label">
                <i class="fas fa-calendar-alt"></i> TANGGAL PEMESANAN
            </div>
            <div class="info-value">
                <?= date('d F Y H:i', strtotime($transaksi['created_at'])); ?>
            </div>
        </div>
        <div class="info-item">
            <div class="info-label">
                <i class="fas fa-credit-card"></i> METODE PEMBAYARAN
            </div>
            <div class="info-value">
                <?= strtoupper($transaksi['payment_method'] ?? 'COD'); ?>
            </div>
        </div>
        <div class="info-item">
            <div class="info-label">
                <i class="fas fa-tag"></i> STATUS PESANAN
            </div>
            <div class="info-value">
                <span class="status-badge status-<?= strtolower(str_replace(' ', '-', $transaksi['status'])); ?>">
                    <?= htmlspecialchars($transaksi['status']); ?>
                </span>
            </div>
        </div>
    </div>

    <!-- Progress Bar -->
    <div class="progress-container">
        <div class="progress-steps" id="progressSteps">
            <div class="step <?= $step1 ?>">
                <div class="step-circle">
                    <i class="fas fa-receipt"></i>
                </div>
                <div class="step-content">
                    <div class="step-title">Menunggu Konfirmasi</div>
                    <div class="step-desc">Pembayaran diverifikasi</div>
                </div>
            </div>
            <div class="step <?= $step2 ?>">
                <div class="step-circle">
                    <i class="fas fa-cogs"></i>
                </div>
                <div class="step-content">
                    <div class="step-title">Diproses</div>
                    <div class="step-desc">Pesanan disiapkan</div>
                </div>
            </div>
            <div class="step <?= $step3 ?>">
                <div class="step-circle">
                    <i class="fas fa-truck"></i>
                </div>
                <div class="step-content">
                    <div class="step-title">Dikirim</div>
                    <div class="step-desc">Dalam perjalanan</div>
                </div>
            </div>
            <div class="step <?= $step4 ?>">
                <div class="step-circle">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="step-content">
                    <div class="step-title">Selesai</div>
                    <div class="step-desc">Pesanan diterima</div>
                </div>
            </div>
            <div class="progress-fill" id="progressFill" style="width: <?= $progressPercentage; ?>%;"></div>
        </div>
    </div>

    <!-- Estimasi Pengiriman -->
    <?php if($status == 'dikirim'): ?>
    <div class="estimation-box">
        <i class="fas fa-box"></i>
        <p><strong>📦 Estimasi tiba:</strong> 2–4 hari kerja sejak pesanan dikirim</p>
    </div>
    <?php endif; ?>

    <!-- Produk yang Dibeli -->
    <div class="section-title">
        <i class="fas fa-box-open"></i>
        Produk yang Dibeli
    </div>

    <table class="product-table">
        <thead>
            <tr>
                <th>Buku</th>
                <th>Harga</th>
                <th>Jumlah</th>
                <th>Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $totalItems = 0;
            mysqli_data_seek($qDetail, 0);
            while ($row = mysqli_fetch_assoc($qDetail)): 
                $totalItems += $row['qty'];
            ?>
            <tr>
                <td>
                    <div class="product-info">
                        <img src="<?= getImagePath($row['gambar']); ?>" 
                             class="product-img" 
                             alt="<?= htmlspecialchars($row['judul']); ?>"
                             onerror="this.src='uploads/default.jpg'">
                        <span class="product-title"><?= htmlspecialchars($row['judul']); ?></span>
                    </div>
                </td>
                <td>Rp <?= number_format($row['harga'],0,',','.'); ?></td>
                <td><?= $row['qty']; ?>x</td>
                <td>Rp <?= number_format($row['subtotal'],0,',','.'); ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>

    <!-- Total -->
    <div class="total-summary">
        <span>Total Pesanan (<?= $totalItems; ?> produk)</span>
        <strong>Rp <?= number_format($transaksi['total'],0,',','.'); ?></strong>
    </div>

    <!-- Rating Box -->
    <?php if($status == 'selesai'): ?>
    <div class="rating-box">
        <p>
            <i class="fas fa-star" style="color: #f59e0b;"></i>
            Pesanan sudah selesai. Berikan rating untuk buku yang Anda beli!
        </p>
        <a href="rating.php?id=<?= $transaksi['id'] ?>" class="btn-rating">
            <i class="fas fa-star"></i> Beri Rating Sekarang
        </a>
    </div>
    <?php endif; ?>

    <!-- Back Button -->
    <a href="riwayat.php" class="btn-back">
        <i class="fas fa-arrow-left"></i> Kembali ke Riwayat Pesanan
    </a>
</section>

<!-- ========== FOOTER SAMA DENGAN HALAMAN LAIN ========== -->
<footer class="footer">
    <div class="footer-top">
        <div class="footer-section">
            <h4><i class="fas fa-book-open"></i> BookStore</h4>
            <p>Toko buku online terpercaya yang menyediakan berbagai koleksi buku berkualitas dari penulis terbaik.</p>
            <p><i class="fas fa-map-marker-alt"></i> Jakarta, Indonesia</p>
            <p><i class="fas fa-envelope"></i> info@bookstore.com</p>
            <p><i class="fas fa-phone"></i> (021) 1234-5678</p>
        </div>

        <div class="footer-section">
            <h4>Informasi</h4>
            <ul>
                <li><a href="#"><i class="fas fa-chevron-right"></i> Tentang Kami</a></li>
                <li><a href="#"><i class="fas fa-chevron-right"></i> Kebijakan Privasi</a></li>
                <li><a href="#"><i class="fas fa-chevron-right"></i> Syarat & Ketentuan</a></li>
                <li><a href="#"><i class="fas fa-chevron-right"></i> Pengiriman & Pengembalian</a></li>
                <li><a href="#"><i class="fas fa-chevron-right"></i> FAQ</a></li>
            </ul>
        </div>

        <div class="footer-section">
            <h4>Kategori Populer</h4>
            <ul>
                <li><a href="buku.php?kategori=Fiksi"><i class="fas fa-chevron-right"></i> Fiksi & Novel</a></li>
                <li><a href="buku.php?kategori=Bisnis"><i class="fas fa-chevron-right"></i> Bisnis & Ekonomi</a></li>
                <li><a href="buku.php?kategori=Pengembangan Diri"><i class="fas fa-chevron-right"></i> Pengembangan Diri</a></li>
                <li><a href="buku.php?kategori=Teknologi"><i class="fas fa-chevron-right"></i> Teknologi</a></li>
            </ul>
        </div>

        <div class="footer-section">
            <h4>Ikuti Kami</h4>
            <p>Dapatkan info promo dan diskon terbaru</p>
            <div class="social-links">
                <a href="#"><i class="fab fa-facebook-f"></i></a>
                <a href="#"><i class="fab fa-twitter"></i></a>
                <a href="#"><i class="fab fa-instagram"></i></a>
                <a href="#"><i class="fab fa-youtube"></i></a>
                <a href="#"><i class="fab fa-tiktok"></i></a>
            </div>
            <p style="margin-top: 1rem;"><i class="fas fa-credit-card"></i> Pembayaran Aman & Terpercaya</p>
        </div>
    </div>
    <div class="footer-bottom">
        <div class="footer-brand-bottom">
            <div class="logo-icon"><i class="fas fa-book-open"></i></div>
            <span style="font-family: 'Playfair Display', serif; font-weight: 600;">BookStore</span>
        </div>
        <p>&copy; <?= date('Y'); ?> BookStore. All rights reserved. | Temukan buku favoritmu bersama kami</p>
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