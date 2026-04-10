<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';

header('Content-Type: application/json');

// Cek login admin
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if (isset($_GET['id'])) {
    $id = (int) $_GET['id'];
    $query = mysqli_query($koneksi, "SELECT * FROM buku WHERE id = $id");
    
    if ($buku = mysqli_fetch_assoc($query)) {
        echo json_encode(['success' => true, 'buku' => $buku]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Buku tidak ditemukan']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'ID tidak ditemukan']);
}
?>