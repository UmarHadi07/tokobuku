<?php
session_start();
require_once 'config/koneksi.php';

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user']['id'];
$buku_id = (int)$_GET['id'];

$cek = mysqli_query($koneksi, "SELECT * FROM wishlist WHERE user_id='$user_id' AND buku_id='$buku_id'");

if (mysqli_num_rows($cek) > 0) {
    mysqli_query($koneksi, "DELETE FROM wishlist WHERE user_id='$user_id' AND buku_id='$buku_id'");
} else {
    mysqli_query($koneksi, "INSERT INTO wishlist(user_id,buku_id) VALUES('$user_id','$buku_id')");
}

header("Location: " . $_SERVER['HTTP_REFERER']);
exit;
