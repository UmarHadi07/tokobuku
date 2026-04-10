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

// Proses hapus pesan
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    mysqli_query($koneksi, "DELETE FROM contact_messages WHERE id = $id");
    $_SESSION['success'] = "Pesan berhasil dihapus!";
    header("Location: chat_user.php");
    exit;
}

// Proses tandai sudah dibaca
if (isset($_GET['read'])) {
    $id = (int) $_GET['read'];
    mysqli_query($koneksi, "UPDATE contact_messages SET status = 'read' WHERE id = $id");
    header("Location: chat_user.php");
    exit;
}

// Ambil semua pesan
$query = mysqli_query($koneksi, "SELECT * FROM contact_messages ORDER BY 
    CASE WHEN status = 'unread' THEN 0 ELSE 1 END, 
    created_at DESC");

// Hitung statistik
$total_unread = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM contact_messages WHERE status = 'unread'"))['total'];
$total_read = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM contact_messages WHERE status = 'read'"))['total'];
$total_messages = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM contact_messages"))['total'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesan Customer | Admin BookStore</title>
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
            border-bottom: 1px solid rgba(0, 0, 0, 0.04);
            transition: all 0.3s ease;
        }

        .navbar.scrolled {
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.06);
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

        .nav-menu.active {
            background: linear-gradient(135deg, #2c3e50 0%, #1a252f 100%);
            color: white;
            box-shadow: 0 4px 12px rgba(44, 62, 80, 0.2);
        }

        .nav-menu.active i {
            color: white;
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

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem 5%;
            flex: 1;
        }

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

        .alert {
            padding: 1rem 1.2rem;
            border-radius: 16px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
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

        .stats-wrapper {
            background: white;
            border-radius: 20px;
            border: 1px solid #e2e8f0;
            padding: 1rem;
            margin-bottom: 2rem;
        }

        .stats-grid {
            display: flex;
            gap: 1rem;
        }

        .stat-card {
            flex: 1;
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            background: white;
            border-radius: 16px;
            transition: all 0.3s;
        }

        .stat-card:hover {
            background: #f8fafc;
            transform: translateY(-2px);
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
        }

        .stat-info h4 {
            font-size: 1.3rem;
            font-weight: 700;
            color: #2c3e50;
        }

        .stat-info p {
            font-size: 0.7rem;
            color: #64748b;
        }

        .message-table {
            width: 100%;
            background: white;
            border-radius: 24px;
            border-collapse: collapse;
            overflow: hidden;
            border: 1px solid #e2e8f0;
        }

        .message-table th {
            background: #f8fafc;
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: #1a252f;
            font-size: 0.85rem;
            border-bottom: 1px solid #e2e8f0;
        }

        .message-table td {
            padding: 1rem;
            border-bottom: 1px solid #e2e8f0;
            font-size: 0.85rem;
            vertical-align: middle;
        }

        .message-table tr:hover td {
            background: #f8fafc;
        }

        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 30px;
            font-size: 0.7rem;
            font-weight: 600;
        }

        .status-unread {
            background: #fee2e2;
            color: #dc2626;
        }

        .status-read {
            background: #e2e8f0;
            color: #64748b;
        }

        .btn-read {
            background: #2c3e50;
            color: white;
            border: none;
            padding: 6px 14px;
            border-radius: 30px;
            cursor: pointer;
            font-size: 0.7rem;
            font-weight: 500;
            transition: all 0.2s;
            text-decoration: none;
            display: inline-block;
        }

        .btn-read:hover {
            background: #1a252f;
            transform: translateY(-2px);
        }

        .btn-delete {
            background: #fee2e2;
            color: #dc2626;
            border: none;
            padding: 6px 14px;
            border-radius: 30px;
            cursor: pointer;
            font-size: 0.7rem;
            font-weight: 500;
            transition: all 0.2s;
            text-decoration: none;
            display: inline-block;
        }

        .btn-delete:hover {
            background: #dc2626;
            color: white;
            transform: translateY(-2px);
        }

        .message-preview {
            max-width: 300px;
            white-space: normal;
            word-wrap: break-word;
            line-height: 1.5;
            color: #475569;
        }

        .sender-info {
            font-weight: 600;
            color: #1a252f;
            margin-bottom: 4px;
        }

        .sender-email {
            font-size: 0.7rem;
            color: #94a3b8;
        }

        .subject-badge {
            display: inline-block;
            padding: 4px 12px;
            background: #f1f5f9;
            color: #2c3e50;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 500;
        }

        .empty-state {
            text-align: center;
            padding: 4rem;
        }

        .empty-state i {
            font-size: 4rem;
            color: #cbd5e1;
            margin-bottom: 1rem;
        }

        .empty-state p {
            color: #94a3b8;
            font-size: 0.9rem;
        }

        .footer {
            background: #1a252f;
            color: #94a3b8;
            margin-top: 4rem;
            padding: 1.5rem 5%;
            text-align: center;
            font-size: 0.8rem;
        }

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

        @media (max-width: 768px) {
            .navbar {
                padding: 0 4%;
                height: auto;
                flex-wrap: wrap;
                gap: 0.8rem;
                padding: 0.8rem 4%;
            }
            .nav-left {
                flex-wrap: wrap;
                gap: 0.5rem;
            }
            .stats-grid {
                flex-wrap: wrap;
            }
            .stat-card {
                min-width: calc(33% - 1rem);
            }
            .message-table th:nth-child(3),
            .message-table td:nth-child(3) {
                display: none;
            }
            .message-table th:nth-child(5),
            .message-table td:nth-child(5) {
                display: none;
            }
        }

        @media (max-width: 480px) {
            .stat-card {
                min-width: 100%;
            }
            .user-badge span {
                display: none;
            }
            .user-badge {
                padding: 8px 12px;
            }
            .message-table th:nth-child(2),
            .message-table td:nth-child(2) {
                display: none;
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
        <a href="list_user.php" class="nav-menu">
            <i class="fas fa-users"></i>
            <span>User</span>
        </a>
        <a href="chat_user.php" class="nav-menu active">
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
        <h2><i class="fas fa-comments"></i> Pesan Customer</h2>
        <p>Lihat dan kelola pesan dari pelanggan</p>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> 
            <?= $_SESSION['success']; unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-error">
            <i class="fas fa-times-circle"></i> 
            <?= $_SESSION['error']; unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>

    <div class="stats-wrapper">
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon" style="background:#fee2e2;color:#dc2626;">
                    <i class="fas fa-envelope"></i>
                </div>
                <div class="stat-info">
                    <h4><?= $total_unread; ?></h4>
                    <p>Belum Dibaca</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background:#e2e8f0;color:#64748b;">
                    <i class="fas fa-envelope-open"></i>
                </div>
                <div class="stat-info">
                    <h4><?= $total_read; ?></h4>
                    <p>Sudah Dibaca</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background:#e0e7ff;color:#4338ca;">
                    <i class="fas fa-inbox"></i>
                </div>
                <div class="stat-info">
                    <h4><?= $total_messages; ?></h4>
                    <p>Total Pesan</p>
                </div>
            </div>
        </div>
    </div>

    <table class="message-table">
        <thead>
            <tr>
                <th style="width: 5%">ID</th>
                <th style="width: 18%">Pengirim</th>
                <th style="width: 12%">Subjek</th>
                <th style="width: 30%">Pesan</th>
                <th style="width: 12%">Status</th>
                <th style="width: 13%">Tanggal</th>
                <th style="width: 10%">Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php if (mysqli_num_rows($query) > 0): ?>
                <?php while ($msg = mysqli_fetch_assoc($query)): ?>
                <tr style="<?= $msg['status'] == 'unread' ? 'background: #fef3c7;' : ''; ?>">
                    <td><strong>#<?= $msg['id']; ?></strong></td>
                    <td>
                        <div class="sender-info"><?= htmlspecialchars($msg['nama']); ?></div>
                        <div class="sender-email"><?= htmlspecialchars($msg['email']); ?></div>
                      </td>
                      <td>
                        <span class="subject-badge">
                            <i class="fas fa-tag"></i> <?= htmlspecialchars($msg['subject']); ?>
                        </span>
                      </td>
                      <td>
                        <div class="message-preview">
                            <?= nl2br(htmlspecialchars(substr($msg['message'], 0, 120))); ?>
                            <?php if(strlen($msg['message']) > 120) echo '...'; ?>
                        </div>
                      </td>
                      <td>
                        <span class="status-badge status-<?= $msg['status']; ?>">
                            <?= $msg['status'] == 'unread' ? '<i class="fas fa-circle"></i> Belum Dibaca' : '<i class="fas fa-check-circle"></i> Sudah Dibaca'; ?>
                        </span>
                      </td>
                      <td>
                        <i class="fas fa-calendar-alt" style="color: #94a3b8; font-size: 0.7rem;"></i>
                        <?= date('d/m/Y', strtotime($msg['created_at'])); ?>
                        <br>
                        <small style="color: #cbd5e1;"><?= date('H:i', strtotime($msg['created_at'])); ?></small>
                      </td>
                      <td>
                        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                            <?php if ($msg['status'] == 'unread'): ?>
                                <a href="?read=<?= $msg['id']; ?>" class="btn-read" onclick="return confirm('Tandai pesan ini sudah dibaca?')">
                                    <i class="fas fa-check"></i> Tandai
                                </a>
                            <?php endif; ?>
                            <a href="?delete=<?= $msg['id']; ?>" class="btn-delete" onclick="return confirm('Hapus pesan ini?')">
                                <i class="fas fa-trash"></i> Hapus
                            </a>
                        </div>
                      </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7">
                        <div class="empty-state">
                            <i class="fas fa-inbox"></i>
                            <p>Belum ada pesan dari customer</p>
                            <p style="font-size: 0.75rem; margin-top: 8px;">Pesan akan muncul di sini ketika customer menghubungi Anda</p>
                        </div>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</section>

<footer class="footer">
    <div class="footer-brand-bottom">
        <div class="logo-icon" style="background:rgba(255,255,255,0.1); width:28px;height:28px;font-size:12px;margin:0 auto 10px;">
            <i class="fas fa-book-open"></i>
        </div>
        <p>&copy; <?= date('Y'); ?> BookStore Admin Panel. All rights reserved.</p>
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

    // Auto hide alert after 3 seconds
    setTimeout(function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(function(alert) {
            alert.style.opacity = '0';
            alert.style.transition = 'opacity 0.5s ease';
            setTimeout(function() {
                if (alert.parentNode) alert.remove();
            }, 500);
        });
    }, 3000);
</script>

</body>
</html>