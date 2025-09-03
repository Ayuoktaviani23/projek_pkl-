<?php
session_start();
include '../koneksi.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Three Beans Menu</title>

  <!-- Font & Icon -->
  <link rel="stylesheet" href="../assets/css/notifikasi.css">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Fredoka+One&family=Montserrat&display=swap" rel="stylesheet" />

  <!-- Tailwind CSS -->
  <script src="https://cdn.tailwindcss.com"></script>

  <!-- Custom Styles -->
  <link rel="stylesheet" href="../navbar/style.css" />
  <style>
    body {
      font-family: 'Montserrat', sans-serif;
      background-color: #f9f9f9;
      margin: 0;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }
    .font-fredoka {
      font-family: 'Fredoka One', cursive;
    }
    main { flex-grow: 1; }

    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(20px); }
      to { opacity: 1; transform: translateY(0); }
    }
    .fade-in {
      animation: fadeIn 0.8s ease forwards;
      opacity: 0;
    }
    .fade-in-delay-1 { animation-delay: 0.2s; }
    .fade-in-delay-2 { animation-delay: 0.4s; }
    .fade-in-delay-3 { animation-delay: 0.6s; }

    .hover-zoom:hover {
      transform: scale(1.05);
      transition: transform 0.3s ease;
    }

    .btn-animate {
      transition: background-color 0.3s ease, transform 0.3s ease;
    }
    .btn-animate:hover {
      transform: scale(1.05);
      background-color: #5e3a1a !important;
    }
    
    .out-of-stock {
      position: relative;
      opacity: 0.8;
    }
    .out-of-stock::after {
      content: "OUT OF STOCK";
      position: absolute;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      background-color: rgba(255, 0, 0, 0.8);
      color: white;
      padding: 5px 10px;
      border-radius: 5px;
      font-weight: bold;
      font-size: 1rem;
    }
    .disabled-btn {
      background-color: #cccccc !important;
      cursor: not-allowed;
    }
  </style>
