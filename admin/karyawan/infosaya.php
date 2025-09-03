<?php
session_start();
include '../../koneksi.php'; // koneksi database

// Redirect jika belum login
if (!isset($_SESSION['id_karyawan'])) {
    header("Location: ../login/index.php");
    exit;
}

$id_karyawan = $_SESSION['id_karyawan'];

// Ambil data user dari tabel karyawan
$stmt = $koneksi->prepare("SELECT * FROM karyawan WHERE id_karyawan = ?");
$stmt->bind_param("i", $id_karyawan);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    session_destroy();
    header("Location: ../login/index.php");
    exit;
}

$error = '';
$success = '';

// Update profil
if (isset($_POST['update_profile'])) {
    $username = trim($_POST['username']);
    $nama_karyawan = trim($_POST['fullName']);
    $alamat = trim($_POST['address']);
    $no_telepon = trim($_POST['phone']);

    if (!$username || !$nama_karyawan || !$alamat || !$no_telepon) {
        $error = "Semua field wajib diisi.";
    } else {
        $foto_profil = $user['foto_profil'] ?? 'default.png';

        if (isset($_FILES['profilePhoto']) && $_FILES['profilePhoto']['error'] === 0) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];
            if (in_array($_FILES['profilePhoto']['type'], $allowed_types)) {
                $ext = pathinfo($_FILES['profilePhoto']['name'], PATHINFO_EXTENSION);
                $new_name = 'profile_'.$id_karyawan.'_'.time().'.'.$ext;
                $upload_dir = '../profil/';

                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }

                if (move_uploaded_file($_FILES['profilePhoto']['tmp_name'], $upload_dir.$new_name)) {
                    if ($foto_profil != 'default.png' && file_exists($upload_dir.$foto_profil)) {
                        unlink($upload_dir.$foto_profil);
                    }
                    $foto_profil = $new_name;
                } else {
                    $error = "Gagal mengunggah foto profil.";
                }
            } else {
                $error = "Format foto tidak didukung. Gunakan JPG atau PNG.";
            }
        }

        if (!$error) {
            $stmt = $koneksi->prepare("UPDATE karyawan SET username=?, nama_karyawan=?, alamat=?, no_telepon=?, foto_profil=? WHERE id_karyawan=?");
            $stmt->bind_param("sssssi", $username, $nama_karyawan, $alamat, $no_telepon, $foto_profil, $id_karyawan);

            if ($stmt->execute()) {
                $success = "Profil berhasil diperbarui.";
                $_SESSION['username'] = $username;
                $_SESSION['nama_karyawan'] = $nama_karyawan;
                $_SESSION['alamat'] = $alamat;
                $_SESSION['no_telepon'] = $no_telepon;
                $_SESSION['foto_profil'] = $foto_profil;

                $user = array_merge($user, [
                    'username' => $username,
                    'nama_karyawan' => $nama_karyawan,
                    'alamat' => $alamat,
                    'no_telepon' => $no_telepon,
                    'foto_profil' => $foto_profil
                ]);
            } else {
                $error = "Gagal memperbarui profil: " . $koneksi->error;
            }
        }
    }
}

/*// Update password
if (isset($_POST['update_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if (!password_verify($current_password, $user['password'])) {
        $error = "Password lama salah.";
    } elseif (strlen($new_password) < 6) {
        $error = "Password baru harus minimal 6 karakter.";
    } elseif ($new_password !== $confirm_password) {
        $error = "Konfirmasi password tidak cocok.";
    } else {
        $hashed = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $koneksi->prepare("UPDATE karyawan SET password=? WHERE id_karyawan=?");
        $stmt->bind_param("si", $hashed, $id_karyawan);
        if ($stmt->execute()) {
            $success = "Password berhasil diperbarui.";
        } else {
            $error = "Gagal memperbarui password.";
        }
    }
}
*/
function alert($type, $msg) {
    $color = $type === 'success' ? 'bg-green-100 border-green-400 text-green-700' : 'bg-red-100 border-red-400 text-red-700';
    return "<div class='$color border px-4 py-3 rounded relative mb-4' role='alert'>$msg</div>";
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Profil Saya - Three Beans Coffee</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
  <style>
    body {
      background-image: url('../img/backround.jpg');
      background-size: cover;
      background-position: center;
      background-repeat: no-repeat;
      background-attachment: fixed;
    }
    .container-shadow {
      box-shadow: 0 10px 30px rgba(74, 60, 57, 0.1);
    }
    .btn-primary {
      background-color: #4a3c39;
      color: white;
    }
    .btn-primary:hover {
      background-color: #3b2f2c;
      transform: translateY(-2px);
    }
    .btn-danger {
      background-color: #d92f3f;
      color: white;
    }
    .btn-danger:hover {
      background-color: #b52731;
      transform: translateY(-2px);
    }
  </style>
</head>
<body>
  <div class="max-w-4xl mx-auto px-6 py-10">
    <form class="bg-white rounded-xl container-shadow p-8" method="POST" enctype="multipart/form-data">
      <?php if ($error) echo alert('error', $error); ?>
      <?php if ($success) echo alert('success', $success); ?>
    <a href="../dashboard/index.php" class="inline-flex items-center gap-2 bg-[#4B2E05] text-amber-100 px-4 py-2 rounded-lg shadow hover:bg-[#3A2200] transition duration-200 mb-6">
    <i class="fas fa-arrow-left"></i>
   <span>Kembali</span>
  </a>

      <div class="flex flex-col items-center mb-6">
        <img class="w-24 h-24 rounded-full border-2 border-[#4a3c39] object-cover mb-2"
             src="../profil/<?= htmlspecialchars($user['foto_profil'] ?? 'default.png') ?>" alt="Foto Profil">
        <label for="profilePhoto" class="cursor-pointer text-sm text-[#4a3c39] border border-[#4a3c39] rounded-full px-4 py-1 hover:bg-[#4a3c39] hover:text-white transition-all">
          Ubah Foto Profil
        </label>
        <input type="file" name="profilePhoto" id="profilePhoto" class="hidden" accept="image/png, image/jpeg">
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
        <div>
          <label for="username" class="text-sm font-medium text-[#4a3c39]">Username</label>
          <input type="text" name="username" id="username" value="<?= htmlspecialchars($user['username']) ?>"
                 class="w-full border rounded px-3 py-2 mt-1">
        </div>
        <div>
          <label for="fullName" class="text-sm font-medium text-[#4a3c39]">Nama Lengkap</label>
          <input type="text" name="fullName" id="fullName" value="<?= htmlspecialchars($user['nama_karyawan']) ?>"
                 class="w-full border rounded px-3 py-2 mt-1">
        </div>
        <div>
          <label for="address" class="text-sm font-medium text-[#4a3c39]">Alamat</label>
          <input type="text" name="address" id="address" value="<?= htmlspecialchars($user['alamat']) ?>"
                 class="w-full border rounded px-3 py-2 mt-1">
        </div>
        <div>
          <label for="phone" class="text-sm font-medium text-[#4a3c39]">No Telepon</label>
          <input type="text" name="phone" id="phone" value="<?= htmlspecialchars($user['no_telepon']) ?>"
                 class="w-full border rounded px-3 py-2 mt-1">
        </div>
      </div>

      <button type="submit" name="update_profile" class="btn-primary rounded px-4 py-2 mt-4">Simpan Profil</button>
    </form>

  </div>
</body>
</html>
