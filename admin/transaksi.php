<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

require_once __DIR__ . '/../config/koneksi.php';

// Cek apakah admin sudah login
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

// Hitung total pesan belum dibaca untuk badge
$total_unread = 0;
$query_unread = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM contact_messages WHERE status = 'unread'");
if ($query_unread) {
    $total_unread = mysqli_fetch_assoc($query_unread)['total'];
}

// Fungsi format rupiah
function formatRupiah($number) {
    if ($number === null || $number === '') {
        return '0';
    }
    return number_format((float)$number, 0, ',', '.');
}

/* =========================
   UPDATE STATUS PESANAN
========================= */
if (isset($_GET['aksi'], $_GET['id'])) {
    $id = (int) $_GET['id'];
    $aksi = $_GET['aksi'];

    if ($aksi == 'konfirmasi') {
        mysqli_query($koneksi, "UPDATE transaksi SET status='Diproses' WHERE id=$id");
        $_SESSION['success'] = "Pembayaran berhasil dikonfirmasi! Pesanan sedang diproses.";
    }

    if ($aksi == 'kirim') {
        mysqli_query($koneksi, "UPDATE transaksi SET status='Dikirim' WHERE id=$id");
        $_SESSION['success'] = "Status pesanan berhasil diupdate menjadi Dikirim!";
    }

    if ($aksi == 'selesai') {
        mysqli_query($koneksi, "UPDATE transaksi SET status='Selesai' WHERE id=$id");
        $_SESSION['success'] = "Status pesanan berhasil diupdate menjadi Selesai!";
    }

    if ($aksi == 'batal') {
        mysqli_query($koneksi, "UPDATE transaksi SET status='Dibatalkan' WHERE id=$id");
        $_SESSION['success'] = "Pesanan berhasil dibatalkan!";
    }

    header("Location: transaksi.php");
    exit;
}

/* =========================
   PROSES HAPUS TRANSAKSI
========================= */
if (isset($_GET['hapus'])) {
    $id = (int) $_GET['hapus'];
    
    // Hapus detail transaksi terlebih dahulu
    mysqli_query($koneksi, "DELETE FROM transaksi_detail WHERE transaksi_id = $id");
    
    // Hapus transaksi
    $query = "DELETE FROM transaksi WHERE id = $id";
    if (mysqli_query($koneksi, $query)) {
        $_SESSION['success'] = "Transaksi berhasil dihapus!";
    } else {
        $_SESSION['error'] = "Gagal menghapus transaksi: " . mysqli_error($koneksi);
    }
    
    header("Location: transaksi.php");
    exit;
}

/* =========================
   CEK KOLOM PAYMENT_METHOD
========================= */
$cek_kolom_payment = mysqli_query($koneksi, "SHOW COLUMNS FROM transaksi LIKE 'payment_method'");
$payment_method_ada = mysqli_num_rows($cek_kolom_payment) > 0;

if (!$payment_method_ada) {
    mysqli_query($koneksi, "ALTER TABLE transaksi ADD COLUMN payment_method VARCHAR(50) DEFAULT 'COD'");
}

/* =========================
   AMBIL DATA TRANSAKSI (dengan alamat)
========================= */
$q = mysqli_query($koneksi,
    "SELECT 
        t.id,
        u.nama AS nama_user,
        t.total,
        t.status,
        t.created_at,
        t.payment_method,
        GROUP_CONCAT(
            DISTINCT CONCAT(b.judul, ' (', d.qty, ')')
            SEPARATOR '||'
        ) AS buku_dibeli,
        ua.nama_penerima,
        ua.no_hp,
        ua.alamat,
        ua.kota,
        ua.provinsi,
        ua.kode_pos
     FROM transaksi t
     JOIN users u ON t.user_id = u.id
     LEFT JOIN transaksi_detail d ON d.transaksi_id = t.id
     LEFT JOIN buku b ON d.buku_id = b.id
     LEFT JOIN (
         SELECT user_id, nama_penerima, no_hp, alamat, kota, provinsi, kode_pos
         FROM user_alamat
         WHERE id IN (SELECT MAX(id) FROM user_alamat GROUP BY user_id)
     ) ua ON ua.user_id = t.user_id
     GROUP BY t.id
     ORDER BY t.created_at DESC"
);

