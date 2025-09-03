<?php
session_start();
require_once '../koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_cart'])) {
    $qty_updates = $_POST['qty_updates'] ?? [];
    $selected_items = $_POST['selected_items'] ?? [];

    // Update quantity dan selected di database
    foreach ($qty_updates as $id_keranjang => $qty) {
        $qty = max(1, (int)$qty);
        $selected = in_array($id_keranjang, $selected_items) ? 1 : 0;

        $sql = "UPDATE keranjang SET qty = ?, selected = ? WHERE id_keranjang = ? AND id_user = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('iiii', $qty, $selected, $id_keranjang, $user_id);
        $stmt->execute();
    }

    $_SESSION['flash_message'] = "Keranjang berhasil diperbarui.";
    header("Location: keranjang.php");
    exit;
}

header("Location: keranjang.php");
exit;
