<!DOCTYPE html>
<html lang="en">
 <head>
  <meta charset="utf-8"/>
  <meta content="width=device-width, initial-scale=1" name="viewport"/>
  <title>Login</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet"/>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet"/>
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
   .notification {
     position: fixed;
     top: 1.5rem;
     left: 50%;
     transform: translateX(-50%);
     padding: 1rem 1.5rem;
     border-radius: 0.375rem;
     font-weight: 600;
     display: flex;
     align-items: center;
     gap: 0.5rem;
     box-shadow: 0 2px 10px rgb(0 0 0 / 0.3);
     z-index: 9999;
     opacity: 0;
     animation: fadeIn 0.5s forwards, fadeOut 0.5s 3.5s forwards;
     max-width: 90vw;
     color: white;
   }
   .notification.error {
     background-color: #dc2626;
   }
   .notification.success {
     background-color: #16a34a;
   }
   @keyframes fadeIn {
     to { opacity: 1; }
   }
   @keyframes fadeOut {
     to {
       opacity: 0;
       transform: translateX(-50%) translateY(-10px);
     }
   }
   .notification i {
     font-size: 1.2rem;
   }
  </style>
 </head>
 <body>
  <?php session_start(); ?>

  <!-- Notifikasi dari notificationA -->
  <?php if (isset($_SESSION['notificationA'])): ?>
    <div class="notification <?= $_SESSION['notificationA']['type'] === 'error' ? 'error' : 'success' ?>">
      <i class="<?= $_SESSION['notificationA']['icon'] ?>"></i>
      <?= htmlspecialchars($_SESSION['notificationA']['message']) ?>
    </div>
    <?php unset($_SESSION['notificationA']); ?>
  <?php endif; ?>

  <!-- Notifikasi dari notification -->
  <?php if (isset($_SESSION['notification'])): ?>
    <div class="notification <?= $_SESSION['notification']['type'] === 'error' ? 'error' : 'success' ?>">
      <i class="<?= $_SESSION['notification']['icon'] ?>"></i>
      <?= htmlspecialchars($_SESSION['notification']['message']) ?>
    </div>
    <?php unset($_SESSION['notification']); ?>
  <?php endif; ?>

  <!-- ✅ Tambahkan ini: Notifikasi dari notificationb -->
  <?php if (isset($_SESSION['notificationb'])): ?>
    <div class="notification <?= $_SESSION['notificationb']['type'] === 'error' ? 'error' : 'success' ?>">
      <i class="<?= $_SESSION['notificationb']['icon'] ?>"></i>
      <?= htmlspecialchars($_SESSION['notificationb']['message']) ?>
    </div>
    <?php unset($_SESSION['notificationb']); ?>
  <?php endif; ?>

  <div class="relative min-h-screen flex items-center justify-center">
   <form action="proses_login.php" method="POST" class="bg-black bg-opacity-80 backdrop-blur-sm border border-black border-opacity-20 rounded-md p-8 w-80 max-w-full text-white" autocomplete="off">
    <h2 class="text-white font-semibold text-lg mb-1 text-center">Login</h2>
    <p class="text-center text-white text-opacity-90 mb-6 text-sm font-medium">Login Administrator</p>

    <div class="mb-6 relative">
     <input name="username_karyawan" aria-label="username" class="w-full bg-white bg-opacity-30 placeholder-white placeholder-opacity-90 rounded-full py-2 px-4 pr-10 text-white focus:outline-none focus:ring-2 focus:ring-white" placeholder="username" type="text" required autofocus/>
     <i class="fas fa-user absolute right-3 top-1/2 transform -translate-y-1/2 text-white text-opacity-90"></i>
    </div>

    <div class="mb-8 relative">
     <input name="password" aria-label="password" class="w-full bg-white bg-opacity-30 placeholder-white placeholder-opacity-90 rounded-full py-2 px-4 pr-10 text-white focus:outline-none focus:ring-2 focus:ring-white" placeholder="Password" type="password" required/>
     <i class="fas fa-lock absolute right-3 top-1/2 transform -translate-y-1/2 text-white text-opacity-90"></i>
    </div>

    <button class="w-full bg-white text-[#3a2a1f] font-semibold rounded-full py-2 hover:bg-opacity-90 transition" type="submit">Login</button>

    <p class="mt-6 text-center text-xs text-white text-opacity-90">
     Belum punya akun?
     <button class="underline font-semibold" type="button" onclick="window.location.href='../registrasi/registrasi.php'">Daftar</button>
    </p>
   </form>
  </div>
 </body>
</html>