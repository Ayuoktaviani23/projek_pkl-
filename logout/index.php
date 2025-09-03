<?php
session_start();
session_unset();
session_destroy();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Logout</title>
</head>
<body>
  <script>
    // Hapus keranjang localStorage saat logout
    localStorage.removeItem('cart');
    // Redirect ke halaman home atau login
    window.location.href = '../home/index.php';
  </script>
</body>
</html>
