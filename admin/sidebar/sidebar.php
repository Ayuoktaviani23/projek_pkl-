<?php
// Hanya jalankan session_start() jika belum ada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id_karyawan'])) {
    header("Location: ../login/index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta content="width=device-width, initial-scale=1" name="viewport"/>
  <title>Sidebar</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet"/>
  <style>
    @import url('https://fonts.googleapis.com/css2?family=Roboto+Slab:wght@400;500;700&display=swap');
    
    .font-robotoslab {
      font-family: 'Roboto Slab', serif;
    }
    
    .sidebar {
      transition: all 0.3s ease;
      width: 255px;
      height: 100vh;
      position: fixed;
    }
    
    .nav-button {
      transition: all 0.2s ease;
      transform-origin: left center;
    }
    
    .nav-button:hover {
      transform: translateX(5px);
    }
    
    .profile-pic {
      transition: all 0.3s ease;
    }
    
    .profile-pic:hover {
      transform: scale(1.1);
      box-shadow: 0 0 0 3px rgba(254, 254, 254, 0.2);
    }
    
    .online-badge {
      box-shadow: 0 0 0 2px #2e0a0a;
    }
    
    .active-nav {
      position: relative;
      background-color: #3a1a1a;
      font-weight: 700;
    }
    
    .active-nav::before {
      content: '';
      position: absolute;
      left: -8px;
      top: 0;
      height: 100%;
      width: 4px;
      background: #fefefe;
      border-radius: 0 2px 2px 0;
    }
    
    .manager-button {
      background-color: #3a1a1a;
      border-left: 4px solid #fefefe;
    }
    
    .manager-button:hover {
      background-color: #4a2a2a;
    }
  </style>
</head>
<body>
  <aside class="sidebar bg-[#2e0a0a] text-[#fefefe] flex flex-col p-8 space-y-8">
    <h1 class="text-3xl font-extrabold italic mb-6 select-none transform hover:scale-105 transition-transform">
      Three Beans
    </h1>
    
 
  <!-- User Profile Section -->
<div class="flex items-center space-x-3 group">
  <?php
  if (isset($_SESSION['id_karyawan'])) {
      $nama_karyawan = $_SESSION['nama_karyawan'];
      $posisi = $_SESSION['posisi'];
      $foto_profil = $_SESSION['foto_profil'] ?? 'default.jpg';
      $formatted_position = ucfirst($posisi);

      $path_foto = '../profil/' . $foto_profil;

      if (!empty($foto_profil) && file_exists($path_foto)) {
          $profilePic = $path_foto;
      } else {
          $profilePic = '../../user/uploads/default.jpg';
      }
  ?>
    <!-- User Profile Section -->
<?php if (isset($_SESSION['id_karyawan'])): ?>
  <?php
    $nama_karyawan = $_SESSION['nama_karyawan'];
    $posisi = $_SESSION['posisi'];
    $foto_profil = $_SESSION['foto_profil'] ?? 'default.jpg';
    $status_aktif = $_SESSION['status_aktif'] ?? 'Aktif';

    $formatted_position = ucfirst($posisi);
    $path_foto = '../profil/' . $foto_profil;
    $profilePic = (!empty($foto_profil) && file_exists($path_foto)) ? $path_foto : '../../user/uploads/default.jpg';
  ?>

  <a href="../karyawan/infosaya.php" class="flex items-center space-x-3 hover:opacity-90 transition duration-200 group">
    <!-- Gambar Profil -->
    <div class="relative">
      <img src="<?= $profilePic ?>" alt="Foto Profil"
           class="w-12 h-12 rounded-full object-cover border-2 border-white profile-pic"/>
      <!-- Badge Online -->
      <span class="absolute bottom-0 right-0 w-3 h-3 <?= $status_aktif === 'Aktif' ? 'bg-green-500' : 'bg-gray-400' ?> rounded-full online-badge"></span>
    </div>

    <!-- Info User -->
    <div class="flex-1">
      <span class="block font-semibold text-base font-robotoslab"><?= htmlspecialchars($nama_karyawan) ?></span>
      <span class="block text-sm text-gray-300"><?= htmlspecialchars($formatted_position) ?></span>
    </div>

    <!-- Status Badge -->
    <span class="online-badge text-xs px-2 py-[2px] rounded-full select-none ml-auto
      <?= $status_aktif === 'Aktif' ? 'bg-[#2f4f1f] text-white' : 'bg-gray-600 text-gray-200' ?>">
      <?= $status_aktif === 'Aktif' ? 'Online' : 'Offline' ?>
    </span>
  </a>
<?php endif; ?>

  <?php
  } else {
  ?>
    <div class="w-10 h-10 rounded-full bg-gray-600 flex items-center justify-center profile-pic">
      <i class="fas fa-user text-lg"></i>
    </div>
    <div>
      <span class="font-extrabold select-none text-lg block">Guest</span>
      <span class="text-xs text-gray-300 block">Tamu</span>
    </div>
  <?php
  }
  ?>
</div>

    
    <!-- Navigation Menu -->
    <nav class="flex flex-col font-robotoslab">
      <a href="../dashboard/index.php" class="nav-button flex items-center space-x-2 hover:text-[#fefefe] focus:outline-none px-0 py-2 rounded-md hover:bg-[#3a1a1a]/50 <?= basename($_SERVER['SCRIPT_NAME']) == 'index.php' && basename(dirname($_SERVER['SCRIPT_NAME'])) == 'dashboard' ? 'active-nav' : '' ?>">
        <i class="far fa-clock w-5 text-center"></i>
        <span>Dashboard</span>
      </a>
      
      <!-- Menu Manajemen Akun sekarang tersedia untuk semua karyawan -->
      <a href="../akun/karyawann.php" class="nav-button flex items-center space-x-2 hover:text-[#fefefe] focus:outline-none px-0 py-2 rounded-md hover:bg-[#3a1a1a]/50 <?= in_array(basename($_SERVER['SCRIPT_NAME']), ['karyawann.php', 'manager.php', 'pelanggan.php']) ? 'active-nav' : '' ?>">
        <i class="fas fa-user-friends w-5 text-center"></i>
        <span>Manajemen Akun</span>
      </a>
      
      <a href="../menu/index.php" class="nav-button flex items-center space-x-2 hover:text-[#fefefe] focus:outline-none px-0 py-2 rounded-md hover:bg-[#3a1a1a]/50 <?= basename($_SERVER['SCRIPT_NAME']) == 'index.php' && basename(dirname($_SERVER['SCRIPT_NAME'])) == 'menu' ? 'active-nav' : '' ?>">
        <i class="fas fa-utensils w-5 text-center"></i>
        <span>Manajemen Menu</span>
      </a>
      
      <a href="../pesanan/index.php" class="nav-button flex items-center space-x-2 hover:text-[#fefefe] focus:outline-none px-0 py-2 rounded-md hover:bg-[#3a1a1a]/50 <?= basename($_SERVER['SCRIPT_NAME']) == 'index.php' && basename(dirname($_SERVER['SCRIPT_NAME'])) == 'pesanan' ? 'active-nav' : '' ?>">
        <i class="far fa-file-alt w-5 text-center"></i>
        <span>Manajemen Pesanan</span>
      </a>
      
      <a href="../transaksi/index.php" class="nav-button flex items-center space-x-2 hover:text-[#fefefe] focus:outline-none px-0 py-2 rounded-md hover:bg-[#3a1a1a]/50 <?= basename($_SERVER['SCRIPT_NAME']) == 'index.php' && basename(dirname($_SERVER['SCRIPT_NAME'])) == 'transaksi' ? 'active-nav' : '' ?>">
        <i class="fas fa-exchange-alt w-5 text-center"></i>
        <span>Transaksi</span>
      </a>
     <div class="mb-2">
  <a href="../ulasan/acc_review.php"
     class="nav-button flex items-center space-x-2 px-0 py-2 rounded-md hover:bg-[#3a1a1a]/50 hover:text-[#fefefe] focus:outline-none 
     <?= basename($_SERVER['SCRIPT_NAME']) == 'acc_review.php' && basename(dirname($_SERVER['SCRIPT_NAME'])) == 'ulasan' ? 'active-nav' : '' ?>">
    <i class="fas fa-star w-5 text-center"></i>
    <span>Review</span>
  </a>
</div>

<!-- Manager Section (only visible for Manager) -->
<?php if ($_SESSION['posisi'] === 'Manager'): ?>
  <div class="mt-auto">
    <div class="mb-4">
      <a href="../registrasi/cek_pendaftar.php"
         class="manager-button flex items-center space-x-3 px-0 py-2 rounded-r-md w-full hover:text-[#fefefe] hover:bg-[#3a1a1a]/50 focus:outline-none
         <?= (basename($_SERVER['SCRIPT_NAME']) == 'cek_pendaftar.php' && basename(dirname($_SERVER['SCRIPT_NAME'])) == 'registrasi') ? 'active-nav' : '' ?>">
        <i class="fas fa-user-cog w-5 text-center"></i>
        <span class="font-bold">Admin Panel</span>
      </a>
    </div>
  </div>
<?php endif; ?>
    
    <!-- Logout Button -->
    <div class="pt-0 border-t border-[#3a1a1a]">
      <a href="../logout/logout.php" class="nav-button flex items-center text-red-300 hover:text-red-100 focus:outline-none px-0 py-2 rounded-md hover:bg-[#3a1a1a]/50 w-full">
        <i class="fas fa-sign-out-alt w-5 text-center"></i>
        <span>Logout</span>
      </a>
    </div>
    </nav>
  </aside>
</body>
</html>