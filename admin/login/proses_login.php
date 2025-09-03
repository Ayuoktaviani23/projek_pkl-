<?php
session_start();
include '../../koneksi.php';

// Validasi metode request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['notificationb'] = [
        'title' => 'Akses Ditolak',
        'message' => 'Metode request tidak valid',
        'type' => 'error',
        'icon' => 'fas fa-ban'
    ];
    header("Location: index.php");
    exit;
}

// Ambil dan sanitasi input
$username = trim($_POST['username_karyawan'] ?? '');
$password_input = trim($_POST['password'] ?? '');

// Validasi input kosong
if (empty($username) || empty($password_input)) {
    $_SESSION['notificationb'] = [
        'title' => 'Login Gagal',
        'message' => 'Username dan password harus diisi',
        'type' => 'error',
        'icon' => 'fas fa-exclamation-circle'
    ];
    header("Location: index.php");
    exit;
}

// Siapkan statement SQL untuk mencari user berdasarkan username
$sql = "SELECT id_karyawan, username, nama_karyawan, posisi, password, foto_profil, status_aktif, status_pendaftaran 
        FROM karyawan 
        WHERE username = ? 
        LIMIT 1";
$stmt = $koneksi->prepare($sql);

if (!$stmt) {
    $_SESSION['notificationb'] = [
        'title' => 'Error Sistem',
        'message' => 'Terjadi kesalahan pada server',
        'type' => 'error',
        'icon' => 'fas fa-server'
    ];
    header("Location: index.php");
    exit;
}

$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $karyawan = $result->fetch_assoc();

    // Cek status_pendaftaran
    if ($karyawan['status_pendaftaran'] === 'Menunggu') {
        $_SESSION['notificationb'] = [
            'title' => 'Login Gagal',
            'message' => 'Akun Anda masih menunggu persetujuan Manager',
            'type' => 'error',
            'icon' => 'fas fa-user-clock'
        ];
        header("Location: index.php");
        exit;
    }

    if ($karyawan['status_pendaftaran'] === 'Ditolak') {
        $_SESSION['notificationb'] = [
            'title' => 'Login Gagal',
            'message' => 'Pendaftaran Anda ditolak oleh Manager',
            'type' => 'error',
            'icon' => 'fas fa-user-slash'
        ];
        header("Location: index.php");
        exit;
    }

    // Cek status_aktif
    if ($karyawan['status_aktif'] !== 'Aktif') {
        $_SESSION['notificationb'] = [
            'title' => 'Login Gagal',
            'message' => 'Akun Anda dinonaktifkan. Hubungi Manager.',
            'type' => 'error',
            'icon' => 'fas fa-user-lock'
        ];
        header("Location: index.php");
        exit;
    }

    // Verifikasi password (gunakan MD5 untuk sementara, disarankan ganti bcrypt)
    if (md5($password_input) === $karyawan['password']) {
        session_regenerate_id(true);

        // Simpan ke session
        $_SESSION['id_karyawan'] = $karyawan['id_karyawan'];
        $_SESSION['username_karyawan'] = $karyawan['username_karyawab'];
        $_SESSION['nama_karyawan'] = $karyawan['nama_karyawan'];
        $_SESSION['posisi'] = $karyawan['posisi'];
        $_SESSION['foto_profil'] = $karyawan['foto_profil'] ?? 'default.png';
        $_SESSION['status_aktif'] = $karyawan['status_aktif'];
        $_SESSION['last_activity'] = time();

    
    
// array ucapan semangatt
$greetings = [
    "Selamat bekerja hari ini!",
    "Semangat menjalani hari!",
    "Hari yang produktif menanti!",
    "Layani pelanggan dengan hati!",
    
];

$randomGreeting = $greetings[array_rand($greetings)];

$_SESSION['notificationb'] = [
    'title' => 'Login Berhasil',
    'message' => "Selamat datang, " . htmlspecialchars($karyawan['nama_karyawan']) . "!",
    'greeting' => $randomGreeting, 
    'type' => 'success',
    'icon' => 'fas fa-check-circle'
];

        // Redirect berdasarkan posisi (boleh disesuaikan)
        header("Location: ../dashboard/index.php");
        exit;
    } else {
        // Password salah
        $_SESSION['notificationb'] = [
            'title' => 'Login Gagal',
            'message' => 'Password yang Anda masukkan salah!',
            'type' => 'error',
            'icon' => 'fas fa-exclamation-circle'
        ];
    }
} else {
    // Username tidak ditemukan
    $_SESSION['notificationb'] = [
        'title' => 'Login Gagal',
        'message' => 'Username tidak ditemukan!',
        'type' => 'error',
        'icon' => 'fas fa-exclamation-circle'
    ];
}

$stmt->close();
header("Location: index.php");
exit;
?>
