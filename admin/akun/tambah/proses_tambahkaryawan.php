<?php
include '../../../koneksi.php';
// Ambil data dari form
$nama_karyawan = $_POST['nama_karyawan'];
$username = $_POST['username'];
$password = password_hash($_POST['password'], PASSWORD_DEFAULT); // Enkripsi password
$posisi = $_POST['posisi'];
$no_telepon = $_POST['no_telepon'];
$status_aktif = $_POST['status_aktif'];
$tanggal_masuk = $_POST['tanggal_masuk'];
$alamat = $_POST['alamat'];

// Proses upload foto profil
$foto_profil = "default.png"; // nilai default
if ($_FILES['foto_profil']['name']) {
    $nama_file = $_FILES['foto_profil']['name'];
    $tmp_file = $_FILES['foto_profil']['tmp_name'];
    $folder_upload = "../../profil/";

    // Pastikan folder upload ada
    if (!is_dir($folder_upload)) {
        mkdir($folder_upload, 0755, true);
    }

    $path_foto = $folder_upload . time() . "_" . basename($nama_file);
    if (move_uploaded_file($tmp_file, $path_foto)) {
        $foto_profil = $path_foto;
    }
}

// Query insert ke database
$query = "INSERT INTO karyawan 
(nama_karyawan, username, password, posisi, no_telepon, status_aktif, tanggal_masuk, alamat, foto_profil)
VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

$stmt = $koneksi->prepare($query);
$stmt->bind_param("sssssssss", 
    $nama_karyawan, $username, $password, $posisi, 
    $no_telepon, $status_aktif, $tanggal_masuk, $alamat, $foto_profil
);

if ($stmt->execute()) {
    echo "<script>alert('Karyawan berhasil ditambahkan'); window.location.href='halaman_karyawan.php';</script>";
} else {
    echo "Gagal menambahkan karyawan: " . $stmt->error;
}

$stmt->close();
$koneksi->close();
?>
