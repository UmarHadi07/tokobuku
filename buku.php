<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/koneksi.php';

if (!isset($koneksi)) {
    die("Koneksi database tidak ditemukan");
}

session_start();

// Fungsi helper untuk format rupiah
function formatRupiah($number) {
    if ($number === null || $number === '') {
        return '0';
    }
    return number_format((float)$number, 0, ',', '.');
}

// Fungsi untuk mendapatkan path gambar - DIPERBAIKI
function getImagePath($gambar) {
    // Jika gambar kosong, return default
    if (empty($gambar)) {
        return 'uploads/default.jpg';
    }
    
    // Cek apakah file gambar benar-benar ada di folder uploads
    $uploadPath = __DIR__ . '/uploads/' . $gambar;
    
    if (file_exists($uploadPath)) {
        return 'uploads/' . $gambar;
    }
    
    // Fallback ke default jika gambar tidak ditemukan
    return 'uploads/default.jpg';
}

/* ================= HITUNG KERANJANG ================= */
$cartCount = 0;
$cartTotal = 0;

if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $id => $qty) {
        $id = (int)$id;
        $qty = (int)$qty;
        $cartCount += $qty;
        
        $q = mysqli_query($koneksi, "SELECT harga FROM buku WHERE id=$id");
        if ($q && $row = mysqli_fetch_assoc($q)) {
            $cartTotal += ($row['harga'] ?? 0) * $qty;
        }
    }
}

/* ================= AMBIL FILTER ================= */
$q = isset($_GET['q']) ? mysqli_real_escape_string($koneksi, $_GET['q']) : '';
$kategori = isset($_GET['kategori']) ? mysqli_real_escape_string($koneksi, $_GET['kategori']) : '';

/* ================= QUERY BUKU ================= */
$sql = "SELECT * FROM buku WHERE 1";

if ($q != '') {
    $sql .= " AND (judul LIKE '%$q%' OR penulis LIKE '%$q%')";
}

if ($kategori != '') {
    $sql .= " AND kategori = '$kategori'";
}

$sql .= " ORDER BY judul ASC";
$query = mysqli_query($koneksi, $sql);

if (!$query) {
    die("Query error: " . mysqli_error($koneksi));
}

