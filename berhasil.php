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

// Ambil data user
$userName = isset($_SESSION['user']['nama']) ? $_SESSION['user']['nama'] : 'Pengguna';

// Ambil transaksi terakhir user untuk ditampilkan
$user_id = isset($_SESSION['user']['id']) ? (int)$_SESSION['user']['id'] : 0;
$lastTransaction = null;
$orderItems = [];

if ($user_id > 0) {
    $queryTrans = mysqli_query($koneksi, "
        SELECT t.*, 
               COUNT(dt.id) as total_item
        FROM transaksi t
        LEFT JOIN transaksi_detail dt ON t.id = dt.transaksi_id
        WHERE t.user_id = $user_id
        GROUP BY t.id
        ORDER BY t.id DESC 
        LIMIT 1
    ");
    $lastTransaction = mysqli_fetch_assoc($queryTrans);
    
    if ($lastTransaction) {
        $transaksi_id = $lastTransaction['id'];
        $queryItems = mysqli_query($koneksi, "
            SELECT dt.*, b.judul, b.gambar
            FROM transaksi_detail dt
            JOIN buku b ON dt.buku_id = b.id
            WHERE dt.transaksi_id = $transaksi_id
        ");
        while ($row = mysqli_fetch_assoc($queryItems)) {
            $orderItems[] = $row;
        }
    }
}

// Fungsi format rupiah
function formatRupiah($number) {
    if ($number === null || $number === '') {
        return '0';
    }
    return number_format((float)$number, 0, ',', '.');
}

// Fungsi get gambar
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
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Berhasil | Leafory</title>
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
            background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* ========== NAVBAR ========== */
        .navbar {
            background: rgba(255, 255, 255, 0.98);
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
            background: linear-gradient(135deg, #2d6a4f, #1b4332);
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
            background: linear-gradient(135deg, #2d6a4f 0%, #1b4332 100%);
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
            background: #f0fdf4;
            color: #2d6a4f;
        }

        .nav-menu.active {
            background: linear-gradient(135deg, #2d6a4f, #1b4332);
            color: white;
        }

        .cart-badge {
            background: #2d6a4f;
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
            background: #f0fdf4;
            padding: 6px 14px;
            border-radius: 40px;
            font-size: 0.85rem;
            font-weight: 500;
            color: #2d6a4f;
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
            border-color: #2d6a4f;
            box-shadow: 0 0 0 3px rgba(45, 106, 79, 0.1);
        }

        .nav-right {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-daftar-pro {
            background: #2d6a4f;
            color: white !important;
        }

        .btn-daftar-pro:hover {
            background: #1b4332;
            transform: translateY(-1px);
        }

        /* ========== CONTAINER ========== */
        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 2rem 5%;
            flex: 1;
        }

        /* ========== SUCCESS CARD ========== */
        .success-card {
            background: white;
            border-radius: 32px;
            border: 1px solid #e2e8f0;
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
            padding: 2rem 2rem;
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
            margin: 0 auto 1rem;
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
            font-size: 1.6rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .success-header p {
            font-size: 0.85rem;
            opacity: 0.9;
        }

        .order-number {
            background: rgba(255,255,255,0.15);
            display: inline-block;
            padding: 4px 12px;
            border-radius: 30px;
            font-size: 0.7rem;
            margin-top: 0.8rem;
        }

        .success-body {
            padding: 2rem;
        }

        /* Order Summary */
        .order-summary {
            background: #f8fafc;
            border-radius: 20px;
            padding: 1.2rem;
            margin-bottom: 1.5rem;
        }

        .order-summary h4 {
            font-size: 0.9rem;
            font-weight: 600;
            color: #1a252f;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid #e2e8f0;
        }

        .order-item-list {
            max-height: 250px;
            overflow-y: auto;
        }

        .order-item-success {
            display: flex;
            gap: 12px;
            padding: 0.6rem 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .order-item-success:last-child {
            border-bottom: none;
        }

        .order-item-img {
            width: 45px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            background: #e2e8f0;
        }

        .order-item-info {
            flex: 1;
        }

        .order-item-title {
            font-weight: 600;
            font-size: 0.8rem;
            color: #1a252f;
        }

        .order-item-price {
            font-size: 0.7rem;
            color: #64748b;
        }

        .order-item-qty {
            text-align: right;
            font-size: 0.7rem;
            color: #64748b;
        }

        .order-item-subtotal {
            font-weight: 600;
            font-size: 0.8rem;
            color: #2d6a4f;
        }

        .order-total-summary {
            margin-top: 1rem;
            padding-top: 0.8rem;
            border-top: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .order-total-summary span {
            font-weight: 600;
            color: #1a252f;
        }

        .order-total-summary strong {
            font-size: 1.2rem;
            font-weight: 700;
            color: #2d6a4f;
        }

        /* Info Pengiriman */
        .shipping-info {
            background: #f8fafc;
            border-radius: 20px;
            padding: 1.2rem;
            margin-bottom: 1.5rem;
        }

        .shipping-info h4 {
            font-size: 0.9rem;
            font-weight: 600;
            color: #1a252f;
            margin-bottom: 0.8rem;
        }

        .shipping-info p {
            font-size: 0.8rem;
            color: #475569;
            margin-bottom: 0.3rem;
        }

        .shipping-info i {
            width: 24px;
            color: #059669;
        }

        /* Thank You Message */
        .thankyou-message {
            text-align: center;
            margin-bottom: 1.5rem;
            padding: 1rem;
            background: #fef3c7;
            border-radius: 16px;
        }

        .thankyou-message h3 {
            font-size: 1rem;
            color: #92400e;
            margin-bottom: 0.5rem;
        }

        .thankyou-message p {
            color: #78350f;
            font-size: 0.8rem;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
        }

        .btn-primary {
            background: #2d6a4f;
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
            background: #1b4332;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(45, 106, 79, 0.2);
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
            color: #2d6a4f;
        }

        /* Confetti Effect */
        .confetti {
            position: fixed;
            width: 10px;
            height: 10px;
            background: #f59e0b;
            position: absolute;
            animation: confetti-fall 3s linear forwards;
            z-index: 9999;
        }

        @keyframes confetti-fall {
            0% {
                transform: translateY(-100vh) rotate(0deg);
                opacity: 1;
            }
            100% {
                transform: translateY(100vh) rotate(360deg);
                opacity: 0;
            }
        }

        /* ========== FOOTER ========== */
        .footer {
            background: #1a252f;
            color: #94a3b8;
            margin-top: 2rem;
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
            background: #2d6a4f;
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
            .success-header {
                padding: 1.5rem;
            }
            .success-header h2 {
                font-size: 1.3rem;
            }
            .success-icon {
                width: 60px;
                height: 60px;
                font-size: 2rem;
            }
            .success-body {
                padding: 1.2rem;
            }
            .action-buttons {
                flex-direction: column;
            }
            .btn-primary, .btn-secondary {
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
            <h2>Pesanan Berhasil! 🎉</h2>
            <p>Terima kasih sudah berbelanja di Leafory</p>
            <?php if ($lastTransaction): ?>
                <div class="order-number">
                    <i class="fas fa-receipt"></i> Order #<?= str_pad($lastTransaction['id'], 6, '0', STR_PAD_LEFT); ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="success-body">
            <!-- Order Summary -->
            <div class="order-summary">
                <h4><i class="fas fa-shopping-bag"></i> Ringkasan Pesanan</h4>
                <div class="order-item-list">
                    <?php foreach ($orderItems as $item): ?>
                    <div class="order-item-success">
                        <img src="<?= getImagePath($item['gambar']); ?>" class="order-item-img" onerror="this.src='uploads/default.jpg'">
                        <div class="order-item-info">
                            <div class="order-item-title"><?= htmlspecialchars($item['judul']); ?></div>
                            <div class="order-item-price">Rp <?= formatRupiah($item['harga']); ?></div>
                        </div>
                        <div class="order-item-qty">
                            <span><?= $item['qty']; ?>x</span>
                            <div class="order-item-subtotal">Rp <?= formatRupiah($item['subtotal']); ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="order-total-summary">
                    <span>Total Pembayaran</span>
                    <strong>Rp <?= $lastTransaction ? formatRupiah($lastTransaction['total']) : '0'; ?></strong>
                </div>
            </div>

            <!-- Info Pengiriman -->
            <div class="shipping-info">
                <h4><i class="fas fa-truck"></i> Informasi Pengiriman</h4>
                <p><i class="fas fa-credit-card"></i> Metode Pembayaran: <strong><?= $lastTransaction ? strtoupper($lastTransaction['payment_method']) : 'COD'; ?></strong></p>
                <p><i class="fas fa-clock"></i> Status Pesanan: <strong><?= $lastTransaction ? $lastTransaction['status'] : 'Menunggu Konfirmasi'; ?></strong></p>
                <p><i class="fas fa-calendar"></i> Tanggal Pesanan: <?= $lastTransaction ? date('d/m/Y H:i', strtotime($lastTransaction['created_at'])) : date('d/m/Y H:i'); ?></p>
            </div>

            <!-- Thank You Message -->
            <div class="thankyou-message">
                <h3><i class="fas fa-heart"></i> Terima kasih, <?= htmlspecialchars($userName); ?>!</h3>
                <p>Pesanan Anda sedang kami proses. Anda akan menerima email konfirmasi setelah pesanan diproses.</p>
                <p style="margin-top: 0.5rem;">Untuk informasi lebih lanjut, silakan cek halaman riwayat pesanan Anda.</p>
            </div>

            <!-- Action Buttons -->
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

    // Confetti effect
    function createConfetti() {
        const colors = ['#f59e0b', '#10b981', '#3b82f6', '#ef4444', '#8b5cf6', '#ec4899'];
        for (let i = 0; i < 100; i++) {
            const confetti = document.createElement('div');
            confetti.classList.add('confetti');
            confetti.style.left = Math.random() * 100 + '%';
            confetti.style.width = Math.random() * 8 + 4 + 'px';
            confetti.style.height = Math.random() * 8 + 4 + 'px';
            confetti.style.background = colors[Math.floor(Math.random() * colors.length)];
            confetti.style.animationDelay = Math.random() * 2 + 's';
            confetti.style.animationDuration = Math.random() * 2 + 2 + 's';
            document.body.appendChild(confetti);
            
            setTimeout(() => {
                confetti.remove();
            }, 4000);
        }
    }
    
    // Jalankan confetti saat halaman dimuat
    createConfetti();
</script>

</body>
</html>