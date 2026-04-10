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

/* =========================
   PROSES TAMBAH BUKU
========================= */
if (isset($_POST['tambah'])) {
    $judul = mysqli_real_escape_string($koneksi, $_POST['judul']);
    $penulis = mysqli_real_escape_string($koneksi, $_POST['penulis']);
    $penerbit = mysqli_real_escape_string($koneksi, $_POST['penerbit']);
    $tahun = (int) $_POST['tahun'];
    $harga = (int) $_POST['harga'];
    $stok = (int) $_POST['stok'];
    $deskripsi = mysqli_real_escape_string($koneksi, $_POST['deskripsi']);
    
    // Upload gambar
    $gambar = '';
    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['gambar']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $gambar = time() . '_' . preg_replace('/[^a-zA-Z0-9.]/', '_', $filename);
            $upload_path = __DIR__ . '/../uploads/' . $gambar;
            
            if (move_uploaded_file($_FILES['gambar']['tmp_name'], $upload_path)) {
                // Upload success
            } else {
                $gambar = '';
            }
        }
    }
    
    $query = "INSERT INTO buku (judul, penulis, penerbit, tahun, harga, stok, deskripsi, gambar) 
              VALUES ('$judul', '$penulis', '$penerbit', $tahun, $harga, $stok, '$deskripsi', '$gambar')";
    
    if (mysqli_query($koneksi, $query)) {
        $_SESSION['success'] = "Buku berhasil ditambahkan!";
    } else {
        $_SESSION['error'] = "Gagal menambahkan buku: " . mysqli_error($koneksi);
    }
    
    header("Location: kelola_buku.php");
    exit;
}

/* =========================
   PROSES EDIT BUKU
========================= */
if (isset($_POST['edit'])) {
    $id = (int) $_POST['id'];
    $judul = mysqli_real_escape_string($koneksi, $_POST['judul']);
    $penulis = mysqli_real_escape_string($koneksi, $_POST['penulis']);
    $penerbit = mysqli_real_escape_string($koneksi, $_POST['penerbit']);
    $tahun = (int) $_POST['tahun'];
    $harga = (int) $_POST['harga'];
    $stok = (int) $_POST['stok'];
    $deskripsi = mysqli_real_escape_string($koneksi, $_POST['deskripsi']);
    
    // Update gambar jika ada upload baru
    $gambar_query = "";
    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['gambar']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            // Hapus gambar lama
            $result = mysqli_query($koneksi, "SELECT gambar FROM buku WHERE id = $id");
            $old = mysqli_fetch_assoc($result);
            if ($old['gambar'] && file_exists(__DIR__ . '/../uploads/' . $old['gambar'])) {
                unlink(__DIR__ . '/../uploads/' . $old['gambar']);
            }
            
            $gambar = time() . '_' . preg_replace('/[^a-zA-Z0-9.]/', '_', $filename);
            $upload_path = __DIR__ . '/../uploads/' . $gambar;
            
            if (move_uploaded_file($_FILES['gambar']['tmp_name'], $upload_path)) {
                $gambar_query = ", gambar = '$gambar'";
            }
        }
    }
    
    $query = "UPDATE buku SET 
              judul = '$judul',
              penulis = '$penulis',
              penerbit = '$penerbit',
              tahun = $tahun,
              harga = $harga,
              stok = $stok,
              deskripsi = '$deskripsi'
              $gambar_query
              WHERE id = $id";
    
    if (mysqli_query($koneksi, $query)) {
        $_SESSION['success'] = "Buku berhasil diupdate!";
    } else {
        $_SESSION['error'] = "Gagal mengupdate buku: " . mysqli_error($koneksi);
    }
    
    header("Location: kelola_buku.php");
    exit;
}

/* =========================
   PROSES HAPUS BUKU
========================= */
if (isset($_GET['hapus'])) {
    $id = (int) $_GET['hapus'];
    
    // Hapus gambar
    $result = mysqli_query($koneksi, "SELECT gambar FROM buku WHERE id = $id");
    $buku = mysqli_fetch_assoc($result);
    if ($buku['gambar'] && file_exists(__DIR__ . '/../uploads/' . $buku['gambar'])) {
        unlink(__DIR__ . '/../uploads/' . $buku['gambar']);
    }
    
    $query = "DELETE FROM buku WHERE id = $id";
    if (mysqli_query($koneksi, $query)) {
        $_SESSION['success'] = "Buku berhasil dihapus!";
    } else {
        $_SESSION['error'] = "Gagal menghapus buku: " . mysqli_error($koneksi);
    }
    
    header("Location: kelola_buku.php");
    exit;
}

