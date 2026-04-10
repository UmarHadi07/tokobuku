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

/* ======================
   SEARCH
====================== */
$keyword = '';
$where   = '';

if (isset($_GET['q']) && $_GET['q'] !== '') {
    $keyword = mysqli_real_escape_string($koneksi, $_GET['q']);
    $where = "WHERE judul LIKE '%$keyword%' OR penulis LIKE '%$keyword%'";
}

/* ======================
   QUERY BUKU
====================== */
$sql = "SELECT * FROM buku $where ORDER BY id DESC LIMIT 8";
$query = mysqli_query($koneksi, $sql);

if (!$query) {
    die("Query Error: " . mysqli_error($koneksi));
}

/* ======================
   CART SUMMARY
====================== */
$cartCount = 0;
$cartTotal = 0;

if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $id => $qty) {
        $id  = (int)$id;
        $qty = (int)$qty;

        $q = mysqli_query($koneksi, "SELECT harga FROM buku WHERE id = $id");
        if ($q && $row = mysqli_fetch_assoc($q)) {
            $cartCount += $qty;
            $cartTotal += ($row['harga'] ?? 0) * $qty;
        }
    }
}

// Background slider images
$bgImages = [
    'https://images.unsplash.com/photo-1524995997946-a1c2e315a42f?w=1600&h=600&fit=crop',
    'https://images.unsplash.com/photo-1507842217343-583bb7270b66?w=1600&h=600&fit=crop',
    'https://images.unsplash.com/photo-1512820790803-83ca734da794?w=1600&h=600&fit=crop',
    'https://images.unsplash.com/photo-1495446815901-a7297e633e8d?w=1600&h=600&fit=crop'
];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BookStore | Temukan Buku Favoritmu</title>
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
            font-size: 18px;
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
            position: relative;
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

        /* ========== HERO SLIDER ========== */
        .hero-slider {
            position: relative;
            height: 550px;
            overflow: hidden;
        }

        .slide {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            opacity: 0;
            transition: opacity 1s ease-in-out;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .slide.active {
            opacity: 1;
        }

        .slide::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(0,0,0,0.5) 0%, rgba(0,0,0,0.3) 100%);
        }

        .hero-content {
            position: relative;
            z-index: 2;
            text-align: center;
            color: white;
            max-width: 800px;
            padding: 0 2rem;
        }

        .hero-content h2 {
            font-family: 'Playfair Display', serif;
            font-size: 3.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }

        .hero-content p {
            font-size: 1.2rem;
            opacity: 0.95;
            margin-bottom: 2rem;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.3);
        }

        .hero-btn {
            display: inline-block;
            background: #2c3e50;
            color: white;
            padding: 12px 32px;
            border-radius: 40px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .hero-btn:hover {
            background: #1a252f;
            transform: translateY(-2px);
        }

        .slider-dots {
            position: absolute;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            gap: 12px;
            z-index: 10;
        }

        .dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: rgba(255,255,255,0.5);
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .dot.active {
            background: white;
            width: 30px;
            border-radius: 10px;
        }

        /* ========== CONTAINER ========== */
        .container {
            max-width: 1280px;
            margin: 0 auto;
            padding: 2rem 5%;
        }

        /* ========== MINI CART ========== */
        .mini-cart {
            background: white;
            border-radius: 20px;
            padding: 1.25rem 1.5rem;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            border: 1px solid #e2e8f0;
        }

        .mini-cart h3 {
            font-family: 'Playfair Display', serif;
            font-size: 1.1rem;
            font-weight: 600;
            color: #1a252f;
        }

        .btn-cart {
            background: #2c3e50;
            color: white;
            padding: 8px 24px;
            border-radius: 40px;
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .btn-cart:hover {
            background: #1a252f;
        }

        /* ========== BOOK GRID ========== */
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .section-header h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.6rem;
            color: #1a252f;
            margin: 0;
        }

        .buku-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 1.8rem;
        }

        .buku-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            transition: all 0.3s ease;
            position: relative;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            border: 1px solid #e2e8f0;
        }

        .buku-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 20px 25px -12px rgba(0, 0, 0, 0.15);
        }

        .wishlist-btn {
            position: absolute;
            top: 12px;
            right: 12px;
            background: rgba(255, 255, 255, 0.95);
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            font-size: 1.2rem;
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
            padding: 1.2rem;
        }

        .buku-info h3 {
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 0.25rem;
            color: #1a252f;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .penulis {
            font-size: 0.75rem;
            color: #64748b;
            margin-bottom: 0.5rem;
        }

        .harga {
            font-size: 1rem;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 1rem;
        }

        .btn-detail {
            display: inline-block;
            width: 100%;
            text-align: center;
            background: #f1f5f9;
            color: #2c3e50;
            padding: 8px 16px;
            border-radius: 40px;
            text-decoration: none;
            font-size: 0.8rem;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .btn-detail:hover {
            background: #2c3e50;
            color: white;
        }

        /* ========== FOOTER ELEGAN ========== */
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
            .nav-center {
                order: 3;
                width: 100%;
                max-width: none;
                margin: 0;
            }
            .nav-left, .nav-right {
                flex-wrap: wrap;
            }
            .hero-slider {
                height: 450px;
            }
            .hero-content h2 {
                font-size: 2rem;
            }
            .buku-list {
                grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            }
            .footer-top {
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            }
        }

        @media (max-width: 600px) {
            .buku-list {
                grid-template-columns: repeat(2, 1fr);
            }
            .hero-content h2 {
                font-size: 1.6rem;
            }
            .hero-content p {
                font-size: 0.9rem;
            }
            .mini-cart {
                flex-direction: column;
                text-align: center;
            }
            .footer-top {
                grid-template-columns: 1fr;
                text-align: center;
            }
            .footer-section h4::after {
                left: 50%;
                transform: translateX(-50%);
            }
        }
    </style>
