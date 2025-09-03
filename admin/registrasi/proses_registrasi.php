<?php
session_start();
include '../../koneksi.php';

// Ambil dan bersihkan input dari form
$username = trim($_POST['username_karyawan'] ?? '');
$password = $_POST['password'] ?? '';
$nama_karyawan = trim($_POST['nama_karyawan'] ?? '');
$posisi = $_POST['posisi'] ?? '';
$no_telepon = trim($_POST['no_telepon'] ?? '');
$alamat = trim($_POST['alamat'] ?? '');

// Validasi field wajib
if (empty($username) || empty($password) || empty($nama_karyawan) || empty($posisi) || empty($no_telepon)) {
    $_SESSION['notificationA'] = [
        'title' => 'Registrasi Gagal',
        'message' => 'Semua field wajib diisi, kecuali alamat.',
        'type' => 'error',
        'icon' => 'fas fa-exclamation-circle'
    ];
    header("Location: registrasi.php");
    exit;
}

// Validasi posisi harus sesuai enum
$posisi_valid = ['Kasir', 'Barista', 'Manager'];
if (!in_array($posisi, $posisi_valid)) {
    $_SESSION['notificationA'] = [
        'title' => 'Registrasi Gagal',
        'message' => 'Posisi tidak valid.',
        'type' => 'error',
        'icon' => 'fas fa-exclamation-circle'
    ];
    header("Location: registrasi.php");
    exit;
}

// Cek apakah username sudah digunakan
$stmt_cek = mysqli_prepare($koneksi, "SELECT id_karyawan FROM karyawan WHERE username = ?");
mysqli_stmt_bind_param($stmt_cek, "s", $username);
mysqli_stmt_execute($stmt_cek);
mysqli_stmt_store_result($stmt_cek);

if (mysqli_stmt_num_rows($stmt_cek) > 0) {
    mysqli_stmt_close($stmt_cek);
    $_SESSION['notificationA'] = [
        'title' => 'Registrasi Gagal',
        'message' => 'Username sudah digunakan.',
        'type' => 'error',
        'icon' => 'fas fa-exclamation-circle'
    ];
    header("Location: registrasi.php");
    exit;
}
mysqli_stmt_close($stmt_cek);

// Hash password menggunakan md5
$password_hash = md5($password);

// Tanggal masuk dan status default
$tanggal_masuk = date('Y-m-d');
$status_aktif = 'Nonaktif'; // Nonaktif sampai disetujui manager
$foto_profil = 'default.png';
$status_pendaftaran = 'Menunggu'; // Status pendaftaran awal

// Insert data ke database
$stmt = mysqli_prepare($koneksi, "INSERT INTO karyawan (username, password, nama_karyawan, posisi, no_telepon, alamat, status_aktif, tanggal_masuk, foto_profil, status_pendaftaran) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
mysqli_stmt_bind_param($stmt, "ssssssssss", $username, $password_hash, $nama_karyawan, $posisi, $no_telepon, $alamat, $status_aktif, $tanggal_masuk, $foto_profil, $status_pendaftaran);

if (mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    $_SESSION['notificationA'] = [
        'title' => 'Registrasi Berhasil',
        'message' => 'Registrasi berhasil! Silakan menunggu persetujuan dari Manager.',
        'type' => 'success',
        'icon' => 'fas fa-check-circle'
    ];
    header("Location: registrasi.php");
    exit;
} else {
    $error = mysqli_stmt_error($stmt);
    mysqli_stmt_close($stmt);
    $_SESSION['notificationA'] = [
        'title' => 'Registrasi Gagal',
        'message' => "Registrasi gagal: $error",
        'type' => 'error',
        'icon' => 'fas fa-exclamation-circle'
    ];
    header("Location: registrasi.php");
    exit;
}
?>