<?php
session_start();
include '../koneksi.php';

if (!isset($_SESSION['id_user'])) {
    echo json_encode(['count' => 0]);
    exit;
}

$id_user = (int)$_SESSION['id_user'];

// Get total items in cart from database
$query = "SELECT SUM(qty) as total FROM keranjang WHERE id_user = ?";
$stmt = $koneksi->prepare($query);
$stmt->bind_param("i", $id_user);
$stmt->execute();
$result = $stmt->get_result();
$total = $result->fetch_assoc()['total'] ?? 0;

// Update session
$_SESSION['totalcart'] = $total;

echo json_encode(['count' => $total]);
?>