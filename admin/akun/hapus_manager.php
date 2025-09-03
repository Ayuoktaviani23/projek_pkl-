<?php
session_start();
include "../../koneksi.php";

// Check if user is manager
if (!isset($_SESSION['id_karyawan']) || $_SESSION['posisi'] != 'Manager') {
    header("Location: ../login/index.php");
    exit;
}

// Check if ID parameter exists
if (!isset($_GET['id'])) {
    $_SESSION['notificationakun'] = [
        'type' => 'error',
        'title' => 'Gagal!',
        'message' => 'ID Manager tidak valid'
    ];
    header("Location: manager.php");
    exit;
}

$id = mysqli_real_escape_string($koneksi, $_GET['id']);

// First, check if this manager has any transactions
$check_sql = "SELECT COUNT(*) as total FROM transaksi WHERE id_kasir = '$id' OR id_barista = '$id'";
$check_result = mysqli_query($koneksi, $check_sql);
$check_row = mysqli_fetch_assoc($check_result);

if ($check_row['total'] > 0) {
    $_SESSION['notificationakun'] = [
        'type' => 'error',
        'title' => 'Gagal!',
        'message' => 'Tidak dapat menghapus manager yang memiliki transaksi terkait'
    ];
} else {
    // Delete the manager
    $delete_sql = "DELETE FROM karyawan WHERE id_karyawan = '$id' AND posisi = 'Manager'";
    if (mysqli_query($koneksi, $delete_sql)) {
        $_SESSION['notificationakun'] = [
            'type' => 'success',
            'title' => 'Berhasil!',
            'message' => 'Manager berhasil dihapus'
        ];
    } else {
        $_SESSION['notificationakun'] = [
            'type' => 'error',
            'title' => 'Gagal!',
            'message' => 'Gagal menghapus manager: ' . mysqli_error($koneksi)
        ];
    }
}

header("Location: manager.php");
exit;
?>