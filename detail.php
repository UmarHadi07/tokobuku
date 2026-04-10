<?php 
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/koneksi.php';

// Fungsi helper untuk format rupiah
function formatRupiah($number) {
    if ($number === null || $number === '') {
        return '0';
    }
    return number_format((float)$number, 0, ',', '.');
}

// Fungsi untuk mendapatkan path gambar - DIPERBAIKI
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

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$q = mysqli_query($koneksi, "SELECT * FROM buku WHERE id = $id");
$buku = mysqli_fetch_assoc($q);

if (!$buku) {
    die("Buku tidak ditemukan");
}

/* ================== HITUNG KERANJANG ================== */
$cartCount = 0;
$cartTotal = 0;

if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $id_cart => $qty) {
        $id_cart = (int)$id_cart;
        $qty = (int)$qty;
        $cartCount += $qty;
        
        $q_harga = mysqli_query($koneksi, "SELECT harga FROM buku WHERE id = $id_cart");
        if ($q_harga && $row = mysqli_fetch_assoc($q_harga)) {
            $cartTotal += ($row['harga'] ?? 0) * $qty;
        }
    }
}

/* ================== DATA RATING ================== */
$qr = mysqli_query($koneksi, "SELECT AVG(rating) as rata, COUNT(*) as total FROM rating WHERE id_buku = " . $buku['id']);
$dr = mysqli_fetch_assoc($qr);
$rata_rating  = $dr['rata'] ? round($dr['rata'], 1) : 0;
$total_rating = $dr['total'];

