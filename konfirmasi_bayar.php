<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

require_once __DIR__ . '/config/koneksi.php';

/* ======================
   WAJIB LOGIN
====================== */
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

/* ======================
   CART HARUS ADA
====================== */
if (empty($_SESSION['cart'])) {
    header("Location: cart.php");
    exit;
}

$user_id = (int) $_SESSION['user']['id'];
$total = 0;
$items = [];

/* ======================
   AMBIL DATA CART LAGI
====================== */
foreach ($_SESSION['cart'] as $id => $qty) {
    $id  = (int) $id;
    $qty = (int) $qty;

    $q = mysqli_query($koneksi, "SELECT * FROM buku WHERE id=$id");
    $buku = mysqli_fetch_assoc($q);
    if (!$buku) continue;

    $harga = (int) ($buku['harga'] ?? 0);
    $subtotal = $harga * $qty;
    $total += $subtotal;

    $items[] = [
        'id' => $id,
        'harga' => $harga,
        'qty' => $qty,
        'subtotal' => $subtotal
    ];
}

/* ======================
   SIMPAN TRANSAKSI
====================== */
$insert = mysqli_query(
    $koneksi,
    "INSERT INTO transaksi (user_id, total, status)
     VALUES ($user_id, $total, 'Menunggu Pembayaran')"
);

if (!$insert) {
    die("Gagal simpan transaksi: " . mysqli_error($koneksi));
}

$transaksi_id = mysqli_insert_id($koneksi);

/* ======================
   SIMPAN DETAIL TRANSAKSI
====================== */
foreach ($items as $item) {
    $id_buku  = (int) $item['id'];
    $harga    = (int) ($item['harga'] ?? 0);
    $qty      = (int) ($item['qty'] ?? 0);
    $subtotal = (int) ($item['subtotal'] ?? 0);

    $query = "INSERT INTO transaksi_detail 
    (transaksi_id, buku_id, harga, qty, subtotal)
    VALUES ($transaksi_id, $id_buku, $harga, $qty, $subtotal)";

    mysqli_query($koneksi, $query) or die(mysqli_error($koneksi));
}

/* ======================
   UPDATE STATUS → DIPROSES
====================== */
mysqli_query(
    $koneksi,
    "UPDATE transaksi 
     SET status='Diproses'
     WHERE id=$transaksi_id"
);

/* ======================
   KOSONGKAN CART
====================== */
unset($_SESSION['cart']);

/* ======================
   REDIRECT
====================== */
header("Location: sukses.php?order=success");
exit;
?>