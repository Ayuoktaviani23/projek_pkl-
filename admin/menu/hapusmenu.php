<?php
include '../../koneksi.php';
$id_menu = $_GET['id_menu'];

// Mengubah status aktif menjadi 0, bukan menghapus data
$query = "UPDATE menu SET aktif = 0 WHERE id_menu = '$id_menu'";
$result = mysqli_query($koneksi, $query);

if ($result) {
    header("Location: index.php");
    exit();
} else {
    echo "Gagal menonaktifkan menu: " . mysqli_error($koneksi);
}
?>
