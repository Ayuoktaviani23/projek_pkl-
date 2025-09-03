<?php
include "../../koneksi.php";

$year = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');

// Initialize monthly revenue array with zeros
$monthlyRevenue = array_fill(0, 12, 0);

$sql = "SELECT MONTH(tgl_pembelian) as month, SUM(total_harga) as total 
        FROM pembelian 
        WHERE YEAR(tgl_pembelian) = $year
        GROUP BY MONTH(tgl_pembelian)";
$result = mysqli_query($koneksi, $sql);

while ($row = mysqli_fetch_assoc($result)) {
    $monthlyRevenue[$row['month'] - 1] = (float)$row['total'];
}

header('Content-Type: application/json');
echo json_encode(['monthlyRevenue' => $monthlyRevenue]);
?>