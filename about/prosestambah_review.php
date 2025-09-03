<?php
session_start();
include '../koneksi.php';

// Cek apakah user sudah login
if (!isset($_SESSION['id_user'])) {
    $_SESSION['review'] = [
        'title' => 'Akses Ditolak',
        'message' => 'Anda harus login terlebih dahulu untuk memberikan ulasan.',
        'icon' => 'fas fa-exclamation-circle'
    ];
    header("Location: login.php");
    exit();
}

$userId = $_SESSION['id_user'];
$rating = $_POST['rating'];
$reviewText = $_POST['review'];

// Cek apakah user sudah pernah memberi ulasan
$query = "SELECT id_review FROM reviews WHERE id_user = ?";
$stmt = mysqli_prepare($koneksi, $query);
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
mysqli_stmt_store_result($stmt);

if (mysqli_stmt_num_rows($stmt) > 0) {
    // klo dh ada update review
    mysqli_stmt_bind_result($stmt, $idReview);
    mysqli_stmt_fetch($stmt);

    $update = mysqli_prepare($koneksi, "UPDATE reviews SET rating=?, review=?, is_approved=0, created_at=NOW() WHERE id_review=?");
    mysqli_stmt_bind_param($update, "isi", $rating, $reviewText, $idReview);
    $success = mysqli_stmt_execute($update);
    $msg = "Ulasan Anda telah diperbarui dan menunggu persetujuan admin.";
} else {
    // klo blom ada insert review baru
    $insert = mysqli_prepare($koneksi, "INSERT INTO reviews (id_user, rating, review, is_approved) VALUES (?, ?, ?, 0)");
    mysqli_stmt_bind_param($insert, "iis", $userId, $rating, $reviewText);
    $success = mysqli_stmt_execute($insert);
    $msg = "Ulasan Anda telah dikirim dan menunggu persetujuan admin.";
}

// Feedback ke user
$_SESSION['review'] = [
    'title' => $success ? 'Berhasil!' : 'Gagal',
    'message' => $success ? $msg : 'Terjadi kesalahan saat menyimpan ulasan.',
    'icon' => $success ? 'fas fa-check-circle' : 'fas fa-times-circle'
];

header("Location: index.php");
exit();
?>
