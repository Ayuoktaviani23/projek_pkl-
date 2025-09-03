<?php
session_start();
include "../../koneksi.php";


if (!isset($_SESSION['id_karyawan'])) {
    header("Location: ../login/index.php");
    exit;
}



$id_karyawan = mysqli_real_escape_string($koneksi, $_GET['id_karyawan']);

// Cek apakah karyawan memiliki transaksi terkait
$check_transaksi = "SELECT COUNT(*) as total FROM transaksi WHERE id_kasir = '$id_karyawan' OR id_barista = '$id_karyawan'";
$result = mysqli_query($koneksi, $check_transaksi);
$row = mysqli_fetch_assoc($result);

if ($row['total'] > 0) {
    // Jika ada transaksi, nonaktifkan saja karyawan
    $update_sql = "UPDATE karyawan SET status_aktif = 'Nonaktif' WHERE id_karyawan = '$id_karyawan'";
    
} else {
    // Jika tidak ada transaksi, hapus karyawan
    $delete_sql = "DELETE FROM karyawan WHERE id_karyawan = '$id_karyawan' AND posisi != 'Manager'";
    
    if (mysqli_query($koneksi, $delete_sql)) {
        $_SESSION['notifhapuskaryawan'] = [
            'type' => 'success',
            'title' => 'Berhasil!',
            'message' => 'Karyawan berhasil dihapus'
        ];
    } else {
        $_SESSION['notifhapuskaryawan'] = [
            'type' => 'error',
            'title' => 'Gagal!',
            'message' => 'Gagal menghapus karyawan'
        ];
    }
}

header("Location: karyawann.php");
exit;
?>