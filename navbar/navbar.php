<?php
// Mulai sesi jika belum dimulai
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$currentFile = basename($_SERVER['PHP_SELF']);

if (isset($_SESSION['id_user'])) {
    include '../koneksi.php';
    $id_user = $_SESSION['id_user'];

    $query = "SELECT SUM(qty) as total FROM keranjang WHERE id_user = ?";
    $stmt = $koneksi->prepare($query);
    $stmt->bind_param("i", $id_user);
    $stmt->execute();
    $result = $stmt->get_result();
    $total_items = $result->fetch_assoc()['total'] ?? 0;

    $_SESSION['totalcart'] = $total_items;
} else {
    $_SESSION['totalcart'] = 0;
}

$notif = $_SESSION['notif'] ?? null;
if ($notif) {
    $type = $notif['type'];
    $message = $notif['message'];
    unset($_SESSION['notif']);
}

if (isset($_SESSION['id_user'])) {
    $id = $_SESSION['id_user'];
    $query = mysqli_query($koneksi, "SELECT foto_profil FROM users WHERE id_user = '$id'");
    if ($query && mysqli_num_rows($query) > 0) {
        $userData = mysqli_fetch_assoc($query);
        $_SESSION['user_photo'] = $userData['foto_profil'];
    } else {
        $_SESSION['user_photo'] = '';
    }
} else {
    $_SESSION['user_photo'] = '';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Three Beans Navbar</title>
  <link rel="stylesheet" href="style.css" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" />
  <style>
    .logo {
      width: 120px;
      height: 120px;
      flex-shrink: 0;
    }
    .logo img {
      width: 100%;
      height: 100%;
      object-fit: contain;
    }
    .user-photo {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      object-fit: cover;
    }
    .cart-count {
      position: absolute;
      top: -8px;
      right: -8px;
      background-color: #e74c3c;
      color: white;
      border-radius: 50%;
      width: 20px;
      height: 20px;
      font-size: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
    }
  </style>
</head>

<body>
<header class="topbar">
  <div class="container">
    <?php if (isset($_SESSION['username'])): ?>
      <div class="user-info vertical">
        <div class="dropdown">
          <button class="dropdown-toggle">
            <?= htmlspecialchars($_SESSION['username']) ?> ⌄
          </button>
          <div class="dropdown-menu">
            <a href="../user/index.php">Profil</a>
            <a href="../user/order.php">Riwayat Order</a>
            <a href="../logout/index.php">Logout</a>
          </div>
        </div>
        <a href="../user/index.php">
          <?php
            $userPhotoFilename = $_SESSION['user_photo'] ?? '';
            $userPhotoPath = "../user/uploads/" . $userPhotoFilename;
            $defaultPhoto = "../user/uploads/default.jpg";
            $photoToShow = (!empty($userPhotoFilename) && file_exists($userPhotoPath))
                ? $userPhotoPath
                : $defaultPhoto;
          ?>
          <img src="<?= htmlspecialchars($photoToShow) ?>" alt="User Photo" class="user-photo" />
        </a>
      </div>
    <?php else: ?>
      <a href="../login/index.php" class="btn login-btn">Login</a>
    <?php endif; ?>
  </div>
</header>

<nav class="navbar">
  <div class="container">
    <div class="logo">
      <img src="img/logonya.png" alt="Three Beans Logo" />
    </div>
    <ul class="nav-links">
      <li><a href="../home/index.php" class="<?= ($currentFile == 'index.php' && strpos($_SERVER['REQUEST_URI'], '/home/') !== false) ? 'active' : '' ?>">Home</a></li>
      <li><a href="../menu/index.php" class="<?= ($currentFile == 'index.php' && strpos($_SERVER['REQUEST_URI'], '/menu/') !== false) ? 'active' : '' ?>">Menu</a></li>
      <li><a href="../about/index.php" class="<?= ($currentFile == 'index.php' && strpos($_SERVER['REQUEST_URI'], '/about/') !== false) ? 'active' : '' ?>">Tentang</a></li>
      <li><a href="../contact/index.php" class="<?= ($currentFile == 'index.php' && strpos($_SERVER['REQUEST_URI'], '/contact/') !== false) ? 'active' : '' ?>">Kontak</a></li>
    </ul>

    <div class="actions flex items-center space-x-4">
      <a href="../keranjang1/keranjang.php" class="btn cart-btn relative">
        <i class="fas fa-shopping-cart"></i>
        <span id="cart-count" class="cart-count"><?= $_SESSION['totalcart'] ?></span>
      </a>
      <a href="../menu/index.php" class="btn order-btn">Order Sekarang</a>
    </div>
  </div>
</nav>

<script>
  function updateCartCount() {
    fetch('../keranjang1/get_cart_count.php')
      .then(response => response.json())
      .then(data => {
        const cartCount = document.getElementById('cart-count');
        if (cartCount) {
          cartCount.textContent = data.count;
        }
      })
      .catch(error => console.error('Error:', error));
  }

  document.addEventListener('DOMContentLoaded', function() {
    updateCartCount();
    setInterval(updateCartCount, 30000);
  });
</script>

<?php if (!empty($notif)): ?>
<div id="notification" class="fixed inset-0 flex items-center justify-center z-50 backdrop-blur-sm">
  <div class="notification-box p-8 rounded-lg shadow-lg max-w-lg w-full mx-4
      <?= $type === 'success' ? 'bg-green-600 text-white' : 'bg-red-600 text-white' ?>
      " style="font-size: 1.25rem; position: relative; animation: popIn 0.4s ease forwards;">
    <i class="fas fa-info-circle mr-3" style="font-size: 1.8rem;"></i>
    <span><?= htmlspecialchars($message) ?></span>
    <button id="closeNotification" aria-label="Tutup Notifikasi"
      style="position: absolute; top: 12px; right: 12px; background: transparent; border: none; font-size: 1.8rem; color: white; cursor: pointer;">&times;</button>
  </div>
</div>

<style>
  @keyframes popIn {
    0% { transform: scale(0.5); opacity: 0; }
    100% { transform: scale(1); opacity: 1; }
  }
</style>

<script>
  document.addEventListener('DOMContentLoaded', () => {
    const notification = document.getElementById('notification');
    const closeBtn = document.getElementById('closeNotification');

    if (notification) {
      setTimeout(() => {
        notification.style.transition = 'opacity 0.5s ease';
        notification.style.opacity = '0';
        setTimeout(() => notification.remove(), 500);
      }, 6000);

      closeBtn.addEventListener('click', () => {
        notification.style.transition = 'opacity 0.5s ease';
        notification.style.opacity = '0';
        setTimeout(() => notification.remove(), 500);
      });
    }
  });
</script>
<?php endif; ?>
</body>
</html>
