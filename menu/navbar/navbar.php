<!-- <?php
session_start();

$currentFile = basename($_SERVER['PHP_SELF']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Three Beans Navbar</title>
  <link rel="stylesheet" href="style.css" />
</head>
<body>

<header class="topbar">
  <div class="container">
    <?php if (isset($_SESSION['username'])): ?>
      <div class="user-info">
        <img src="img/default-user.png" alt="User Photo" class="user-photo" />
        <span class="username"><?= htmlspecialchars($_SESSION['username']) ?></span>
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
      <li><a href="../about/index.php" class="<?= ($currentFile == 'index.php' && strpos($_SERVER['REQUEST_URI'], '/about/') !== false) ? 'active' : '' ?>">About</a></li>
      <li><a href="../contact/index.php" class="<?= ($currentFile == 'index.php' && strpos($_SERVER['REQUEST_URI'], '/contact/') !== false) ? 'active' : '' ?>">Contact Us</a></li>
    </ul>

    <div class="actions">
      <button class="btn cart-btn">🛒</button>
      <button class="btn order-btn">Order Now</button>
    </div>
  </div>
</nav>

</body>
</html> -->
