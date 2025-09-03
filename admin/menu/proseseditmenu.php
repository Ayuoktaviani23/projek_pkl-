<?php
include '../../koneksi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_menu     = $_POST['id_menu'];
    $nama_menu   = $_POST['nama_menu'];
    $kategori    = $_POST['kategori'];
    $stok        = $_POST['stok'];
    $harga       = $_POST['harga'];
    $deskripsi   = $_POST['deskripsi'];

    // Cek apakah user mengupload gambar baru
    $gambar_baru = $_FILES['gambar']['name'];
    $gambar_path = '';

    if (!empty($gambar_baru)) {
        $tmp_file = $_FILES['gambar']['tmp_name'];
        $gambar_path = uniqid() . '_' . basename($gambar_baru);

        $upload_dir = '../../menu/img/';
        if (!move_uploaded_file($tmp_file, $upload_dir . $gambar_path)) {
            echo "Gagal upload gambar.";
            exit;
        }

        // Update dengan gambar
        $sql = "UPDATE menu 
                SET nama_menu = ?, kategori = ?, stok = ?, harga = ?, gambar = ?, deskripsi = ?
                WHERE id_menu = ?";
        $stmt = mysqli_prepare($koneksi, $sql);
        mysqli_stmt_bind_param($stmt, "ssiissi", $nama_menu, $kategori, $stok, $harga, $gambar_path, $deskripsi, $id_menu);
    } else {
        // Update tanpa gambar
        $sql = "UPDATE menu 
                SET nama_menu = ?, kategori = ?, stok = ?, harga = ?, deskripsi = ?
                WHERE id_menu = ?";
        $stmt = mysqli_prepare($koneksi, $sql);
        mysqli_stmt_bind_param($stmt, "ssiisi", $nama_menu, $kategori, $stok, $harga, $deskripsi, $id_menu);
    }

    if (mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        header("Location: index.php?success=1");
        exit;
    } else {
        echo "Gagal memperbarui data: " . mysqli_error($koneksi);
    }
} else {
    echo "Metode tidak diizinkan.";
}
?>
