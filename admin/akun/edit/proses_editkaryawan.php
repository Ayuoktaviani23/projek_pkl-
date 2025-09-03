<?php
include "../../../koneksi.php";

// Ambil data dari POST
$id_karyawan = $_POST['id_karyawan'];
$nama_karyawan = $_POST['nama_karyawan'];
$username = $_POST['username'];
$password = $_POST['password'];
$posisi = $_POST['posisi'];
$no_telepon = $_POST['no_telepon'];
$status_aktif = $_POST['status_aktif'];
$alamat = $_POST['alamat'];

// Handle upload foto profil
$foto_profil = null;
if (isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] === UPLOAD_ERR_OK) {
    $fileTmpPath = $_FILES['foto_profil']['tmp_name'];
    $fileName = $_FILES['foto_profil']['name'];
    $fileNameCmps = explode(".", $fileName);
    $fileExtension = strtolower(end($fileNameCmps));

    // Ekstensi yang diperbolehkan
    $allowedfileExtensions = ['jpg', 'jpeg', 'png', 'gif'];

    if (in_array($fileExtension, $allowedfileExtensions)) {
        // Buat nama file baru yang unik
        $newFileName = md5(time() . $fileName) . '.' . $fileExtension;
        $uploadFileDir = '../../profil';
        $dest_path = $uploadFileDir . '/' . $newFileName;

        // Pastikan folder upload ada
        if (!is_dir($uploadFileDir)) {
            mkdir($uploadFileDir, 0777, true);
        }

        // Pindahkan file
        if(move_uploaded_file($fileTmpPath, $dest_path)) {
            $foto_profil = $newFileName;
        }
    }
}

// Escape input untuk keamanan
$nama_karyawan = mysqli_real_escape_string($koneksi, $nama_karyawan);
$username = mysqli_real_escape_string($koneksi, $username);
$posisi = mysqli_real_escape_string($koneksi, $posisi);
$no_telepon = mysqli_real_escape_string($koneksi, $no_telepon);
$status_aktif = mysqli_real_escape_string($koneksi, $status_aktif);
$alamat = mysqli_real_escape_string($koneksi, $alamat);
$id_karyawan = mysqli_real_escape_string($koneksi, $id_karyawan);

// Buat query UPDATE
$sql = "UPDATE karyawan SET
        nama_karyawan = '$nama_karyawan',
        username = '$username',
        posisi = '$posisi',
        no_telepon = '$no_telepon',
        status_aktif = '$status_aktif',
        alamat = '$alamat'";


// Update foto profil jika ada
if ($foto_profil !== null) {
    $sql .= ", foto_profil = '$foto_profil'";
}

$sql .= " WHERE id_karyawan = '$id_karyawan'";

// Eksekusi query
$query = mysqli_query($koneksi, $sql);

// Redirect
if ($query) {
    header("Location: ../karyawann.php?edit=sukses");
} else {
    header("Location: ../karyawann.php?edit=gagal&error=" . urlencode(mysqli_error($koneksi)));
}

exit;
?>
