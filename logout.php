<?php 
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

/* ======================
   HAPUS SESSION USER
====================== */
if (isset($_SESSION['user'])) {
    unset($_SESSION['user']);
}

/* ======================
   HAPUS CART SAAT LOGOUT
====================== */
if (isset($_SESSION['cart'])) {
    unset($_SESSION['cart']);
}

/* ======================
   REDIRECT
====================== */
header("Location: index.php");
exit;
