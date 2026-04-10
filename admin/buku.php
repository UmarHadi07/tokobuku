<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

$q = mysqli_query($koneksi, "SELECT * FROM buku ORDER BY id DESC");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Kelola Buku</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body class="buku-page">

<nav class="navbar">
    <div class="nav-left">
        <a href="index.php" class="logo">Admin</a>
        <a href="buku_tambah.php" class="nav-menu">+ Tambah Buku</a>
        <a href="logout.php" class="nav-menu">Logout</a>
    </div>
</nav>

<section class="container cart-page">
<table class="cart-table">
<tr>
    <th>Judul</th>
    <th>Penulis</th>
    <th>Harga</th>
    <th>Aksi</th>
</tr>
<?php while ($b = mysqli_fetch_assoc($q)): ?>
<tr>
    <td><?= $b['judul']; ?></td>
    <td><?= $b['penulis']; ?></td>
    <td>Rp <?= number_format($b['harga'],0,',','.'); ?></td>
    <td>
        <a href="buku_edit.php?id=<?= $b['id']; ?>">Edit</a> |
        <a href="buku_hapus.php?id=<?= $b['id']; ?>" onclick="return confirm('Hapus?')">Hapus</a>
    </td>
</tr>
<?php endwhile; ?>
</table>
</section>

</body>
</html>
