<?php
session_start();
if (!isset($_SESSION['id_user'])) {
    header('Location: ../login/index.php');
    exit;
}

include '../koneksi.php';

$id_user = (int)$_SESSION['id_user'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_qty'])) {
    $id_keranjang = (int)$_POST['id_keranjang'];
    $qty = (int)$_POST['qty'];
    
    // Validasi quantity
    if ($qty < 1) {
        $_SESSION['error'] = "Quantity tidak valid";
        header('Location: keranjang.php');
        exit;
    }
    
    // Periksa stok tersedia
    $check = $koneksi->prepare("SELECT m.stok, m.nama_menu 
                               FROM keranjang k 
                               JOIN menu m ON k.id_menu = m.id_menu 
                               WHERE k.id = ? AND k.id_user = ?");
    $check->bind_param("ii", $id_keranjang, $id_user);
    $check->execute();
    $result = $check->get_result();
    
    if ($result->num_rows === 0) {
        $_SESSION['error'] = "Item keranjang tidak ditemukan";
        header('Location: keranjang.php');
        exit;
    }
    
    $item = $result->fetch_assoc();
    
    if ($qty > $item['stok']) {
        $_SESSION['error'] = "Stok tidak mencukupi untuk {$item['nama_menu']} (stok tersedia: {$item['stok']})";
        header('Location: keranjang.php');
        exit;
    }
    
    // Update quantity
    $stmt = $koneksi->prepare("UPDATE keranjang SET qty = ? WHERE id = ? AND id_user = ?");
    $stmt->bind_param("iii", $qty, $id_keranjang, $id_user);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Quantity berhasil diupdate";
        
        // Update jumlah item di session
        $count_query = "SELECT SUM(qty) as total_items FROM keranjang WHERE id_user = ?";
        $stmt = $koneksi->prepare($count_query);
        $stmt->bind_param("i", $id_user);
        $stmt->execute();
        $result = $stmt->get_result();
        $total_items = $result->fetch_assoc()['total_items'];
        $_SESSION['totalcart'] = $total_items ? $total_items : 0;
    } else {
        $_SESSION['error'] = "Gagal mengupdate quantity";
    }
}

header('Location: keranjang.php');
exit;
?>