/* =========================
   AMBIL DATA BUKU
========================= */
$search = isset($_GET['search']) ? mysqli_real_escape_string($koneksi, $_GET['search']) : '';
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$where = "";
if ($search) {
    $where = "WHERE judul LIKE '%$search%' OR penulis LIKE '%$search%' OR penerbit LIKE '%$search%'";
}

$total_query = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM buku $where");
$total_data = mysqli_fetch_assoc($total_query)['total'];
$total_pages = ceil($total_data / $limit);

$query = "SELECT * FROM buku $where ORDER BY id DESC LIMIT $offset, $limit";
$result = mysqli_query($koneksi, $query);

if (!$result) {
    die('Query error: ' . mysqli_error($koneksi));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Buku | BookStore Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --brown: #8b5e3c;
            --brown-dark: #5c3a21;
            --brown-light: #f5f0ea;
            --text-dark: #2c2c2c;
            --text-muted: #7a7a7a;
            --border: #e8e2da;
            --white: #ffffff;
            --bg: #faf9f7;
            --shadow-sm: 0 4px 12px rgba(0,0,0,0.05);
            --shadow-md: 0 8px 24px rgba(0,0,0,0.08);
            --success: #27ae60;
            --warning: #f39c12;
            --danger: #e74c3c;
            --info: #3498db;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--bg);
            color: var(--text-dark);
            line-height: 1.6;
        }

        /* Navbar */
        .navbar {
            background: var(--white);
            padding: 0 5%;
            height: 70px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 1000;
            border-bottom: 1px solid var(--border);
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
            font-family: 'Playfair Display', serif;
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--brown-dark);
        }

        .nav-menu {
            display: flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            color: var(--text-muted);
            font-size: 0.9rem;
            font-weight: 500;
            padding: 8px 16px;
            border-radius: 30px;
            transition: all 0.2s ease;
        }

        .nav-menu:hover, .nav-menu.active {
            color: var(--brown);
            background: var(--brown-light);
        }

        .user-badge {
            display: flex;
            align-items: center;
            gap: 8px;
            background: var(--brown-light);
            padding: 6px 14px;
            border-radius: 30px;
            font-size: 0.85rem;
            font-weight: 500;
            color: var(--brown-dark);
        }

        .nav-right {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        /* Container */
        .container {
            max-width: 1280px;
            margin: 0 auto;
            padding: 2rem 5%;
        }

        /* Header */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .page-header h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            font-weight: 600;
            color: var(--brown-dark);
        }

        /* Buttons */
        .btn-primary {
            background: var(--brown);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 30px;
            cursor: pointer;
            font-size: 0.9rem;
            font-weight: 500;
            transition: all 0.2s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary:hover {
            background: var(--brown-dark);
            transform: translateY(-2px);
        }

        .btn-edit {
            background: var(--info);
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            text-decoration: none;
            font-size: 0.75rem;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .btn-delete {
            background: var(--danger);
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            text-decoration: none;
            font-size: 0.75rem;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .btn-delete:hover, .btn-edit:hover {
            opacity: 0.9;
        }

        /* Search Box */
        .search-box {
            display: flex;
            gap: 10px;
        }

        .search-box input {
            padding: 10px 16px;
            border: 1px solid var(--border);
            border-radius: 30px;
            font-size: 0.9rem;
            width: 250px;
            font-family: 'Inter', sans-serif;
        }

        .search-box button {
            background: var(--brown);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 30px;
            cursor: pointer;
        }

        /* Alert Messages */
        .alert {
            padding: 12px 20px;
            border-radius: 10px;
            margin-bottom: 1.5rem;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        /* Table */
        .book-table {
            width: 100%;
            background: var(--white);
            border-radius: 20px;
            border-collapse: collapse;
            overflow: hidden;
            box-shadow: var(--shadow-sm);
        }

        .book-table th {
            background: var(--brown-light);
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: var(--brown-dark);
            font-size: 0.85rem;
        }

        .book-table td {
            padding: 1rem;
            border-bottom: 1px solid var(--border);
            font-size: 0.85rem;
            vertical-align: middle;
        }

        .book-table tr:hover {
            background: var(--brown-light);
        }

        .book-cover {
            width: 50px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
        }

        .stock-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 500;
        }

        .stock-tersedia {
            background: #d4edda;
            color: #155724;
        }

        .stock-habis {
            background: #f8d7da;
            color: #721c24;
        }

        .action-buttons {
            display: flex;
            gap: 8px;
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 2000;
            justify-content: center;
            align-items: center;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: var(--white);
            border-radius: 20px;
            width: 90%;
            max-width: 600px;
            max-height: 85vh;
            overflow-y: auto;
            padding: 2rem;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .modal-header h3 {
            font-family: 'Playfair Display', serif;
            font-size: 1.5rem;
            color: var(--brown-dark);
        }

        .close-modal {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--text-muted);
        }

        /* Form */
        .form-group {
            margin-bottom: 1rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--text-dark);
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid var(--border);
            border-radius: 10px;
            font-family: 'Inter', sans-serif;
            font-size: 0.9rem;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 2rem;
        }

        .pagination a {
            padding: 8px 14px;
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 8px;
            text-decoration: none;
            color: var(--brown);
            transition: all 0.2s ease;
        }

        .pagination a.active {
            background: var(--brown);
            color: white;
            border-color: var(--brown);
        }

        .pagination a:hover:not(.active) {
            background: var(--brown-light);
        }

        /* Footer */
        .footer {
            background: #1e1410;
            color: #c9bfb3;
            padding: 2.5rem 5%;
            text-align: center;
            margin-top: 3rem;
        }

        @media (max-width: 768px) {
            .page-header {
                flex-direction: column;
                align-items: stretch;
            }
            
            .search-box {
                width: 100%;
            }
            
            .search-box input {
                flex: 1;
            }
            
            .book-table {
                font-size: 0.75rem;
            }
            
            .book-table th,
            .book-table td {
                padding: 0.75rem 0.5rem;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar">
    <div class="nav-left">
        <a href="dashboard.php" class="logo">
            📚 BookStore Admin
        </a>
        <a href="dashboard.php" class="nav-menu">📊 Dashboard</a>
        <a href="kelola_buku.php" class="nav-menu active">📚 Kelola Buku</a>
        <a href="transaksi.php" class="nav-menu">🧾 Transaksi</a>
    </div>

    <div class="nav-right">
        <div class="user-badge">
            <span>👑</span>
            <span><?= htmlspecialchars($_SESSION['user']['nama']); ?></span>
        </div>
        <a href="logout.php" class="nav-menu" onclick="return confirm('Yakin ingin logout?')">🚪 Logout</a>
    </div>
</nav>

<!-- Main Content -->
<section class="container">
    <div class="page-header">
        <h2>📚 Kelola Buku</h2>
        <div style="display: flex; gap: 10px;">
            <form class="search-box" method="GET">
                <input type="text" name="search" placeholder="Cari judul, penulis, penerbit..." value="<?= htmlspecialchars($search); ?>">
                <button type="submit">🔍 Cari</button>
                <?php if ($search): ?>
                    <a href="kelola_buku.php" class="btn-primary" style="background: var(--text-muted);">Reset</a>
                <?php endif; ?>
            </form>
            <button class="btn-primary" onclick="openTambahModal()">➕ Tambah Buku</button>
        </div>
    </div>

    <!-- Alert Messages -->
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success">
            <?= $_SESSION['success']; unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-error">
            <?= $_SESSION['error']; unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>

    <!-- Table Buku -->
    <table class="book-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Cover</th>
                <th>Judul Buku</th>
                <th>Penulis</th>
                <th>Penerbit</th>
                <th>Tahun</th>
                <th>Harga</th>
                <th>Stok</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php if (mysqli_num_rows($result) > 0): ?>
                <?php while ($buku = mysqli_fetch_assoc($result)): ?>
                <tr>
                    <td>#<?= $buku['id']; ?></td>
                    <td>
                        <?php if ($buku['gambar'] && file_exists(__DIR__ . '/../uploads/' . $buku['gambar'])): ?>
                            <img src="../uploads/<?= $buku['gambar']; ?>" class="book-cover" alt="Cover">
                        <?php else: ?>
                            <div style="width: 50px; height: 60px; background: var(--border); border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem;">📖</div>
                        <?php endif; ?>
                    </td>
                    <td><strong><?= htmlspecialchars($buku['judul']); ?></strong></td>
                    <td><?= htmlspecialchars($buku['penulis']); ?></td>
                    <td><?= htmlspecialchars($buku['penerbit']); ?></td>
                    <td><?= $buku['tahun']; ?></td>
                    <td>Rp <?= number_format($buku['harga'], 0, ',', '.'); ?></td>
                    <td>
                        <span class="stock-badge <?= $buku['stok'] > 0 ? 'stock-tersedia' : 'stock-habis'; ?>">
                            <?= $buku['stok']; ?> tersisa
                        </span>
                    </td>
                    <td>
                        <div class="action-buttons">
                            <button class="btn-edit" onclick="openEditModal(<?= $buku['id']; ?>)">✏️ Edit</button>
                            <a class="btn-delete" href="?hapus=<?= $buku['id']; ?>" onclick="return confirm('Yakin ingin menghapus buku ini?')">🗑️ Hapus</a>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="9" style="text-align: center; padding: 3rem; color: var(--text-muted);">
                        📭 Belum ada data buku
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
    <div class="pagination">
        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
            <a href="?page=<?= $i; ?><?= $search ? '&search=' . urlencode($search) : ''; ?>" class="<?= $i == $page ? 'active' : ''; ?>">
                <?= $i; ?>
            </a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
</section>

<!-- Modal Tambah Buku -->
<div id="tambahModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>➕ Tambah Buku Baru</h3>
            <button class="close-modal" onclick="closeTambahModal()">&times;</button>
        </div>
        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label>Judul Buku *</label>
                <input type="text" name="judul" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Penulis *</label>
                    <input type="text" name="penulis" required>
                </div>
                <div class="form-group">
                    <label>Penerbit *</label>
                    <input type="text" name="penerbit" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Tahun Terbit *</label>
                    <input type="number" name="tahun" min="1900" max="2026" required>
                </div>
                <div class="form-group">
                    <label>Harga *</label>
                    <input type="number" name="harga" min="0" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Stok *</label>
                    <input type="number" name="stok" min="0" required>
                </div>
                <div class="form-group">
                    <label>Cover Buku</label>
                    <input type="file" name="gambar" accept="image/*">
                </div>
            </div>
            <div class="form-group">
                <label>Deskripsi</label>
                <textarea name="deskripsi" placeholder="Deskripsi buku..."></textarea>
            </div>
            <button type="submit" name="tambah" class="btn-primary" style="width: 100%;">Simpan Buku</button>
        </form>
    </div>
</div>

<!-- Modal Edit Buku -->
<div id="editModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>✏️ Edit Buku</h3>
            <button class="close-modal" onclick="closeEditModal()">&times;</button>
        </div>
        <form method="POST" enctype="multipart/form-data" id="editForm">
            <input type="hidden" name="id" id="edit_id">
            <div class="form-group">
                <label>Judul Buku *</label>
                <input type="text" name="judul" id="edit_judul" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Penulis *</label>
                    <input type="text" name="penulis" id="edit_penulis" required>
                </div>
                <div class="form-group">
                    <label>Penerbit *</label>
                    <input type="text" name="penerbit" id="edit_penerbit" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Tahun Terbit *</label>
                    <input type="number" name="tahun" id="edit_tahun" required>
                </div>
                <div class="form-group">
                    <label>Harga *</label>
                    <input type="number" name="harga" id="edit_harga" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Stok *</label>
                    <input type="number" name="stok" id="edit_stok" required>
                </div>
                <div class="form-group">
                    <label>Ganti Cover</label>
                    <input type="file" name="gambar" accept="image/*">
                    <small style="color: var(--text-muted);">Kosongkan jika tidak ingin mengganti cover</small>
                </div>
            </div>
            <div class="form-group">
                <label>Deskripsi</label>
                <textarea name="deskripsi" id="edit_deskripsi"></textarea>
            </div>
            <button type="submit" name="edit" class="btn-primary" style="width: 100%;">Update Buku</button>
        </form>
    </div>
</div>

<footer class="footer">
    <p>© <?= date('Y'); ?> BookStore — Panel Administrator</p>
</footer>

<script>
    // Modal functions
    function openTambahModal() {
        document.getElementById('tambahModal').classList.add('active');
    }
    
    function closeTambahModal() {
        document.getElementById('tambahModal').classList.remove('active');
    }
    
    function openEditModal(id) {
        // Fetch data buku via AJAX
        fetch(`get_buku.php?id=${id}`)
            .then(response => response.json())
            .then(data => {
                document.getElementById('edit_id').value = data.id;
                document.getElementById('edit_judul').value = data.judul;
                document.getElementById('edit_penulis').value = data.penulis;
                document.getElementById('edit_penerbit').value = data.penerbit;
                document.getElementById('edit_tahun').value = data.tahun;
                document.getElementById('edit_harga').value = data.harga;
                document.getElementById('edit_stok').value = data.stok;
                document.getElementById('edit_deskripsi').value = data.deskripsi;
                document.getElementById('editModal').classList.add('active');
            })
            .catch(error => {
                alert('Gagal mengambil data buku');
            });
    }
    
    function closeEditModal() {
        document.getElementById('editModal').classList.remove('active');
    }
    
    // Close modal when clicking outside
    window.onclick = function(event) {
        if (event.target.classList.contains('modal')) {
            event.target.classList.remove('active');
        }
    }
</script>

</body>
</html>