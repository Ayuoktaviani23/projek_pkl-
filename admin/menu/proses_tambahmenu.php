<?php
include '../../koneksi.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_menu   = $_POST['nama_menu'];
    $kategori    = $_POST['kategori'];
    $stok        = $_POST['stok'];
    $harga       = $_POST['harga'];
    $deskripsi   = $_POST['deskripsi'];
    $jumlahbeli  = $_POST['jumlahbeli'];
  

    // Upload gambar
    $gambar = $_FILES['gambar']['name'];
    $tmp    = $_FILES['gambar']['tmp_name'];
    $folder = '../../menu/img/';

    // Cek dan pindahkan file
    if (!empty($gambar)) {
        $path = $folder . uniqid() . '-' . basename($gambar);
        if (move_uploaded_file($tmp, $path)) {
            // Simpan ke database
            $query = "INSERT INTO menu (nama_menu, kategori, stok, harga, gambar, deskripsi, jumlahbeli )
                      VALUES ('$nama_menu', '$kategori', $stok, $harga, '$path', '$deskripsi', $jumlahbeli )";
            $result = mysqli_query($koneksi, $query);

           if ($result) {
    header("Location: index.php");
    exit;


            } else {
                echo "Gagal menambahkan menu: " . mysqli_error($koneksi);
            }
        } else {
            echo "Gagal upload gambar.";
        }
    } else {
        echo "Gambar tidak ditemukan.";
    }
} else {
    echo "Metode tidak diizinkan.";
}
?>
