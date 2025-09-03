<?php
session_start();
require '../koneksi.php'; // koneksi database

// Redirect jika belum login
if (!isset($_SESSION['username'])) {
    header("Location: ../login/index.php");
    exit;
}

$id_user = $_SESSION['id_user'];

// Ambil data user
$stmt = $koneksi->prepare("SELECT * FROM users WHERE id_user = ?");
$stmt->bind_param("i", $id_user);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Inisialisasi pesan error dan sukses
$error = '';
$success = '';

// Update profil
if (isset($_POST['update_profile'])) {
    $username = trim($_POST['username']);
    $nama = trim($_POST['fullName']);
    $alamat = trim($_POST['address']);
    $telepon = trim($_POST['phone']);

    // Handle upload foto profil (jika ada)
    $foto_profil = $user['foto_profil'];
    if (isset($_FILES['profilePhoto']) && $_FILES['profilePhoto']['error'] === 0) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];
        if (in_array($_FILES['profilePhoto']['type'], $allowed_types)) {
            $ext = pathinfo($_FILES['profilePhoto']['name'], PATHINFO_EXTENSION);
            $new_name = 'profile_'.$id_user.'_'.time().'.'.$ext;
            $upload_dir = 'uploads/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            if (move_uploaded_file($_FILES['profilePhoto']['tmp_name'], $upload_dir.$new_name)) {
                // Hapus foto lama kecuali default.png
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
        $stmt = $koneksi->prepare("UPDATE users SET username=?, nama_pelanggan=?, alamat_pelanggan=?, no_telepon=?, foto_profil=? WHERE id_user=?");
        $stmt->bind_param("sssssi", $username, $nama, $alamat, $telepon, $foto_profil, $id_user);
        if ($stmt->execute()) {
            // Update session
            $_SESSION['username'] = $username;
            $_SESSION['nama_pelanggan'] = $nama;
            $_SESSION['foto_profil'] = $foto_profil;
            $success = "Profil berhasil diperbarui.";
            // Refresh data user
            $user['username'] = $username;
            $user['nama_pelanggan'] = $nama;
            $user['alamat_pelanggan'] = $alamat;
            $user['no_telepon'] = $telepon;
            $user['foto_profil'] = $foto_profil;
        } else {
            $error = "Gagal memperbarui profil: " . $koneksi->error;
        }
    }
}

// // Update password
// if (isset($_POST['update_password'])) {
//     $current_password = $_POST['current_password'];
//     $new_password = $_POST['new_password'];
//     $confirm_password = $_POST['confirm_password'];

//     if (!password_verify($current_password, $user['password'])) {
//         $error = "Password lama salah.";
//     } elseif (strlen($new_password) < 6) {
//         $error = "Password baru harus minimal 6 karakter.";
//     } elseif ($new_password !== $confirm_password) {
//         $error = "Konfirmasi password tidak cocok.";
//     } else {
//         $hashed = password_hash($new_password, PASSWORD_DEFAULT);
//         $stmt = $koneksi->prepare("UPDATE users SET password=? WHERE id_user=?");
//         $stmt->bind_param("si", $hashed, $id_user);
//         if ($stmt->execute()) {
//             $success = "Password berhasil diperbarui.";
//         } else {
//             $error = "Gagal memperbarui password.";
//         }
//     }
// }


