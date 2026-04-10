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

// CEK DAN TAMBAHKAN KOLOM STOK JIKA BELUM ADA
$cek_kolom = mysqli_query($koneksi, "SHOW COLUMNS FROM buku LIKE 'stok'");
$kolom_stok_ada = mysqli_num_rows($cek_kolom) > 0;
if (!$kolom_stok_ada) {
    mysqli_query($koneksi, "ALTER TABLE buku ADD COLUMN stok INT(11) NOT NULL DEFAULT 0 AFTER harga");
}

// CEK DAN TAMBAHKAN KOLOM KATEGORI JIKA BELUM ADA
$cek_kategori = mysqli_query($koneksi, "SHOW COLUMNS FROM buku LIKE 'kategori'");
$kolom_kategori_ada = mysqli_num_rows($cek_kategori) > 0;
if (!$kolom_kategori_ada) {
    mysqli_query($koneksi, "ALTER TABLE buku ADD COLUMN kategori VARCHAR(100) DEFAULT 'Fiksi' AFTER penulis");
}

// AMBIL DAFTAR KATEGORI UNIK DARI DATABASE
$kategori_list = [];
$query_kategori = mysqli_query($koneksi, "SELECT DISTINCT kategori FROM buku WHERE kategori IS NOT NULL AND kategori != '' ORDER BY kategori ASC");
if ($query_kategori) {
    while ($row = mysqli_fetch_assoc($query_kategori)) {
        $kategori_list[] = $row['kategori'];
    }
}
// Default kategori jika belum ada
if (empty($kategori_list)) {
    $kategori_list = ['Fiksi', 'Novel', 'Bisnis', 'Pengembangan Diri', 'Teknologi'];
}

// PROSES TAMBAH BUKU BARU
if (isset($_POST['tambah_buku_baru'])) {
    $judul = mysqli_real_escape_string($koneksi, $_POST['judul']);
    $penulis = mysqli_real_escape_string($koneksi, $_POST['penulis']);
    
    // Cek apakah pilih kategori baru atau dari dropdown
    if ($_POST['kategori_option'] == 'baru' && !empty($_POST['kategori_baru'])) {
        $kategori = mysqli_real_escape_string($koneksi, $_POST['kategori_baru']);
    } else {
        $kategori = mysqli_real_escape_string($koneksi, $_POST['kategori']);
    }
    
    $penerbit = mysqli_real_escape_string($koneksi, $_POST['penerbit']);
    $tahun = (int) $_POST['tahun'];
    $harga = (int) $_POST['harga'];
    $stok_awal = (int) $_POST['stok_awal'];
    $deskripsi = mysqli_real_escape_string($koneksi, $_POST['deskripsi']);
    
    $gambar = '';
    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'jfif'];
        $ext = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed)) {
            $gambar = time() . '_' . preg_replace('/[^a-zA-Z0-9.]/', '_', $_FILES['gambar']['name']);
            move_uploaded_file($_FILES['gambar']['tmp_name'], __DIR__ . '/../uploads/' . $gambar);
        }
    }
    
    $query = "INSERT INTO buku (judul, penulis, kategori, penerbit, tahun, harga, stok, deskripsi, gambar) 
              VALUES ('$judul', '$penulis', '$kategori', '$penerbit', $tahun, $harga, $stok_awal, '$deskripsi', '$gambar')";
    
    if (mysqli_query($koneksi, $query)) {
        $_SESSION['success'] = "Buku berhasil ditambahkan!";
    } else {
        $_SESSION['error'] = "Gagal: " . mysqli_error($koneksi);
    }
    header("Location: stok.php");
    exit;
}

// PROSES EDIT BUKU (UPDATE LENGKAP)
if (isset($_POST['edit_buku'])) {
    $id = (int) $_POST['id'];
    $judul = mysqli_real_escape_string($koneksi, $_POST['judul']);
    $penulis = mysqli_real_escape_string($koneksi, $_POST['penulis']);
    
    // Cek apakah pilih kategori baru atau dari dropdown
    if ($_POST['edit_kategori_option'] == 'baru' && !empty($_POST['edit_kategori_baru'])) {
        $kategori = mysqli_real_escape_string($koneksi, $_POST['edit_kategori_baru']);
    } else {
        $kategori = mysqli_real_escape_string($koneksi, $_POST['kategori']);
    }
    
    $penerbit = mysqli_real_escape_string($koneksi, $_POST['penerbit']);
    $tahun = (int) $_POST['tahun'];
    $harga = (int) $_POST['harga'];
    $stok = (int) $_POST['stok'];
    $deskripsi = mysqli_real_escape_string($koneksi, $_POST['deskripsi']);
    
    // Ambil gambar lama
    $query_gambar = mysqli_query($koneksi, "SELECT gambar FROM buku WHERE id = $id");
    $data_lama = mysqli_fetch_assoc($query_gambar);
    $gambar = $data_lama['gambar'];
    
    // Proses upload gambar baru jika ada
    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'jfif'];
        $ext = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed)) {
            // Hapus gambar lama
            if ($gambar && file_exists(__DIR__ . '/../uploads/' . $gambar)) {
                unlink(__DIR__ . '/../uploads/' . $gambar);
            }
            $gambar = time() . '_' . preg_replace('/[^a-zA-Z0-9.]/', '_', $_FILES['gambar']['name']);
            move_uploaded_file($_FILES['gambar']['tmp_name'], __DIR__ . '/../uploads/' . $gambar);
        }
    }
    
    $query = "UPDATE buku SET 
              judul = '$judul',
              penulis = '$penulis',
              kategori = '$kategori',
              penerbit = '$penerbit',
              tahun = $tahun,
              harga = $harga,
              stok = $stok,
              deskripsi = '$deskripsi',
              gambar = '$gambar'
              WHERE id = $id";
    
    if (mysqli_query($koneksi, $query)) {
        $_SESSION['success'] = "Buku berhasil diupdate!";
    } else {
        $_SESSION['error'] = "Gagal update: " . mysqli_error($koneksi);
    }
    header("Location: stok.php");
    exit;
}

