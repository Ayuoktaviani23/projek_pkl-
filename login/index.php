<?php session_start(); 

if (isset($_GET['nonaktif_message'])) {
    echo '<div class="alert alert-success">' . htmlspecialchars($_GET['nonaktif_message']) . '</div>';
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1"/>
  <title>Login Three Beans</title>

  <!-- Styles & Fonts -->
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="../navbar/style.css">
  <link rel="stylesheet" href="login.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css"/>
  <link href="https://fonts.googleapis.com/css2?family=Fredoka+One&family=Montserrat&family=Roboto+Slab&display=swap" rel="stylesheet"/>

  <!-- Notifikasi Styles -->
  <style>
    .notification-wrapper {
      position: fixed;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      z-index: 50;
      animation: slideDown 0.5s ease-in-out;
    }

    .notification {
      display: flex;
      align-items: center;
      gap: 10px;
      border-radius: 8px;
      padding: 12px 16px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.2);
      color: white;
      min-width: 250px;
      max-width: 300px;
    }

    .notification .fas {
      font-size: 20px;
    }

    .notification.success { background-color: #38a169; }
    .notification.error { background-color: #e53e3e; }
    .notification.info { background-color: #3182ce; }
    .notification.customer { background-color: #b7791f; }

    @keyframes slideDown {
      from { opacity: 0; transform: translateY(-15px); }
      to { opacity: 1; transform: translateY(0); }
    }

    .fade-out {
      opacity: 0;
      transition: opacity 0.4s ease-out;
    }

    body {
      font-family: 'Montserrat', sans-serif;
      background-color: #f9f9f9;
      margin: 0;
      min-height: 200vh;
      display: flex;
      flex-direction: column;
    }

    .font-fredoka {
      font-family: 'Fredoka One', cursive;
    }

    main {
      flex-grow: 1;
    }
  </style>
</head>

<body class="bg-[#1a1a1a] min-h-screen flex flex-col">

  <!-- Notifikasi General -->
  <?php if (isset($_SESSION['notificationlogin'])): ?>
    <?php 
      $notif = $_SESSION['notificationlogin']; 
      echo "
        <div class='notification-wrapper'>
          <div class='notification {$notif['type']}'>
            <i class='{$notif['icon']}'></i>
            <div>
              <strong>{$notif['title']}</strong><br/>
              <span>{$notif['message']}</span>
            </div>
          </div>
        </div>
      ";
      unset($_SESSION['notificationlogin']);
    ?>
  <?php endif; ?>

  <!-- Notifikasi Error -->
  <?php if (isset($_SESSION['error'])): ?>
    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-2 rounded mb-4 text-sm">
      <?php 
        echo $_SESSION['error']; 
        unset($_SESSION['error']); 
      ?>
    </div>
  <?php endif; ?>

  <!-- Navbar -->
  <?php include '../navbar/navbar.php'; ?>

  <!-- Main Content -->
  <main class="flex flex-1 justify-center items-center p-6 bg-white">
    <div class="max-w-6xl w-full flex flex-col md:flex-row gap-20">
      
      <!-- Left Card -->
      <div class="bg-white rounded-xl shadow-lg p-8 max-w-md w-full flex flex-col items-center">
        <img src="images/logothree.png" width="60" height="60" class="mb-4" alt="Logo Three Beans">
        <h2 class="text-[#b22222] font-bold text-lg mb-6 font-[Roboto_Slab] uppercase">
          SELAMAT DATANG
        </h2>

        <form action="proses_login.php" method="POST" class="w-full">
          <label for="username" class="block text-black font-semibold text-[13px] mb-1">Masukkan Username Anda</label>
          <input type="text" id="username" name="username" placeholder="Masukkan username"
            class="w-full border border-gray-300 rounded px-2 py-1 mb-4 text-[12px] text-gray-700" required>

          <label for="password" class="block text-black font-semibold text-[13px] mb-1">Kata Sandi</label>
          <input type="password" id="password" name="password" placeholder="Masukkan kata sandi"
            class="w-full border border-gray-300 rounded px-2 py-1 mb-6 text-[12px] text-gray-700" required>

          <button type="submit"
            class="bg-[#4d2f1e] text-white text-[12px] font-semibold rounded-full w-full py-1 mb-4 hover:bg-[#3e2517] transition">
            Masuk
          </button>
        </form>

        <p class="text-[10px] text-gray-500 mb-2">Belum punya akun?</p>
        <a href="../registrasi/registrasi.php" class="block w-full text-center">
          <button class="bg-[#4d2f1e] text-white text-[10px] rounded-full px-4 py-1 hover:bg-[#3e2517] transition">
            Daftar Sekarang
          </button>
        </a>
      </div>

      <!-- Right Image -->
      <div class="relative flex justify-center items-center w-full max-w-md">
        <div class="rounded-full bg-[#7a4f26] w-72 h-72 flex justify-center items-center relative">
          <div class="coffee-image">
            <img src="images/loginkopi.png" alt="Gambar minuman kopi">
          </div>
        </div>
      </div>
    </div>
  </main>

  <!-- Footer -->
  <footer class="bg-[#e6e1de] py-6 px-6 mt-auto">
    <div class="max-w-[1440px] mx-auto flex flex-col md:flex-row items-center md:items-start gap-5">
      <div class="flex flex-col items-center md:items-start gap-2 md:w-1/4">
        <img src="img/logonya.png" alt="Logo Three Beans" class="rounded-lg object-cover" style="width: 150px; height: 150px;">
      </div>
      <div class="md:w-3/4 text-[#3a2925] text-[15px] font-normal leading-relaxed">
        <p class="font-semibold mb-1">PT. Three Beans</p>
        <p class="mb-2">Jl. Soekarno Hatta No 23, Purbalingga Indonesia</p>
        <p>Selamat datang di Three Bean Coffee, tempat di mana cita rasa dan kualitas berpadu dalam setiap tegukan. Kami menghadirkan berbagai pilihan kopi spesial dengan biji kopi pilihan yang diproses dengan sempurna untuk menghasilkan aroma dan rasa yang kaya.</p>
      </div>
    </div>
    <hr class="border-t border-[#3a2925] mt-6"/>
  </footer>

  <!-- Script untuk notifikasi -->
  <script>
    // Hapus otomatis setelah 3 detik
    setTimeout(() => {
      const notif = document.querySelector('.notification-wrapper');
      if (notif) notif.classList.add('fade-out');
      setTimeout(() => {
        if (notif) notif.remove();
      }, 400);
    }, 3000);

    // Hilangkan notifikasi saat diklik
    document.addEventListener('DOMContentLoaded', () => {
      const notif = document.querySelector('.notification-wrapper');
      if (notif) {
        notif.addEventListener('click', () => {
          notif.classList.add('fade-out');
          setTimeout(() => notif.remove(), 400);
        });
      }
    });
  </script>
</body>
</html>
