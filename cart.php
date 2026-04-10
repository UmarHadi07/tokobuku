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

/* ======================
   INIT CART
====================== */
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

/* ======================
   TAMBAH QTY
====================== */
if (isset($_GET['add'])) {
    $id = (int) $_GET['add'];
    $_SESSION['cart'][$id] = ($_SESSION['cart'][$id] ?? 0) + 1;
    header("Location: cart.php");
    exit;
}

/* ======================
   KURANGI QTY
====================== */
if (isset($_GET['min'])) {
    $id = (int) $_GET['min'];
    if (isset($_SESSION['cart'][$id])) {
        $_SESSION['cart'][$id]--;
        if ($_SESSION['cart'][$id] <= 0) {
            unset($_SESSION['cart'][$id]);
        }
    }
    header("Location: cart.php");
    exit;
}

/* ======================
   HAPUS ITEM
====================== */
if (isset($_GET['hapus'])) {
    $id = (int) $_GET['hapus'];
    unset($_SESSION['cart'][$id]);
    header("Location: cart.php");
    exit;
}

/* ======================
   HAPUS SEMUA
====================== */
if (isset($_GET['hapus_all'])) {
    $_SESSION['cart'] = [];
    header("Location: cart.php");
    exit;
}

/* ======================
   UPDATE QTY (AJAX)
====================== */
if (isset($_POST['update_qty'])) {
    $id = (int) $_POST['id'];
    $qty = (int) $_POST['qty'];
    if ($qty > 0) {
        $_SESSION['cart'][$id] = $qty;
    } else {
        unset($_SESSION['cart'][$id]);
    }
    header("Location: cart.php");
    exit;
}

/* ======================
   CART SUMMARY
====================== */
$cartCount = 0;
$cartTotal = 0;
$cartItems = [];