// PROSES HAPUS BUKU - HANYA BISA DIHAPUS JIKA STOK = 0
if (isset($_GET['hapus'])) {
    $id = (int) $_GET['hapus'];
    
    // Cek stok buku terlebih dahulu
    $cek_stok = mysqli_query($koneksi, "SELECT stok, gambar, judul FROM buku WHERE id = $id");
    $buku = mysqli_fetch_assoc($cek_stok);
    
    if ($buku['stok'] == 0) {
        // Hapus file gambar jika ada
        if ($buku['gambar'] && file_exists(__DIR__ . '/../uploads/' . $buku['gambar'])) {
            unlink(__DIR__ . '/../uploads/' . $buku['gambar']);
        }
        mysqli_query($koneksi, "DELETE FROM buku WHERE id = $id");
        $_SESSION['success'] = "Buku '{$buku['judul']}' berhasil dihapus!";
    } else {
        $_SESSION['error'] = "Buku '{$buku['judul']}' tidak bisa dihapus karena masih memiliki stok {$buku['stok']} eksemplar. Harap kurangi stok menjadi 0 terlebih dahulu.";
    }
    header("Location: stok.php");
    exit;
}

// PROSES TAMBAH STOK
if (isset($_POST['tambah_stok'])) {
    $id = (int) $_POST['id'];
    $tambah = (int) $_POST['tambah_stok_qty'];
    if ($tambah > 0) {
        mysqli_query($koneksi, "UPDATE buku SET stok = stok + $tambah WHERE id = $id");
        $_SESSION['success'] = "Stok bertambah $tambah!";
    }
    header("Location: stok.php");
    exit;
}

// PROSES KURANGI STOK
if (isset($_POST['kurangi_stok'])) {
    $id = (int) $_POST['id'];
    $kurangi = (int) $_POST['kurangi_stok_qty'];
    $cek = mysqli_query($koneksi, "SELECT stok FROM buku WHERE id = $id");
    $buku = mysqli_fetch_assoc($cek);
    if ($kurangi > 0 && $buku['stok'] >= $kurangi) {
        mysqli_query($koneksi, "UPDATE buku SET stok = stok - $kurangi WHERE id = $id");
        $_SESSION['success'] = "Stok berkurang $kurangi!";
    } else {
        $_SESSION['error'] = "Stok tidak mencukupi!";
    }
    header("Location: stok.php");
    exit;
}

// FILTER & PENCARIAN
$search = isset($_GET['search']) ? mysqli_real_escape_string($koneksi, $_GET['search']) : '';
$filter_stok = isset($_GET['filter_stok']) ? $_GET['filter_stok'] : 'semua';
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
$limit = 15;
$offset = ($page - 1) * $limit;

$where = "WHERE 1=1";
if ($search) $where .= " AND (judul LIKE '%$search%' OR penulis LIKE '%$search%')";
if ($filter_stok == 'habis') $where .= " AND stok = 0";
elseif ($filter_stok == 'menipis') $where .= " AND stok > 0 AND stok <= 5";
elseif ($filter_stok == 'tersedia') $where .= " AND stok > 5";

$total_data = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM buku $where"))['total'];
$total_pages = ceil($total_data / $limit);
$result = mysqli_query($koneksi, "SELECT * FROM buku $where ORDER BY CASE WHEN stok = 0 THEN 1 WHEN stok <= 5 THEN 2 ELSE 3 END, judul ASC LIMIT $offset, $limit");