/* ================= LIST KATEGORI ================= */
$kategoriList = mysqli_query($koneksi, "SELECT DISTINCT kategori FROM buku WHERE kategori IS NOT NULL AND kategori != '' ORDER BY kategori ASC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Semua Buku | BookStore</title>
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

        /* ========== NAVBAR ========== */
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

        /* ========== PAGE HEADER ========== */
        .page-header {
            background: linear-gradient(135deg, #e2e8f0 0%, #cbd5e1 100%);
            padding: 2rem 5%;
            text-align: center;
        }

        .page-header h1 {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            font-weight: 600;
            color: #1a252f;
            margin-bottom: 0.5rem;
        }

        .page-header p {
            color: #475569;
            font-size: 0.9rem;
            margin-bottom: 1.5rem;
        }

        /* Filter Bar - Center */
        .filter-bar {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .dropdown-wrapper {
            position: relative;
            display: inline-block;
        }

        .dropdown-icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 0.85rem;
            z-index: 1;
            pointer-events: none;
            color: #64748b;
        }

        .modern-dropdown {
            appearance: none;
            -webkit-appearance: none;
            background: white;
            border: 1.5px solid #e2e8f0;
            border-radius: 40px;
            padding: 8px 36px 8px 40px;
            font-size: 0.8rem;
            font-family: 'Inter', sans-serif;
            color: #1a252f;
            cursor: pointer;
            transition: all 0.2s ease;
            min-width: 200px;
        }

        .modern-dropdown:hover {
            border-color: #2c3e50;
        }

        .modern-dropdown:focus {
            outline: none;
            border-color: #2c3e50;
            box-shadow: 0 0 0 3px rgba(44, 62, 80, 0.1);
        }

        /* Reset Filter Link */
        .reset-filter {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            color: #2c3e50;
            text-decoration: none;
            font-size: 0.75rem;
            font-weight: 500;
            padding: 6px 14px;
            border-radius: 40px;
            background: white;
            border: 1.5px solid #e2e8f0;
            transition: all 0.2s ease;
        }

        .reset-filter:hover {
            background: #2c3e50;
            color: white;
            border-color: #2c3e50;
        }

        /* ========== CONTAINER ========== */
        .container {
            max-width: 1280px;
            margin: 0 auto;
            padding: 2rem 5%;
            flex: 1;
        }

        /* ========== BOOK GRID - LEBIH KECIL ========== */
        .buku-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(170px, 1fr));
            gap: 1.2rem;
        }

        /* ========== BOOK CARD - LEBIH KOMPAK ========== */
        .buku-card {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            transition: all 0.3s ease;
            position: relative;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            border: 1px solid #e2e8f0;
        }

        .buku-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 20px -8px rgba(0, 0, 0, 0.12);
        }

        .wishlist-btn {
            position: absolute;
            top: 8px;
            right: 8px;
            background: rgba(255, 255, 255, 0.95);
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            font-size: 0.9rem;
            backdrop-filter: blur(4px);
            border: 1px solid #e2e8f0;
            transition: all 0.2s ease;
            z-index: 10;
        }

        .wishlist-btn.active {
            background: #fee;
            border-color: #e74c3c;
        }

        .cover-wrap {
            aspect-ratio: 2/3;
            overflow: hidden;
            background: #f8fafc;
        }

        .cover-wrap img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.4s ease;
        }

        .buku-card:hover .cover-wrap img {
            transform: scale(1.05);
        }

        .buku-info {
            padding: 0.8rem;
        }

        .buku-info h3 {
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 0.2rem;
            color: #1a252f;
            line-height: 1.35;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            min-height: 2.3rem;
        }

        .penulis {
            font-size: 0.65rem;
            color: #64748b;
            margin-bottom: 0.3rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .kategori-label {
            display: inline-block;
            background: #f1f5f9;
            padding: 2px 8px;
            border-radius: 20px;
            font-size: 0.6rem;
            color: #2c3e50;
            margin-bottom: 0.4rem;
        }

        .harga {
            font-size: 0.85rem;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 0.6rem;
        }

        .harga-na {
            font-size: 0.7rem;
            color: #94a3b8;
            font-weight: normal;
        }

        .btn-detail {
            display: inline-block;
            width: 100%;
            text-align: center;
            background: #f1f5f9;
            color: #2c3e50;
            padding: 6px 12px;
            border-radius: 30px;
            text-decoration: none;
            font-size: 0.7rem;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .btn-detail:hover {
            background: #2c3e50;
            color: white;
        }

        /* Empty State */
        .empty-state {
            grid-column: 1/-1;
            text-align: center;
            padding: 3rem;
            background: white;
            border-radius: 20px;
            border: 1px solid #e2e8f0;
        }

        .empty-state p {
            color: #64748b;
            font-size: 0.9rem;
        }

        /* ========== FOOTER ELEGAN ========== */
        .footer {
            background: #1a252f;
            color: #94a3b8;
            margin-top: 3rem;
        }

        .footer-top {
            padding: 2.5rem 8% 1.5rem;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 1.5rem;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .footer-section h4 {
            font-family: 'Playfair Display', serif;
            color: white;
            font-size: 1rem;
            margin-bottom: 1rem;
            position: relative;
            display: inline-block;
        }

        .footer-section h4::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 0;
            width: 35px;
            height: 2px;
            background: #2c3e50;
        }

        .footer-section p {
            font-size: 0.75rem;
            line-height: 1.5;
            margin-bottom: 0.4rem;
        }

        .footer-section ul {
            list-style: none;
        }

        .footer-section ul li {
            margin-bottom: 0.5rem;
        }

        .footer-section ul li a {
            color: #94a3b8;
            text-decoration: none;
            font-size: 0.75rem;
            transition: all 0.2s ease;
        }

        .footer-section ul li a:hover {
            color: white;
            padding-left: 5px;
        }

        .social-links {
            display: flex;
            gap: 12px;
            margin-top: 0.8rem;
        }

        .social-links a {
            width: 32px;
            height: 32px;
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
            padding: 1rem 8%;
            text-align: center;
            font-size: 0.7rem;
        }

        .footer-brand-bottom {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-bottom: 0.5rem;
        }

        .footer-brand-bottom .logo-icon {
            width: 24px;
            height: 24px;
            background: #2c3e50;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 10px;
        }

        /* ========== RESPONSIVE ========== */
        @media (max-width: 900px) {
            .navbar {
                flex-wrap: wrap;
                height: auto;
                padding: 0.8rem 5%;
                gap: 1rem;
            }
            
            .nav-left {
                flex: 1;
            }
            
            .nav-center {
                order: 3;
                width: 100%;
                max-width: none;
                margin: 0;
            }
            
            .nav-right {
                flex-wrap: wrap;
                justify-content: flex-end;
            }
            
            .buku-list {
                grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
                gap: 1rem;
            }
            
            .page-header h1 {
                font-size: 1.5rem;
            }

            .footer-top {
                grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            }
        }

        @media (max-width: 600px) {
            .buku-list {
                grid-template-columns: repeat(2, 1fr);
                gap: 0.8rem;
            }

            .buku-info h3 {
                font-size: 0.75rem;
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

<!-- ========== NAVBAR ========== -->
<nav class="navbar">
    <div class="nav-left">
        <a href="index.php" class="logo">
            <div class="logo-icon"><i class="fas fa-book-open"></i></div>
            <span>BookStore</span>
        </a>
        <a href="buku.php" class="nav-menu active">
            <i class="fas fa-book"></i>
            <span>Buku</span>
        </a>
    </div>

    <div class="nav-center">
        <form action="buku.php" method="get" class="search-form">
            <input type="text" name="q" placeholder="Cari judul buku atau penulis..." value="<?= htmlspecialchars($q); ?>">
            <?php if ($kategori != ''): ?>
                <input type="hidden" name="kategori" value="<?= htmlspecialchars($kategori); ?>">
            <?php endif; ?>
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

<!-- ========== PAGE HEADER ========== -->
<section class="page-header">
    <h1><i class="fas fa-book-open"></i> Koleksi Buku</h1>
    <p>Semua koleksi buku yang tersedia untukmu</p>

    <!-- Filter Kategori - Center -->
    <div class="filter-bar">
        <div class="dropdown-wrapper">
            <span class="dropdown-icon"><i class="fas fa-folder"></i></span>
            <select name="kategori" id="filterKategori" class="modern-dropdown">
                <option value="">Semua Kategori</option>
                <?php
                if ($kategoriList && mysqli_num_rows($kategoriList) > 0):
                    while($k = mysqli_fetch_assoc($kategoriList)): ?>
                        <option value="<?= htmlspecialchars($k['kategori']); ?>" 
                            <?= ($kategori == $k['kategori']) ? 'selected' : ''; ?>>
                            <?= htmlspecialchars($k['kategori']); ?>
                        </option>
                    <?php endwhile; 
                endif; ?>
            </select>
        </div>

        <?php if ($kategori != ''): ?>
            <a href="buku.php<?= $q ? '?q=' . urlencode($q) : ''; ?>" class="reset-filter">
                <i class="fas fa-times"></i> Reset Filter
            </a>
        <?php endif; ?>
    </div>
</section>

<!-- ========== BOOK LIST ========== -->
<section class="container">
    <div class="buku-list">
        <?php if (mysqli_num_rows($query) > 0): ?>
            <?php while ($buku = mysqli_fetch_assoc($query)): ?>
                <div class="buku-card">
                    <?php if(isset($_SESSION['user'])): 
                        $uid = $_SESSION['user']['id'];
                        $cekWish = mysqli_query($koneksi, "SELECT id FROM wishlist WHERE user_id='$uid' AND buku_id='".$buku['id']."'");
                        $liked = ($cekWish && mysqli_num_rows($cekWish) > 0);
                    ?>
                        <a href="wishlist_toggle.php?id=<?= $buku['id']; ?>" class="wishlist-btn <?= $liked ? 'active' : ''; ?>">
                            <?= $liked ? '<i class="fas fa-heart"></i>' : '<i class="far fa-heart"></i>'; ?>
                        </a>
                    <?php endif; ?>

                    <div class="cover-wrap">
                        <img src="<?= getImagePath($buku['gambar']); ?>" 
                             alt="<?= htmlspecialchars($buku['judul']); ?>" 
                             loading="lazy"
                             onerror="this.src='uploads/default.jpg'">
                    </div>

                    <div class="buku-info">
                        <h3><?= htmlspecialchars($buku['judul']); ?></h3>
                        <p class="penulis"><i class="fas fa-user-pen"></i> <?= htmlspecialchars($buku['penulis']); ?></p>
                        <span class="kategori-label"><i class="fas fa-tag"></i> <?= htmlspecialchars($buku['kategori'] ?? 'Umum'); ?></span>
                        <p class="harga">
                            <?php 
                                $harga = $buku['harga'] ?? null;
                                if ($harga === null || $harga === '' || $harga == 0): 
                            ?>
                                <span class="harga-na">Harga belum tersedia</span>
                            <?php else: ?>
                                Rp <?= formatRupiah($harga); ?>
                            <?php endif; ?>
                        </p>
                        <a href="detail.php?id=<?= $buku['id']; ?>" class="btn-detail">Lihat Detail <i class="fas fa-arrow-right"></i></a>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-book-open" style="font-size: 2.5rem; color: #94a3b8; margin-bottom: 1rem; display: block;"></i>
                <p>📖 Buku tidak ditemukan.</p>
                <p style="font-size: 0.75rem; margin-top: 0.5rem;">Coba cari dengan kata kunci lain atau pilih kategori berbeda.</p>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- ========== FOOTER ELEGAN ========== -->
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
                <li><a href="buku.php?kategori=Fiksi"><i class="fas fa-chevron-right"></i> Fiksi</a></li>
                <li><a href="buku.php?kategori=Novel"><i class="fas fa-chevron-right"></i> Novel</a></li>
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
            <p style="margin-top: 0.8rem;"><i class="fas fa-credit-card"></i> Pembayaran Aman & Terpercaya</p>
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

    // Filter kategori dengan JavaScript (submit form)
    const filterSelect = document.getElementById('filterKategori');
    if (filterSelect) {
        filterSelect.addEventListener('change', function() {
            const currentQ = '<?= addslashes($q); ?>';
            let url = 'buku.php?';
            if (currentQ) {
                url += 'q=' + encodeURIComponent(currentQ) + '&';
            }
            if (this.value) {
                url += 'kategori=' + encodeURIComponent(this.value);
            }
            window.location.href = url;
        });
    }
</script>

</body>
</html>