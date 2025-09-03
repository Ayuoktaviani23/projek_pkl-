<?php
session_start();
$_SESSION['cart'][1] = [
    'name' => 'Kopi Susu Gula Aren',
    'price' => 18000,
    'image' => '../gambar/kopi_susu.jpg',
    'qty' => 2
];
header("Location: keranjang.php");