// STATISTIK
$stat_total = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM buku"))['total'];
$stat_habis = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM buku WHERE stok = 0"))['total'];
$stat_menipis = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM buku WHERE stok > 0 AND stok <= 5"))['total'];
$stat_tersedia = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM buku WHERE stok > 5"))['total'];
$stat_total_stok = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT SUM(stok) as total FROM buku"))['total'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Stok | BookStore Admin</title>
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
        .stats-grid{display:flex;min-width:800px;}
        .stat-card{flex:1;display:flex;align-items:center;gap:1rem;padding:1rem 1.2rem;background:white;transition:all 0.3s;border-right:1px solid #e2e8f0;}
        .stat-card:last-child{border-right:none;}
        .stat-card:hover{background:#f8fafc;}
        .stat-icon{width:48px;height:48px;border-radius:16px;display:flex;align-items:center;justify-content:center;font-size:1.4rem;}
        .stat-info h4{font-size:1.3rem;font-weight:700;color:#2c3e50;margin-bottom:0.25rem;}
        .stat-info p{font-size:0.7rem;color:#64748b;}
        
        /* FILTER BAR */
        .filter-bar{background:white;border-radius:20px;border:1px solid #e2e8f0;padding:1rem 1.5rem;margin-bottom:1.5rem;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1rem;}
        .filter-buttons{display:flex;gap:10px;flex-wrap:wrap;}
        .filter-btn{padding:6px 18px;border-radius:30px;text-decoration:none;font-size:0.8rem;font-weight:600;background:#f1f5f9;color:#64748b;transition:all 0.2s;}
        .filter-btn.active{background:#2c3e50;color:white;}
        .filter-btn:hover:not(.active){background:#e2e8f0;color:#2c3e50;}
        .search-box{display:flex;gap:10px;}
        .search-box input{padding:8px 16px;border:1px solid #e2e8f0;border-radius:40px;font-size:0.85rem;width:260px;}
        .search-box input:focus{outline:none;border-color:#2c3e50;box-shadow:0 0 0 3px rgba(44,62,80,0.1);}
        .search-box button{background:#2c3e50;color:white;border:none;padding:8px 20px;border-radius:40px;cursor:pointer;font-weight:600;}
        .search-box button:hover{background:#1a252f;}
        
        /* BUTTON */
        .btn-primary{background:#2c3e50;color:white;border:none;padding:10px 24px;border-radius:40px;cursor:pointer;font-size:0.85rem;font-weight:600;display:inline-flex;align-items:center;gap:8px;transition:all 0.3s;}
        .btn-primary:hover{background:#1a252f;transform:translateY(-2px);}
        
        /* TABLE */
        .stock-table{width:100%;background:white;border-radius:24px;border-collapse:collapse;overflow:hidden;border:1px solid #e2e8f0;}
        .stock-table th{background:#f8fafc;padding:1rem;text-align:left;font-weight:600;color:#1a252f;font-size:0.85rem;border-bottom:1px solid #e2e8f0;}
        .stock-table td{padding:1rem;border-bottom:1px solid #e2e8f0;font-size:0.85rem;vertical-align:middle;}
        .stock-table tr:hover td{background:#f8fafc;}
        .stock-table tr:last-child td{border-bottom:none;}
        
        /* BADGES */
        .stock-badge{display:inline-block;padding:4px 12px;border-radius:30px;font-size:0.7rem;font-weight:600;}
        .stock-high{background:#d1fae5;color:#059669;}
        .stock-medium{background:#fef3c7;color:#d97706;}
        .stock-low{background:#fee2e2;color:#dc2626;}
        .kategori-badge{display:inline-block;padding:4px 12px;border-radius:30px;font-size:0.7rem;font-weight:600;background:#e0e7ff;color:#3730a3;}
        
        /* ACTION BUTTONS */
        .stock-actions{display:flex;gap:8px;flex-wrap:wrap;}
        .btn-stock{padding:6px 14px;border-radius:30px;border:none;cursor:pointer;font-size:0.7rem;font-weight:600;display:inline-flex;align-items:center;gap:5px;transition:all 0.2s;}
        .btn-add{background:#059669;color:white;}
        .btn-add:hover{background:#047857;}
        .btn-remove{background:#dc2626;color:white;}
        .btn-remove:hover{background:#b91c1c;}
        .btn-edit{background:#3b82f6;color:white;}
        .btn-edit:hover{background:#2563eb;}
        .btn-delete{background:#ef4444;color:white;}
        .btn-delete:hover{background:#dc2626;}
        .btn-delete.disabled{background:#cbd5e1;color:#64748b;cursor:not-allowed;opacity:0.6;}
        .btn-delete.disabled:hover{transform:none;background:#cbd5e1;}
        
        /* COVER */
        .cover-img{width:45px;height:60px;object-fit:cover;border-radius:8px;box-shadow:0 2px 8px rgba(0,0,0,0.1);}
        .cover-placeholder{width:45px;height:60px;background:#f1f5f9;border-radius:8px;display:flex;align-items:center;justify-content:center;color:#94a3b8;}
        
        /* MODAL */
        .modal{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);backdrop-filter:blur(4px);z-index:2000;justify-content:center;align-items:center;}
        .modal.active{display:flex;}
        .modal-content{background:white;border-radius:24px;width:90%;max-width:550px;max-height:85vh;overflow-y:auto;padding:1.8rem;box-shadow:0 20px 40px rgba(0,0,0,0.2);}
        .modal-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;}
        .modal-header h3{font-family:'Playfair Display',serif;font-size:1.4rem;font-weight:600;color:#1a252f;}
        .close-modal{background:none;border:none;font-size:1.8rem;cursor:pointer;color:#94a3b8;transition:all 0.2s;}
        .close-modal:hover{color:#dc2626;}
        .form-group{margin-bottom:1.2rem;}
        .form-group label{display:block;margin-bottom:0.5rem;font-weight:600;color:#1a252f;font-size:0.85rem;}
        .form-group input,.form-group textarea,.form-group select{width:100%;padding:10px 14px;border:1px solid #e2e8f0;border-radius:12px;font-family:'Inter',sans-serif;font-size:0.85rem;background:white;}
        .form-group input:focus,.form-group textarea:focus,.form-group select:focus{outline:none;border-color:#2c3e50;box-shadow:0 0 0 3px rgba(44,62,80,0.1);}
        .form-group textarea{resize:vertical;min-height:80px;}
        .form-row{display:grid;grid-template-columns:1fr 1fr;gap:1rem;}
        .book-info{background:#f1f5f9;padding:12px 16px;border-radius:12px;margin-bottom:1rem;color:#2c3e50;font-weight:500;font-size:0.85rem;}
        
        /* KATEGORI TOGGLE */
        .kategori-toggle {
            display: flex;
            gap: 20px;
            margin-bottom: 15px;
            padding: 8px 0;
            border-bottom: 1px solid #e2e8f0;
        }
        .kategori-toggle label {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            font-weight: 500;
            color: #475569;
        }
        .kategori-toggle input[type="radio"] {
            width: auto;
            margin: 0;
            cursor: pointer;
        }
        .kategori-pilih, .kategori-baru-input {
            margin-top: 10px;
        }
        .kategori-baru-input input {
            background: #fef3c7;
            border-color: #f59e0b;
        }
        .kategori-baru-input input:focus {
            border-color: #d97706;
            box-shadow: 0 0 0 3px rgba(217, 119, 6, 0.1);
        }
        .info-baru {
            font-size: 0.7rem;
            color: #d97706;
            margin-top: 5px;
            display: block;
        }
        
        /* PAGINATION */
        .pagination{display:flex;justify-content:center;gap:8px;margin-top:2rem;}
        .pagination a{padding:8px 16px;background:white;border:1px solid #e2e8f0;border-radius:12px;text-decoration:none;color:#2c3e50;font-weight:600;transition:all 0.2s;}
        .pagination a:hover{background:#f1f5f9;}
        .pagination a.active{background:#2c3e50;color:white;border:none;}
        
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
        
        /* RESPONSIVE */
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
            .stock-table{font-size:0.75rem;}
            .stock-table th,.stock-table td{padding:0.75rem 0.5rem;}
            .form-row{grid-template-columns:1fr;}
        }
        @media (max-width:576px){
            .stock-table th:nth-child(2),.stock-table td:nth-child(2),
            .stock-table th:nth-child(4),.stock-table td:nth-child(4){display:none;}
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
        <a href="stok.php" class="nav-menu active">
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
            <div><h2><i class="fas fa-boxes"></i> Manajemen Stok Buku</h2><p>Kelola, pantau stok, dan hapus buku</p></div>
            <button class="btn-primary" onclick="openTambahBukuModal()"><i class="fas fa-plus-circle"></i> Tambah Buku Baru</button>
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
            <div class="stat-card"><div class="stat-icon" style="background:#f1f5f9;color:#2c3e50;"><i class="fas fa-book"></i></div><div class="stat-info"><h4><?= number_format($stat_total); ?></h4><p>Total Judul Buku</p></div></div>
            <div class="stat-card"><div class="stat-icon" style="background:#fee2e2;color:#dc2626;"><i class="fas fa-exclamation-triangle"></i></div><div class="stat-info"><h4><?= number_format($stat_habis); ?></h4><p>Stok Habis</p></div></div>
            <div class="stat-card"><div class="stat-icon" style="background:#fef3c7;color:#d97706;"><i class="fas fa-chart-line"></i></div><div class="stat-info"><h4><?= number_format($stat_menipis); ?></h4><p>Stok Menipis (≤5)</p></div></div>
            <div class="stat-card"><div class="stat-icon" style="background:#d1fae5;color:#059669;"><i class="fas fa-check-circle"></i></div><div class="stat-info"><h4><?= number_format($stat_tersedia); ?></h4><p>Stok Tersedia</p></div></div>
            <div class="stat-card"><div class="stat-icon" style="background:#f1f5f9;color:#2c3e50;"><i class="fas fa-database"></i></div><div class="stat-info"><h4><?= number_format($stat_total_stok); ?></h4><p>Total Stok Keseluruhan</p></div></div>
        </div>
    </div>

    <div class="filter-bar">
        <div class="filter-buttons">
            <a href="?filter_stok=semua<?= $search ? '&search=' . urlencode($search) : ''; ?>" class="filter-btn <?= $filter_stok == 'semua' ? 'active' : ''; ?>">Semua</a>
            <a href="?filter_stok=habis<?= $search ? '&search=' . urlencode($search) : ''; ?>" class="filter-btn <?= $filter_stok == 'habis' ? 'active' : ''; ?>">Stok Habis</a>
            <a href="?filter_stok=menipis<?= $search ? '&search=' . urlencode($search) : ''; ?>" class="filter-btn <?= $filter_stok == 'menipis' ? 'active' : ''; ?>">Stok Menipis </a>
            <a href="?filter_stok=tersedia<?= $search ? '&search=' . urlencode($search) : ''; ?>" class="filter-btn <?= $filter_stok == 'tersedia' ? 'active' : ''; ?>">Stok Tersedia </a>
        </div>
        <form class="search-box" method="GET">
            <input type="hidden" name="filter_stok" value="<?= $filter_stok; ?>">
            <input type="text" name="search" placeholder="Cari judul atau penulis..." value="<?= htmlspecialchars($search); ?>">
            <button type="submit"><i class="fas fa-search"></i> Cari</button>
            <?php if ($search): ?><a href="?filter_stok=<?= $filter_stok; ?>" style="background:#64748b;color:white;padding:8px 18px;border-radius:40px;text-decoration:none;font-weight:600;display:inline-flex;align-items:center;gap:5px;"><i class="fas fa-times"></i> Reset</a><?php endif; ?>
        </form>
    </div>

    <table class="stock-table">
        <thead>
            <tr>
                <th>ID</th><th>Cover</th><th>Judul Buku</th><th>Penulis</th><th>Kategori</th><th>Stok</th><th>Status</th><th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php if (mysqli_num_rows($result) > 0): ?>
                <?php while ($buku = mysqli_fetch_assoc($result)): ?>
                    <?php
                    $stock_class = $buku['stok'] == 0 ? 'stock-low' : ($buku['stok'] <= 5 ? 'stock-medium' : 'stock-high');
                    $stock_status = $buku['stok'] == 0 ? 'Habis' : ($buku['stok'] <= 5 ? 'Menipis' : 'Tersedia');
                    $can_delete = $buku['stok'] == 0;
                    ?>
                    <tr>
                        <td><strong>#<?= $buku['id']; ?></strong></td>
                        <td><?php if (!empty($buku['gambar']) && file_exists(__DIR__ . '/../uploads/' . $buku['gambar'])): ?><img src="../uploads/<?= $buku['gambar']; ?>" class="cover-img"><?php else: ?><div class="cover-placeholder"><i class="fas fa-book"></i></div><?php endif; ?></td>
                        <td><strong><?= htmlspecialchars($buku['judul']); ?></strong></td>
                        <td><?= htmlspecialchars($buku['penulis']); ?></td>
                        <td><span class="kategori-badge"><i class="fas fa-tag"></i> <?= htmlspecialchars($buku['kategori'] ?? 'Umum'); ?></span></td>
                        <td style="font-size:1.1rem;font-weight:700;color:#2c3e50;"><?= $buku['stok']; ?> <span style="font-size:0.7rem;color:#64748b;">eks</span></td>
                        <td><span class="stock-badge <?= $stock_class; ?>"><?= $stock_status; ?></span></td>
                        <td><div class="stock-actions">
                            <button class="btn-stock btn-add" onclick="openTambahModal(<?= $buku['id']; ?>, '<?= addslashes($buku['judul']); ?>', <?= $buku['stok']; ?>)"><i class="fas fa-plus"></i> Tambah</button>
                            <button class="btn-stock btn-remove" onclick="openKurangiModal(<?= $buku['id']; ?>, '<?= addslashes($buku['judul']); ?>', <?= $buku['stok']; ?>)"><i class="fas fa-minus"></i> Kurangi</button>
                            <button class="btn-stock btn-edit" onclick="openEditBukuModal(<?= $buku['id']; ?>)"><i class="fas fa-edit"></i> Edit</button>
                            <?php if ($can_delete): ?>
                                <a class="btn-stock btn-delete" href="?hapus=<?= $buku['id']; ?>" onclick="return confirm('Yakin ingin menghapus buku &quot;<?= addslashes($buku['judul']); ?>&quot;?')"><i class="fas fa-trash"></i> Hapus</a>
                            <?php else: ?>
                                <button class="btn-stock btn-delete disabled" disabled onclick="alert('Buku tidak bisa dihapus karena masih memiliki stok <?= $buku['stok']; ?> eksemplar. Harap kurangi stok menjadi 0 terlebih dahulu.')">
                                    <i class="fas fa-trash"></i> Hapus
                                </button>
                            <?php endif; ?>
                        </div></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="8" class="empty-state"><i class="fas fa-inbox" style="font-size:3rem;margin-bottom:1rem;display:block;"></i>Tidak ada data buku</td>5
            <?php endif; ?>
        </tbody>
    </table>

    <?php if ($total_pages > 1): ?>
    <div class="pagination">
        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
            <a href="?page=<?= $i; ?>&filter_stok=<?= $filter_stok; ?><?= $search ? '&search=' . urlencode($search) : ''; ?>" class="<?= $i == $page ? 'active' : ''; ?>"><?= $i; ?></a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
</section>

<!-- MODAL TAMBAH BUKU -->
<div id="tambahBukuModal" class="modal">
    <div class="modal-content">
        <div class="modal-header"><h3><i class="fas fa-plus-circle"></i> Tambah Buku Baru</h3><button class="close-modal" onclick="closeTambahBukuModal()">&times;</button></div>
        <form method="POST" enctype="multipart/form-data">
            <div class="form-group"><label>Judul Buku *</label><input type="text" name="judul" required placeholder="Masukkan judul buku"></div>
            <div class="form-row">
                <div class="form-group"><label>Penulis *</label><input type="text" name="penulis" required placeholder="Nama penulis"></div>
                <div class="form-group"><label>Kategori</label>
                    <div class="kategori-toggle">
                        <label><input type="radio" name="kategori_option" value="pilih" checked onchange="toggleKategoriForm('tambah')"> Pilih dari daftar</label>
                        <label><input type="radio" name="kategori_option" value="baru" onchange="toggleKategoriForm('tambah')"> Tambah kategori baru</label>
                    </div>
                    <div id="tambah_kategori_pilih" class="kategori-pilih">
                        <select name="kategori" class="kategori-select">
                            <option value="">-- Pilih Kategori --</option>
                            <?php foreach ($kategori_list as $kat): ?>
                                <option value="<?= htmlspecialchars($kat); ?>"><?= htmlspecialchars($kat); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div id="tambah_kategori_baru" class="kategori-baru-input" style="display:none;">
                        <input type="text" name="kategori_baru" placeholder="Masukkan kategori baru" class="kategori-baru-field">
                        <small class="info-baru"><i class="fas fa-info-circle"></i> Kategori baru akan otomatis tersimpan</small>
                    </div>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group"><label>Penerbit *</label><input type="text" name="penerbit" required placeholder="Nama penerbit"></div>
                <div class="form-group"><label>Tahun Terbit *</label><input type="number" name="tahun" min="1900" max="2026" required></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label>Harga *</label><input type="number" name="harga" min="0" required></div>
                <div class="form-group"><label>Stok Awal *</label><input type="number" name="stok_awal" min="0" required></div>
            </div>
            <div class="form-group"><label>Cover Buku</label><input type="file" name="gambar" accept="image/*"><small style="color:#64748b;">Format: JPG, PNG, GIF (Opsional)</small></div>
            <div class="form-group"><label>Deskripsi</label><textarea name="deskripsi" placeholder="Deskripsi buku..."></textarea></div>
            <button type="submit" name="tambah_buku_baru" class="btn-primary" style="width:100%;justify-content:center;"><i class="fas fa-save"></i> Simpan Buku</button>
        </form>
    </div>
</div>

<!-- MODAL EDIT BUKU -->
<div id="editBukuModal" class="modal">
    <div class="modal-content">
        <div class="modal-header"><h3><i class="fas fa-edit"></i> Edit Buku</h3><button class="close-modal" onclick="closeEditBukuModal()">&times;</button></div>
        <form method="POST" enctype="multipart/form-data" id="editBukuForm">
            <input type="hidden" name="id" id="edit_id">
            <div class="form-group"><label>Judul Buku *</label><input type="text" name="judul" id="edit_judul" required></div>
            <div class="form-row">
                <div class="form-group"><label>Penulis *</label><input type="text" name="penulis" id="edit_penulis" required></div>
                <div class="form-group"><label>Kategori</label>
                    <div class="kategori-toggle">
                        <label><input type="radio" name="edit_kategori_option" value="pilih" checked onchange="toggleEditKategoriForm('pilih')"> Pilih dari daftar</label>
                        <label><input type="radio" name="edit_kategori_option" value="baru" onchange="toggleEditKategoriForm('baru')"> Tambah kategori baru</label>
                    </div>
                    <div id="edit_kategori_pilih" class="kategori-pilih">
                        <select name="kategori" id="edit_kategori_select" class="kategori-select">
                            <option value="">-- Pilih Kategori --</option>
                            <?php foreach ($kategori_list as $kat): ?>
                                <option value="<?= htmlspecialchars($kat); ?>"><?= htmlspecialchars($kat); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div id="edit_kategori_baru" class="kategori-baru-input" style="display:none;">
                        <input type="text" name="edit_kategori_baru" id="edit_kategori_baru_input" placeholder="Masukkan kategori baru" class="kategori-baru-field">
                        <small class="info-baru"><i class="fas fa-info-circle"></i> Kategori baru akan otomatis tersimpan</small>
                    </div>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group"><label>Penerbit *</label><input type="text" name="penerbit" id="edit_penerbit" required></div>
                <div class="form-group"><label>Tahun Terbit *</label><input type="number" name="tahun" id="edit_tahun" min="1900" max="2026" required></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label>Harga *</label><input type="number" name="harga" id="edit_harga" min="0" required></div>
                <div class="form-group"><label>Stok *</label><input type="number" name="stok" id="edit_stok" min="0" required></div>
            </div>
            <div class="form-group">
                <label>Cover Buku</label>
                <div id="edit_current_gambar" style="margin-bottom:10px;"></div>
                <input type="file" name="gambar" accept="image/*">
                <small style="color:#64748b;">Kosongkan jika tidak ingin mengubah gambar</small>
            </div>
            <div class="form-group"><label>Deskripsi</label><textarea name="deskripsi" id="edit_deskripsi" rows="4"></textarea></div>
            <button type="submit" name="edit_buku" class="btn-primary" style="width:100%;justify-content:center;"><i class="fas fa-save"></i> Update Buku</button>
        </form>
    </div>
</div>

<!-- MODAL TAMBAH STOK -->
<div id="tambahModal" class="modal"><div class="modal-content"><div class="modal-header"><h3><i class="fas fa-plus-circle"></i> Tambah Stok</h3><button class="close-modal" onclick="closeTambahModal()">&times;</button></div>
<form method="POST"><input type="hidden" name="id" id="tambah_id"><div class="book-info" id="tambah_info"></div><div class="form-group"><label>Jumlah yang akan ditambahkan</label><input type="number" name="tambah_stok_qty" min="1" required></div>
<button type="submit" name="tambah_stok" style="background:#059669;color:white;width:100%;padding:12px;border:none;border-radius:40px;font-weight:700;cursor:pointer;"><i class="fas fa-plus"></i> Tambah Stok</button></form></div></div>

<!-- MODAL KURANGI STOK -->
<div id="kurangiModal" class="modal"><div class="modal-content"><div class="modal-header"><h3><i class="fas fa-minus-circle"></i> Kurangi Stok</h3><button class="close-modal" onclick="closeKurangiModal()">&times;</button></div>
<form method="POST"><input type="hidden" name="id" id="kurangi_id"><div class="book-info" id="kurangi_info"></div><div class="form-group"><label>Jumlah yang akan dikurangi</label><input type="number" name="kurangi_stok_qty" min="1" required></div>
<button type="submit" name="kurangi_stok" style="background:#dc2626;color:white;width:100%;padding:12px;border:none;border-radius:40px;font-weight:700;cursor:pointer;"><i class="fas fa-minus"></i> Kurangi Stok</button></form></div></div>

<footer class="footer">
    <div class="footer-top">
        <div class="footer-section"><h4><i class="fas fa-book-open"></i> BookStore Admin</h4><p>Panel administrator untuk mengelola toko buku online.</p><p><i class="fas fa-map-marker-alt"></i> Jakarta, Indonesia</p><p><i class="fas fa-envelope"></i> admin@bookstore.com</p><p><i class="fas fa-phone"></i> (021) 1234-5678</p></div>
        <div class="footer-section"><h4>Menu</h4><ul><li><a href="index.php"><i class="fas fa-chevron-right"></i> Dashboard</a></li><li><a href="stok.php"><i class="fas fa-chevron-right"></i> Manajemen Stok</a></li><li><a href="transaksi.php"><i class="fas fa-chevron-right"></i> Transaksi</a></li><li><a href="list_user.php"><i class="fas fa-chevron-right"></i> User</a></li></ul></div>
        <div class="footer-section"><h4>Informasi</h4><ul><li><a href="#"><i class="fas fa-chevron-right"></i> Tentang Kami</a></li><li><a href="#"><i class="fas fa-chevron-right"></i> Kebijakan Privasi</a></li><li><a href="#"><i class="fas fa-chevron-right"></i> Syarat & Ketentuan</a></li></ul></div>
        <div class="footer-section"><h4>Ikuti Kami</h4><p>Dapatkan info terbaru</p><div class="social-links"><a href="#"><i class="fab fa-facebook-f"></i></a><a href="#"><i class="fab fa-twitter"></i></a><a href="#"><i class="fab fa-instagram"></i></a></div></div>
    </div>
    <div class="footer-bottom"><div class="footer-brand-bottom"><div class="logo-icon"><i class="fas fa-book-open"></i></div><span style="font-family:'Playfair Display',serif;font-weight:600;">BookStore Admin</span></div><p>&copy; <?= date('Y'); ?> BookStore. All rights reserved.</p></div>
</footer>

<script>
    window.addEventListener("scroll", function(){document.querySelector(".navbar").classList.toggle("scrolled", window.scrollY > 60);});
    
    function openTambahBukuModal(){document.getElementById('tambahBukuModal').classList.add('active');}
    function closeTambahBukuModal(){document.getElementById('tambahBukuModal').classList.remove('active');}
    
    // Toggle Kategori Form untuk Tambah Buku
    function toggleKategoriForm(type) {
        const radioPilih = document.querySelector('input[name="kategori_option"][value="pilih"]');
        const radioBaru = document.querySelector('input[name="kategori_option"][value="baru"]');
        const divPilih = document.getElementById('tambah_kategori_pilih');
        const divBaru = document.getElementById('tambah_kategori_baru');
        
        if (radioPilih.checked) {
            divPilih.style.display = 'block';
            divBaru.style.display = 'none';
        } else if (radioBaru.checked) {
            divPilih.style.display = 'none';
            divBaru.style.display = 'block';
        }
    }
    
    // Toggle Kategori Form untuk Edit Buku
    function toggleEditKategoriForm(option) {
        const divPilih = document.getElementById('edit_kategori_pilih');
        const divBaru = document.getElementById('edit_kategori_baru');
        
        if (option === 'pilih') {
            divPilih.style.display = 'block';
            divBaru.style.display = 'none';
        } else if (option === 'baru') {
            divPilih.style.display = 'none';
            divBaru.style.display = 'block';
        }
    }
    
    // Fungsi untuk Edit Buku (mengambil data via AJAX)
    function openEditBukuModal(id) {
        fetch('get_buku.php?id=' + id)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('edit_id').value = data.buku.id;
                    document.getElementById('edit_judul').value = data.buku.judul;
                    document.getElementById('edit_penulis').value = data.buku.penulis;
                    document.getElementById('edit_penerbit').value = data.buku.penerbit;
                    document.getElementById('edit_tahun').value = data.buku.tahun;
                    document.getElementById('edit_harga').value = data.buku.harga;
                    document.getElementById('edit_stok').value = data.buku.stok;
                    document.getElementById('edit_deskripsi').value = data.buku.deskripsi;
                    
                    // Set kategori select
                    const kategoriSelect = document.getElementById('edit_kategori_select');
                    for(let i = 0; i < kategoriSelect.options.length; i++) {
                        if(kategoriSelect.options[i].value === data.buku.kategori) {
                            kategoriSelect.selectedIndex = i;
                            break;
                        }
                    }
                    
                    // Reset radio ke mode pilih
                    document.querySelector('input[name="edit_kategori_option"][value="pilih"]').checked = true;
                    document.getElementById('edit_kategori_pilih').style.display = 'block';
                    document.getElementById('edit_kategori_baru').style.display = 'none';
                    document.getElementById('edit_kategori_baru_input').value = '';
                    
                    if (data.buku.gambar) {
                        document.getElementById('edit_current_gambar').innerHTML = '<img src="../uploads/' + data.buku.gambar + '" style="width:80px;height:auto;border-radius:8px;"><br><small>Gambar saat ini</small>';
                    } else {
                        document.getElementById('edit_current_gambar').innerHTML = '<small>Tidak ada gambar</small>';
                    }
                    
                    document.getElementById('editBukuModal').classList.add('active');
                } else {
                    alert('Gagal mengambil data buku');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Terjadi kesalahan saat mengambil data');
            });
    }
    
    function closeEditBukuModal(){document.getElementById('editBukuModal').classList.remove('active');}
    
    function openTambahModal(id, judul, stok){document.getElementById('tambah_id').value=id;document.getElementById('tambah_info').innerHTML=`<i class="fas fa-book"></i> <strong>${judul}</strong><br><i class="fas fa-cubes"></i> Stok saat ini: <strong style="color:#2c3e50;">${stok}</strong> eks`;document.getElementById('tambahModal').classList.add('active');}
    function closeTambahModal(){document.getElementById('tambahModal').classList.remove('active');}
    function openKurangiModal(id, judul, stok){document.getElementById('kurangi_id').value=id;document.getElementById('kurangi_info').innerHTML=`<i class="fas fa-book"></i> <strong>${judul}</strong><br><i class="fas fa-cubes"></i> Stok saat ini: <strong style="color:#2c3e50;">${stok}</strong> eks`;document.getElementById('kurangiModal').classList.add('active');}
    function closeKurangiModal(){document.getElementById('kurangiModal').classList.remove('active');}
    
    window.onclick = function(e){if(e.target.classList.contains('modal')) e.target.classList.remove('active');}
    
    // Inisialisasi toggle kategori form
    document.addEventListener('DOMContentLoaded', function() {
        const radioPilih = document.querySelector('input[name="kategori_option"][value="pilih"]');
        const radioBaru = document.querySelector('input[name="kategori_option"][value="baru"]');
        if (radioPilih) radioPilih.checked = true;
        if (document.getElementById('tambah_kategori_pilih')) {
            document.getElementById('tambah_kategori_pilih').style.display = 'block';
            document.getElementById('tambah_kategori_baru').style.display = 'none';
        }
    });
</script>
</body>
</html>