if (!$q) {
    die('Query error: ' . mysqli_error($koneksi));
}

// Get statistics
$total_transaksi = mysqli_num_rows($q);
$total_pendapatan = 0;
$total_menunggu = 0;
$total_diproses = 0;
$total_dikirim = 0;
$total_selesai = 0;
$total_dibatalkan = 0;

mysqli_data_seek($q, 0);
while ($t = mysqli_fetch_assoc($q)) {
    $total_pendapatan += $t['total'];
    if ($t['status'] == 'Menunggu Pembayaran' || $t['status'] == 'Menunggu Konfirmasi') $total_menunggu++;
    if ($t['status'] == 'Diproses') $total_diproses++;
    if ($t['status'] == 'Dikirim') $total_dikirim++;
    if ($t['status'] == 'Selesai') $total_selesai++;
    if ($t['status'] == 'Dibatalkan') $total_dibatalkan++;
}
mysqli_data_seek($q, 0);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Transaksi | BookStore Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400..900;1,400..900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <style>
        *{margin:0;padding:0;box-sizing:border-box;}
        body{font-family:'Inter',sans-serif;background:linear-gradient(135deg,#f5f7fa 0%,#e9ecef 100%);min-height:100vh;display:flex;flex-direction:column;}
        
        /* ========== NAVBAR ELEGAN & MINIMALIS ========== */
        .navbar {
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(10px);
            padding: 0 6%;
            height: 70px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 1000;
            border-bottom: 1px solid rgba(0, 0, 0, 0.06);
            transition: all 0.3s ease;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.02);
        }

        .navbar.scrolled {
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            background: rgba(255, 255, 255, 0.98);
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
            position: relative;
        }

        .logo-icon {
            width: 36px;
            height: 36px;
            background: linear-gradient(135deg, #2c3e50 0%, #1a252f 100%);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 18px;
            transition: transform 0.3s ease;
        }

        .logo:hover .logo-icon {
            transform: scale(1.05);
        }

        .logo span {
            font-family: 'Playfair Display', serif;
            font-size: 1.3rem;
            font-weight: 700;
            background: linear-gradient(135deg, #2c3e50 0%, #1a252f 100%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            letter-spacing: -0.3px;
        }

        .nav-menu {
            display: flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            color: #4a5568;
            font-size: 0.85rem;
            font-weight: 500;
            padding: 8px 18px;
            border-radius: 40px;
            transition: all 0.3s ease;
            position: relative;
        }

        .nav-menu i {
            font-size: 1rem;
            transition: transform 0.2s ease;
        }

        .nav-menu:hover {
            background: #f1f5f9;
            color: #1a252f;
        }

        .nav-menu:hover i {
            transform: translateY(-2px);
        }

        .nav-menu.active {
            background: linear-gradient(135deg, #2c3e50 0%, #1a252f 100%);
            color: white;
            box-shadow: 0 4px 12px rgba(44, 62, 80, 0.2);
        }

        .nav-menu.active i {
            color: white;
        }

        .badge-count {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #dc2626;
            color: white;
            font-size: 0.6rem;
            font-weight: 600;
            padding: 2px 6px;
            border-radius: 20px;
            min-width: 18px;
            text-align: center;
        }

        .user-badge {
            display: flex;
            align-items: center;
            gap: 10px;
            background: linear-gradient(135deg, #f1f5f9 0%, #e9ecef 100%);
            padding: 6px 16px 6px 12px;
            border-radius: 40px;
            font-size: 0.85rem;
            font-weight: 500;
            color: #2c3e50;
            transition: all 0.3s ease;
            border: 1px solid rgba(0, 0, 0, 0.04);
        }

        .user-badge i {
            font-size: 1rem;
            color: #2c3e50;
        }

        .user-badge:hover {
            background: #e9ecef;
            transform: translateY(-1px);
        }

        .logout-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            color: #dc2626;
            font-size: 0.85rem;
            font-weight: 500;
            padding: 8px 18px;
            border-radius: 40px;
            transition: all 0.3s ease;
            background: rgba(220, 38, 38, 0.08);
        }

        .logout-btn:hover {
            background: #dc2626;
            color: white;
            transform: translateY(-2px);
        }

        .logout-btn:hover i {
            color: white;
        }

        .nav-right {
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }

        /* ========== CONTAINER ========== */
        .container{max-width:1400px;margin:0 auto;padding:2rem 5%;}
        .page-header{margin-bottom:2rem;}
        .page-header h2{font-family:'Playfair Display',serif;font-size:1.8rem;font-weight:600;color:#1a252f;margin-bottom:0.5rem;}
        .page-header p{color:#64748b;font-size:0.9rem;}
        
        /* ALERT */
        .alert{padding:1rem 1.2rem;border-radius:16px;margin-bottom:1.5rem;display:flex;align-items:center;gap:12px;}
        .alert-success{background:#d1fae5;color:#065f46;border:1px solid #a7f3d0;}
        .alert-error{background:#fee2e2;color:#991b1b;border:1px solid #fecaca;}
        
        /* STATS CARDS */
        .stats-wrapper{background:white;border-radius:20px;border:1px solid #e2e8f0;padding:0.5rem;margin-bottom:2rem;overflow-x:auto;}
        .stats-grid{display:flex;min-width:800px;}
        .stat-card{flex:1;display:flex;align-items:center;gap:1rem;padding:1rem 1.2rem;background:white;transition:all 0.3s;border-right:1px solid #e2e8f0;}
        .stat-card:last-child{border-right:none;}
        .stat-card:hover{background:#f8fafc;}
        .stat-icon{width:48px;height:48px;border-radius:16px;display:flex;align-items:center;justify-content:center;font-size:1.4rem;}
        .stat-info h4{font-size:1.3rem;font-weight:700;color:#2c3e50;margin-bottom:0.25rem;}
        .stat-info p{font-size:0.7rem;color:#64748b;}
        
        /* TABLE */
        .transaction-table{width:100%;background:white;border-radius:24px;border-collapse:collapse;overflow:hidden;border:1px solid #e2e8f0;}
        .transaction-table th{background:#f8fafc;padding:1rem;text-align:left;font-weight:600;color:#1a252f;font-size:0.85rem;border-bottom:1px solid #e2e8f0;}
        .transaction-table td{padding:1rem;border-bottom:1px solid #e2e8f0;font-size:0.85rem;vertical-align:middle;}
        .transaction-table tr:hover td{background:#f8fafc;}
        .transaction-table tr:last-child td{border-bottom:none;}
        
        /* BADGES */
        .status-badge{display:inline-block;padding:4px 12px;border-radius:30px;font-size:0.7rem;font-weight:600;}
        .status-menunggu-pembayaran{background:#fef3c7;color:#d97706;}
        .status-diproses{background:#dbeafe;color:#2563eb;}
        .status-dikirim{background:#c7d2fe;color:#4338ca;}
        .status-selesai{background:#d1fae5;color:#059669;}
        .status-dibatalkan{background:#fee2e2;color:#dc2626;}
        
        .payment-badge{display:inline-block;padding:3px 10px;border-radius:20px;font-size:0.65rem;font-weight:600;}
        .payment-cod{background:#e0e7ff;color:#3730a3;}
        .payment-qris{background:#dcfce7;color:#166534;}
        
        /* ACTION BUTTONS */
        .action-buttons{display:flex;gap:8px;flex-wrap:wrap;}
        .btn-action{display:inline-flex;align-items:center;gap:5px;padding:6px 14px;border-radius:30px;text-decoration:none;font-size:0.7rem;font-weight:500;transition:all 0.2s;border:none;cursor:pointer;}
        .btn-konfirmasi{background:#f59e0b;color:white;}
        .btn-konfirmasi:hover{background:#d97706;}
        .btn-kirim{background:#2563eb;color:white;}
        .btn-kirim:hover{background:#1d4ed8;}
        .btn-selesai{background:#059669;color:white;}
        .btn-selesai:hover{background:#047857;}
        .btn-batal{background:#6b7280;color:white;}
        .btn-batal:hover{background:#4b5563;}
        .btn-hapus{background:#dc2626;color:white;}
        .btn-hapus:hover{background:#b91c1c;}
        .btn-alamat{background:#2c3e50;color:white;}
        .btn-alamat:hover{background:#1a252f;}
        
        /* MODAL ALAMAT - ELEGAN & MINIMALIS */
        .modal{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.4);backdrop-filter:blur(8px);z-index:2000;justify-content:center;align-items:center;}
        .modal.active{display:flex;}
        .modal-content{background:white;border-radius:32px;width:90%;max-width:480px;overflow:hidden;box-shadow:0 25px 50px -12px rgba(0,0,0,0.25);animation:modalFadeIn 0.3s ease-out;}
        
        @keyframes modalFadeIn {
            from { opacity: 0; transform: scale(0.95); }
            to { opacity: 1; transform: scale(1); }
        }
        
        .modal-header{background:linear-gradient(135deg,#2c3e50 0%,#1a252f 100%);padding:1.5rem 1.8rem;display:flex;justify-content:space-between;align-items:center;}
        .modal-header h3{font-family:'Playfair Display',serif;font-size:1.3rem;font-weight:600;color:white;margin:0;display:flex;align-items:center;gap:10px;}
        .modal-header h3 i{font-size:1.2rem;opacity:0.9;}
        .close-modal{background:rgba(255,255,255,0.2);border:none;width:32px;height:32px;border-radius:50%;cursor:pointer;color:white;font-size:1.2rem;transition:all 0.2s;display:flex;align-items:center;justify-content:center;}
        .close-modal:hover{background:rgba(255,255,255,0.3);transform:rotate(90deg);}
        
        .modal-body{padding:1.8rem;}
        
        /* Address Card */
        .address-card{background:#f8fafc;border-radius:20px;padding:1.2rem;margin-bottom:1rem;}
        .address-header{display:flex;align-items:center;gap:12px;margin-bottom:1rem;padding-bottom:0.75rem;border-bottom:2px solid #e2e8f0;}
        .address-header i{font-size:1.5rem;color:#2c3e50;}
        .address-header .title{font-weight:700;color:#1a252f;font-size:0.9rem;letter-spacing:0.5px;}
        
        .address-row{display:flex;margin-bottom:1rem;align-items:flex-start;}
        .address-icon{width:32px;color:#64748b;font-size:0.9rem;margin-top:2px;}
        .address-label{width:100px;font-size:0.7rem;color:#64748b;font-weight:500;letter-spacing:0.3px;text-transform:uppercase;margin-top:2px;}
        .address-value{flex:1;font-size:0.9rem;color:#1a252f;font-weight:500;line-height:1.5;}
        
        .divider{height:1px;background:linear-gradient(90deg,transparent,#e2e8f0,transparent);margin:1rem 0;}
        
        .info-note{background:#f1f5f9;border-radius:12px;padding:0.8rem 1rem;display:flex;align-items:center;gap:10px;margin-top:0.5rem;}
        .info-note i{color:#2c3e50;font-size:0.8rem;}
        .info-note span{font-size:0.7rem;color:#64748b;}
        
        .book-list{max-width:300px;font-size:0.8rem;line-height:1.4;}
        .empty-state{text-align:center;padding:3rem;color:#64748b;}
        
        /* FOOTER */
        .footer{background:#1a252f;color:#94a3b8;margin-top:4rem;}
        .footer-top{padding:3rem 8% 2rem;display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:2rem;border-bottom:1px solid rgba(255,255,255,0.1);}
        .footer-section h4{font-family:'Playfair Display',serif;color:white;font-size:1.1rem;margin-bottom:1.2rem;position:relative;display:inline-block;}
        .footer-section h4::after{content:'';position:absolute;bottom:-6px;left:0;width:40px;height:2px;background:#2c3e50;}
        .footer-section p{font-size:0.85rem;line-height:1.6;margin-bottom:0.5rem;}
        .footer-section ul{list-style:none;}
        .footer-section ul li{margin-bottom:0.75rem;}
        .footer-section ul li a{color:#94a3b8;text-decoration:none;font-size:0.85rem;transition:all 0.2s;}
        .footer-section ul li a:hover{color:white;padding-left:5px;}
        .social-links{display:flex;gap:15px;margin-top:1rem;}
        .social-links a{width:36px;height:36px;background:rgba(255,255,255,0.1);border-radius:50%;display:flex;align-items:center;justify-content:center;color:#94a3b8;transition:all 0.3s;}
        .social-links a:hover{background:#2c3e50;color:white;transform:translateY(-3px);}
        .footer-bottom{padding:1.5rem 8%;text-align:center;font-size:0.75rem;}
        .footer-brand-bottom{display:flex;align-items:center;justify-content:center;gap:10px;margin-bottom:0.75rem;}
        .footer-brand-bottom .logo-icon{width:28px;height:28px;background:#2c3e50;border-radius:8px;display:flex;align-items:center;justify-content:center;color:white;font-size:12px;}
        
        @media (max-width: 1024px) {
            .nav-menu span {
                display: none;
            }
            .nav-menu i {
                font-size: 1.2rem;
            }
            .nav-menu {
                padding: 10px 14px;
            }
        }
        
        @media (max-width:900px){
            .navbar{flex-wrap:wrap;height:auto;padding:0.8rem 5%;gap:1rem;}
            .nav-left,.nav-right{flex-wrap:wrap;}
            .stats-wrapper{overflow-x:auto;}
        }
        @media (max-width:768px){
            .container{padding:1rem;}
            .transaction-table{font-size:0.75rem;}
            .transaction-table th,.transaction-table td{padding:0.75rem 0.5rem;}
            .book-list{max-width:180px;font-size:0.7rem;}
            .modal-body{padding:1.2rem;}
            .address-label{width:80px;font-size:0.65rem;}
            .address-value{font-size:0.8rem;}
        }
        @media (max-width:576px){
            .transaction-table th:nth-child(3),.transaction-table td:nth-child(3),
            .transaction-table th:nth-child(4),.transaction-table td:nth-child(4){display:none;}
            .user-badge span {
                display: none;
            }
            .user-badge {
                padding: 8px 12px;
            }
        }
    </style>
</head>
<body>

<!-- ========== NAVBAR ELEGAN & MINIMALIS ========== -->
<nav class="navbar">
    <div class="nav-left">
        <a href="index.php" class="logo">
            <div class="logo-icon"><i class="fas fa-book-open"></i></div>
            <span>BookStore</span>
        </a>
        <a href="index.php" class="nav-menu">
            <i class="fas fa-chart-line"></i>
            <span>Dashboard</span>
        </a>
        <a href="stok.php" class="nav-menu">
            <i class="fas fa-boxes"></i>
            <span>Stok</span>
        </a>
        <a href="transaksi.php" class="nav-menu active">
            <i class="fas fa-receipt"></i>
            <span>Transaksi</span>
        </a>
        <a href="list_user.php" class="nav-menu">
            <i class="fas fa-users"></i>
            <span>User</span>
        </a>
        <a href="chat_user.php" class="nav-menu">
            <i class="fas fa-comments"></i>
            <span>Pesan</span>
            <?php if ($total_unread > 0): ?>
                <span class="badge-count"><?= $total_unread; ?></span>
            <?php endif; ?>
        </a>
    </div>
    <div class="nav-right">
        <div class="user-badge">
            <i class="fas fa-crown"></i>
            <span><?= htmlspecialchars($_SESSION['user']['nama']); ?></span>
        </div>
        <a href="logout.php" class="logout-btn" onclick="return confirm('Yakin ingin logout?')">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>
    </div>
</nav>

<!-- ========== MAIN CONTENT ========== -->
<section class="container">
    <div class="page-header">
        <h2><i class="fas fa-receipt"></i> Data Transaksi</h2>
        <p>Kelola, pantau status, konfirmasi pembayaran, dan hapus pesanan pelanggan</p>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle"></i><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
    <?php endif; ?>
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-error"><i class="fas fa-times-circle"></i><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
    <?php endif; ?>

    <div class="stats-wrapper">
        <div class="stats-grid">
            <div class="stat-card"><div class="stat-icon" style="background:#f1f5f9;color:#2c3e50;"><i class="fas fa-receipt"></i></div><div class="stat-info"><h4><?= number_format($total_transaksi); ?></h4><p>Total Transaksi</p></div></div>
            <div class="stat-card"><div class="stat-icon" style="background:#fef3c7;color:#d97706;"><i class="fas fa-clock"></i></div><div class="stat-info"><h4><?= number_format($total_menunggu); ?></h4><p>Menunggu Pembayaran</p></div></div>
            <div class="stat-card"><div class="stat-icon" style="background:#dbeafe;color:#2563eb;"><i class="fas fa-cogs"></i></div><div class="stat-info"><h4><?= number_format($total_diproses); ?></h4><p>Diproses</p></div></div>
            <div class="stat-card"><div class="stat-icon" style="background:#c7d2fe;color:#4338ca;"><i class="fas fa-truck"></i></div><div class="stat-info"><h4><?= number_format($total_dikirim); ?></h4><p>Dikirim</p></div></div>
            <div class="stat-card"><div class="stat-icon" style="background:#d1fae5;color:#059669;"><i class="fas fa-check-circle"></i></div><div class="stat-info"><h4><?= number_format($total_selesai); ?></h4><p>Selesai</p></div></div>
            <div class="stat-card"><div class="stat-icon" style="background:#f1f5f9;color:#2c3e50;"><i class="fas fa-money-bill-wave"></i></div><div class="stat-info"><h4>Rp <?= formatRupiah($total_pendapatan); ?></h4><p>Total Pendapatan</p></div></div>
        </div>
    </div>

    <table class="transaction-table">
        <thead>
            <tr><th>ID</th><th>Pelanggan</th><th>Pembayaran</th><th>Buku Dibeli</th><th>Total</th><th>Status</th><th>Tanggal</th><th>Aksi</th></tr>
        </thead>
        <tbody>
            <?php if (mysqli_num_rows($q) > 0): ?>
                <?php while ($t = mysqli_fetch_assoc($q)): ?>
                <tr>
                    <td><strong>#<?= $t['id']; ?></strong></td>
                    <td><i class="fas fa-user"></i> <?= htmlspecialchars($t['nama_user']); ?></td>
                    <td><span class="payment-badge payment-<?= strtolower($t['payment_method'] ?? 'cod'); ?>"><i class="fas fa-<?= ($t['payment_method'] ?? 'COD') == 'COD' ? 'truck' : 'qrcode'; ?>"></i> <?= $t['payment_method'] ?? 'COD'; ?></span></td>
                    <td class="book-list"><?php if (!empty($t['buku_dibeli'])) { $books = explode('||', $t['buku_dibeli']); foreach ($books as $book) { echo '<div><i class="fas fa-book" style="color:#2c3e50;margin-right:4px;"></i>' . htmlspecialchars(trim($book)) . '</div>'; } } else { echo '<span style="color:#94a3b8;">-</span>'; } ?></td>
                    <td><strong>Rp <?= formatRupiah($t['total']); ?></strong></td>
                    <td><span class="status-badge status-<?= strtolower(str_replace(' ', '-', $t['status'])); ?>"><?= $t['status']; ?></span></td>
                    <td><i class="fas fa-calendar-alt"></i> <?= date('d/m/Y H:i', strtotime($t['created_at'])); ?></td>
                    <td>
                        <div class="action-buttons">
                            <?php if (!empty($t['nama_penerima'])): ?>
                                <button class="btn-action btn-alamat" onclick="showAlamatModal(<?= $t['id']; ?>, '<?= addslashes($t['nama_penerima']); ?>', '<?= addslashes($t['no_hp']); ?>', '<?= addslashes($t['alamat']); ?>', '<?= addslashes($t['kota']); ?>', '<?= addslashes($t['provinsi']); ?>', '<?= addslashes($t['kode_pos']); ?>')"><i class="fas fa-map-marker-alt"></i> Alamat</button>
                            <?php endif; ?>
                            <?php if ($t['status'] == 'Menunggu Pembayaran' || $t['status'] == 'Menunggu Konfirmasi'): ?>
                                <a class="btn-action btn-konfirmasi" href="?aksi=konfirmasi&id=<?= $t['id']; ?>" onclick="return confirm('Konfirmasi pembayaran untuk pesanan ini?')"><i class="fas fa-check-double"></i> Konfirmasi</a>
                            <?php endif; ?>
                            <?php if ($t['status'] == 'Diproses'): ?>
                                <a class="btn-action btn-kirim" href="?aksi=kirim&id=<?= $t['id']; ?>" onclick="return confirm('Konfirmasi pengiriman pesanan ini?')"><i class="fas fa-truck"></i> Kirim</a>
                            <?php endif; ?>
                            <?php if ($t['status'] == 'Dikirim'): ?>
                                <a class="btn-action btn-selesai" href="?aksi=selesai&id=<?= $t['id']; ?>" onclick="return confirm('Tandai pesanan ini sebagai selesai?')"><i class="fas fa-check"></i> Selesaikan</a>
                            <?php endif; ?>
                            <?php if ($t['status'] == 'Menunggu Pembayaran' || $t['status'] == 'Menunggu Konfirmasi' || $t['status'] == 'Diproses'): ?>
                                <a class="btn-action btn-batal" href="?aksi=batal&id=<?= $t['id']; ?>" onclick="return confirm('Batalkan pesanan ini?')"><i class="fas fa-times"></i> Batal</a>
                            <?php endif; ?>
                            <a class="btn-action btn-hapus" href="?hapus=<?= $t['id']; ?>" onclick="return confirm('Yakin ingin menghapus transaksi #<?= $t['id']; ?>?')"><i class="fas fa-trash"></i> Hapus</a>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="8" class="empty-state"><i class="fas fa-inbox"></i> Belum ada transaksi</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</section>

<!-- MODAL ALAMAT - ELEGAN & MINIMALIS -->
<div id="alamatModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-location-dot"></i> Detail Alamat Pengiriman</h3>
            <button class="close-modal" onclick="closeAlamatModal()">&times;</button>
        </div>
        <div class="modal-body" id="alamatContent"></div>
    </div>
</div>

<!-- ========== FOOTER ELEGAN ========== -->
<footer class="footer">
    <div class="footer-top">
        <div class="footer-section">
            <h4><i class="fas fa-book-open"></i> BookStore Admin</h4>
            <p>Panel administrator untuk mengelola toko buku online.</p>
            <p><i class="fas fa-map-marker-alt"></i> Jakarta, Indonesia</p>
            <p><i class="fas fa-envelope"></i> admin@bookstore.com</p>
            <p><i class="fas fa-phone"></i> (021) 1234-5678</p>
        </div>

        <div class="footer-section">
            <h4>Menu</h4>
            <ul>
                <li><a href="index.php"><i class="fas fa-chevron-right"></i> Dashboard</a></li>
                <li><a href="stok.php"><i class="fas fa-chevron-right"></i> Manajemen Stok</a></li>
                <li><a href="transaksi.php"><i class="fas fa-chevron-right"></i> Transaksi</a></li>
                <li><a href="list_user.php"><i class="fas fa-chevron-right"></i> User</a></li>
                <li><a href="chat_user.php"><i class="fas fa-chevron-right"></i> Pesan Customer</a></li>
            </ul>
        </div>

        <div class="footer-section">
            <h4>Informasi</h4>
            <ul>
                <li><a href="#"><i class="fas fa-chevron-right"></i> Tentang Kami</a></li>
                <li><a href="#"><i class="fas fa-chevron-right"></i> Kebijakan Privasi</a></li>
                <li><a href="#"><i class="fas fa-chevron-right"></i> Syarat & Ketentuan</a></li>
            </ul>
        </div>

        <div class="footer-section">
            <h4>Ikuti Kami</h4>
            <p>Dapatkan info terbaru</p>
            <div class="social-links">
                <a href="#"><i class="fab fa-facebook-f"></i></a>
                <a href="#"><i class="fab fa-twitter"></i></a>
                <a href="#"><i class="fab fa-instagram"></i></a>
            </div>
        </div>
    </div>
    <div class="footer-bottom">
        <div class="footer-brand-bottom">
            <div class="logo-icon"><i class="fas fa-book-open"></i></div>
            <span style="font-family:'Playfair Display',serif;font-weight:600;">BookStore Admin</span>
        </div>
        <p>&copy; <?= date('Y'); ?> BookStore. All rights reserved.</p>
    </div>
</footer>

<script>
    window.addEventListener("scroll", function(){document.querySelector(".navbar").classList.toggle("scrolled", window.scrollY > 60);});
    
    function showAlamatModal(id, nama, hp, alamat, kota, provinsi, kodepos) {
        document.getElementById('alamatContent').innerHTML = `
            <div class="address-card">
                <div class="address-header">
                    <i class="fas fa-receipt"></i>
                    <span class="title">INFORMASI PENGIRIMAN</span>
                </div>
                
                <div class="address-row">
                    <div class="address-icon"><i class="fas fa-hashtag"></i></div>
                    <div class="address-label">ID Transaksi</div>
                    <div class="address-value">#${id}</div>
                </div>
                
                <div class="divider"></div>
                
                <div class="address-row">
                    <div class="address-icon"><i class="fas fa-user"></i></div>
                    <div class="address-label">Penerima</div>
                    <div class="address-value">${escapeHtml(nama)}</div>
                </div>
                
                <div class="address-row">
                    <div class="address-icon"><i class="fas fa-phone"></i></div>
                    <div class="address-label">No. Telepon</div>
                    <div class="address-value">${escapeHtml(hp)}</div>
                </div>
                
                <div class="divider"></div>
                
                <div class="address-row">
                    <div class="address-icon"><i class="fas fa-map-pin"></i></div>
                    <div class="address-label">Alamat</div>
                    <div class="address-value">${escapeHtml(alamat)}</div>
                </div>
                
                <div class="address-row">
                    <div class="address-icon"><i class="fas fa-city"></i></div>
                    <div class="address-label">Kota</div>
                    <div class="address-value">${escapeHtml(kota)}</div>
                </div>
                
                <div class="address-row">
                    <div class="address-icon"><i class="fas fa-globe"></i></div>
                    <div class="address-label">Provinsi</div>
                    <div class="address-value">${escapeHtml(provinsi)}</div>
                </div>
                
                <div class="address-row">
                    <div class="address-icon"><i class="fas fa-mail-bulk"></i></div>
                    <div class="address-label">Kode Pos</div>
                    <div class="address-value">${escapeHtml(kodepos)}</div>
                </div>
            </div>
            
            <div class="info-note">
                <i class="fas fa-truck-fast"></i>
                <span>Pastikan alamat pengiriman sudah sesuai sebelum mengirim pesanan</span>
            </div>
        `;
        document.getElementById('alamatModal').classList.add('active');
    }
    
    function escapeHtml(str) {
        if (!str) return '-';
        return str.replace(/[&<>]/g, function(m) {
            if (m === '&') return '&amp;';
            if (m === '<') return '&lt;';
            if (m === '>') return '&gt;';
            return m;
        });
    }
    
    function closeAlamatModal() { 
        document.getElementById('alamatModal').classList.remove('active'); 
    }
    
    window.onclick = function(e) { 
        if(e.target.classList.contains('modal')) e.target.classList.remove('active'); 
    }
</script>
</body>
</html>