/* ====== CEK APAKAH USER SUDAH BELI BUKU ====== */
$boleh_rating = false;
if(isset($_SESSION['user'])){
    $uid = $_SESSION['user']['id'];
    $cekBeli = mysqli_query($koneksi, "
        SELECT td.id
        FROM transaksi_detail td
        JOIN transaksi t ON td.transaksi_id = t.id
        WHERE t.user_id = '$uid'
        AND td.buku_id = '" . $buku['id'] . "'
        AND t.status IN ('Selesai', 'Dikirim', 'Diproses')
    ");
    if($cekBeli && mysqli_num_rows($cekBeli) > 0){
        $boleh_rating = true;
    }
}

/* ====== CEK APAKAH USER SUDAH MEMBERI RATING ====== */
$sudah_rating = false;
if(isset($_SESSION['user'])){
    $uid = $_SESSION['user']['id'];
    $cekRating = mysqli_query($koneksi, "SELECT id FROM rating WHERE id_buku = '" . $buku['id'] . "' AND user_id = '$uid'");
    if($cekRating && mysqli_num_rows($cekRating) > 0){
        $sudah_rating = true;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($buku['judul']); ?> | BookStore</title>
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

        /* ========== CONTAINER ========== */
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem 5%;
            flex: 1;
        }

        /* ========== BOOK DETAIL - ELEGAN & MINIMALIS ========== */
        .buku-detail {
            display: grid;
            grid-template-columns: 320px 1fr;
            gap: 3rem;
            background: white;
            border-radius: 28px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.06);
            border: 1px solid #eef2f6;
        }

        /* Cover Section */
        .cover-section {
            background: linear-gradient(145deg, #f8fafc 0%, #f1f5f9 100%);
            padding: 2rem 1.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            border-right: 1px solid #eef2f6;
        }

        .cover-wrapper {
            width: 100%;
            max-width: 260px;
            margin: 0 auto;
        }

        .cover-wrapper img {
            width: 100%;
            height: auto;
            border-radius: 16px;
            box-shadow: 0 20px 35px -12px rgba(0, 0, 0, 0.2);
            transition: transform 0.3s ease;
        }

        .cover-wrapper img:hover {
            transform: scale(1.02);
        }

        /* Info Section */
        .info-section {
            padding: 2rem 2rem 2rem 0;
        }

        /* Breadcrumb */
        .breadcrumb {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 1.5rem;
            font-size: 0.8rem;
            color: #94a3b8;
        }

        .breadcrumb a {
            color: #64748b;
            text-decoration: none;
            transition: color 0.2s;
        }

        .breadcrumb a:hover {
            color: #2c3e50;
        }

        .breadcrumb i {
            font-size: 0.7rem;
            color: #cbd5e1;
        }

        /* Title */
        .book-title {
            font-family: 'Playfair Display', serif;
            font-size: 2.2rem;
            font-weight: 600;
            color: #1a252f;
            line-height: 1.3;
            margin-bottom: 0.75rem;
        }

        /* Author */
        .book-author {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 1rem;
            color: #64748b;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #eef2f6;
        }

        .book-author i {
            color: #94a3b8;
            font-size: 0.9rem;
        }

        /* Meta Info Grid */
        .meta-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .meta-icon {
            width: 36px;
            height: 36px;
            background: #f1f5f9;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #2c3e50;
            font-size: 1rem;
        }

        .meta-text {
            flex: 1;
        }

        .meta-label {
            font-size: 0.7rem;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .meta-value {
            font-size: 0.85rem;
            font-weight: 500;
            color: #1a252f;
        }

        /* Price */
        .price-section {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            border-radius: 20px;
            padding: 1.2rem 1.5rem;
            margin-bottom: 1.5rem;
        }

        .price-label {
            font-size: 0.75rem;
            color: #64748b;
            margin-bottom: 0.25rem;
        }

        .price-value {
            font-size: 2rem;
            font-weight: 700;
            color: #2c3e50;
        }

        .price-value small {
            font-size: 0.8rem;
            font-weight: normal;
            color: #94a3b8;
        }

        /* Description */
        .description-section {
            margin-bottom: 1.5rem;
        }

        .description-section h4 {
            font-size: 0.9rem;
            font-weight: 600;
            color: #1a252f;
            margin-bottom: 0.75rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .description-section p {
            font-size: 0.85rem;
            line-height: 1.7;
            color: #475569;
        }

        /* Rating Section */
        .rating-section {
            background: #f8fafc;
            border-radius: 20px;
            padding: 1.2rem 1.5rem;
            margin-bottom: 1.5rem;
        }

        .rating-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1rem;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        .rating-stars {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .stars {
            display: flex;
            gap: 3px;
        }

        .stars i {
            font-size: 1rem;
            color: #f5b301;
        }

        .stars i.far {
            color: #cbd5e1;
        }

        .rating-score {
            font-weight: 700;
            font-size: 1.1rem;
            color: #1a252f;
        }

        .rating-count {
            font-size: 0.75rem;
            color: #94a3b8;
        }

        .rating-form {
            display: flex;
            align-items: center;
            gap: 1rem;
            flex-wrap: wrap;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid #e2e8f0;
        }

        .rating-input {
            display: flex;
            flex-direction: row-reverse;
            gap: 0.25rem;
        }

        .rating-input input {
            display: none;
        }

        .rating-input label {
            font-size: 1.5rem;
            color: #cbd5e1;
            cursor: pointer;
            transition: color 0.2s;
        }

        .rating-input input:checked ~ label,
        .rating-input label:hover,
        .rating-input label:hover ~ label {
            color: #f5b301;
        }

        .btn-rating {
            background: #2c3e50;
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 40px;
            font-size: 0.75rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s ease;
            font-family: 'Inter', sans-serif;
        }

        .btn-rating:hover {
            background: #1a252f;
            transform: translateY(-1px);
        }

        .rating-message {
            font-size: 0.8rem;
            color: #64748b;
            font-style: italic;
        }

        .rating-message a {
            color: #2c3e50;
            text-decoration: none;
            font-weight: 500;
        }

        .rating-message a:hover {
            text-decoration: underline;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .btn-add-cart {
            flex: 1;
            background: #2c3e50;
            color: white;
            text-decoration: none;
            text-align: center;
            padding: 12px 24px;
            border-radius: 40px;
            font-size: 0.9rem;
            font-weight: 600;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-add-cart:hover {
            background: #1a252f;
            transform: translateY(-2px);
        }

        .btn-back {
            background: transparent;
            color: #64748b;
            text-decoration: none;
            padding: 12px 20px;
            border-radius: 40px;
            font-size: 0.85rem;
            font-weight: 500;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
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
            
            .buku-detail {
                grid-template-columns: 1fr;
                gap: 0;
            }
            
            .cover-section {
                border-right: none;
                border-bottom: 1px solid #eef2f6;
                padding: 2rem;
            }
            
            .info-section {
                padding: 2rem;
            }
            
            .book-title {
                font-size: 1.8rem;
            }
            
            .price-value {
                font-size: 1.6rem;
            }
        }

        @media (max-width: 600px) {
            .container {
                padding: 1rem;
            }
            
            .info-section {
                padding: 1.5rem;
            }
            
            .meta-grid {
                grid-template-columns: 1fr;
            }
            
            .action-buttons {
                flex-direction: column;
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
            <a href="riwayat.php" class="nav-menu">
                <i class="fas fa-history"></i>
                <span>Riwayat</span>
            </a>
            <div class="user-badge">
                <i class="fas fa-user-circle"></i>
                <span><?= htmlspecialchars($_SESSION['user']['nama']); ?></span>
            </div>
            <a href="logout.php" class="nav-menu">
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

<!-- ========== BOOK DETAIL ========== -->
<section class="container">
    <div class="buku-detail">
        <!-- Cover Section -->
        <div class="cover-section">
            <div class="cover-wrapper">
                <img src="<?= getImagePath($buku['gambar']); ?>" 
                     alt="<?= htmlspecialchars($buku['judul']); ?>" 
                     onerror="this.src='uploads/default.jpg'">
            </div>
        </div>

        <!-- Info Section -->
        <div class="info-section">
            <!-- Breadcrumb -->
            <div class="breadcrumb">
                <a href="index.php">Beranda</a>
                <i class="fas fa-chevron-right"></i>
                <a href="buku.php">Buku</a>
                <i class="fas fa-chevron-right"></i>
                <span style="color: #2c3e50;"><?= htmlspecialchars($buku['judul']); ?></span>
            </div>

            <!-- Title -->
            <h1 class="book-title"><?= htmlspecialchars($buku['judul']); ?></h1>

            <!-- Author -->
            <div class="book-author">
                <i class="fas fa-user-pen"></i>
                <span><?= htmlspecialchars($buku['penulis']); ?></span>
            </div>

            <!-- Meta Info Grid -->
            <div class="meta-grid">
                <div class="meta-item">
                    <div class="meta-icon"><i class="fas fa-tag"></i></div>
                    <div class="meta-text">
                        <div class="meta-label">Kategori</div>
                        <div class="meta-value"><?= htmlspecialchars($buku['kategori'] ?? 'Umum'); ?></div>
                    </div>
                </div>
                <div class="meta-item">
                    <div class="meta-icon"><i class="fas fa-building"></i></div>
                    <div class="meta-text">
                        <div class="meta-label">Penerbit</div>
                        <div class="meta-value"><?= htmlspecialchars($buku['penerbit'] ?? 'Tidak tersedia'); ?></div>
                    </div>
                </div>
                <div class="meta-item">
                    <div class="meta-icon"><i class="fas fa-calendar"></i></div>
                    <div class="meta-text">
                        <div class="meta-label">Tahun Terbit</div>
                        <div class="meta-value"><?= $buku['tahun'] ?? '-'; ?></div>
                    </div>
                </div>
                <div class="meta-item">
                    <div class="meta-icon"><i class="fas fa-boxes"></i></div>
                    <div class="meta-text">
                        <div class="meta-label">Stok</div>
                        <div class="meta-value">
                            <?php if ($buku['stok'] > 0): ?>
                                <span style="color: #059669;"><?= $buku['stok']; ?> tersedia</span>
                            <?php else: ?>
                                <span style="color: #dc2626;">Stok Habis</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Price Section -->
            <div class="price-section">
                <div class="price-label">Harga Buku</div>
                <div class="price-value">
                    <?php 
                        $harga = $buku['harga'] ?? null;
                        if ($harga === null || $harga === '' || $harga == 0): 
                            echo '<span style="font-size: 1rem; color: #94a3b8;">Harga belum tersedia</span>';
                        else: 
                            echo 'Rp ' . formatRupiah($harga) . '<small> / eksemplar</small>';
                        endif; 
                    ?>
                </div>
            </div>

            <!-- Description -->
            <?php if(isset($buku['deskripsi']) && $buku['deskripsi'] != ''): ?>
            <div class="description-section">
                <h4><i class="fas fa-book-open"></i> Deskripsi Buku</h4>
                <p><?= nl2br(htmlspecialchars($buku['deskripsi'])); ?></p>
            </div>
            <?php endif; ?>

            <!-- Rating Section -->
            <div class="rating-section">
                <div class="rating-header">
                    <div class="rating-stars">
                        <div class="stars">
                            <?php 
                                $full = floor($rata_rating);
                                $half = ($rata_rating - $full) >= 0.5 ? 1 : 0;
                                $empty = 5 - $full - $half;
                                
                                for($i = 1; $i <= $full; $i++) echo '<i class="fas fa-star"></i>';
                                if($half) echo '<i class="fas fa-star-half-alt"></i>';
                                for($i = 1; $i <= $empty; $i++) echo '<i class="far fa-star"></i>';
                            ?>
                        </div>
                        <span class="rating-score"><?= $rata_rating; ?></span>
                        <span class="rating-count">(<?= $total_rating; ?> ulasan)</span>
                    </div>
                </div>

                <?php if(isset($_SESSION['user']) && $boleh_rating): ?>
                    <?php if($sudah_rating): ?>
                        <p class="rating-message">
                            <i class="fas fa-check-circle" style="color: #059669;"></i> 
                            Terima kasih! Anda sudah memberikan rating untuk buku ini.
                        </p>
                    <?php else: ?>
                        <form action="rating.php" method="POST" class="rating-form">
                            <input type="hidden" name="id_buku" value="<?= $buku['id']; ?>">
                            <div class="rating-input">
                                <?php for($i=5; $i>=1; $i--): ?>
                                    <input type="radio" name="rating" value="<?= $i; ?>" id="star<?= $i; ?>" required>
                                    <label for="star<?= $i; ?>"><i class="fas fa-star"></i></label>
                                <?php endfor; ?>
                            </div>
                            <button type="submit" class="btn-rating">
                                <i class="fas fa-paper-plane"></i> Kirim Rating
                            </button>
                        </form>
                    <?php endif; ?>

                <?php elseif(isset($_SESSION['user'])): ?>
                    <p class="rating-message">
                        <i class="fas fa-shopping-bag"></i> 
                        Kamu harus membeli buku ini terlebih dahulu untuk memberi rating.
                    </p>

                <?php else: ?>
                    <p class="rating-message">
                        <i class="fas fa-lock"></i> 
                        <a href="login.php">Login</a> untuk memberi rating pada buku ini.
                    </p>
                <?php endif; ?>
            </div>

            <!-- Action Buttons -->
            <div class="action-buttons">
                <?php if ($buku['stok'] > 0): ?>
                    <a href="cart.php?add=<?= $buku['id']; ?>" class="btn-add-cart">
                        <i class="fas fa-shopping-cart"></i> Tambah ke Keranjang
                    </a>
                <?php else: ?>
                    <button class="btn-add-cart" style="background: #94a3b8; cursor: not-allowed;" disabled>
                        <i class="fas fa-times-circle"></i> Stok Habis
                    </button>
                <?php endif; ?>
                <a href="javascript:history.back()" class="btn-back">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
            </div>
        </div>
    </div>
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