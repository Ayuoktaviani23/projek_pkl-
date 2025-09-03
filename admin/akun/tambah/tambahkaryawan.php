<?php
session_start();
include "../../../koneksi.php";

// Cek apakah user sudah login sebagai admin/manager
if (!isset($_SESSION['id_karyawan']) || $_SESSION['posisi'] != 'Manager') {
    header("Location: ../login/index.php");
    exit;
}

// Proses form tambah karyawan
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama_karyawan']);
    $username = mysqli_real_escape_string($koneksi, $_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $posisi = mysqli_real_escape_string($koneksi, $_POST['posisi']);
    $no_telepon = mysqli_real_escape_string($koneksi, $_POST['no_telepon']);
    $alamat = mysqli_real_escape_string($koneksi, $_POST['alamat']);
    $tanggal_masuk = date('Y-m-d');
    
    // Handle file upload
    $foto_profil = 'default.png';
    if ($_FILES['foto_profil']['name']) {
        $target_dir = "../../profil/";
        $file_extension = pathinfo($_FILES["foto_profil"]["name"], PATHINFO_EXTENSION);
        $new_filename = "profile_" . time() . "." . $file_extension;
        $target_file = $target_dir . $new_filename;
        
        if (move_uploaded_file($_FILES["foto_profil"]["tmp_name"], $target_file)) {
            $foto_profil = $new_filename;
        }
    }
    
    // Insert data ke database
    $sql = "INSERT INTO karyawan (nama_karyawan, username, password, posisi, no_telepon, status_aktif, tanggal_masuk, alamat, foto_profil) 
            VALUES ('$nama', '$username', '$password', '$posisi', '$no_telepon', 'Aktif', '$tanggal_masuk', '$alamat', '$foto_profil')";
    
    if (mysqli_query($koneksi, $sql)) {
        $_SESSION['notificationakun'] = [
            'type' => 'success',
            'title' => 'Berhasil!',
            'message' => 'Karyawan baru berhasil ditambahkan'
        ];
        header("Location: ../karyawann.php");
        exit;
    } else {
        $_SESSION['notificationakun'] = [
            'type' => 'error',
            'title' => 'Gagal!',
            'message' => 'Gagal menambahkan karyawan: ' . mysqli_error($koneksi)
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Karyawan - Three Beans</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <style>
        .main-content {
            margin-left: 250px;
            width: calc(100% - 250px);
            padding: 20px;
        }
        .form-container {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            padding: 25px;
        }
        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #374151;
        }
        .form-input {
            width: 100%;
            padding: 10px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            margin-bottom: 15px;
            transition: border-color 0.3s;
        }
        .form-input:focus {
            border-color: #2e0a0a;
            outline: none;
        }
        .btn-submit {
            background-color: #2e0a0a;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: background-color 0.3s;
        }
        .btn-submit:hover {
            background-color: #1a0505;
        }
        .profile-preview {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #e5e7eb;
            margin-bottom: 15px;
        }
        .file-input-label {
            display: inline-block;
            background-color: #f3f4f6;
            color: #374151;
            padding: 8px 15px;
            border-radius: 6px;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        .file-input-label:hover {
            background-color: #e5e7eb;
        }
    </style>
</head>
<body class="bg-gray-100">
   
    
    <main class="main-content">
        <div class="form-container">
            <h1 class="text-2xl font-bold text-[#2e0a0a] mb-6">Tambah Karyawan Baru</h1>
            
            <form action="" method="POST" enctype="multipart/form-data">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Kolom Kiri -->
                    <div>
                        <div class="flex flex-col items-center mb-6">
                            <img id="profile-preview" src="../../profil/default.png" alt="Preview Profil" class="profile-preview">
                            <label for="foto_profil" class="file-input-label">
                                <i class="fas fa-camera mr-2"></i> Pilih Foto Profil
                                <input type="file" id="foto_profil" name="foto_profil" accept="image/*" class="hidden" onchange="previewImage(this)">
                            </label>
                        </div>
                        
                        <div>
                            <label for="nama_karyawan" class="form-label">Nama Lengkap</label>
                            <input type="text" id="nama_karyawan" name="nama_karyawan" class="form-input" required>
                        </div>
                        
                        <div>
                            <label for="username" class="form-label">Username</label>
                            <input type="text" id="username" name="username" class="form-input" required>
                        </div>
                        
                        <div>
                            <label for="password" class="form-label">Password</label>
                            <input type="password" id="password" name="password" class="form-input" required>
                        </div>
                    </div>
                    
                    <!-- Kolom Kanan -->
                    <div>
                        <div>
                            <label for="posisi" class="form-label">Posisi</label>
                            <select id="posisi" name="posisi" class="form-input" required>
                                <option value="">Pilih Posisi</option>
                                <option value="Kasir">Kasir</option>
                                <option value="Barista">Barista</option>
                                <option value="Manager">Manager</option>
                                <option value="Cleaner">Cleaner</option>
                            </select>
                        </div>
                        
                        <div>
                            <label for="no_telepon" class="form-label">Nomor Telepon</label>
                            <input type="tel" id="no_telepon" name="no_telepon" class="form-input" required>
                        </div>
                        
                        <div>
                            <label for="alamat" class="form-label">Alamat</label>
                            <textarea id="alamat" name="alamat" rows="3" class="form-input"></textarea>
                        </div>
                    </div>
                </div>
                
                <div class="mt-6 flex justify-end gap-4">
                    <a href="../karyawann.php" class="bg-gray-300 text-gray-700 px-4 py-2 rounded hover:bg-gray-400 transition">Batal</a>
                    <button type="submit" class="btn-submit">Simpan Karyawan</button>
                </div>
            </form>
        </div>
    </main>

    <script>
        function previewImage(input) {
            const preview = document.getElementById('profile-preview');
            const file = input.files[0];
            const reader = new FileReader();
            
            reader.onloadend = function() {
                preview.src = reader.result;
            }
            
            if (file) {
                reader.readAsDataURL(file);
            } else {
                preview.src = "../../profil/default.png";
            }
        }
    </script>
</body>
</html>