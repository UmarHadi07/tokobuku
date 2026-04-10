<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/koneksi.php';

// Hitung cart count untuk badge (jika user login)
$cartCount = 0;
if (isset($_SESSION['user']) && !empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $qty) {
        $cartCount += (int)$qty;
    }
}

// Proses pengiriman pesan chat
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['send_message'])) {
    $nama = isset($_SESSION['user']) ? $_SESSION['user']['nama'] : 'Guest';
    $email = isset($_SESSION['user']) ? $_SESSION['user']['email'] : 'guest@bookstore.com';
    $user_id = isset($_SESSION['user']['id']) ? $_SESSION['user']['id'] : 0;
    $subject = mysqli_real_escape_string($koneksi, $_POST['subject']);
    $message = mysqli_real_escape_string($koneksi, $_POST['message']);
    
    $insert = mysqli_query($koneksi, "INSERT INTO contact_messages (user_id, nama, email, subject, message, status, created_at) 
                                      VALUES ('$user_id', '$nama', '$email', '$subject', '$message', 'unread', NOW())");
    
    if ($insert) {
        $success = "Pesan Anda berhasil dikirim! Admin akan segera merespon.";
    } else {
        $error = "Gagal mengirim pesan. Silakan coba lagi.";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tentang Kami | BookStore</title>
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

        /* ========== ALERT ========== */
        .alert {
            padding: 1rem 1.2rem;
            border-radius: 16px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }
        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        /* ========== HERO SECTION ========== */
        .hero-about {
            background: linear-gradient(135deg, #1a252f 0%, #2c3e50 100%);
            padding: 4rem 5%;
            text-align: center;
            color: white;
            position: relative;
            overflow: hidden;
        }

        .hero-about::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="rgba(255,255,255,0.05)" d="M0,96L48,112C96,128,192,160,288,160C384,160,480,128,576,122.7C672,117,768,139,864,154.7C960,171,1056,181,1152,165.3C1248,149,1344,107,1392,85.3L1440,64L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>') repeat-x bottom;
            background-size: cover;
            opacity: 0.3;
        }

        .hero-about h1 {
            font-family: 'Playfair Display', serif;
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 1rem;
            position: relative;
            z-index: 1;
        }

        .hero-about p {
            font-size: 1.1rem;
            opacity: 0.9;
            max-width: 600px;
            margin: 0 auto;
            position: relative;
            z-index: 1;
        }

        /* ========== CONTAINER ========== */
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 3rem 5%;
            flex: 1;
        }

        /* ========== ABOUT CONTENT ========== */
        .about-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 3rem;
            margin-bottom: 4rem;
        }

        .about-text h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            font-weight: 600;
            color: #1a252f;
            margin-bottom: 1rem;
        }

        .about-text .subtitle {
            color: #2c3e50;
            font-weight: 500;
            margin-bottom: 1.5rem;
            font-size: 1rem;
        }

        .about-text p {
            color: #475569;
            line-height: 1.8;
            margin-bottom: 1.2rem;
            font-size: 0.95rem;
        }

        .about-stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
            margin-top: 2rem;
        }

        .stat-about {
            text-align: center;
            padding: 1.5rem;
            background: #f8fafc;
            border-radius: 20px;
            transition: all 0.3s ease;
        }

        .stat-about:hover {
            transform: translateY(-5px);
            background: white;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1);
        }

        .stat-about i {
            font-size: 2rem;
            color: #2c3e50;
            margin-bottom: 0.5rem;
        }

        .stat-about h3 {
            font-size: 1.8rem;
            font-weight: 700;
            color: #1a252f;
        }

        .stat-about p {
            font-size: 0.8rem;
            color: #64748b;
            margin: 0;
        }

        .about-image {
            background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%);
            border-radius: 24px;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 400px;
        }

        .about-image-placeholder {
            text-align: center;
            padding: 3rem;
        }

        .about-image-placeholder i {
            font-size: 5rem;
            color: #94a3b8;
            margin-bottom: 1rem;
        }

        /* ========== VISI MISI ========== */
        .visi-misi {
            background: white;
            border-radius: 28px;
            padding: 2.5rem;
            margin-bottom: 4rem;
            border: 1px solid #eef2f6;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04);
        }

        .visi-misi h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.6rem;
            font-weight: 600;
            color: #1a252f;
            text-align: center;
            margin-bottom: 2rem;
        }

        .visi-misi-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
        }

        .visi-box, .misi-box {
            padding: 1.5rem;
            background: #f8fafc;
            border-radius: 20px;
        }

        .visi-box h3, .misi-box h3 {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.2rem;
            font-weight: 600;
            color: #1a252f;
            margin-bottom: 1rem;
        }

        .visi-box h3 i, .misi-box h3 i {
            color: #2c3e50;
        }

        .visi-box p, .misi-box p {
            color: #475569;
            line-height: 1.7;
            font-size: 0.9rem;
        }

        .misi-list {
            list-style: none;
            padding-left: 1.5rem;
        }

        .misi-list li {
            margin-bottom: 0.75rem;
            color: #475569;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .misi-list li i {
            color: #059669;
            font-size: 0.8rem;
        }

        /* ========== TIM KAMI ========== */
        .team-section {
            margin-bottom: 4rem;
        }

        .team-section h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.6rem;
            font-weight: 600;
            color: #1a252f;
            text-align: center;
            margin-bottom: 2rem;
        }

        .team-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 2rem;
        }

        .team-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            text-align: center;
            border: 1px solid #eef2f6;
            transition: all 0.3s ease;
            padding: 1.5rem;
        }

        .team-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 30px -12px rgba(0, 0, 0, 0.1);
        }

        .team-avatar {
            width: 120px;
            height: 120px;
            background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
        }

        .team-avatar i {
            font-size: 3rem;
            color: #94a3b8;
        }

        .team-card h3 {
            font-size: 1.1rem;
            font-weight: 600;
            color: #1a252f;
            margin-bottom: 0.25rem;
        }

        .team-card p {
            font-size: 0.75rem;
            color: #64748b;
            margin-bottom: 1rem;
        }

        .team-social {
            display: flex;
            justify-content: center;
            gap: 12px;
        }

        .team-social a {
            width: 32px;
            height: 32px;
            background: #f1f5f9;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #64748b;
            transition: all 0.2s ease;
        }

        .team-social a:hover {
            background: #2c3e50;
            color: white;
        }

        /* ========== KONTAK & CHAT SECTION - ELEGAN ========== */
        .contact-chat-section {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-bottom: 0;
        }

        /* Contact Info Card */
        .contact-info-card {
            background: white;
            border-radius: 28px;
            padding: 2rem;
            border: 1px solid #eef2f6;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04);
        }

        .contact-info-card h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.6rem;
            font-weight: 600;
            color: #1a252f;
            margin-bottom: 1.5rem;
            text-align: center;
        }

        .contact-info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .contact-info-item {
            text-align: center;
            padding: 1.2rem;
            background: #f8fafc;
            border-radius: 20px;
            transition: all 0.3s ease;
        }

        .contact-info-item:hover {
            transform: translateY(-3px);
            background: white;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }

        .contact-info-item i {
            font-size: 2rem;
            color: #2c3e50;
            margin-bottom: 0.75rem;
        }

        .contact-info-item h4 {
            font-size: 0.9rem;
            font-weight: 600;
            color: #1a252f;
            margin-bottom: 0.5rem;
        }

        .contact-info-item p, .contact-info-item a {
            font-size: 0.8rem;
            color: #64748b;
            text-decoration: none;
        }

        .contact-info-item a:hover {
            color: #2c3e50;
        }

        .social-media {
            text-align: center;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid #eef2f6;
        }

        .social-media h4 {
            font-size: 0.9rem;
            font-weight: 600;
            color: #1a252f;
            margin-bottom: 1rem;
        }

        .social-icons {
            display: flex;
            justify-content: center;
            gap: 1rem;
        }

        .social-icons a {
            width: 40px;
            height: 40px;
            background: #f1f5f9;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #2c3e50;
            transition: all 0.3s ease;
        }

        .social-icons a:hover {
            background: #2c3e50;
            color: white;
            transform: translateY(-3px);
        }

        /* Chat Form Card */
        .chat-form-card {
            background: white;
            border-radius: 28px;
            padding: 2rem;
            border: 1px solid #eef2f6;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04);
        }

        .chat-form-card h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.6rem;
            font-weight: 600;
            color: #1a252f;
            margin-bottom: 0.5rem;
            text-align: center;
        }

        .chat-form-card .subtitle {
            text-align: center;
            color: #64748b;
            font-size: 0.85rem;
            margin-bottom: 1.5rem;
        }

        .form-group {
            margin-bottom: 1.2rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: #1a252f;
            font-size: 0.85rem;
        }

        .form-group label i {
            margin-right: 6px;
            color: #2c3e50;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 16px;
            border: 1.5px solid #e2e8f0;
            border-radius: 14px;
            font-family: 'Inter', sans-serif;
            font-size: 0.85rem;
            transition: all 0.2s ease;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #2c3e50;
            box-shadow: 0 0 0 3px rgba(44, 62, 80, 0.08);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        .btn-send {
            width: 100%;
            background: #2c3e50;
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 44px;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-send:hover {
            background: #1a252f;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(44, 62, 80, 0.2);
        }

        .chat-note {
            text-align: center;
            font-size: 0.7rem;
            color: #94a3b8;
            margin-top: 1rem;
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

            .about-grid {
                grid-template-columns: 1fr;
                gap: 2rem;
            }

            .visi-misi-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }

            .contact-chat-section {
                grid-template-columns: 1fr;
                gap: 1.5rem;
            }

            .hero-about h1 {
                font-size: 2rem;
            }

            .footer-top {
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            }
        }

        @media (max-width: 600px) {
            .container {
                padding: 1.5rem;
            }

            .visi-misi, .contact-info-card, .chat-form-card {
                padding: 1.5rem;
            }

            .about-stats {
                grid-template-columns: 1fr;
                gap: 1rem;
            }

            .contact-info-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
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
        <a href="buku.php" class="nav-menu">
            <i class="fas fa-book"></i>
            <span>Buku</span>
        </a>
        <a href="about.php" class="nav-menu active">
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

<!-- ========== HERO SECTION ========== -->
<section class="hero-about">
    <h1>Tentang BookStore</h1>
    <p>Membaca adalah jendela dunia, dan kami hadir untuk membuka jendela itu selebar-lebarnya</p>
</section>

<!-- ========== MAIN CONTENT ========== -->
<section class="container">
    <!-- Alert Messages -->
    <?php if (isset($success)): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?= $success; ?>
        </div>
    <?php endif; ?>
    <?php if (isset($error)): ?>
        <div class="alert alert-error">
            <i class="fas fa-times-circle"></i> <?= $error; ?>
        </div>
    <?php endif; ?>

    <!-- About Grid -->
    <div class="about-grid">
        <div class="about-text">
            <h2>Cerita Kami</h2>
            <div class="subtitle">— BookStore, Tempatnya Para Pecinta Buku</div>
            <p>BookStore hadir sejak tahun 2020 sebagai toko buku online yang berkomitmen untuk menyediakan berbagai koleksi buku berkualitas dari penerbit-penerbit terbaik di Indonesia dan mancanegara. Kami percaya bahwa setiap orang berhak mendapatkan akses mudah terhadap buku-buku bermutu.</p>
            <p>Berawal dari kecintaan kami terhadap dunia literasi, BookStore kini telah melayani ribuan pelanggan setia di seluruh Indonesia. Kami terus berkembang dan berinovasi untuk memberikan pengalaman berbelanja buku yang nyaman, aman, dan menyenangkan.</p>
            <p>Dengan koleksi lebih dari 1.000 judul buku dari berbagai genre, kami siap menemani perjalanan literasi Anda. Mulai dari fiksi, novel, bisnis, pengembangan diri, hingga teknologi — semuanya tersedia di BookStore.</p>
            
            <div class="about-stats">
                <div class="stat-about">
                    <i class="fas fa-book"></i>
                    <h3>1000+</h3>
                    <p>Judul Buku</p>
                </div>
                <div class="stat-about">
                    <i class="fas fa-users"></i>
                    <h3>5000+</h3>
                    <p>Pelanggan Aktif</p>
                </div>
                <div class="stat-about">
                    <i class="fas fa-truck"></i>
                    <h3>24 Jam</h3>
                    <p>Proses Cepat</p>
                </div>
                <div class="stat-about">
                    <i class="fas fa-star"></i>
                    <h3>4.9/5</h3>
                    <p>Rating Pelanggan</p>
                </div>
            </div>
        </div>

        <div class="about-image">
            <div class="about-image-placeholder">
                <i class="fas fa-book-open"></i>
                <p style="margin-top: 1rem; color: #64748b;">"Membaca adalah</p>
                <p style="color: #64748b;">perjalanan tanpa batas"</p>
            </div>
        </div>
    </div>

    <!-- Visi & Misi -->
    <div class="visi-misi">
        <h2>Visi & Misi</h2>
        <div class="visi-misi-grid">
            <div class="visi-box">
                <h3><i class="fas fa-eye"></i> Visi</h3>
                <p>Menjadi toko buku online terdepan di Indonesia yang menginspirasi dan memberdayakan masyarakat melalui literasi berkualitas.</p>
            </div>
            <div class="misi-box">
                <h3><i class="fas fa-bullseye"></i> Misi</h3>
                <ul class="misi-list">
                    <li><i class="fas fa-check-circle"></i> Menyediakan koleksi buku berkualitas dari berbagai genre</li>
                    <li><i class="fas fa-check-circle"></i> Memberikan pelayanan terbaik dan pengalaman berbelanja yang nyaman</li>
                    <li><i class="fas fa-check-circle"></i> Mendukung gerakan literasi nasional</li>
                    <li><i class="fas fa-check-circle"></i> Menjangkau seluruh pelosok Indonesia dengan pengiriman yang handal</li>
                    <li><i class="fas fa-check-circle"></i> Memberikan harga yang kompetitif dan promo menarik</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Tim Kami -->
    <div class="team-section">
        <h2>Tim Kami</h2>
        <div class="team-grid">
            <div class="team-card">
                <div class="team-avatar">
                    <i class="fas fa-user-circle"></i>
                </div>
                <h3>Andi Wijaya</h3>
                <p>Founder & CEO</p>
                <div class="team-social">
                    <a href="#"><i class="fab fa-linkedin-in"></i></a>
                    <a href="#"><i class="fab fa-twitter"></i></a>
                </div>
            </div>
            <div class="team-card">
                <div class="team-avatar">
                    <i class="fas fa-user-circle"></i>
                </div>
                <h3>Sari Dewi</h3>
                <p>Head of Operations</p>
                <div class="team-social">
                    <a href="#"><i class="fab fa-linkedin-in"></i></a>
                    <a href="#"><i class="fab fa-twitter"></i></a>
                </div>
            </div>
            <div class="team-card">
                <div class="team-avatar">
                    <i class="fas fa-user-circle"></i>
                </div>
                <h3>Budi Santoso</h3>
                <p>Curator & Editorial</p>
                <div class="team-social">
                    <a href="#"><i class="fab fa-linkedin-in"></i></a>
                    <a href="#"><i class="fab fa-twitter"></i></a>
                </div>
            </div>
            <div class="team-card">
                <div class="team-avatar">
                    <i class="fas fa-user-circle"></i>
                </div>
                <h3>Maya Sari</h3>
                <p>Customer Service</p>
                <div class="team-social">
                    <a href="#"><i class="fab fa-linkedin-in"></i></a>
                    <a href="#"><i class="fab fa-twitter"></i></a>
                </div>
            </div>
        </div>
    </div>

    <!-- Kontak & Chat Section - Elegan -->
    <div class="contact-chat-section">
        <!-- Contact Info Card -->
        <div class="contact-info-card">
            <h2><i class="fas fa-address-card"></i> Hubungi Kami</h2>
            <div class="contact-info-grid">
                <div class="contact-info-item">
                    <i class="fas fa-map-marker-alt"></i>
                    <h4>Alamat</h4>
                    <p>Jl. Sudirman No. 123<br>Jakarta Selatan, 12120</p>
                </div>
                <div class="contact-info-item">
                    <i class="fas fa-phone"></i>
                    <h4>Telepon</h4>
                    <p>(021) 1234-5678</p>
                    <a href="https://wa.me/628123456789">+62 812-3456-789</a>
                </div>
                <div class="contact-info-item">
                    <i class="fas fa-envelope"></i>
                    <h4>Email</h4>
                    <a href="mailto:info@bookstore.com">info@bookstore.com</a><br>
                    <a href="mailto:cs@bookstore.com">cs@bookstore.com</a>
                </div>
                <div class="contact-info-item">
                    <i class="fas fa-clock"></i>
                    <h4>Jam Operasional</h4>
                    <p>Senin - Jumat: 09.00 - 18.00<br>Sabtu: 09.00 - 15.00</p>
                </div>
            </div>
            <div class="social-media">
                <h4>Ikuti Media Sosial Kami</h4>
                <div class="social-icons">
                    <a href="#"><i class="fab fa-facebook-f"></i></a>
                    <a href="#"><i class="fab fa-twitter"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                    <a href="#"><i class="fab fa-youtube"></i></a>
                    <a href="#"><i class="fab fa-tiktok"></i></a>
                </div>
            </div>
        </div>

        <!-- Chat Form Card -->
        <div class="chat-form-card">
            <h2><i class="fas fa-comment-dots"></i> Kirim Pesan</h2>
            <div class="subtitle">Ada pertanyaan? Tim kami siap membantu Anda</div>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Subjek</label>
                    <select name="subject" required>
                        <option value="">Pilih subjek pesan</option>
                        <option value="Pertanyaan Produk">📖 Pertanyaan Produk</option>
                        <option value="Pemesanan">📦 Pemesanan</option>
                        <option value="Pengiriman">🚚 Pengiriman</option>
                        <option value="Pembayaran">💳 Pembayaran</option>
                        <option value="Kerjasama">🤝 Kerjasama</option>
                        <option value="Saran & Masukan">💡 Saran & Masukan</option>
                        <option value="Lainnya">📝 Lainnya</option>
                    </select>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-comment"></i> Pesan</label>
                    <textarea name="message" placeholder="Tulis pesan Anda di sini..." required></textarea>
                </div>
                <button type="submit" name="send_message" class="btn-send">
                    <i class="fas fa-paper-plane"></i> Kirim Pesan
                </button>
                <p class="chat-note">
                    <i class="fas fa-clock"></i> Kami akan merespon pesan Anda dalam waktu 1x24 jam
                </p>
            </form>
        </div>
    </div>
</section>

<!-- ========== FOOTER ========== -->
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
</script>

</body>
</html>