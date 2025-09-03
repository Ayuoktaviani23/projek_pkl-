<?php
session_start();
if (!isset($_SESSION['id_user'])) {
    echo "<script>
        alert('Silakan login terlebih dahulu untuk melakukan pemesanan.');
        window.location.href = '../login/index.php';
    </script>";
    exit;
}

include '../koneksi.php';
$id_user = $_SESSION['id_user'];
$id_menu = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id_menu <= 0) {
    echo "ID menu tidak valid.";
    exit;
}

// Lock row untuk mencegah race condition
$result = mysqli_query($koneksi, "SELECT * FROM menu WHERE id_menu = $id_menu FOR UPDATE");
if (!$result || mysqli_num_rows($result) == 0) {
    echo "Menu tidak ditemukan.";
    exit;
}
$menu = mysqli_fetch_assoc($result);

// Cek kategori
$is_snack = false;
$kategori_result = mysqli_query($koneksi, "SELECT kategori FROM menu WHERE id_menu = {$menu['id_menu']}");
if ($kategori_result && mysqli_num_rows($kategori_result) > 0) {
    $kategori = mysqli_fetch_assoc($kategori_result);
    $is_snack = (strtolower($kategori['kategori']) == 'snack');
}

// Jika form disubmit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $qty = isset($_POST['qty']) ? (int)$_POST['qty'] : 1;
    if ($qty < 1) $qty = 1;
    
    // Check stock availability with lock
    $stock_check = mysqli_query($koneksi, "SELECT stok FROM menu WHERE id_menu = $id_menu FOR UPDATE");
    $stock_data = mysqli_fetch_assoc($stock_check);
    $available_stock = $stock_data['stok'];
    
    if ($available_stock < $qty) {
        echo "<script>
            alert('Stok tidak mencukupi. Stok tersedia: $available_stock');
            window.history.back();
        </script>";
        exit;
    }
    
    $jenis = 'normal';
    if (!$is_snack && isset($_POST['jenis'])) {
        $jenis = $_POST['jenis'] == 'ice' ? 'ice' : 'hot';
    }