</head>
<body class="flex flex-col min-h-screen">

  <!-- Navbar -->
  <?php include '../navbar/navbar.php'; ?>

  <!-- Notifikasi (jika ada) -->
  <?php if (isset($_SESSION['notification'])): ?>
    <div id="notification-data"
        data-type="<?= htmlspecialchars($_SESSION['notification']['type']) ?>"
        data-title="<?= htmlspecialchars($_SESSION['notification']['title']) ?>"
        data-message="<?= htmlspecialchars($_SESSION['notification']['message']) ?>"
        data-icon="<?= htmlspecialchars($_SESSION['notification']['icon']) ?>">
    </div>
    <?php unset($_SESSION['notification']); ?>
  <?php endif; ?>

  <?php if (isset($_SESSION['notification_profile'])): ?>
    <div id="notification-profile-data"
        data-type="<?= htmlspecialchars($_SESSION['notification_profile']['type']) ?>"
        data-title="<?= htmlspecialchars($_SESSION['notification_profile']['title']) ?>"
        data-message="<?= htmlspecialchars($_SESSION['notification_profile']['message']) ?>"
        data-icon="<?= htmlspecialchars($_SESSION['notification_profile']['icon']) ?>"
        data-link="<?= htmlspecialchars($_SESSION['notification_profile']['link']) ?>">
    </div>
    <?php unset($_SESSION['notification_profile']); ?>
  <?php endif; ?>

  <!-- Banner -->
  <section class="relative mt-0 px-4 md:px-10 flex justify-center fade-in" style="animation-delay: 0.5s;">
    <img src="img/banner.png" alt="banner menu" class="w-full h-auto object-cover rounded-lg" />
  </section>

  <!-- Section Title -->
  <h2 class="font-fredoka mt-10 text-center text-[#7a4f3a] text-4xl font-bold tracking-widest fade-in" style="animation-delay: 0.7s;">
    RECOMMENDATION
  </h2>

  <!-- Product Combos -->
  <main class="max-w-6xl mx-auto px-6 mt-6 mb-12 grid grid-cols-1 md:grid-cols-3 gap-8">
    <?php
    $query = "SELECT * FROM menu WHERE kategori = 'Combo' AND aktif = 1";
    $result = mysqli_query($koneksi, $query);
    $index = 0;

    while ($combo = mysqli_fetch_assoc($result)):
      $is_out_of_stock = $combo['stok'] <= 0;
      $image_path = "../menu/img/" . basename($combo['gambar']); // Move images to img/ directory
    ?>
      <article class="bg-white rounded-xl shadow-md p-6 flex flex-col items-center text-center fade-in fade-in-delay-<?= ++$index ?> transform transition-all duration-500 hover:-translate-y-2 hover:shadow-2xl <?= $is_out_of_stock ? 'out-of-stock' : '' ?>">
        <h3 class="font-fredoka text-[#7a4513] text-3xl mb-4"><?= htmlspecialchars($combo['nama_menu']) ?></h3>
        <p class="text-[#7a4f3a] text-sm mb-6"><?= htmlspecialchars($combo['deskripsi']) ?></p>
        <div class="flex gap-4 justify-center mb-6">
          <img src="<?= htmlspecialchars($image_path) ?>" alt="menu image" class="rounded-lg object-cover w-40 h-40 transform transition-transform duration-300 hover:scale-105 shadow" />
        </div>
        <div class="flex items-center justify-between w-full max-w-xs">
          <div>
            <p class="text-[#7a4f3a] font-semibold text-xl">Rp <?= number_format($combo['harga'], 0, ',', '.') ?></p>
            <p class="text-sm <?= $is_out_of_stock ? 'text-red-600' : 'text-green-600' ?>">
              <?= $is_out_of_stock ? 'Out of Stock' : 'Stock: ' . $combo['stok'] ?>
            </p>
          </div>
          <?php if ($is_out_of_stock): ?>
            <button class="bg-gray-400 text-white text-sm rounded-full px-6 py-2 font-semibold disabled-btn" disabled>
              Out of Stock
            </button>
          <?php else: ?>
            <a href="../order/order.php?id=<?= $combo['id_menu'] ?>">
              <button class="bg-[#3a2925] text-white text-sm rounded-full px-6 py-2 font-semibold btn-animate">
                + Order
              </button>
            </a>
          <?php endif; ?>
        </div>
      </article>
    <?php endwhile; ?>
  </main>

  <!-- Notes Section -->
  <section class="max-w-6xl mx-auto px-6 mb-12 bg-yellow-50 border border-yellow-300 rounded-lg p-6 shadow-md fade-in" style="animation-delay: 1.1s;">
    <h3 class="font-fredoka text-[#7a4513] text-2xl mb-4">Catatan Penting</h3>
    <ul class="list-disc list-inside text-[#7a4f3a] text-sm leading-relaxed">
      <li>Produk dan harga dapat berubah sewaktu-waktu tanpa pemberitahuan terlebih dahulu.</li>
      <li>Pastikan memilih menu dan jumlah pesanan dengan benar sebelum melakukan pemesanan.</li>
      <li>Jika ada pertanyaan, silakan hubungi kami melalui halaman Contact Us.</li>
      <li>Terima kasih telah memilih Three Beans sebagai teman kopi Anda.</li>
    </ul>
  </section>

  <!-- Footer -->
  <footer class="relative mt-12 fade-in" style="animation-delay: 1.3s;">
    <img src="img/banner.jpg" alt="banner" class="w-full object-cover" height="140" width="1440" />
    <div class="absolute inset-0 bg-black bg-opacity-60 flex flex-col justify-center items-center text-center px-4">
      <div class="max-w-4xl">
        <p class="text-[#ff0000] font-semibold text-4xl mb-1">Kami pastikan</p>
        <p class="text-white font-bold text-4xl mb-2">
          Anda Bisa Menikmati Kopi<br />
          Kapan Saja, Di Mana Saja
        </p>
        <p class="text-black font-bold text-sm mb-4 max-w-md mx-auto">
          Kami menyediakan berbagai macam kopi yang bisa dinikmati kapan saja dan di mana saja. Nikmati kopi terbaik kami dengan mudah dan cepat.
        </p>
        <a href="../menu/index.php">
          <button class="bg-red-600 mt-2 text-white text-[12px] rounded-full px-6 py-2 w-max font-semibold btn-animate">
            Order Now
          </button>
        </a>
      </div>
    </div>
  </footer>

  <!-- Notifikasi Script -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/js/all.min.js" defer></script>
  <script src="../assets/js/notifikasi.js" defer></script>
  <script>
    document.addEventListener("DOMContentLoaded", function () {
      const notif = document.getElementById("notification-data");
      const profileNotif = document.getElementById("notification-profile-data");

      if (notif) {
        showNotification(
          notif.dataset.title,
          notif.dataset.message,
          notif.dataset.type,
          notif.dataset.icon
        );
      }

      if (profileNotif) {
        showNotification(
          profileNotif.dataset.title,
          profileNotif.dataset.message,
          profileNotif.dataset.type,
          profileNotif.dataset.icon,
          profileNotif.dataset.link
        );
      }
    });
  </script>
</body>
</html>