</head>
<body>

<!-- NAVBAR -->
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
        <a href="about.php" class="nav-menu">
            <i class="fas fa-info-circle"></i>
            <span>Tentang</span>
        </a>
    </div>

    <div class="nav-center">
        <form action="index.php" method="get" class="search-form">
            <input type="text" name="q" placeholder="Cari judul buku, penulis..." value="<?= htmlspecialchars($keyword); ?>">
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

<!-- HERO SLIDER (hanya tampil jika tidak mencari) -->
<?php if ($keyword === ''): ?>
<div class="hero-slider">
    <?php foreach ($bgImages as $index => $img): ?>
        <div class="slide <?= $index === 0 ? 'active' : ''; ?>" style="background-image: url('<?= $img; ?>');">
            <div class="hero-content">
                <h2>Discover Your Next Chapter</h2>
                <p>Temukan buku terbaik untuk menemani harimu</p>
                <a href="buku.php" class="hero-btn">Jelajahi Buku <i class="fas fa-arrow-right"></i></a>
            </div>
        </div>
    <?php endforeach; ?>
    <div class="slider-dots">
        <?php foreach ($bgImages as $index => $img): ?>
            <div class="dot <?= $index === 0 ? 'active' : ''; ?>" data-slide="<?= $index; ?>"></div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- MINI CART -->
<section class="container">
    <div class="mini-cart">
        <h3><i class="fas fa-shopping-bag"></i> Keranjang Belanja</h3>
        <?php if ($cartCount === 0): ?>
            <p>Keranjang masih kosong</p>
        <?php else: ?>
            <p><?= $cartCount; ?> item — <strong>Rp <?= formatRupiah($cartTotal); ?></strong></p>
            <a href="cart.php" class="btn-cart">Lihat Keranjang <i class="fas fa-arrow-right"></i></a>
        <?php endif; ?>
    </div>
</section>

<!-- BOOK LIST -->
<section class="container">
    <div class="section-header">
        <h2>
            <?php if ($keyword !== ''): ?>
                <i class="fas fa-search"></i> Hasil pencarian: "<?= htmlspecialchars($keyword); ?>"
            <?php else: ?>
                <i class="fas fa-star"></i> Rekomendasi untukmu
            <?php endif; ?>
        </h2>
        <?php if ($keyword !== ''): ?>
            <a href="index.php" style="color: #2c3e50; text-decoration: none;"><i class="fas fa-arrow-left"></i> Reset pencarian</a>
        <?php else: ?>
            <a href="buku.php" style="color: #2c3e50; text-decoration: none;">Lihat Semua Buku <i class="fas fa-arrow-right"></i></a>
        <?php endif; ?>
    </div>

    <div class="buku-list">
        <?php if (mysqli_num_rows($query) === 0): ?>
            <p style="grid-column: 1/-1; text-align: center; padding: 3rem; color: #64748b;">
                <i class="fas fa-book-open" style="font-size: 2rem; margin-bottom: 1rem; display: block;"></i>
                Buku tidak ditemukan.
            </p>
        <?php else: ?>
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
                        <img src="<?= getImagePath($buku['gambar']); ?>" alt="<?= htmlspecialchars($buku['judul']); ?>" onerror="this.src='uploads/default.jpg'">
                    </div>

                    <div class="buku-info">
                        <h3><?= htmlspecialchars($buku['judul']); ?></h3>
                        <p class="penulis"><i class="fas fa-user-pen"></i> <?= htmlspecialchars($buku['penulis']); ?></p>
                        <p class="harga">Rp <?= formatRupiah($buku['harga'] ?? 0); ?></p>
                        <a href="detail.php?id=<?= $buku['id']; ?>" class="btn-detail">Lihat Detail <i class="fas fa-arrow-right"></i></a>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php endif; ?>
    </div>
</section>

<!-- FOOTER ELEGAN -->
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
                <li><a href="about.php"><i class="fas fa-chevron-right"></i> Tentang Kami</a></li>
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

    // Hero Slider
    <?php if ($keyword === ''): ?>
    let currentSlide = 0;
    const slides = document.querySelectorAll('.slide');
    const dots = document.querySelectorAll('.dot');
    const totalSlides = slides.length;

    function showSlide(index) {
        slides.forEach(slide => slide.classList.remove('active'));
        dots.forEach(dot => dot.classList.remove('active'));
        
        currentSlide = (index + totalSlides) % totalSlides;
        slides[currentSlide].classList.add('active');
        dots[currentSlide].classList.add('active');
    }

    function nextSlide() {
        showSlide(currentSlide + 1);
    }

    // Auto slide every 5 seconds
    let slideInterval = setInterval(nextSlide, 5000);

    // Dot click event
    dots.forEach((dot, idx) => {
        dot.addEventListener('click', () => {
            clearInterval(slideInterval);
            showSlide(idx);
            slideInterval = setInterval(nextSlide, 5000);
        });
    });

    // Pause on hover
    const heroSlider = document.querySelector('.hero-slider');
    if (heroSlider) {
        heroSlider.addEventListener('mouseenter', () => {
            clearInterval(slideInterval);
        });
        heroSlider.addEventListener('mouseleave', () => {
            slideInterval = setInterval(nextSlide, 5000);
        });
    }
    <?php endif; ?>
</script>

</body>
</html>