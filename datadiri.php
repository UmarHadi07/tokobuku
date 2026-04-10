<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/koneksi.php';

if (!isset($_SESSION['user']['id'])) {
    header("Location: login.php");
    exit;
}

// Pastikan cart tidak kosong
if (empty($_SESSION['cart'])) {
    header("Location: cart.php");
    exit;
}

$user_id = $_SESSION['user']['id'];

// Inisialisasi variabel
$error = '';
$success = '';

// Hitung cart count untuk badge
$cartCount = 0;
if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $qty) {
        $cartCount += (int)$qty;
    }
}

/* =========================
   AMBIL ALAMAT UTAMA USER
========================= */
$alamatUtama = mysqli_query($koneksi,
    "SELECT * FROM user_alamat 
     WHERE user_id='$user_id' 
     ORDER BY id DESC 
     LIMIT 1");
$dataAlamat = mysqli_fetch_assoc($alamatUtama);

/* =========================
   SIMPAN DATA
========================= */
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // Validasi input
    $nama   = trim($_POST['nama'] ?? '');
    $hp     = trim($_POST['hp'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    $prov   = trim($_POST['provinsi'] ?? '');
    $kota   = trim($_POST['kota'] ?? '');
    $kec    = trim($_POST['kecamatan'] ?? '');
    $kode   = trim($_POST['kodepos'] ?? '');
    $metode = trim($_POST['metode_bayar'] ?? '');

    // Validasi wajib
    if (empty($nama) || empty($hp) || empty($alamat) || empty($prov) || empty($kota) || empty($kec) || empty($kode) || empty($metode)) {
        $error = "Semua field wajib diisi!";
    } elseif (!preg_match('/^[0-9+\-\s()]+$/', $hp)) {
        $error = "Format nomor HP tidak valid!";
    } elseif (strlen($kode) < 5) {
        $error = "Kode pos minimal 5 digit!";
    } else {
        // Escape string
        $nama   = mysqli_real_escape_string($koneksi, $nama);
        $hp     = mysqli_real_escape_string($koneksi, $hp);
        $alamat = mysqli_real_escape_string($koneksi, $alamat);
        $prov   = mysqli_real_escape_string($koneksi, $prov);
        $kota   = mysqli_real_escape_string($koneksi, $kota);
        $kec    = mysqli_real_escape_string($koneksi, $kec);
        $kode   = mysqli_real_escape_string($koneksi, $kode);
        $metode = mysqli_real_escape_string($koneksi, $metode);

        // Simpan metode bayar ke session
        $_SESSION['metode_bayar'] = $metode;

        $kota_lengkap = $kota . " - " . $kec;

        // Cek apakah sudah punya alamat default
        $cek = mysqli_query($koneksi,
            "SELECT id FROM user_alamat
             WHERE user_id='$user_id' LIMIT 1"
        );

        if (!$cek) {
            $error = "Error database: " . mysqli_error($koneksi);
        } else {
            $success = true;

            if (mysqli_num_rows($cek) > 0) {
                $row = mysqli_fetch_assoc($cek);
                $alamat_id = $row['id'];

                $update_query = "UPDATE user_alamat SET
                    nama_penerima='$nama',
                    no_hp='$hp',
                    alamat='$alamat',
                    kota='$kota_lengkap',
                    provinsi='$prov',
                    kode_pos='$kode'
                    WHERE id='$alamat_id'";

                if (!mysqli_query($koneksi, $update_query)) {
                    $error = "Gagal update alamat: " . mysqli_error($koneksi);
                    $success = false;
                }
            } else {
                $insert_query = "INSERT INTO user_alamat
                    (user_id, nama_penerima, no_hp, alamat, kota, provinsi, kode_pos, is_default)
                    VALUES
                    ('$user_id','$nama','$hp','$alamat','$kota_lengkap','$prov','$kode',1)";

                if (!mysqli_query($koneksi, $insert_query)) {
                    $error = "Gagal simpan alamat: " . mysqli_error($koneksi);
                    $success = false;
                }
            }

            // Jika berhasil simpan, redirect ke checkout
            if ($success) {
                // Pastikan session cart masih ada
                if (empty($_SESSION['cart'])) {
                    $error = "Keranjang belanja kosong. Silakan tambah produk ke keranjang terlebih dahulu.";
                } else {
                    header("Location: checkout.php");
                    exit;
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Pengiriman | BookStore</title>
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

        .nav-right {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        /* ========== CONTAINER ========== */
        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 2rem 5%;
            flex: 1;
        }

        /* ========== FORM CARD ========== */
        .form-card {
            background: white;
            border-radius: 24px;
            border: 1px solid #e2e8f0;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        }

        .form-header {
            background: #f8fafc;
            padding: 1.5rem;
            border-bottom: 1px solid #e2e8f0;
        }

        .form-header h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.5rem;
            font-weight: 600;
            color: #1a252f;
            margin-bottom: 0.25rem;
        }

        .form-header p {
            color: #64748b;
            font-size: 0.85rem;
        }

        .form-body {
            padding: 1.5rem;
        }

        /* Alert Messages */
        .alert {
            padding: 1rem 1.5rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .alert-error {
            background: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }

        .alert-error::before {
            content: "⚠️";
        }

        .alert-success {
            background: #ecfdf5;
            color: #059669;
            border: 1px solid #a7f3d0;
        }

        .alert-success::before {
            content: "✓";
        }

        /* Form Elements */
        .form-group {
            margin-bottom: 1.2rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #1a252f;
            font-size: 0.85rem;
        }

        .form-group label i {
            margin-right: 6px;
            color: #2c3e50;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 12px 16px;
            border: 1.5px solid #e2e8f0;
            border-radius: 12px;
            font-family: 'Inter', sans-serif;
            font-size: 0.85rem;
            transition: all 0.2s ease;
        }

        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: #2c3e50;
            box-shadow: 0 0 0 3px rgba(44, 62, 80, 0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        /* Button */
        .btn-alamat {
            background: #f1f5f9;
            color: #2c3e50;
            border: 1px solid #e2e8f0;
            padding: 10px 20px;
            border-radius: 40px;
            font-size: 0.85rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s ease;
            margin-bottom: 1.5rem;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-alamat:hover {
            background: #2c3e50;
            color: white;
            border-color: #2c3e50;
        }

        .btn-submit {
            width: 100%;
            background: #2c3e50;
            color: white;
            border: none;
            padding: 14px;
            border-radius: 40px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 0.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-submit:hover {
            background: #1a252f;
            transform: translateY(-2px);
        }

        /* Metode Pembayaran */
        .metode-title {
            font-size: 1rem;
            font-weight: 600;
            margin-top: 1rem;
            margin-bottom: 1rem;
            color: #1a252f;
        }

        .metode-wrapper {
            display: flex;
            flex-direction: column;
            gap: 12px;
            margin-bottom: 1.5rem;
        }

        .metode-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px;
            border: 2px solid #e2e8f0;
            border-radius: 16px;
            cursor: pointer;
            transition: all 0.2s ease;
            background: white;
        }

        .metode-item:hover {
            border-color: #2c3e50;
            background: #f8fafc;
        }

        .metode-item input[type="radio"] {
            width: 20px;
            height: 20px;
            accent-color: #2c3e50;
            margin: 0;
        }

        .metode-text {
            flex: 1;
        }

        .metode-title-item {
            font-weight: 700;
            font-size: 0.9rem;
            color: #1a252f;
            display: block;
            margin-bottom: 4px;
        }

        .metode-desc {
            font-size: 0.75rem;
            color: #64748b;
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
        @media (max-width: 768px) {
            .navbar {
                flex-wrap: wrap;
                height: auto;
                padding: 0.8rem 5%;
                gap: 1rem;
            }

            .nav-left, .nav-right {
                flex-wrap: wrap;
            }

            .form-row {
                grid-template-columns: 1fr;
                gap: 0;
            }

            .footer-top {
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            }
        }

        @media (max-width: 600px) {
            .container {
                padding: 1rem;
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
    <div class="form-card">
        <div class="form-header">
            <h2><i class="fas fa-truck"></i> Data Pengiriman</h2>
            <p>Isi data penerima dan alamat untuk pengiriman pesanan</p>
        </div>

        <div class="form-body">
            <?php if (!empty($error)): ?>
                <div class="alert alert-error">
                    <?= htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success">
                    Data berhasil disimpan! Mengalihkan ke checkout...
                </div>
            <?php endif; ?>

            <?php if($dataAlamat): ?>
            <button type="button" id="isiAlamat" class="btn-alamat">
                <i class="fas fa-address-card"></i> Gunakan Alamat Sebelumnya
            </button>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label><i class="fas fa-user"></i> Nama Penerima</label>
                    <input type="text" name="nama" placeholder="Masukkan nama lengkap penerima" required>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-phone"></i> No HP / WhatsApp</label>
                    <input type="text" name="hp" placeholder="Contoh: 081234567890" required>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-map-marker-alt"></i> Alamat Lengkap</label>
                    <textarea name="alamat" placeholder="Nama jalan, nomor rumah, RT/RW, patokan" required></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-map"></i> Provinsi</label>
                        <input type="text" name="provinsi" placeholder="Contoh: DKI Jakarta" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-city"></i> Kota / Kabupaten</label>
                        <input type="text" name="kota" placeholder="Contoh: Jakarta Selatan" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-location-dot"></i> Kecamatan</label>
                        <input type="text" name="kecamatan" placeholder="Contoh: Kebayoran Baru" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-mail-bulk"></i> Kode Pos</label>
                        <input type="text" name="kodepos" placeholder="Contoh: 12120" required>
                    </div>
                </div>

                <div class="metode-title">
                    <i class="fas fa-credit-card"></i> Metode Pembayaran
                </div>

                <div class="metode-wrapper">
                    <label class="metode-item">
                        <input type="radio" name="metode_bayar" value="qris" required>
                        <div class="metode-text">
                            <span class="metode-title-item">
                                <i class="fas fa-qrcode"></i> QRIS (All Payment)
                            </span>
                            <span class="metode-desc">OVO, DANA, GoPay, ShopeePay, Mobile Banking, dll</span>
                        </div>
                    </label>

                    <label class="metode-item">
                        <input type="radio" name="metode_bayar" value="cod" required>
                        <div class="metode-text">
                            <span class="metode-title-item">
                                <i class="fas fa-money-bill-wave"></i> Bayar di Tempat (COD)
                            </span>
                            <span class="metode-desc">Bayar tunai saat barang diterima</span>
                        </div>
                    </label>
                </div>

                <button type="submit" class="btn-submit">
                    <i class="fas fa-arrow-right"></i> Simpan & Lanjut Checkout
                </button>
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
                <li><a href="#"><i class="fas fa-chevron-right"></i> Fiksi & Novel</a></li>
                <li><a href="#"><i class="fas fa-chevron-right"></i> Non-Fiksi</a></li>
                <li><a href="#"><i class="fas fa-chevron-right"></i> Pengembangan Diri</a></li>
                <li><a href="#"><i class="fas fa-chevron-right"></i> Bisnis & Ekonomi</a></li>
                <li><a href="#"><i class="fas fa-chevron-right"></i> Teknologi</a></li>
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

    // Validasi form sebelum submit
    document.querySelector('form').addEventListener('submit', function(e) {
        const requiredFields = ['nama', 'hp', 'alamat', 'provinsi', 'kota', 'kecamatan', 'kodepos'];
        let isValid = true;

        requiredFields.forEach(field => {
            const input = document.querySelector(`[name="${field}"]`);
            if (!input.value.trim()) {
                input.style.borderColor = '#dc2626';
                isValid = false;
            } else {
                input.style.borderColor = '#e2e8f0';
            }
        });

        // Validasi metode pembayaran
        const metodeBayar = document.querySelector('input[name="metode_bayar"]:checked');
        if (!metodeBayar) {
            alert('Silakan pilih metode pembayaran!');
            isValid = false;
        }

        if (!isValid) {
            e.preventDefault();
            alert('Mohon lengkapi semua field yang wajib diisi!');
            return false;
        }

        // Disable button untuk mencegah double submit
        const submitBtn = document.querySelector('.btn-submit');
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...';
    });

    <?php if($dataAlamat): ?>
    // Isi alamat sebelumnya
    document.getElementById('isiAlamat').addEventListener('click', function(){
        document.querySelector('[name="nama"]').value = "<?= addslashes($dataAlamat['nama_penerima']) ?>";
        document.querySelector('[name="hp"]').value = "<?= addslashes($dataAlamat['no_hp']) ?>";
        document.querySelector('[name="alamat"]').value = "<?= addslashes($dataAlamat['alamat']) ?>";
        document.querySelector('[name="kodepos"]').value = "<?= addslashes($dataAlamat['kode_pos']) ?>";
        
        let kotaLengkap = "<?= addslashes($dataAlamat['kota']) ?>";
        let provinsi = "<?= addslashes($dataAlamat['provinsi']) ?>";
        
        let parts = kotaLengkap.split(" - ");
        let kota = parts[0] ?? '';
        let kec = parts[1] ?? '';
        
        document.querySelector('[name="provinsi"]').value = provinsi;
        document.querySelector('[name="kota"]').value = kota;
        document.querySelector('[name="kecamatan"]').value = kec;
    });
    <?php endif; ?>
</script>

</body>
</html>