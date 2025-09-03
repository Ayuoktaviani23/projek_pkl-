<?php
session_start();
if (!isset($_SESSION['id_user'])) {
    header('Location: ../login/index.php');
    exit;
}

include '../koneksi.php';

$id_user = (int)$_SESSION['id_user'];

// Hapus semua item keranjang untuk user ini
$stmt = $koneksi->prepare("DELETE FROM keranjang WHERE id_user = ?");
$stmt->bind_param("i", $id_user);

if ($stmt->execute()) {
    // Kosongkan juga selected_items
    $_SESSION['selected_items'] = [];
    $_SESSION['success'] = "Semua item berhasil dihapus dari keranjang";
} else {
    $_SESSION['error'] = "Gagal menghapus semua item dari keranjang";
}

header('Location: keranjang.php');
exit;
?>