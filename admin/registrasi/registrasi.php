<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta content="width=device-width, initial-scale=1" name="viewport" />
  <title>Registrasi Karyawan</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet" />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet" />
  <style>
    body {
     background-image: url('../img/backround.jpg');
      background-size: cover;
      background-position: center;
      background-repeat: no-repeat;
      background-attachment: fixed;
    }
    body {
      font-family: 'Inter', sans-serif;
    }
    ::placeholder {
      color: rgba(255, 255, 255, 0.8);
    }
  </style>
</head>
<body>
  <div class="relative min-h-screen flex items-center justify-center">

    <form action="proses_registrasi.php" method="POST" class="bg-black/80 backdrop-blur-md border border-black/20 rounded-xl p-8 w-[22rem] shadow-2xl text-white" autocomplete="off">
      <h2 class="text-white font-semibold text-2xl mb-2 text-center">Registrasi</h2>
      <p class="text-center text-white text-opacity-80 mb-6 text-sm font-medium">Tambah Akun Karyawan</p>

      <!-- Nama -->
      <div class="mb-4 relative">
        <input name="nama_karyawan" required type="text" placeholder="Nama Karyawan" class="w-full bg-white/20 rounded-full py-2.5 px-4 pr-10 text-white placeholder-white focus:outline-none focus:ring-2 focus:ring-white" />
        <i class="fas fa-user-tag absolute right-4 top-1/2 transform -translate-y-1/2 text-white text-opacity-90"></i>
      </div>

      <!-- Username -->
      <div class="mb-4 relative">
        <input name="username_karyawan" required type="text" placeholder="Username" class="w-full bg-white/20 rounded-full py-2.5 px-4 pr-10 text-white placeholder-white focus:outline-none focus:ring-2 focus:ring-white" />
        <i class="fas fa-user absolute right-4 top-1/2 transform -translate-y-1/2 text-white text-opacity-90"></i>
      </div>

      <!-- Password -->
      <div class="mb-4 relative">
        <input name="password" required type="password" placeholder="Password" class="w-full bg-white/20 rounded-full py-2.5 px-4 pr-10 text-white placeholder-white focus:outline-none focus:ring-2 focus:ring-white" />
        <i class="fas fa-lock absolute right-4 top-1/2 transform -translate-y-1/2 text-white text-opacity-90"></i>
      </div>

      <!-- No Telepon -->
      <div class="mb-4 relative">
        <input name="no_telepon" required type="text" placeholder="No Telepon" class="w-full bg-white/20 rounded-full py-2.5 px-4 pr-10 text-white placeholder-white focus:outline-none focus:ring-2 focus:ring-white" />
        <i class="fas fa-phone-alt absolute right-4 top-1/2 transform -translate-y-1/2 text-white text-opacity-90"></i>
      </div>

      <!-- Posisi -->
      <div class="mb-4 relative">
  <select name="posisi" required
    class="w-full bg-white/20 text-white rounded-full py-2.5 px-4 pr-10 focus:outline-none focus:ring-2 focus:ring-white appearance-none">
    <option value="" disabled selected class="text-white bg-gray-700">Pilih Posisi</option>
    <option value="Kasir" class="text-black bg-white">Kasir</option>
    <option value="Barista" class="text-black bg-white">Barista</option>
    <option value="Manager" class="text-black bg-white">Manager</option>
  </select>

        <i class="fas fa-briefcase absolute right-4 top-1/2 transform -translate-y-1/2 text-white text-opacity-90 pointer-events-none"></i>
      </div>

      <!-- Alamat -->
      <div class="mb-6 relative">
        <input name="alamat" type="text" placeholder="Alamat (Opsional)" class="w-full bg-white/20 rounded-full py-2.5 px-4 pr-10 text-white placeholder-white focus:outline-none focus:ring-2 focus:ring-white" />
        <i class="fas fa-map-marker-alt absolute right-4 top-1/2 transform -translate-y-1/2 text-white text-opacity-90"></i>
      </div>

      <!-- Tombol Submit -->
      <button type="submit" class="w-full bg-white text-[#3a2a1f] font-semibold rounded-full py-2.5 hover:bg-opacity-90 transition-all duration-200 shadow-md hover:shadow-lg">
        Daftar
      </button>

      <!-- Link ke login -->
      <p class="mt-6 text-center text-xs text-white text-opacity-90">
        Sudah punya akun?
        <button class="underline font-semibold" type="button" onclick="window.location.href='../login/index.php'">
          Login
        </button>
      </p>
    </form>

    <!-- Notifikasi (Session) -->
    <?php if (isset($_SESSION['notificationA'])): ?>
      <div id="notif" class="fixed top-4 right-4 bg-white border-l-4 shadow-lg rounded-md px-4 py-3 w-80 z-50
        <?php echo $_SESSION['notificationA']['type'] === 'success' ? 'border-green-500' : 'border-red-500'; ?>">
        <div class="flex items-start gap-2">
          <i class="<?php echo $_SESSION['notificationA']['icon']; ?> text-xl
            <?php echo $_SESSION['notificationA']['type'] === 'success' ? 'text-green-600' : 'text-red-600'; ?>"></i>
          <div class="flex-1">
            <h3 class="font-semibold text-sm mb-1 text-gray-800">
              <?php echo $_SESSION['notificationA']['title']; ?>
            </h3>
            <p class="text-sm text-gray-700"><?php echo $_SESSION['notificationA']['message']; ?></p>
          </div>
          <button onclick="document.getElementById('notif').remove()" class="text-gray-500 hover:text-black">
            <i class="fas fa-times"></i>
          </button>
        </div>
      </div>
      <script>
        setTimeout(() => {
          const notif = document.getElementById('notif');
          if (notif) notif.remove();
        }, 4000);
      </script>
      <?php unset($_SESSION['notificationA']); ?>
    <?php endif; ?>
  </div>
</body>
</html>