<?php
session_start();
include '../koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id_user = $_SESSION['user_id'];
    $id_menu = $_POST['id_menu'];
    $qty = $_POST['qty'];

    $query = mysqli_query($koneksi, "SELECT * FROM menu WHERE id_menu = $id_menu");
    $menu = mysqli_fetch_assoc($query);

    if ($menu) {
        $nama_produk = $menu['nama_menu'];
        $harga = $menu['harga'];
        $total_harga = $harga * $qty;

        $cek = mysqli_query($koneksi, "SELECT * FROM keranjang WHERE id_user = $id_user AND nama_produk = '$nama_produk'");
        if (mysqli_num_rows($cek) > 0) {
            mysqli_query($koneksi, "UPDATE keranjang SET qty = qty + $qty, harga = harga + $total_harga WHERE id_user = $id_user AND nama_produk = '$nama_produk'");
        } else {
            mysqli_query($koneksi, "INSERT INTO keranjang (id_user, nama_produk, harga, qty) VALUES ($id_user, '$nama_produk', $total_harga, $qty)");
        }

        header("Location: keranjang.php");
        exit();
    } else {
        echo "Produk tidak ditemukan!";
    }
} else {
    echo "Akses tidak diizinkan.";
}
?>
