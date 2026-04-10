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

// CEK DAN TAMBAHKAN KOLOM STATUS JIKA BELUM ADA
$cek_status = mysqli_query($koneksi, "SHOW COLUMNS FROM users LIKE 'status'");
$kolom_status_ada = mysqli_num_rows($cek_status) > 0;
if (!$kolom_status_ada) {
    mysqli_query($koneksi, "ALTER TABLE users ADD COLUMN status VARCHAR(20) DEFAULT 'aktif'");
}

// CEK DAN TAMBAHKAN KOLOM CREATED_AT JIKA BELUM ADA
$cek_created = mysqli_query($koneksi, "SHOW COLUMNS FROM users LIKE 'created_at'");
$kolom_created_ada = mysqli_num_rows($cek_created) > 0;
if (!$kolom_created_ada) {
    mysqli_query($koneksi, "ALTER TABLE users ADD COLUMN created_at DATETIME DEFAULT CURRENT_TIMESTAMP");
}

// FUNGSI UNTUK CEK APAKAH TABEL ADA
function table_exists($koneksi, $table_name) {
    $result = mysqli_query($koneksi, "SHOW TABLES LIKE '$table_name'");
    return mysqli_num_rows($result) > 0;
}

// PROSES HAPUS USER - LENGKAP DENGAN HAPUS DATA TERKAIT
if (isset($_GET['hapus'])) {
    $id = (int) $_GET['hapus'];
    
    // Cek apakah user yang akan dihapus adalah admin sendiri
    if ($id == $_SESSION['user']['id']) {
        $_SESSION['error'] = "Tidak dapat menghapus akun sendiri!";
        header("Location: list_user.php");
        exit;
    }
    
    // Ambil informasi user sebelum dihapus
    $query_user = mysqli_query($koneksi, "SELECT nama, email FROM users WHERE id = $id");
    $user_data = mysqli_fetch_assoc($query_user);
    
    if ($user_data) {
        // Mulai transaction
        mysqli_begin_transaction($koneksi);
        
        try {
            // Hapus data terkait di contact_messages
            if (table_exists($koneksi, 'contact_messages')) {
                mysqli_query($koneksi, "DELETE FROM contact_messages WHERE user_id = $id");
            }
            
            // Hapus data terkait di detail_transaksi (jika ada)
            if (table_exists($koneksi, 'detail_transaksi')) {
                // Ambil semua id transaksi dari user ini
                $query_trans = mysqli_query($koneksi, "SELECT id FROM transaksi WHERE user_id = $id");
                while ($trans = mysqli_fetch_assoc($query_trans)) {
                    mysqli_query($koneksi, "DELETE FROM detail_transaksi WHERE transaksi_id = " . $trans['id']);
                }
            }
            
            // Hapus data transaksi user
            if (table_exists($koneksi, 'transaksi')) {
                mysqli_query($koneksi, "DELETE FROM transaksi WHERE user_id = $id");
            }
            
            // Hapus data keranjang user (jika ada) - pake session cart, bukan tabel cart
            // Cart biasanya disimpan di session, bukan di database
            // Jadi tidak perlu hapus dari database
            
            // Hapus user
            $result = mysqli_query($koneksi, "DELETE FROM users WHERE id = $id");
            
            if ($result) {
                mysqli_commit($koneksi);
                $_SESSION['success'] = "User '{$user_data['nama']}' berhasil dihapus beserta semua datanya!";
            } else {
                throw new Exception(mysqli_error($koneksi));
            }
        } catch (Exception $e) {
            mysqli_rollback($koneksi);
            $_SESSION['error'] = "Gagal menghapus user: " . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = "User tidak ditemukan!";
    }
    
    header("Location: list_user.php");
    exit;
}

// PROSES UPDATE STATUS USER (aktif/nonaktif)
if (isset($_GET['status']) && isset($_GET['id'])) {
    $id = (int) $_GET['id'];
    $status = $_GET['status'] == 'aktif' ? 'aktif' : 'nonaktif';
    mysqli_query($koneksi, "UPDATE users SET status = '$status' WHERE id = $id");
    $_SESSION['success'] = "Status user berhasil diupdate!";
    header("Location: list_user.php");
    exit;
}

// PENCARIAN & FILTER
$search = isset($_GET['search']) ? mysqli_real_escape_string($koneksi, $_GET['search']) : '';

$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
$limit = 15;
$offset = ($page - 1) * $limit;

// Hanya ambil user dengan role = 'user' (bukan admin)
$where = "WHERE role = 'user'";
if ($search) {
    $where .= " AND (nama LIKE '%$search%' OR email LIKE '%$search%')";
}

$total_data = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM users $where"))['total'];
$total_pages = ceil($total_data / $limit);
$result = mysqli_query($koneksi, "SELECT * FROM users $where ORDER BY id DESC LIMIT $offset, $limit");

// STATISTIK - HANYA UNTUK USER
$stat_total = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM users WHERE role = 'user'"))['total'];
$stat_aktif = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM users WHERE role = 'user' AND status = 'aktif'"))['total'];
$stat_nonaktif = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM users WHERE role = 'user' AND status = 'nonaktif'"))['total'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen User | BookStore Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@400;600;700&display=swap" rel="stylesheet">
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
        .stats-grid{display:flex;min-width:500px;}
        .stat-card{flex:1;display:flex;align-items:center;gap:1rem;padding:1rem 1.2rem;background:white;transition:all 0.3s;border-right:1px solid #e2e8f0;}
        .stat-card:last-child{border-right:none;}
        .stat-card:hover{background:#f8fafc;}
        .stat-icon{width:48px;height:48px;border-radius:16px;display:flex;align-items:center;justify-content:center;font-size:1.4rem;}
        .stat-info h4{font-size:1.3rem;font-weight:700;color:#2c3e50;margin-bottom:0.25rem;}
        .stat-info p{font-size:0.7rem;color:#64748b;}
        
        /* FILTER BAR */
        .filter-bar{background:white;border-radius:20px;border:1px solid #e2e8f0;padding:1rem 1.5rem;margin-bottom:1.5rem;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1rem;}
        .search-box{display:flex;gap:10px;}
        .search-box input{padding:8px 16px;border:1px solid #e2e8f0;border-radius:40px;font-size:0.85rem;width:260px;}
        .search-box input:focus{outline:none;border-color:#2c3e50;box-shadow:0 0 0 3px rgba(44,62,80,0.1);}
        .search-box button{background:#2c3e50;color:white;border:none;padding:8px 20px;border-radius:40px;cursor:pointer;font-weight:600;}
        .search-box button:hover{background:#1a252f;}
        
        /* TABLE */
        .user-table{width:100%;background:white;border-radius:24px;border-collapse:collapse;overflow:hidden;border:1px solid #e2e8f0;}
        .user-table th{background:#f8fafc;padding:1rem;text-align:left;font-weight:600;color:#1a252f;font-size:0.85rem;border-bottom:1px solid #e2e8f0;}
        .user-table td{padding:1rem;border-bottom:1px solid #e2e8f0;font-size:0.85rem;vertical-align:middle;}
        .user-table tr:hover td{background:#f8fafc;}
        .user-table tr:last-child td{border-bottom:none;}
        
        /* BADGES */
        .status-badge{display:inline-block;padding:4px 12px;border-radius:30px;font-size:0.7rem;font-weight:600;}
        .status-aktif{background:#d1fae5;color:#059669;}
        .status-nonaktif{background:#fee2e2;color:#dc2626;}
        
        /* ACTION BUTTONS */
        .action-buttons{display:flex;gap:8px;flex-wrap:wrap;}
        .btn-action{padding:6px 14px;border-radius:30px;border:none;cursor:pointer;font-size:0.7rem;font-weight:600;display:inline-flex;align-items:center;gap:5px;text-decoration:none;transition:all 0.2s;}
        .btn-aktif{background:#059669;color:white;}
        .btn-aktif:hover{background:#047857;}
        .btn-nonaktif{background:#dc2626;color:white;}
        .btn-nonaktif:hover{background:#b91c1c;}
        .btn-delete{background:#ef4444;color:white;}
        .btn-delete:hover{background:#dc2626;}
        .btn-disabled{background:#94a3b8;color:white;cursor:not-allowed;}
        
        /* PAGINATION */
        .pagination{display:flex;justify-content:center;gap:8px;margin-top:2rem;}
        .pagination a{padding:8px 16px;background:white;border:1px solid #e2e8f0;border-radius:12px;text-decoration:none;color:#2c3e50;font-weight:600;transition:all 0.2s;}
        .pagination a:hover{background:#f1f5f9;}
        .pagination a.active{background:#2c3e50;color:white;border:none;}
        
        .empty-state{text-align:center;padding:3rem;color:#64748b;}
        
        /* MODAL KONFIRMASI HAPUS */
        .modal{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);backdrop-filter:blur(4px);z-index:2000;justify-content:center;align-items:center;}
        .modal.active{display:flex;}
        .modal-content{background:white;border-radius:24px;width:90%;max-width:450px;padding:2rem;box-shadow:0 20px 40px rgba(0,0,0,0.2);text-align:center;position:relative;}
        .modal-header h3{font-family:'Playfair Display',serif;font-size:1.3rem;font-weight:600;color:#1a252f;margin-bottom:1rem;}
        .modal-body p{color:#475569;margin-bottom:0.5rem;line-height:1.6;}
        .modal-body .warning{color:#dc2626;font-weight:600;margin-top:1rem;padding:0.75rem;background:#fee2e2;border-radius:12px;font-size:0.85rem;}
        .modal-footer{display:flex;gap:1rem;justify-content:center;margin-top:1.5rem;}
        .modal-footer button{padding:10px 24px;border-radius:40px;border:none;cursor:pointer;font-weight:600;transition:all 0.2s;}
        .btn-cancel{background:#e2e8f0;color:#475569;}
        .btn-cancel:hover{background:#cbd5e1;}
        .btn-confirm{background:#dc2626;color:white;border:none;padding:10px 24px;border-radius:40px;cursor:pointer;font-weight:600;}
        .btn-confirm:hover{background:#b91c1c;}
        .close-modal{background:none;border:none;font-size:1.8rem;cursor:pointer;color:#94a3b8;position:absolute;right:1rem;top:1rem;}
        .close-modal:hover{color:#dc2626;}
        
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
            .filter-bar{flex-direction:column;}
            .search-box{width:100%;}
            .search-box input{flex:1;}
        }
        @media (max-width:768px){
            .container{padding:1rem;}
            .user-table{font-size:0.75rem;}
            .user-table th,.user-table td{padding:0.75rem 0.5rem;}
        }
        @media (max-width:576px){
            .user-badge span {
                display: none;
            }
            .user-badge {
                padding: 8px 12px;
            }
            .user-table th:nth-child(3),
            .user-table td:nth-child(3){
                display: none;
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
        <a href="transaksi.php" class="nav-menu">
            <i class="fas fa-receipt"></i>
            <span>Transaksi</span>
        </a>
        <a href="list_user.php" class="nav-menu active">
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

<section class="container">
    <div class="page-header">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1rem;">
            <div><h2><i class="fas fa-users"></i> Manajemen User</h2><p>Kelola data pengguna / pelanggan</p></div>
        </div>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
    <?php endif; ?>
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-error"><i class="fas fa-times-circle"></i> <?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
    <?php endif; ?>

    <div class="stats-wrapper">
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon" style="background:#f1f5f9;color:#2c3e50;"><i class="fas fa-users"></i></div>
                <div class="stat-info"><h4><?= number_format($stat_total); ?></h4><p>Total User</p></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background:#d1fae5;color:#059669;"><i class="fas fa-check-circle"></i></div>
                <div class="stat-info"><h4><?= number_format($stat_aktif); ?></h4><p>Aktif</p></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background:#fee2e2;color:#dc2626;"><i class="fas fa-ban"></i></div>
                <div class="stat-info"><h4><?= number_format($stat_nonaktif); ?></h4><p>Nonaktif</p></div>
            </div>
        </div>
    </div>

    <div class="filter-bar">
        <form class="search-box" method="GET">
            <input type="text" name="search" placeholder="Cari nama atau email..." value="<?= htmlspecialchars($search); ?>">
            <button type="submit"><i class="fas fa-search"></i> Cari</button>
            <?php if ($search): ?>
                <a href="list_user.php" style="background:#64748b;color:white;padding:8px 18px;border-radius:40px;text-decoration:none;font-weight:600;display:inline-flex;align-items:center;gap:5px;">
                    <i class="fas fa-times"></i> Reset
                </a>
            <?php endif; ?>
        </form>
    </div>

    <table class="user-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Nama</th>
                <th>Email</th>
                <th>Status</th>
                <th>Tanggal Daftar</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php if (mysqli_num_rows($result) > 0): ?>
                <?php while ($user = mysqli_fetch_assoc($result)): ?>
                    <?php
                    $is_self = ($user['id'] == $_SESSION['user']['id']);
                    ?>
                    <tr>
                        <td><strong>#<?= $user['id']; ?></strong></td>
                        <td><?= htmlspecialchars($user['nama']); ?></td>
                        <td><?= htmlspecialchars($user['email']); ?></td>
                        <td>
                            <span class="status-badge status-<?= $user['status'] ?? 'aktif'; ?>">
                                <?= ucfirst($user['status'] ?? 'Aktif'); ?>
                            </span>
                        </td>
                        <td><?= date('d/m/Y H:i', strtotime($user['created_at'] ?? date('Y-m-d H:i:s'))); ?></td>
                        <td>
                            <div class="action-buttons">
                                <?php if (!$is_self): ?>
                                    <?php if (($user['status'] ?? 'aktif') == 'aktif'): ?>
                                        <a class="btn-action btn-nonaktif" href="?status=nonaktif&id=<?= $user['id']; ?>" onclick="return confirm('Nonaktifkan user <?= addslashes($user['nama']); ?>?')">
                                            <i class="fas fa-ban"></i> Nonaktif
                                        </a>
                                    <?php else: ?>
                                        <a class="btn-action btn-aktif" href="?status=aktif&id=<?= $user['id']; ?>" onclick="return confirm('Aktifkan user <?= addslashes($user['nama']); ?>?')">
                                            <i class="fas fa-check-circle"></i> Aktifkan
                                        </a>
                                    <?php endif; ?>
                                    <button class="btn-action btn-delete" onclick="openDeleteModal(<?= $user['id']; ?>, '<?= addslashes($user['nama']); ?>')">
                                        <i class="fas fa-trash"></i> Hapus
                                    </button>
                                <?php else: ?>
                                    <span class="btn-action btn-disabled">
                                        <i class="fas fa-user-shield"></i> Akun Sendiri
                                    </span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="6" class="empty-state">
                    <i class="fas fa-inbox" style="font-size:3rem;margin-bottom:1rem;display:block;"></i>
                    Tidak ada data user
                </td>
                </tr>
            <?php endif; ?>
        </tbody>
     </table>

    <?php if ($total_pages > 1): ?>
    <div class="pagination">
        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
            <a href="?page=<?= $i; ?><?= $search ? '&search=' . urlencode($search) : ''; ?>" class="<?= $i == $page ? 'active' : ''; ?>"><?= $i; ?></a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
</section>

<!-- MODAL KONFIRMASI HAPUS -->
<div id="deleteModal" class="modal">
    <div class="modal-content">
        <button class="close-modal" onclick="closeDeleteModal()">&times;</button>
        <div class="modal-header">
            <h3><i class="fas fa-exclamation-triangle"></i> Hapus User</h3>
        </div>
        <div class="modal-body">
            <p>Anda akan menghapus user <strong id="deleteUserName"></strong>.</p>
            <p>Data yang akan ikut terhapus:</p>
            <ul style="text-align:left;margin:1rem 0 0 1.5rem;color:#475569;">
                <li>📝 Semua pesan dari user ini</li>
                <li>📦 Riwayat transaksi</li>
                <li>📊 Detail transaksi</li>
            </ul>
            <div class="warning">
                <i class="fas fa-info-circle"></i> Peringatan: Data yang dihapus tidak dapat dikembalikan!
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn-cancel" onclick="closeDeleteModal()">Batal</button>
            <button class="btn-confirm" id="confirmDeleteBtn">Hapus User</button>
        </div>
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
    
    let deleteId = null;
    
    function openDeleteModal(id, nama) {
        deleteId = id;
        document.getElementById('deleteUserName').innerHTML = nama;
        document.getElementById('deleteModal').classList.add('active');
    }
    
    function closeDeleteModal() {
        document.getElementById('deleteModal').classList.remove('active');
        deleteId = null;
    }
    
    document.getElementById('confirmDeleteBtn').addEventListener('click', function() {
        if (deleteId) {
            window.location.href = '?hapus=' + deleteId;
        }
    });
    
    window.onclick = function(e) {
        if (e.target.classList.contains('modal')) {
            e.target.classList.remove('active');
        }
    }
</script>
</body>
</html>