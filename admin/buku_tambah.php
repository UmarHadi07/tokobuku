<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';

// Cek apakah admin
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $judul = mysqli_real_escape_string($koneksi, $_POST['judul']);
    $penulis = mysqli_real_escape_string($koneksi, $_POST['penulis']);
    $kategori = mysqli_real_escape_string($koneksi, $_POST['kategori']);
    $harga = (float)$_POST['harga'];
    $deskripsi = mysqli_real_escape_string($koneksi, $_POST['deskripsi']);
    
    // Proses upload gambar
    $gambar = '';
    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        $filename = $_FILES['gambar']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $new_filename = time() . '_' . uniqid() . '.' . $ext;
            $upload_path = '../uploads/' . $new_filename;
            
            if (move_uploaded_file($_FILES['gambar']['tmp_name'], $upload_path)) {
                $gambar = 'uploads/' . $new_filename;
            } else {
                $error = "Gagal mengupload gambar";
            }
        } else {
            $error = "Format gambar tidak didukung. Gunakan: JPG, JPEG, PNG, WEBP";
        }
    } else {
        $error = "Silakan pilih gambar";
    }
    
    if (empty($error) && $gambar != '') {
        $query = "INSERT INTO buku (judul, penulis, kategori, harga, deskripsi, gambar) 
                  VALUES ('$judul', '$penulis', '$kategori', '$harga', '$deskripsi', '$gambar')";
        
        if (mysqli_query($koneksi, $query)) {
            $success = "Buku berhasil ditambahkan!";
        } else {
            $error = "Error: " . mysqli_error($koneksi);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tambah Buku | Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: #faf9f7;
            padding: 2rem;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 24px;
            padding: 2rem;
            border: 1px solid #e8e2da;
        }
        h1 {
            font-family: 'Playfair Display', serif;
            color: #8b5e3c;
            margin-bottom: 1.5rem;
        }
        .form-group {
            margin-bottom: 1.2rem;
        }
        label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: #2c2c2c;
        }
        input, select, textarea {
            width: 100%;
            padding: 10px 14px;
            border: 1.5px solid #e8e2da;
            border-radius: 12px;
            font-family: 'Inter', sans-serif;
        }
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #8b5e3c;
        }
        .preview-image {
            margin-top: 1rem;
            max-width: 200px;
            border-radius: 12px;
            display: none;
        }
        button {
            background: #8b5e3c;
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 30px;
            cursor: pointer;
            font-weight: 500;
        }
        button:hover {
            background: #5c3a21;
        }
        .alert {
            padding: 12px;
            border-radius: 12px;
            margin-bottom: 1rem;
        }
        .alert-error {
            background: #fee;
            color: #c0392b;
            border-left: 3px solid #c0392b;
        }
        .alert-success {
            background: #e8f5e9;
            color: #2e7d32;
            border-left: 3px solid #2e7d32;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>📚 Tambah Buku Baru</h1>
        
        <?php if($error): ?>
            <div class="alert alert-error"><?= $error; ?></div>
        <?php endif; ?>
        
        <?php if($success): ?>
            <div class="alert alert-success"><?= $success; ?></div>
        <?php endif; ?>
        
        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label>Judul Buku</label>
                <input type="text" name="judul" required>
            </div>
            
            <div class="form-group">
                <label>Penulis</label>
                <input type="text" name="penulis" required>
            </div>
            
            <div class="form-group">
                <label>Kategori</label>
                <select name="kategori" required>
                    <option value="">Pilih Kategori</option>
                    <option value="Fiksi">Fiksi</option>
                    <option value="Non-Fiksi">Non-Fiksi</option>
                    <option value="Fantasi">Fantasi</option>
                    <option value="Romance">Romance</option>
                    <option value="Thriller">Thriller</option>
                    <option value="Sains">Sains</option>
                    <option value="Sejarah">Sejarah</option>
                    <option value="Biografi">Biografi</option>
                </select>
            </div>
            
            <div class="form-group">
                <label>Harga (Rp)</label>
                <input type="number" name="harga" required>
            </div>
            
            <div class="form-group">
                <label>Deskripsi Buku</label>
                <textarea name="deskripsi" rows="5"></textarea>
            </div>
            
            <div class="form-group">
                <label>Cover Buku (Upload File)</label>
                <input type="file" name="gambar" accept="image/*" required onchange="previewImage(this)">
                <img id="preview" class="preview-image" alt="Preview">
            </div>
            
            <button type="submit">Simpan Buku</button>
            <a href="dashboard.php" style="margin-left: 1rem; color: #8b5e3c;">Kembali</a>
        </form>
    </div>
    
    <script>
        function previewImage(input) {
            const preview = document.getElementById('preview');
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.style.display = 'block';
                    preview.src = e.target.result;
                }
                reader.readAsDataURL(input.files[0]);
            }
        }
    </script>
</body>
</html>