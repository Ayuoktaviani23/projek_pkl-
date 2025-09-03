<?php
session_start();
include '../koneksi.php';

// ambil data dari form
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';
$nama_pelanggan = trim($_POST['nama'] ?? '');
$no_telepon = trim($_POST['phone'] ?? '');

if (empty($username) || empty($password) || empty($nama_pelanggan) || empty($no_telepon)) {
    $_SESSION['notif'] = ['type' => 'error', 'message' => 'Semua field harus diisi!'];
    header("Location: registrasi.php");
    exit;
}

// cek username sudah dipakai atau belum
$stmt_cek = mysqli_prepare($koneksi, "SELECT id_user FROM users WHERE username = ?");
mysqli_stmt_bind_param($stmt_cek, "s", $username);
mysqli_stmt_execute($stmt_cek);
mysqli_stmt_store_result($stmt_cek);

if (mysqli_stmt_num_rows($stmt_cek) > 0) {
    mysqli_stmt_close($stmt_cek);
    mysqli_close($koneksi);
    $_SESSION['notif'] = ['type' => 'error', 'message' => 'Username sudah dipakai!'];
    header("Location: registrasi.php");
    exit;
}
mysqli_stmt_close($stmt_cek);

// hash password dengan md5 (disarankan pakai password_hash)
$password_md5 = md5($password);

$stmt = mysqli_prepare($koneksi, "INSERT INTO users (username, password, role, nama_pelanggan, alamat_pelanggan, no_telepon, foto_profil) VALUES (?, ?, 'Pelanggan', ?, NULL, ?, 'default.png')");
mysqli_stmt_bind_param($stmt, "ssss", $username, $password_md5, $nama_pelanggan, $no_telepon);

if (mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    mysqli_close($koneksi);
    $_SESSION['notif'] = ['type' => 'success', 'message' => 'Registrasi berhasil! silahkan login ke akun anda'];
    header("Location: ../login/index.php");
} else {
    $error = mysqli_error($koneksi);
    mysqli_stmt_close($stmt);
    mysqli_close($koneksi);
    $_SESSION['notif'] = ['type' => 'error', 'message' => "Registrasi gagal: $error"];
    header("Location: registrasi.php");
}


exit;
