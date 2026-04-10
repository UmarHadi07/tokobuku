<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

require_once __DIR__ . '/config/koneksi.php';

// Hapus keranjang setelah checkout berhasil
if (isset($_SESSION['cart'])) {
    unset($_SESSION['cart']);
}

// Hitung cart count untuk badge (akan 0 karena keranjang sudah dikosongkan)
$cartCount = 0;

// Ambil data user untuk ditampilkan di navbar
$userName = isset($_SESSION['user']['nama']) ? $_SESSION['user']['nama'] : '';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout Berhasil | Leafory</title>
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

        /* ========== CONTAINER ========== */
        .container {
            max-width: 600px;
            margin: 0 auto;
            padding: 2rem 5%;
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: calc(100vh - 72px - 300px);
        }

        /* ========== SUCCESS CARD ========== */
        .success-card {
            background: white;
            border-radius: 32px;
            border: 1px solid #eef2f6;
            overflow: hidden;
            box-shadow: 0 20px 40px -12px rgba(0, 0, 0, 0.1);
            width: 100%;
            animation: fadeInUp 0.5s ease-out;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .success-header {
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            padding: 2.5rem 2rem;
            text-align: center;
            color: white;
        }

        .success-icon {
            width: 80px;
            height: 80px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            font-size: 2.5rem;
            animation: scaleIn 0.5s ease-out 0.3s both;
        }

        @keyframes scaleIn {
            from {
                transform: scale(0);
            }
            to {
                transform: scale(1);
            }
        }

        .success-header h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .success-header p {
            font-size: 0.9rem;
            opacity: 0.9;
        }

        .success-body {
            padding: 2rem;
        }

        .order-info {
            background: #f8fafc;
            border-radius: 20px;
            padding: 1.2rem;
            margin-bottom: 1.5rem;
        }

        .order-info p {
            margin-bottom: 0.5rem;
            font-size: 0.85rem;
            color: #475569;
        }

        .order-info p:last-child {
            margin-bottom: 0;
        }

        .order-info i {
            width: 24px;
            color: #059669;
            margin-right: 8px;
        }

        .thankyou-message {
            text-align: center;
            margin-bottom: 1.5rem;
        }

        .thankyou-message h3 {
            font-size: 1.2rem;
            color: #1a252f;
            margin-bottom: 0.5rem;
        }

        .thankyou-message p {
            color: #64748b;
            font-size: 0.85rem;
            line-height: 1.6;
        }

        .action-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
        }

        .btn-primary {
            background: #2c3e50;
            color: white;
            padding: 12px 28px;
            border-radius: 40px;
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s ease;
        }

        .btn-primary:hover {
            background: #1a252f;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(44, 62, 80, 0.2);
        }

        .btn-secondary {
            background: transparent;
            color: #64748b;
            padding: 12px 24px;
            border-radius: 40px;
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s ease;
            border: 1px solid #e2e8f0;
        }

        .btn-secondary:hover {
            background: #f1f5f9;
            color: #2c3e50;
        }

        /* ========== FOOTER ========== */
        .footer {
            background: #1a252f;
            color: #94a3b8;
            margin-top: auto;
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

            .container {
                padding: 1.5rem;
                min-height: calc(100vh - 72px - 400px);
            }
        }

        @media (max-width: 768px) {
            .success-header {
                padding: 1.8rem 1.5rem;
            }

            .success-header h2 {
                font-size: 1.5rem;
            }

            .success-icon {
                width: 65px;
                height: 65px;
                font-size: 2rem;
            }

            .success-body {
                padding: 1.5rem;
            }

            .action-buttons {
                flex-direction: column;
            }

            .btn-primary, .btn-secondary {
                justify-content: center;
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

<!-- ========== NAVBAR ========== -->
<nav class="navbar">
    <div class="nav-left">
        <a href="index.php" class="logo">
            <div class="logo-icon"><i class="fas fa-leaf"></i></div>
            <span>Leafory</span>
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
                <span><?= htmlspecialchars($userName); ?></span>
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

<!-- ========== SUCCESS CONTENT ========== -->
<section class="container">
    <div class="success-card">
        <div class="success-header">
            <div class="success-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <h2>Checkout Berhasil! 🎉</h2>
            <p>Pesanan Anda telah kami terima</p>
        </div>

        <div class="success-body">
            <div class="order-info">
                <p><i class="fas fa-receipt"></i> <strong>Status Pesanan:</strong> Menunggu Konfirmasi</p>
                <p><i class="fas fa-envelope"></i> <strong>Email Konfirmasi:</strong> Akan dikirim ke email Anda</p>
                <p><i class="fas fa-clock"></i> <strong>Estimasi Proses:</strong> 1x24 jam</p>
            </div>

            <div class="thankyou-message">
                <h3>Terima kasih sudah berbelanja di Leafory!</h3>
                <p>Pesanan Anda sedang kami proses. Anda akan menerima email konfirmasi setelah pesanan diproses.</p>
                <p style="margin-top: 0.5rem;">Untuk informasi lebih lanjut, silakan cek halaman riwayat pesanan Anda.</p>
            </div>

            <div class="action-buttons">
                <a href="index.php" class="btn-primary">
                    <i class="fas fa-home"></i> Kembali ke Beranda
                </a>
                <a href="riwayat.php" class="btn-primary" style="background: #059669;">
                    <i class="fas fa-history"></i> Lihat Riwayat Pesanan
                </a>
                <a href="buku.php" class="btn-secondary">
                    <i class="fas fa-book"></i> Belanja Lagi
                </a>
            </div>
        </div>
    </div>
</section>

<!-- ========== FOOTER ========== -->
<footer class="footer">
    <div class="footer-top">
        <div class="footer-section">
            <h4><i class="fas fa-leaf"></i> Leafory</h4>
            <p>Toko buku online yang terinspirasi dari dedaunan yang terus tumbuh, menghadirkan buku-buku berkualitas untuk menumbuhkan minat baca dan pengetahuan.</p>
            <p><i class="fas fa-map-marker-alt"></i> Jakarta, Indonesia</p>
            <p><i class="fas fa-envelope"></i> info@leafory.com</p>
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
            <div class="logo-icon"><i class="fas fa-leaf"></i></div>
            <span style="font-family: 'Playfair Display', serif; font-weight: 600;">Leafory</span>
        </div>
        <p>&copy; <?= date('Y'); ?> Leafory. All rights reserved. | Tumbuh bersama buku, temukan inspirasi baru setiap hari</p>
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