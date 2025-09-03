<?php
session_start();
require_once '../koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_menu'], $_POST['qty'])) {
    $id_menu = (int)$_POST['id_menu'];
    $qty = max(1, (int)$_POST['qty']);

    // Cek apakah sudah ada di keranjang
    $sql = "SELECT id_keranjang, qty FROM keranjang WHERE id_user = ? AND id_menu = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('ii', $user_id, $id_menu);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        // Update qty
        $new_qty = $row['qty'] + $qty;
        $sql_update = "UPDATE keranjang SET qty = ? WHERE id_keranjang = ?";
        $stmt2 = $conn->prepare($sql_update);
        $stmt2->bind_param('ii', $new_qty, $row['id_keranjang']);
        $stmt2->execute();
    } else {
        // Insert baru
        $sql_insert = "INSERT INTO keranjang (id_user, id_menu, qty, selected) VALUES (?, ?, ?, 1)";
        $stmt2 = $conn->prepare($sql_insert);
        $stmt2->bind_param('iii', $user_id, $id_menu, $qty);
        $stmt2->execute();
    }

    $_SESSION['flash_message'] = "Menu berhasil ditambahkan ke keranjang.";
    header("Location: menu.php");
    exit;
}

header("Location: menu.php");
exit;
