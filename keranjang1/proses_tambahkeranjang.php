<?php
session_start();
if (!isset($_SESSION['id_user'])) {
    header('Location: ../login/index.php');
    exit;
}

include '../koneksi.php';

$id_user = (int)$_SESSION['id_user'];
$id_menu = (int)$_POST['id_menu'];
$qty = isset($_POST['qty']) ? (int)$_POST['qty'] : 1;

// Validasi input
if ($id_menu <= 0 || $qty <= 0) {
    $_SESSION['error'] = "Input tidak valid";
    header('Location: ' . $_SERVER['HTTP_REFERER']);
    exit;
}

// Cek apakah menu sudah ada di keranjang
$check_query = "SELECT * FROM keranjang WHERE id_user = $id_user AND id_menu = $id_menu";
$check_result = mysqli_query($koneksi, $check_query);

if (mysqli_num_rows($check_result) > 0) {
    // Jika menu sudah ada, update quantity
    $row = mysqli_fetch_assoc($check_result);
    $new_qty = $row['qty'] + $qty;
    
    $update_query = "UPDATE keranjang SET qty = $new_qty WHERE id = " . $row['id'];
    mysqli_query($koneksi, $update_query);
    
    $_SESSION['success'] = "Jumlah menu berhasil ditambahkan";
} else {
    // Jika menu belum ada, tambahkan baru
    // Dapatkan harga menu
    $menu_query = "SELECT harga FROM menu WHERE id_menu = $id_menu";
    $menu_result = mysqli_query($koneksi, $menu_query);
    
    if (mysqli_num_rows($menu_result) > 0) {
        $menu = mysqli_fetch_assoc($menu_result);
        $harga = $menu['harga'];
        
        $insert_query = "INSERT INTO keranjang (id_user, id_menu, qty, harga) 
                         VALUES ($id_user, $id_menu, $qty, $harga)";
        mysqli_query($koneksi, $insert_query);
        
        $_SESSION['success'] = "Menu berhasil ditambahkan ke keranjang";
    } else {
        $_SESSION['error'] = "Menu tidak ditemukan";
    }
}

// Hitung total item di keranjang untuk notifikasi
$count_query = "SELECT SUM(qty) as total_items FROM keranjang WHERE id_user = $id_user";
$count_result = mysqli_query($koneksi, $count_query);
$total_items = mysqli_fetch_assoc($count_result)['total_items'];

$_SESSION['cart_count'] = $total_items ? $total_items : 0;

header('Location: ' . $_SERVER['HTTP_REFERER']);
exit;
?>