// Di bagian if (isset($_POST['checkout'])):
if (isset($_POST['checkout'])) {
    // Validasi stok sebelum membuat session
    if ($qty > $available_stock) {
        echo "<script>
            alert('Stok tidak mencukupi. Stok tersedia: $available_stock');
            window.history.back();
        </script>";
        exit;
    }

    // Create temporary session for direct checkout
    $_SESSION['direct_checkout'] = [
        'id_menu' => $id_menu,
        'qty' => $qty,
        'jenis' => $jenis,
        'harga' => $menu['harga'],
        'nama_menu' => $menu['nama_menu'],
        'gambar' => $menu['gambar'],
        'deskripsi' => $menu['deskripsi'],
        'kategori' => $menu['kategori'],
        'stok' => $available_stock
    ];
    
    // Jangan unset session direct_checkout di sini
    header("Location: ../transaksi/index.php");
    exit;


    } else {
        // Add to cart logic (existing code)
        $cek = mysqli_query($koneksi, "SELECT * FROM keranjang WHERE id_user = $id_user AND id_menu = $id_menu AND jenis = '$jenis' FOR UPDATE");
        if (mysqli_num_rows($cek) > 0) {
            $row = mysqli_fetch_assoc($cek);
            $new_qty = $row['qty'] + $qty;
            
            if ($new_qty > $available_stock) {
                echo "<script>
                    alert('Total pesanan melebihi stok yang tersedia. Stok tersedia: $available_stock');
                    window.history.back();
                </script>";
                exit;
            }
            
            $update = mysqli_query($koneksi, "UPDATE keranjang SET qty = $new_qty WHERE id_user = $id_user AND id_menu = $id_menu AND jenis = '$jenis'");
            if (!$update) {
                die("Gagal update keranjang: " . mysqli_error($koneksi));
            }
        } else {
            $harga = $menu['harga'];
            $insert = mysqli_query($koneksi, "INSERT INTO keranjang (id_user, id_menu, qty, harga, jenis) VALUES ($id_user, $id_menu, $qty, $harga, '$jenis')");
            if (!$insert) {
                die("Gagal memasukkan ke keranjang: " . mysqli_error($koneksi));
            }
        }

        header("Location: ../keranjang1/keranjang.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Order - <?= htmlspecialchars($menu['nama_menu']) ?></title>

  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="../navbar/style.css" />
  <?php include '../navbar/navbar.php'; ?>

  <style>
    body {
      font-family: 'Montserrat', sans-serif;
      background-color: #f9f9f9;
      margin: 0;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }
    .btn-order {
      background-color: #3a2925;
      color: white;
      border-radius: 9999px;
      padding: 0.75rem 1.5rem;
      font-weight: 500;
      cursor: pointer;
      transition: all 0.2s ease;
    }
    .btn-order:hover {
      background-color: #5e3a1a;
      transform: scale(1.05);
    }
    .btn-back {
      border: 1px solid #3a2925;
      color: #3a2925;
      padding: 0.5rem 1.2rem;
      border-radius: 9999px;
      font-weight: 600;
      transition: all 0.3s ease;
    }
    .btn-back:hover {
      background-color: #3a2925;
      color: white;
    }
    input[type=number]::-webkit-inner-spin-button,
    input[type=number]::-webkit-outer-spin-button {
      -webkit-appearance: none;
      margin: 0;
    }
    input[type=number] {
      -moz-appearance: textfield;
    }
    .stock-label {
      padding: 4px 8px;
      border-radius: 4px;
      font-weight: 500;
      font-size: 0.875rem;
    }
    .in-stock {
      background-color: #dcfce7;
      color: #166534;
    }
    .out-of-stock {
      background-color: #fee2e2;
      color: #991b1b;
    }
    .low-stock {
      background-color: #fef9c3;
      color: #92400e;
    }
  </style>
</head>

<body>
<div class="text-center text-white font-sans-sherif py-3" style="background-color:#3a2925;">
  <?= htmlspecialchars($menu['nama_menu']) ?>
</div>

<main class="max-w-5xl mx-auto py-10 px-4">
  <button onclick="window.history.back()" class="btn-back mb-6 flex items-center gap-2">
    <i class="fas fa-arrow-left"></i> Kembali
  </button>

  <section class="flex flex-col lg:flex-row gap-10 items-center">
    <img src="../menu/img/<?= htmlspecialchars($menu['gambar']) ?>" alt="<?= htmlspecialchars($menu['nama_menu']) ?>" class="w-[300px] h-[300px] rounded-xl object-cover shadow-lg hover:scale-105 transition" />

    <div class="flex-1">
      <p class="mb-4 text-gray-600 text-justify"><?= htmlspecialchars($menu['deskripsi']) ?></p>
      <p class="text-red-600 font-bold text-xl mb-4">Rp <?= number_format($menu['harga'], 0, ',', '.') ?></p>
      
      <?php
      // Display stock information
      $stock_result = mysqli_query($koneksi, "SELECT stok FROM menu WHERE id_menu = $id_menu");
      $stock_data = mysqli_fetch_assoc($stock_result);
      $stock = $stock_data['stok'];
      
      $stock_class = '';
      $stock_text = '';
      
      if ($stock <= 0) {
          $stock_class = 'out-of-stock';
          $stock_text = 'Stok Habis';
      } elseif ($stock <= 5) {
          $stock_class = 'low-stock';
          $stock_text = 'Stok Terbatas: ' . $stock;
      } else {
          $stock_class = 'in-stock';
          $stock_text = 'Stok Tersedia: ' . $stock;
      }
      ?>
      <div class="mb-4">
        <span class="stock-label <?= $stock_class ?>"><?= $stock_text ?></span>
      </div>

      <form method="POST" class="space-y-5" onsubmit="return validateStock()">
        <div class="flex items-center gap-4">
          <button type="button" onclick="decrement()" class="text-xl px-3">-</button>
          <input type="number" id="qty" name="qty" value="1" min="1" max="<?= $stock ?>" class="w-16 text-center border rounded-full py-1" />
          <button type="button" onclick="increment()" class="text-xl px-3">+</button>
        </div>

        <?php if (!$is_snack): ?>
        <div class="flex items-center gap-4">
          <label for="jenis">Jenis:</label>
          <select name="jenis" id="jenis" class="border rounded-full px-3 py-1">
            <option value="hot">Hot</option>
            <option value="ice">Ice</option>
          </select>
        </div>
        <?php endif; ?>

        <p class="font-semibold text-lg">Subtotal: <span id="total">Rp <?= number_format($menu['harga'], 0, ',', '.') ?></span></p>

        <div class="flex flex-wrap gap-4">
          <button type="submit" name="add_to_cart" class="btn-order flex items-center gap-2" <?= $stock <= 0 ? 'disabled' : '' ?>>
            Masukkan Keranjang <i class="fas fa-shopping-cart"></i>
          </button>
          <button type="submit" name="checkout" class="btn-order bg-green-700 hover:bg-green-800 flex items-center gap-2" <?= $stock <= 0 ? 'disabled' : '' ?>>
            Checkout <i class="fas fa-credit-card"></i>
          </button>
        </div>
      </form>
    </div>
  </section>
</main>

<script>
  const price = <?= $menu['harga'] ?>;
  const qtyInput = document.getElementById('qty');
  const totalDisplay = document.getElementById('total');
  const maxStock = <?= $stock ?>;

  function updateTotal() {
    let qty = parseInt(qtyInput.value);
    if (isNaN(qty) || qty < 1) qty = 1;
    if (qty > maxStock) qty = maxStock;
    qtyInput.value = qty;
    totalDisplay.textContent = "Rp " + (qty * price).toLocaleString('id-ID');
  }

  function increment() {
    let newValue = parseInt(qtyInput.value) + 1;
    if (newValue > maxStock) {
      alert(`Stok tersedia hanya ${maxStock}`);
      newValue = maxStock;
    }
    qtyInput.value = newValue;
    updateTotal();
  }

  function decrement() {
    qtyInput.value = Math.max(1, parseInt(qtyInput.value) - 1);
    updateTotal();
  }

  function validateStock() {
    const qty = parseInt(qtyInput.value);
    if (qty > maxStock) {
      alert(`Stok tidak mencukupi. Stok tersedia: ${maxStock}`);
      return false;
    }
    return true;
  }

  qtyInput.addEventListener('input', updateTotal);
  
  // Disable buttons if stock is 0
  if (maxStock <= 0) {
    document.querySelectorAll('.btn-order').forEach(btn => {
      btn.disabled = true;
      btn.style.opacity = '0.6';
      btn.style.cursor = 'not-allowed';
    });
  }
</script>

</body>
</html>