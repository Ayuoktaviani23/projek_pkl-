<?php
session_start();
if (!isset($_SESSION['id_user'])) {
    header('Location: ../login/index.php');
    exit;
}

include '../koneksi.php';

$id_user = (int)$_SESSION['id_user'];

// Pastikan parameter id ada dan valid
if (isset($_GET['id'])) {
    $id_keranjang = (int)$_GET['id'];
    
    // Hapus item dari keranjang
    $stmt = $koneksi->prepare("DELETE FROM keranjang WHERE id = ? AND id_user = ?");
    $stmt->bind_param("ii", $id_keranjang, $id_user);
    
    if ($stmt->execute()) {
        // Hapus dari selected_items jika ada
        if (isset($_SESSION['selected_items'])) {
            if (($key = array_search($id_keranjang, $_SESSION['selected_items'])) !== false) {
                unset($_SESSION['selected_items'][$key]);
            }
        }
        
        $_SESSION['success'] = "Item berhasil dihapus dari keranjang";
    } else {
        $_SESSION['error'] = "Gagal menghapus item dari keranjang";
    }
} else {
    $_SESSION['error'] = "ID item tidak valid";
}

header('Location: keranjang.php');
exit;
?>