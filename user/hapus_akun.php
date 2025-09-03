<?php
session_start();
require '../koneksi.php';

// Pastikan user sudah login
if (!isset($_SESSION['id_user'])) {
    header("Location: ../login/index.php");
    exit;
}

$id_user = $_SESSION['id_user'];

// Nonaktifkan akun
$query = "UPDATE users SET is_active = 0 WHERE id_user = ?";
$stmt = $koneksi->prepare($query);
$stmt->bind_param("i", $id_user);

if ($stmt->execute()) {
    // Simpan pesan ke dalam variabel sementara sebelum menghancurkan session
    $pesan_sukses = "Akun Anda berhasil dinonaktifkan. Terima kasih telah menggunakan layanan kami.";

    // Hapus semua data session
    session_unset();
    session_destroy();

    // Redirect ke login dengan parameter pesan via GET
    header("Location: ../login/index.php?nonaktif_message=" . urlencode($pesan_sukses));
    exit();
} else {
    // Jika gagal, kembali ke halaman profil dengan pesan error
    $_SESSION['error'] = "Gagal menonaktifkan akun: " . $stmt->error;
    header("Location: profile.php");
    exit();
}


?>
