<?php
session_start();
if (!isset($_SESSION['id_karyawan'])) {
    header("Location:../login/index.php");
    exit;
}

include "../../../koneksi.php";

$id_meja = isset($_GET['id_meja']) ? $_GET['id_meja'] : null;

if (!$id_meja) {
    $_SESSION['error_message'] = "ID meja tidak valid!";
    header("Location: index.php");
    exit;
}

// Periksa apakah meja sedang digunakan sebelum menghapus
$check_sql = "SELECT * FROM meja WHERE id_meja = $id_meja AND status = 'digunakan'";
$check_result = mysqli_query($koneksi, $check_sql);

if (mysqli_num_rows($check_result) > 0) {
    $_SESSION['error_message'] = "Tidak dapat menghapus meja yang sedang digunakan!";
    header("Location: index.php");
    exit;
}

$delete_sql = "DELETE FROM meja WHERE id_meja = $id_meja";

if (mysqli_query($koneksi, $delete_sql)) {
    $_SESSION['success_message'] = "Meja berhasil dihapus!";
} else {
    $_SESSION['error_message'] = "Gagal menghapus meja: " . mysqli_error($koneksi);
}

header("Location: ../meja.php");
exit;
?>