// Untuk menampilkan notifikasi
function alert($type, $msg) {
    $color = $type === 'success' ? 'bg-green-100 border-green-400 text-green-700' : 'bg-red-100 border-red-400 text-red-700';
    return "<div class='$color border px-4 py-3 rounded relative mb-4' role='alert'>$msg</div>";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Profil Saya - Three Beans Coffee</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link
    href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap"
    rel="stylesheet"
  />
  <style>
   body {
     background-image: url('../admin/img/backround.jpg');
      background-size: cover;
      background-position: center;
      background-repeat: no-repeat;
      background-attachment: fixed;
    }
    
    .container-shadow {
      box-shadow: 0 10px 30px rgba(74, 60, 57, 0.1);
    }
    
    .transition-all {
      transition: all 0.3s ease;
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
    
    .btn-dark {
      background-color: #a63b3b;
      color: white;
    }
    
    .btn-dark:hover {
      background-color: #7a2a2a;
      transform: translateY(-2px);
    }
    
    .profile-photo {
      transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    
    .profile-photo:hover {
      transform: scale(1.05);
      box-shadow: 0 5px 15px rgba(74, 60, 57, 0.2);
    }
        .message-box {
            position: fixed;
            top: 20px;
            left: 50%;
            transform: translateX(-50%);
            padding: 15px 25px;
            border-radius: 5px;
            font-family: Arial, sans-serif;
            font-size: 16px;
            text-align: center;
            max-width: 80%;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            z-index: 1000;
        }
        
        .success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
 
  </style>
</head>
<body>
  <div class="max-w-4xl mx-auto px-6 py-10 transition-all">
    <form
      autocomplete="off"
      class="bg-white rounded-xl container-shadow p-8 transition-all"
      novalidate
      spellcheck="false"
      method="POST"
      enctype="multipart/form-data"
    >
      <?php if ($error) echo alert('error', $error); ?>
      <?php if ($success) echo alert('success', $success); ?>
      
      <div class="flex items-center mb-8">
        <button
          type="button"
          onclick="window.history.back()"
          aria-label="Kembali ke Home"
          class="text-[#4a3c39] hover:text-[#3b2f2c] transition-all mr-4"
        >
          <svg
            xmlns="http://www.w3.org/2000/svg"
            class="h-6 w-6"
            fill="none"
            viewBox="0 0 24 24"
            stroke="currentColor"
            stroke-width="2"
          >
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              d="M15 19l-7-7 7-7"
            />
          </svg>
        </button>
        <div class="flex flex-col items-center flex-grow">
          <img
            alt="Profile photo"
            class="w-24 h-24 rounded-full border-2 border-[#4a3c39] mb-3 object-cover profile-photo"
            height="96"
            src="uploads/<?= htmlspecialchars($user['foto_profil'] ?? 'default.jpg') ?>"
            width="96"
          />
          <label for="profilePhoto" class="cursor-pointer">
            <span
              class="text-sm text-[#4a3c39] border border-[#4a3c39] rounded-full px-4 py-1 transition-all hover:bg-[#4a3c39] hover:text-white"
              >Foto Profil</span
            >
          </label>
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 mb-6">
        <div>
          <label class="block text-sm mb-2 font-medium text-[#4a3c39]" for="profilePhoto"
            >Ubah Foto Profil</label
          >
          <input
            class="text-sm border border-gray-300 rounded-lg px-3 py-2 w-full transition-all focus:border-[#4a3c39]"
            id="profilePhoto"
            name="profilePhoto"
            type="file"
            accept="image/*"
          />
        </div>
        <div>
          <label class="block text-sm mb-2 font-medium text-[#4a3c39]" for="fullName">Nama Lengkap</label>
          <input
            class="text-sm border border-gray-300 rounded-lg px-3 py-2 w-full transition-all focus:border-[#4a3c39]"
            id="fullName"
            name="fullName"
            type="text"
            value="<?= htmlspecialchars($user['nama_pelanggan']) ?>"
            required
          />
        </div>
        <div>
          <label class="block text-sm mb-2 font-medium text-[#4a3c39]" for="username">Nama Pengguna</label>
          <input
            class="text-sm border border-gray-300 rounded-lg px-3 py-2 w-full transition-all focus:border-[#4a3c39]"
            id="username"
            name="username"
            type="text"
            value="<?= htmlspecialchars($user['username']) ?>"
            required
          />
        </div>
        <div>
          <label class="block text-sm mb-2 font-medium text-[#4a3c39]" for="phone">Nomor Telepon</label>
          <input
            class="text-sm border border-gray-300 rounded-lg px-3 py-2 w-full transition-all focus:border-[#4a3c39]"
            id="phone"
            name="phone"
            type="text"
            value="<?= htmlspecialchars($user['no_telepon']) ?>"
            required
          />
        </div>
        <div class="sm:col-span-2">
          <label class="block text-sm mb-2 font-medium text-[#4a3c39]" for="address">Alamat Lengkap</label>
          <textarea
            class="text-sm border border-gray-300 rounded-lg px-3 py-2 w-full transition-all focus:border-[#4a3c39] min-h-[100px]"
            id="address"
            name="address"
            placeholder="Masukkan alamat lengkap Anda"
            required
          ><?= htmlspecialchars($user['alamat_pelanggan']) ?></textarea>
        </div>
      </div>

      <div class="flex justify-end mb-8">
        <button
          class="btn-primary text-sm font-semibold rounded-lg px-6 py-2 shadow-sm transition-all"
          type="submit"
          name="update_profile"
        >
          Simpan Perubahan
        </button>
      </div>

      <div class="flex flex-wrap gap-4 mt-8">
        <a
          href="../logout/index.php"
          class="btn-danger text-sm font-semibold rounded-lg px-6 py-2 shadow-sm transition-all flex-1 text-center"
        >
          Logout
        </a>
        <button
          class="btn-dark text-sm font-semibold rounded-lg px-6 py-2 shadow-sm transition-all flex-1"
          type="button"
          onclick="if(confirm('Yakin ingin menghapus akun? Tindakan ini tidak dapat dibatalkan.')) { window.location.href='hapus_akun.php'; }"
        >
          Hapus Akun
        </button>
      </div>
    </form>
    

    
    
    <?php if(isset($_SESSION['nonaktif_message'])): ?>
        <div class="message-box <?php echo $_SESSION['nonaktif_message_type']; ?>">
            <?php echo $_SESSION['nonaktif_message']; ?>
        </div>
        
        <?php 
        // Hapus pesan setelah ditampilkan
        unset($_SESSION['nonaktif_message']);
        unset($_SESSION['nonaktif_message_type']);
        ?>
    <?php endif; ?>
    <footer class="text-center mt-8 text-sm text-[#4a3c39] font-semibold">
      Three Beans Coffee — Kelola data profil anda
    </footer>
  </div>

  <script>
    // Add subtle animation to form on load
    document.addEventListener('DOMContentLoaded', () => {
      const form = document.querySelector('form');
      form.style.opacity = '0';
      form.style.transform = 'translateY(10px)';
      
      setTimeout(() => {
        form.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
        form.style.opacity = '1';
        form.style.transform = 'translateY(0)';
      }, 100);
      
      // Preview image when selected
      const profilePhotoInput = document.getElementById('profilePhoto');
      const profilePhotoImg = document.querySelector('.profile-photo');
      
      profilePhotoInput.addEventListener('change', function(e) {
        if (this.files && this.files[0]) {
          const reader = new FileReader();
          
          reader.onload = function(e) {
            profilePhotoImg.src = e.target.result;
          }
          
          reader.readAsDataURL(this.files[0]);
        }
      });
    });
  </script>
</body>
</html>