if (!empty($_SESSION['cart'])) {
    $ids = array_keys($_SESSION['cart']);
    $ids_string = implode(',', $ids);
    $query = mysqli_query($koneksi, "SELECT * FROM buku WHERE id IN ($ids_string)");
    
    while ($row = mysqli_fetch_assoc($query)) {
        $id = $row['id'];
        $qty = $_SESSION['cart'][$id];
        $cartItems[] = [
            'id' => $id,
            'judul' => $row['judul'],
            'penulis' => $row['penulis'],
            'harga' => $row['harga'] ?? 0,
            'gambar' => $row['gambar'],
            'stok' => $row['stok'],
            'qty' => $qty,
            'subtotal' => ($row['harga'] ?? 0) * $qty
        ];
        $cartCount += $qty;
        $cartTotal += ($row['harga'] ?? 0) * $qty;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang Belanja | BookStore</title>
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
            font-size: 1.8rem;
            font-weight: 600;
            color: #1a252f;
            margin-bottom: 0.5rem;
        }

        .page-header p {
            color: #64748b;
            font-size: 0.9rem;
        }

        /* ========== CART TABLE - ELEGAN & MINIMALIS ========== */
        .cart-container {
            background: white;
            border-radius: 24px;
            border: 1px solid #eef2f6;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
        }

        .cart-header {
            display: grid;
            grid-template-columns: 3fr 1fr 1fr 1fr 0.5fr;
            background: #f8fafc;
            padding: 1rem 1.5rem;
            border-bottom: 1px solid #eef2f6;
            font-weight: 600;
            font-size: 0.8rem;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Cart Items */
        .cart-item {
            display: grid;
            grid-template-columns: 3fr 1fr 1fr 1fr 0.5fr;
            align-items: center;
            padding: 1.2rem 1.5rem;
            border-bottom: 1px solid #eef2f6;
            transition: all 0.2s ease;
        }

        .cart-item:hover {
            background: #fafbfc;
        }

        .cart-item:last-child {
            border-bottom: none;
        }

        /* Product Info */
        .product-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .product-image {
            width: 70px;
            height: 95px;
            border-radius: 12px;
            overflow: hidden;
            background: #f1f5f9;
            flex-shrink: 0;
        }

        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .product-details h3 {
            font-size: 1rem;
            font-weight: 600;
            color: #1a252f;
            margin-bottom: 0.25rem;
        }

        .product-details .author {
            font-size: 0.7rem;
            color: #94a3b8;
        }

        /* Price */
        .price {
            font-weight: 600;
            color: #2c3e50;
            font-size: 0.9rem;
        }

        /* Quantity */
        .quantity-control {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .qty-btn {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: #f1f5f9;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #2c3e50;
            font-size: 0.8rem;
            transition: all 0.2s ease;
            text-decoration: none;
        }

        .qty-btn:hover {
            background: #2c3e50;
            color: white;
        }

        .qty-value {
            font-weight: 600;
            min-width: 35px;
            text-align: center;
            font-size: 0.9rem;
        }

        /* Subtotal */
        .subtotal {
            font-weight: 700;
            color: #2c3e50;
            font-size: 1rem;
        }

        /* Remove Button */
        .remove-item {
            background: none;
            border: none;
            color: #cbd5e1;
            cursor: pointer;
            font-size: 1rem;
            transition: all 0.2s ease;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .remove-item:hover {
            background: #fee2e2;
            color: #dc2626;
        }

        /* Cart Footer */
        .cart-footer {
            background: #f8fafc;
            padding: 1.2rem 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
            border-top: 1px solid #eef2f6;
        }

        .cart-total {
            display: flex;
            align-items: baseline;
            gap: 0.5rem;
        }

        .cart-total .label {
            font-size: 0.85rem;
            color: #64748b;
        }

        .cart-total .value {
            font-size: 1.5rem;
            font-weight: 700;
            color: #2c3e50;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 1rem;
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
            border: none;
            cursor: pointer;
        }

        .btn-primary:hover {
            background: #1a252f;
            transform: translateY(-2px);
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

        .btn-danger {
            background: transparent;
            color: #dc2626;
            padding: 12px 24px;
            border-radius: 40px;
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s ease;
            border: 1px solid #fee2e2;
        }

        .btn-danger:hover {
            background: #fee2e2;
            transform: translateY(-2px);
        }

        /* Empty Cart */
        .cart-empty {
            text-align: center;
            padding: 4rem;
            background: white;
            border-radius: 24px;
            border: 1px solid #eef2f6;
        }

        .cart-empty .empty-icon {
            font-size: 4rem;
            color: #cbd5e1;
            margin-bottom: 1rem;
        }

        .cart-empty p {
            color: #64748b;
            margin-bottom: 1.5rem;
            font-size: 0.95rem;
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
            
            .cart-header {
                display: none;
            }
            
            .cart-item {
                grid-template-columns: 1fr;
                gap: 0.8rem;
                padding: 1.2rem;
            }
            
            .product-info {
                flex-direction: column;
                text-align: center;
            }
            
            .product-image {
                width: 100px;
                height: 130px;
                margin: 0 auto;
            }
            
            .price, .subtotal {
                text-align: center;
                justify-self: center;
            }
            
            .quantity-control {
                justify-content: center;
            }
            
            .remove-item {
                justify-self: center;
            }
            
            .cart-footer {
                flex-direction: column;
                text-align: center;
            }
            
            .action-buttons {
                justify-content: center;
            }

            .footer-top {
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            }
        }

        @media (max-width: 600px) {
            .action-buttons {
                flex-direction: column;
                width: 100%;
            }
            
            .btn-primary, .btn-secondary, .btn-danger {
                justify-content: center;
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
        <a href="cart.php" class="nav-menu active">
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

<!-- ========== CART CONTENT ========== -->
<section class="container">
    <div class="page-header">
        <h2><i class="fas fa-shopping-bag"></i> Keranjang Belanja</h2>
        <p>Tinjau dan kelola pesanan Anda sebelum checkout</p>
    </div>

    <?php if (empty($cartItems)): ?>
        <div class="cart-empty">
            <div class="empty-icon"><i class="fas fa-shopping-bag"></i></div>
            <p>Keranjang belanja Anda masih kosong</p>
            <a href="buku.php" class="btn-primary"><i class="fas fa-book"></i> Mulai Belanja</a>
        </div>
    <?php else: ?>
        <div class="cart-container">
            <!-- Header -->
            <div class="cart-header">
                <span>Produk</span>
                <span>Harga</span>
                <span>Jumlah</span>
                <span>Subtotal</span>
                <span></span>
            </div>

            <!-- Cart Items -->
            <?php foreach ($cartItems as $item): ?>
            <div class="cart-item">
                <div class="product-info">
                    <div class="product-image">
                        <img src="<?= getImagePath($item['gambar']); ?>" 
                             alt="<?= htmlspecialchars($item['judul']); ?>"
                             onerror="this.src='uploads/default.jpg'">
                    </div>
                    <div class="product-details">
                        <h3><?= htmlspecialchars($item['judul']); ?></h3>
                        <p class="author"><i class="fas fa-user-pen"></i> <?= htmlspecialchars($item['penulis']); ?></p>
                    </div>
                </div>
                
                <div class="price">
                    Rp <?= formatRupiah($item['harga']); ?>
                </div>
                
                <div class="quantity-control">
                    <a href="cart.php?min=<?= $item['id']; ?>" class="qty-btn">
                        <i class="fas fa-minus"></i>
                    </a>
                    <span class="qty-value"><?= $item['qty']; ?></span>
                    <a href="cart.php?add=<?= $item['id']; ?>" class="qty-btn">
                        <i class="fas fa-plus"></i>
                    </a>
                </div>
                
                <div class="subtotal">
                    Rp <?= formatRupiah($item['subtotal']); ?>
                </div>
                
                <a href="cart.php?hapus=<?= $item['id']; ?>" class="remove-item" onclick="return confirm('Hapus item ini dari keranjang?')">
                    <i class="fas fa-trash-alt"></i>
                </a>
            </div>
            <?php endforeach; ?>

            <!-- Footer -->
            <div class="cart-footer">
                <div class="cart-total">
                    <span class="label">Total Belanja</span>
                    <span class="value">Rp <?= formatRupiah($cartTotal); ?></span>
                </div>
                <div class="action-buttons">
                    <a href="cart.php?hapus_all=1" class="btn-danger" onclick="return confirm('Kosongkan semua item dari keranjang?')">
                        <i class="fas fa-trash-alt"></i> Kosongkan
                    </a>
                    <a href="buku.php" class="btn-secondary">
                        <i class="fas fa-book"></i> Lanjut Belanja
                    </a>
                    <?php if (isset($_SESSION['user'])): ?>
                        <a href="datadiri.php" class="btn-primary">
                            <i class="fas fa-check-circle"></i> Checkout Sekarang
                        </a>
                    <?php else: ?>
                        <a href="login.php" class="btn-primary">
                            <i class="fas fa-lock"></i> Login untuk Checkout
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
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