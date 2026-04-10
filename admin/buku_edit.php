<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../config/koneksi.php';

if (!isset($_SESSION['admin'])) {
    header("Location: ../login.php");
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$q = mysqli_query($koneksi, "SELECT * FROM buku WHERE id=$id");
$buku = mysqli_fetch_assoc($q);

if (!$buku) {
    die("Buku tidak ditemukan");
}

/* ================= AMBIL LIST KATEGORI ================= */
$kategoriList = mysqli_query($koneksi, "SELECT DISTINCT kategori FROM buku ORDER BY kategori ASC");

/* ================= UPDATE DATA ================= */
if (isset($_POST['update'])) {
    $judul     = mysqli_real_escape_string($koneksi, $_POST['judul']);
    $penulis   = mysqli_real_escape_string($koneksi, $_POST['penulis']);
    $kategori  = mysqli_real_escape_string($koneksi, $_POST['kategori']);
    $harga     = (int) $_POST['harga'];
    $gambar    = mysqli_real_escape_string($koneksi, $_POST['gambar']);

    $update = mysqli_query(
        $koneksi,
        "UPDATE buku SET
            judul='$judul',
            penulis='$penulis',
            kategori='$kategori',
            harga=$harga,
            gambar='$gambar'
         WHERE id=$id"
    );

    if (!$update) {
        die("Gagal update: " . mysqli_error($koneksi));
    }

    header("Location: buku.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Buku</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body class="auth-page">

<section class="auth-container">
    <h2>Edit Buku</h2>

    <form method="post">
        <input type="text" name="judul"
            value="<?= htmlspecialchars($buku['judul'] ?? '') ?>" required>

        <input type="text" name="penulis"
            value="<?= htmlspecialchars($buku['penulis'] ?? '') ?>" required>

        <!-- 🔽 EDIT KATEGORI -->
        <select name="kategori" required>
            <?php if ($kategoriList && mysqli_num_rows($kategoriList) > 0): ?>
                <?php while($k = mysqli_fetch_assoc($kategoriList)): ?>
                    <option value="<?= htmlspecialchars($k['kategori']) ?>"
                        <?= (($buku['kategori'] ?? '') == $k['kategori']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($k['kategori']) ?>
                    </option>
                <?php endwhile; ?>
            <?php else: ?>
                <option value="">Tidak ada kategori</option>
            <?php endif; ?>
        </select>

        <input type="number" name="harga"
            value="<?= htmlspecialchars($buku['harga'] ?? 0) ?>" required>

        <input type="text" name="gambar"
            value="<?= htmlspecialchars($buku['gambar'] ?? '') ?>" required>

        <button type="submit" name="update">Update</button>
    </form>

    <p class="auth-link">
        <a href="buku.php">← Kembali</a>
    </p>
</section>

</body>
</html>