<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/koneksi.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user'])) {
    $_SESSION['error'] = "Silakan login terlebih dahulu untuk memberi rating.";
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user']['id'];

// Proses POST dari form rating
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_buku = isset($_POST['id_buku']) ? (int)$_POST['id_buku'] : 0;
    $rating = isset($_POST['rating']) ? (int)$_POST['rating'] : 0;
    
    // Validasi ID buku
    if ($id_buku <= 0) {
        $_SESSION['error'] = "Buku tidak valid!";
        header("Location: detail.php?id=" . $id_buku);
        exit;
    }
    
    // Validasi rating (1-5)
    if ($rating < 1 || $rating > 5) {
        $_SESSION['error'] = "Rating harus antara 1-5 bintang!";
        header("Location: detail.php?id=" . $id_buku);
        exit;
    }
    
    // Cek apakah user sudah membeli buku ini
    $cekBeli = mysqli_query($koneksi, "
        SELECT td.id
        FROM transaksi_detail td
        JOIN transaksi t ON td.transaksi_id = t.id
        WHERE t.user_id = '$user_id'
        AND td.buku_id = '$id_buku'
        AND t.status IN ('Selesai', 'selesai', 'Dikirim', 'dikirim', 'Diproses', 'diproses')
    ");
    
    if (!$cekBeli || mysqli_num_rows($cekBeli) == 0) {
        $_SESSION['error'] = "Anda belum membeli buku ini, tidak bisa memberi rating!";
        header("Location: detail.php?id=" . $id_buku);
        exit;
    }
    
    // Cek apakah user sudah pernah memberi rating untuk buku ini
    $cekRating = mysqli_query($koneksi, "
        SELECT id FROM rating 
        WHERE id_buku = '$id_buku' AND user_id = '$user_id'
    ");
    
    if (mysqli_num_rows($cekRating) > 0) {
        // Update rating yang sudah ada
        $query = "UPDATE rating SET rating = '$rating', updated_at = NOW() 
                  WHERE id_buku = '$id_buku' AND user_id = '$user_id'";
        $message = "Rating berhasil diupdate menjadi $rating bintang!";
    } else {
        // Insert rating baru
        $query = "INSERT INTO rating (id_buku, user_id, rating, created_at) 
                  VALUES ('$id_buku', '$user_id', '$rating', NOW())";
        $message = "Terima kasih! Rating $rating bintang berhasil ditambahkan.";
    }
    
    if (mysqli_query($koneksi, $query)) {
        $_SESSION['success'] = $message;
    } else {
        $_SESSION['error'] = "Gagal menyimpan rating: " . mysqli_error($koneksi);
    }
    
    header("Location: detail.php?id=" . $id_buku);
    exit;
    
} elseif (isset($_GET['id']) && isset($_GET['rating'])) {
    // Alternative method: menggunakan GET (untuk link langsung)
    $id_buku = (int)$_GET['id'];
    $rating = (int)$_GET['rating'];
    
    if ($id_buku <= 0 || $rating < 1 || $rating > 5) {
        $_SESSION['error'] = "Parameter tidak valid!";
        header("Location: index.php");
        exit;
    }
    
    // Cek apakah user sudah membeli
    $cekBeli = mysqli_query($koneksi, "
        SELECT td.id
        FROM transaksi_detail td
        JOIN transaksi t ON td.transaksi_id = t.id
        WHERE t.user_id = '$user_id'
        AND td.buku_id = '$id_buku'
        AND t.status IN ('Selesai', 'selesai', 'Dikirim', 'dikirim', 'Diproses', 'diproses')
    ");
    
    if ($cekBeli && mysqli_num_rows($cekBeli) > 0) {
        $cekRating = mysqli_query($koneksi, "
            SELECT id FROM rating 
            WHERE id_buku = '$id_buku' AND user_id = '$user_id'
        ");
        
        if (mysqli_num_rows($cekRating) > 0) {
            $query = "UPDATE rating SET rating = '$rating', updated_at = NOW() 
                      WHERE id_buku = '$id_buku' AND user_id = '$user_id'";
            $message = "Rating berhasil diupdate menjadi $rating bintang!";
        } else {
            $query = "INSERT INTO rating (id_buku, user_id, rating, created_at) 
                      VALUES ('$id_buku', '$user_id', '$rating', NOW())";
            $message = "Terima kasih! Rating $rating bintang berhasil ditambahkan.";
        }
        
        if (mysqli_query($koneksi, $query)) {
            $_SESSION['success'] = $message;
        } else {
            $_SESSION['error'] = "Gagal menyimpan rating: " . mysqli_error($koneksi);
        }
    } else {
        $_SESSION['error'] = "Anda belum membeli buku ini!";
    }
    
    header("Location: detail.php?id=" . $id_buku);
    exit;
}

// Jika tidak ada data yang dikirim
$_SESSION['error'] = "Tidak ada data rating yang dikirim.";
header("Location: index.php");
exit;
?>