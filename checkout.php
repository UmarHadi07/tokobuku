<?php 
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

require_once __DIR__ . '/config/koneksi.php';

// Fungsi helper untuk format rupiah
function formatRupiah($number) {
    if ($number === null || $number === '') {
        return '0';
    }
    return number_format((float)$number, 0, ',', '.');
}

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
   WAJIB LOGIN
====================== */
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION['user']['id'];

// VALIDASI: Pastikan user benar-benar ada di database
$cek_user = mysqli_query($koneksi, "SELECT id FROM users WHERE id = $user_id");
if (!$cek_user || mysqli_num_rows($cek_user) == 0) {
    session_destroy();
    header("Location: login.php");
    exit;
}

/* ======================
   CART HARUS ADA
====================== */
if (empty($_SESSION['cart'])) {
    header("Location: cart.php");
    exit;
}

$metode = $_SESSION['metode_bayar'] ?? 'cod';
$total = 0;
$items = [];

// Hitung cart count untuk badge
$cartCount = 0;
if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $qty) {
        $cartCount += (int)$qty;
    }
}

/* ======================
   AMBIL DATA ALAMAT USER
====================== */
$alamatUser = mysqli_query($koneksi,
    "SELECT * FROM user_alamat 
     WHERE user_id='$user_id' 
     ORDER BY id DESC 
     LIMIT 1");
$dataAlamat = mysqli_fetch_assoc($alamatUser);

/* ======================
   AMBIL DATA CART
====================== */
foreach ($_SESSION['cart'] as $id => $qty) {
    $id  = (int) $id;
    $qty = (int) $qty;

    $q = mysqli_query($koneksi, "SELECT * FROM buku WHERE id=$id");
    $buku = mysqli_fetch_assoc($q);
    if (!$buku) continue;

    $subtotal = $buku['harga'] * $qty;
    $total += $subtotal;

    $items[] = [
        'id' => $id,
        'judul' => $buku['judul'],
        'gambar' => $buku['gambar'],
        'harga' => $buku['harga'],
        'qty' => $qty,
        'subtotal' => $subtotal
    ];
}

/* ======================
   PROSES CHECKOUT
====================== */
if (isset($_POST['checkout'])) {
    // Validasi user_id lagi sebelum insert
    if ($user_id <= 0) {
        echo "<script>alert('Error: User ID tidak valid. Silakan login kembali.'); window.location.href='login.php';</script>";
        exit;
    }
    
    // Mulai transaction
    mysqli_begin_transaction($koneksi);
    
    try {
        // Status transaksi
        $status = ($metode == 'cod') ? 'Menunggu Konfirmasi' : 'Menunggu Pembayaran';
        
        // Insert ke tabel transaksi
        $insert = mysqli_query($koneksi,
            "INSERT INTO transaksi (user_id, total, status, payment_method, created_at) 
             VALUES ($user_id, $total, '$status', '$metode', NOW())"
        );
        
        if (!$insert) {
            throw new Exception("Gagal insert transaksi: " . mysqli_error($koneksi));
        }
        
        $transaksi_id = mysqli_insert_id($koneksi);
        
        // Insert detail transaksi
        foreach ($items as $item) {
            $insert_detail = mysqli_query($koneksi,
                "INSERT INTO transaksi_detail
                (transaksi_id, buku_id, harga, qty, subtotal)
                VALUES
                ($transaksi_id, {$item['id']},
                 {$item['harga']}, {$item['qty']},
                 {$item['subtotal']})"
            );
            
            if (!$insert_detail) {
                throw new Exception("Gagal insert detail: " . mysqli_error($koneksi));
            }
            
            // Kurangi stok
            $update_stok = mysqli_query($koneksi,
                "UPDATE buku SET stok = stok - {$item['qty']} 
                 WHERE id = {$item['id']} AND stok >= {$item['qty']}"
            );
            
            if (!$update_stok || mysqli_affected_rows($koneksi) == 0) {
                throw new Exception("Stok buku '{$item['judul']}' tidak mencukupi!");
            }
        }
        
        // Commit transaction
        mysqli_commit($koneksi);
        
        // Hapus session cart dan metode bayar
        unset($_SESSION['cart']);
        unset($_SESSION['metode_bayar']);
        
        // Redirect ke halaman sukses
        header("Location: berhasil.php");
        exit;
        
    } catch (Exception $e) {
        mysqli_rollback($koneksi);
        $error_message = $e->getMessage();
        echo "<script>alert('Error: " . addslashes($error_message) . "'); window.history.back();</script>";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout | Leafory</title>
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

        /* ========== PROGRESS STEPS ========== */
        .progress-steps {
            display: flex;
            justify-content: center;
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .step {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.5rem;
            position: relative;
            flex: 1;
            max-width: 150px;
        }

        .step-circle {
            width: 48px;
            height: 48px;
            background: white;
            border: 2px solid #e2e8f0;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 1.2rem;
            color: #94a3b8;
            transition: all 0.3s ease;
            z-index: 2;
            background: white;
        }

        .step.active .step-circle {
            background: #2c3e50;
            border-color: #2c3e50;
            color: white;
        }

        .step.completed .step-circle {
            background: #059669;
            border-color: #059669;
            color: white;
        }

        .step-text {
            font-size: 0.75rem;
            font-weight: 500;
            color: #64748b;
            text-align: center;
        }

        .step.active .step-text {
            color: #2c3e50;
            font-weight: 600;
        }

        .step.completed .step-text {
            color: #059669;
        }

        .step-line {
            position: absolute;
            top: 24px;
            left: calc(50% + 24px);
            width: calc(100% - 48px);
            height: 2px;
            background: #e2e8f0;
            z-index: 1;
        }

        .step:last-child .step-line {
            display: none;
        }

        /* ========== CONTAINER ========== */
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem 5%;
            flex: 1;
        }

        /* ========== CHECKOUT GRID ========== */
        .checkout-grid {
            display: grid;
            grid-template-columns: 1fr 1.2fr;
            gap: 2rem;
        }

        /* ========== ORDER SUMMARY CARD ========== */
        .order-card {
            background: white;
            border-radius: 24px;
            border: 1px solid #e2e8f0;
            overflow: hidden;
            height: fit-content;
            position: sticky;
            top: 100px;
        }

        .card-header {
            background: #f8fafc;
            padding: 1.2rem 1.5rem;
            border-bottom: 1px solid #e2e8f0;
        }

        .card-header h3 {
            font-family: 'Playfair Display', serif;
            font-size: 1.2rem;
            font-weight: 600;
            color: #1a252f;
        }

        .card-header p {
            font-size: 0.75rem;
            color: #64748b;
            margin-top: 4px;
        }

        .order-items {
            padding: 1rem 1.5rem;
            max-height: 400px;
            overflow-y: auto;
        }

        .order-item {
            display: flex;
            gap: 12px;
            padding: 0.75rem 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .order-item:last-child {
            border-bottom: none;
        }

        .order-item-img {
            width: 55px;
            height: 75px;
            object-fit: cover;
            border-radius: 10px;
            background: #f1f5f9;
        }

        .order-item-info {
            flex: 1;
        }

        .order-item-title {
            font-weight: 600;
            font-size: 0.85rem;
            color: #1a252f;
            margin-bottom: 4px;
        }

        .order-item-price {
            font-size: 0.75rem;
            color: #64748b;
        }

        .order-item-qty {
            text-align: right;
        }

        .order-item-qty span {
            font-size: 0.7rem;
            color: #64748b;
        }

        .order-item-subtotal {
            font-weight: 700;
            font-size: 0.85rem;
            color: #2c3e50;
            margin-top: 4px;
        }

        .order-total {
            padding: 1rem 1.5rem;
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .order-total span {
            font-weight: 600;
            color: #1a252f;
        }

        .order-total strong {
            font-size: 1.3rem;
            font-weight: 700;
            color: #2c3e50;
        }

        /* ========== PAYMENT CARD ========== */
        .payment-card {
            background: white;
            border-radius: 24px;
            border: 1px solid #e2e8f0;
            overflow: hidden;
        }

        /* Alamat Section */
        .alamat-section {
            padding: 1.5rem;
            border-bottom: 1px solid #e2e8f0;
            background: #fafcff;
        }

        .alamat-section h4 {
            font-size: 0.9rem;
            font-weight: 600;
            color: #1a252f;
            margin-bottom: 1rem;
        }

        .alamat-detail {
            background: #f1f5f9;
            padding: 1rem;
            border-radius: 16px;
        }

        .alamat-nama {
            font-weight: 600;
            color: #1a252f;
            margin-bottom: 4px;
        }

        .alamat-text {
            font-size: 0.8rem;
            color: #64748b;
            line-height: 1.5;
        }

        .btn-ubah-alamat {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            margin-top: 0.75rem;
            font-size: 0.75rem;
            color: #2c3e50;
            text-decoration: none;
        }

        .btn-ubah-alamat:hover {
            color: #1a252f;
        }

        /* Metode Pembayaran */
        .metode-section {
            padding: 1.5rem;
            border-bottom: 1px solid #e2e8f0;
        }

        .metode-section h4 {
            font-size: 0.9rem;
            font-weight: 600;
            color: #1a252f;
            margin-bottom: 1rem;
        }

        .metode-info {
            background: #f1f5f9;
            padding: 1rem;
            border-radius: 16px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .metode-info i {
            font-size: 1.5rem;
        }

        .metode-info .metode-title {
            font-weight: 600;
            color: #1a252f;
            font-size: 0.9rem;
        }

        .metode-info .metode-desc {
            font-size: 0.7rem;
            color: #64748b;
        }

        /* QRIS Box */
        .qris-box {
            padding: 1.5rem;
            text-align: center;
            background: #f8fafc;
        }

        .qris-box h4 {
            font-size: 1rem;
            font-weight: 600;
            color: #1a252f;
            margin-bottom: 1rem;
        }

        .qris-img {
            width: 200px;
            height: 200px;
            object-fit: contain;
            margin: 0 auto 1rem;
            background: white;
            padding: 1rem;
            border-radius: 20px;
            border: 1px solid #e2e8f0;
        }

        .qris-note {
            font-size: 0.75rem;
            color: #64748b;
            margin-bottom: 1rem;
        }

        /* COD Box */
        .cod-box {
            padding: 1.5rem;
            text-align: center;
        }

        .cod-box h4 {
            font-size: 1rem;
            font-weight: 600;
            color: #1a252f;
            margin-bottom: 0.5rem;
        }

        .cod-box p {
            font-size: 0.8rem;
            color: #64748b;
            margin-bottom: 1rem;
        }

        /* Button */
        .btn-checkout {
            width: 100%;
            background: #2c3e50;
            color: white;
            border: none;
            padding: 14px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border-radius: 44px;
        }

        .btn-checkout:hover {
            background: #1a252f;
            transform: translateY(-2px);
        }

        /* Empty Cart */
        .empty-cart {
            text-align: center;
            padding: 4rem;
            background: white;
            border-radius: 24px;
            border: 1px solid #e2e8f0;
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

            .checkout-grid {
                grid-template-columns: 1fr;
                gap: 1.5rem;
            }

            .order-card {
                position: static;
            }

            .progress-steps {
                gap: 0.5rem;
            }

            .step-text {
                font-size: 0.65rem;
            }

            .footer-top {
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            }
        }

        @media (max-width: 600px) {
            .container {
                padding: 1rem;
            }

            .step-circle {
                width: 40px;
                height: 40px;
                font-size: 1rem;
            }

            .step-line {
                top: 20px;
                left: calc(50% + 20px);
                width: calc(100% - 40px);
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
    <!-- Progress Steps -->
    <div class="progress-steps">
        <div class="step completed">
            <div class="step-circle">1</div>
            <span class="step-text">Keranjang</span>
        </div>
        <div class="step active">
            <div class="step-circle">2</div>
            <span class="step-text">Checkout</span>
            <div class="step-line"></div>
        </div>
        <div class="step">
            <div class="step-circle">3</div>
            <span class="step-text">Selesai</span>
        </div>
    </div>

    <?php if (empty($items)): ?>
        <div class="empty-cart">
            <i class="fas fa-shopping-cart" style="font-size: 3rem; color: #94a3b8; margin-bottom: 1rem; display: block;"></i>
            <p>Keranjang belanja kosong.</p>
            <a href="buku.php" class="btn-checkout" style="width: auto; margin-top: 1rem; display: inline-flex;">Belanja Sekarang</a>
        </div>
    <?php else: ?>

    <div class="checkout-grid">
        <!-- LEFT: Order Summary -->
        <div class="order-card">
            <div class="card-header">
                <h3><i class="fas fa-shopping-bag"></i> Ringkasan Pesanan</h3>
                <p><?= count($items); ?> item produk yang akan di-checkout</p>
            </div>
            <div class="order-items">
                <?php foreach ($items as $item): ?>
                <div class="order-item">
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
            <div class="order-total">
                <span>Total Pesanan</span>
                <strong>Rp <?= formatRupiah($total); ?></strong>
            </div>
        </div>

        <!-- RIGHT: Payment & Checkout -->
        <div class="payment-card">
            <!-- Alamat Pengiriman -->
            <div class="alamat-section">
                <h4><i class="fas fa-map-marker-alt"></i> Alamat Pengiriman</h4>
                <?php if ($dataAlamat): ?>
                <div class="alamat-detail">
                    <div class="alamat-nama"><?= htmlspecialchars($dataAlamat['nama_penerima']); ?></div>
                    <div class="alamat-text">
                        <?= htmlspecialchars($dataAlamat['alamat']); ?><br>
                        <?= htmlspecialchars($dataAlamat['kota']); ?>, <?= htmlspecialchars($dataAlamat['provinsi']); ?><br>
                        Kode Pos: <?= htmlspecialchars($dataAlamat['kode_pos']); ?><br>
                        <i class="fas fa-phone"></i> <?= htmlspecialchars($dataAlamat['no_hp']); ?>
                    </div>
                </div>
                <a href="datadiri.php" class="btn-ubah-alamat">
                    <i class="fas fa-edit"></i> Ubah Alamat
                </a>
                <?php else: ?>
                <div class="alamat-detail" style="text-align: center;">
                    <i class="fas fa-map-marker-alt" style="font-size: 2rem; color: #94a3b8; margin-bottom: 0.5rem; display: block;"></i>
                    <p style="color: #64748b;">Belum ada alamat pengiriman</p>
                    <a href="datadiri.php" class="btn-ubah-alamat">
                        <i class="fas fa-plus"></i> Tambah Alamat
                    </a>
                </div>
                <?php endif; ?>
            </div>

            <!-- Metode Pembayaran -->
            <div class="metode-section">
                <h4><i class="fas fa-credit-card"></i> Metode Pembayaran</h4>
                <div class="metode-info">
                    <?php if ($metode == 'qris'): ?>
                        <i class="fas fa-qrcode" style="font-size: 2rem; color: #2c3e50;"></i>
                        <div>
                            <div class="metode-title">QRIS (All Payment)</div>
                            <div class="metode-desc">OVO, DANA, GoPay, ShopeePay, Mobile Banking</div>
                        </div>
                    <?php else: ?>
                        <i class="fas fa-money-bill-wave" style="font-size: 2rem; color: #2c3e50;"></i>
                        <div>
                            <div class="metode-title">Bayar di Tempat (COD)</div>
                            <div class="metode-desc">Bayar tunai saat barang diterima</div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Payment Detail -->
            <?php if ($metode == 'qris'): ?>
            <div class="qris-box">
                <h4>Scan QRIS untuk Membayar</h4>
                <img src="images/qris.png" class="qris-img" alt="QRIS Code" onerror="this.src='uploads/default.jpg'">
                <p class="qris-note">Gunakan aplikasi OVO, DANA, GoPay, atau Mobile Banking</p>
                <p class="qris-note" style="font-weight: 600;">Total Pembayaran: Rp <?= formatRupiah($total); ?></p>
                <form method="POST">
                    <button type="submit" name="checkout" class="btn-checkout">
                        <i class="fas fa-check-circle"></i> Konfirmasi Pembayaran
                    </button>
                </form>
            </div>
            <?php else: ?>
            <div class="cod-box">
                <h4><i class="fas fa-hand-holding-usd"></i> Bayar di Tempat (COD)</h4>
                <p>Silakan siapkan uang tunai saat barang tiba</p>
                <p style="font-weight: 600; margin-bottom: 1rem;">Total yang harus dibayar: Rp <?= formatRupiah($total); ?></p>
                <form method="POST">
                    <button type="submit" name="checkout" class="btn-checkout">
                        <i class="fas fa-shopping-cart"></i> Konfirmasi Pesanan
                    </button>
                </form>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <?php endif; ?>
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