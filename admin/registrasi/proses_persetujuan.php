<?php
session_start();
include '../../koneksi.php';

// Cek apakah user adalah manager
if (!isset($_SESSION['posisi']) || $_SESSION['posisi'] !== 'Manager') {
    header("Location: ../login/index.php");
    exit;
}

$id_karyawan = $_POST['id_karyawan'] ?? null;
$action = $_POST['action'] ?? null;

// Validasi input
if (!$id_karyawan || !$action) {
    $_SESSION['notificationA'] = [
        'title' => 'Error',
        'message' => 'Data tidak valid',
        'type' => 'error',
        'icon' => 'fas fa-exclamation-circle'
    ];
    header("Location: daftar_pendaftar.php");
    exit;
}

// Lakukan aksi sesuai input
if ($action == 'approve') {
    // Setujui pendaftar dan aktifkan akun
    $stmt = mysqli_prepare($koneksi, "UPDATE karyawan SET status_pendaftaran = 'Disetujui', status_aktif = 'Aktif' WHERE id_karyawan = ?");
} elseif ($action == 'reject') {
    // Tolak pendaftar dengan menghapus data
    $stmt = mysqli_prepare($koneksi, "DELETE FROM karyawan WHERE id_karyawan = ?");
} else {
    // Aksi tidak dikenal
    $_SESSION['notificationA'] = [
        'title' => 'Error',
        'message' => 'Aksi tidak dikenali',
        'type' => 'error',
        'icon' => 'fas fa-exclamation-triangle'
    ];
    header("Location: daftar_pendaftar.php");
    exit;
}

// Jalankan query
mysqli_stmt_bind_param($stmt, "i", $id_karyawan);

if (mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    $_SESSION['notificationA'] = [
        'title' => 'Berhasil',
        'message' => ($action == 'approve' ? 'Pendaftar disetujui' : 'Pendaftar ditolak dan dihapus'),
        'type' => 'success',
        'icon' => 'fas fa-check-circle'
    ];
} else {
    $error = mysqli_stmt_error($stmt);
    mysqli_stmt_close($stmt);
    $_SESSION['notificationA'] = [
        'title' => 'Error',
        'message' => "Gagal memperbarui status: $error",
        'type' => 'error',
        'icon' => 'fas fa-exclamation-circle'
    ];
}

header("Location: cek_pendaftar.php");
exit;
?>
