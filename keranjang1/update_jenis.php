<?php
session_start();
if (!isset($_SESSION['id_user'])) {
    header('Location: ../login/index.php');
    exit;
}

include '../koneksi.php';

$id_user = (int)$_SESSION['id_user'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_jenis'])) {
    $id_keranjang = (int)$_POST['id_keranjang'];
    $jenis = $_POST['jenis'];
    
    // Validasi input
    if (!in_array($jenis, ['hot', 'ice'])) {
        $_SESSION['error'] = "Jenis tidak valid";
        header('Location: keranjang.php');
        exit;
    }
    
    // Periksa apakah item keranjang milik user yang login
    $check = $koneksi->prepare("SELECT id FROM keranjang WHERE id = ? AND id_user = ?");
    $check->bind_param("ii", $id_keranjang, $id_user);
    $check->execute();
    $check->store_result();
    
    if ($check->num_rows === 0) {
        $_SESSION['error'] = "Item keranjang tidak ditemukan";
        header('Location: keranjang.php');
        exit;
    }
    
    // Update jenis di keranjang
    $stmt = $koneksi->prepare("UPDATE keranjang SET jenis = ? WHERE id = ? AND id_user = ?");
    $stmt->bind_param("sii", $jenis, $id_keranjang, $id_user);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Jenis berhasil diupdate";
    } else {
        $_SESSION['error'] = "Gagal mengupdate jenis";
    }
}

header('Location: keranjang.php');
exit;
?>