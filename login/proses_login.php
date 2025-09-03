<?php
session_start();
include '../koneksi.php';


$username = trim($_POST['username'] ?? '');
$password = md5(trim($_POST['password'] ?? ''));

$sql = "SELECT * FROM users WHERE username = ? AND is_active = 1";
$stmt = $koneksi->prepare($sql);
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $user = $result->fetch_assoc();

    if ($password === $user['password']) {
        // Set session data dari hasil query
        $_SESSION['id_user'] = $user['id_user'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['nama_pelanggan'] = $user['nama_pelanggan'];
        $_SESSION['foto_profil'] = $user['foto_profil'];  // misal kamu simpan foto_profil

        // Cek role user
        if (strtolower($user['role']) === 'pelanggan') {
            date_default_timezone_set('Asia/Jakarta'); 
            $time = date('H:i');

            if ($time >= '05:00' && $time < '11:00') {
                $greeting = 'Pagi';
            } elseif ($time >= '11:00' && $time < '15:00') {
                $greeting = 'Siang';
            } elseif ($time >= '15:00' && $time < '18:00') {
                $greeting = 'Sore';
            } else {
                $greeting = 'Malam';
            }

            $_SESSION['notification'] = [
                'title' => "Selamat $greeting, " . htmlspecialchars($user['nama_pelanggan']) . "! ✨",
                'message' => 'Nikmati pengalaman ngopi digital di Three Beans Coffee!',
                'type' => 'customer',
                'icon' => 'fas fa-coffee'
            ];

            $_SESSION['notification_profile'] = [
                'title' => 'Login Berhasil',
                'message' => 'Jangan lupa melengkapi data Anda di profil.',
                'type' => 'info',
                'link' => '../user/index.php',
                'icon' => 'fas fa-user-edit'
            ];

            header("Location: ../home/index.php");
            exit;
        }
        // Tambahkan else if untuk role admin, karyawan, dll jika perlu
        else {
            // contoh redirect untuk admin/karyawan, sesuaikan
            header("Location: ../admin/dashboard.php");
            exit;
        }

    } else {
        $_SESSION['notificationlogin'] = [
            'title' => 'Login Gagal',
            'message' => 'Password yang Anda masukkan salah!',
            'type' => 'error',
            'icon' => 'fas fa-exclamation-circle'
        ];
    }
} else {
    $_SESSION['notificationlogin'] = [
        'title' => 'Login Gagal',
        'message' => 'Username tidak ditemukan!',
        'type' => 'error',
        'icon' => 'fas fa-exclamation-circle'
    ];
}

header("Location: index.php");
exit;
?>
