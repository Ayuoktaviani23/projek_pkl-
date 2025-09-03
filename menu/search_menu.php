<?php
include '../koneksi.php'; 

$keyword = isset($_GET['q']) ? $_GET['q'] : '';

// SQL query: cari nama_menu LIKE %keyword% tapi kategori bukan 'Combo'
$sql = "SELECT * FROM menu WHERE kategori != 'Combo' AND nama_menu LIKE ? AND aktif = 1";

// Prepare statement
$stmt = mysqli_prepare($koneksi, $sql);
if ($stmt === false) {
    die("Prepare statement error: " . mysqli_error($koneksi));
}

$search = "%" . $keyword . "%";
mysqli_stmt_bind_param($stmt, "s", $search);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$menu = [];
while ($row = mysqli_fetch_assoc($result)) {
    $menu[] = $row;
}

header('Content-Type: application/json');
echo json_encode($menu);
?>
