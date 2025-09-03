<?php
session_start();
include '../koneksi.php';

if (!isset($_SESSION['id_user'])) {
    header("Location: ../login/index.php");
    exit;
}
$id_user = $_SESSION['id_user'];

// Handle tombol kembali
if (isset($_GET['cancel'])) {
    unset($_SESSION['direct_checkout']);
    header("Location: ../menu/index.php");
    exit;
}

if (isset($_SESSION['direct_checkout'])) {
    $required_fields = ['id_menu', 'qty', 'harga', 'nama_menu'];
    foreach ($required_fields as $field) {
        if (!isset($_SESSION['direct_checkout'][$field])) {
            unset($_SESSION['direct_checkout']);
            $_SESSION['error'] = "Data pemesanan tidak valid";
            header("Location: ../menu/index.php");
            exit;
        }
    }
}

// mengambil opsi metode pembayaran
$metode_pembayaran = [];
$query = $koneksi->query("SHOW COLUMNS FROM transaksi LIKE 'metode_pembayaran'");
$row = $query->fetch_assoc();
preg_match("/enum\(\'(.*)\'\)/", $row['Type'], $matches);
$metode_pembayaran = explode("','", $matches[1]);

// Opsi layanan
$layanan = [
    'Delivery' => 'Pengantaran',
    'Take Away' => 'Ambil di Tempat'
];

// default service
$service = 'Delivery';

// data dari $direct_checkout
$direct_checkout = $_SESSION['direct_checkout'] ?? null;

// Siapkan items dan total harga
$items = [];
$total_harga = 0;
$subtotal = 0;
$delivery_fee = 3000; // Biaya pengiriman default

// Di bagian handle direct checkout:
if (isset($_SESSION['direct_checkout'])) {
    $direct_checkout = $_SESSION['direct_checkout'];
    
    // Validasi data
    if (!isset($direct_checkout['id_menu']) || !isset($direct_checkout['qty']) || !isset($direct_checkout['harga'])) {
        unset($_SESSION['direct_checkout']);
        $_SESSION['error'] = "Data pemesanan tidak valid";
        header("Location: ../menu/index.php");
        exit;
    }

    // Cek stok lagi
    $stmt_stock = $koneksi->prepare("SELECT stok FROM menu WHERE id_menu = ? FOR UPDATE");
    $stmt_stock->bind_param("i", $direct_checkout['id_menu']);
    $stmt_stock->execute();
    $result_stock = $stmt_stock->get_result();
    $current_stock = $result_stock->fetch_assoc()['stok'];
    
    if ($current_stock < $direct_checkout['qty']) {
        unset($_SESSION['direct_checkout']);
        $_SESSION['error'] = "Stok tidak mencukupi. Stok tersedia: $current_stock";
        header("Location: ../menu/index.php");
        exit;
    }
    
    // Ambil detail menu
    $stmt_menu = $koneksi->prepare("SELECT nama_menu, gambar, deskripsi, kategori FROM menu WHERE id_menu = ?");
    $stmt_menu->bind_param("i", $direct_checkout['id_menu']);
    $stmt_menu->execute();
    $result_menu = $stmt_menu->get_result();
    
    if ($result_menu->num_rows === 0) {
        unset($_SESSION['direct_checkout']);
        $_SESSION['error'] = "Menu tidak ditemukan";
        header("Location: ../menu/index.php");
        exit;
    }
    
    $menu_data = $result_menu->fetch_assoc();
    
    $items[] = [
        'id_menu' => (int)$direct_checkout['id_menu'],
        'qty' => (int)$direct_checkout['qty'],
        'harga' => (int)$direct_checkout['harga'],
        'jenis' => $direct_checkout['jenis'] ?? 'normal',
        'nama_menu' => $menu_data['nama_menu'],
        'gambar' => $menu_data['gambar'],
        'deskripsi' => $menu_data['deskripsi'],
        'kategori' => $menu_data['kategori']
    ];
    
    $subtotal = (int)$direct_checkout['qty'] * (int)$direct_checkout['harga'];
    $total_harga = $subtotal;
    
} else {
    // Jika dari keranjang, ambil item yang dipilih lewat URL ?selected=1,2,3
    $selected_ids = isset($_GET['selected']) ? explode(',', $_GET['selected']) : [];
    if (!empty($selected_ids)) {
        $selected_ids = array_map('intval', $selected_ids);
        $placeholders = implode(',', array_fill(0, count($selected_ids), '?'));

        $stmt = $koneksi->prepare("SELECT k.id, k.id_menu, k.qty, k.harga, k.jenis, m.nama_menu, m.gambar, m.deskripsi, m.kategori 
                                 FROM keranjang k 
                                 JOIN menu m ON k.id_menu = m.id_menu 
                                 WHERE k.id_user = ? AND k.id IN ($placeholders)");

        $types = str_repeat('i', count($selected_ids) + 1);
        $params = array_merge([$id_user], $selected_ids);

        // Bind parameters using call_user_func_array
        $bind_names[] = $types;
        for ($i=0; $i<count($params);$i++) {
            $bind_name = 'bind' . $i;
            $$bind_name = $params[$i];
            $bind_names[] = &$$bind_name;
        }
        
        call_user_func_array(array($stmt, 'bind_param'), $bind_names);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $items = $result->fetch_all(MYSQLI_ASSOC);
            foreach ($items as &$item) {
                $item['id_keranjang'] = (int)$item['id'];
                $item['id_menu'] = (int)$item['id_menu'];
                $item['qty'] = (int)$item['qty'];
                $item['harga'] = (int)$item['harga'];
                $subtotal += $item['qty'] * $item['harga'];
            }
            unset($item);
            $total_harga = $subtotal;
        }
    }
}

// Ambil daftar meja yang tersedia (hanya yang bukan M dan sesuai outlet)
$available_tables = [];
$table_query = $koneksi->query("
    SELECT id_meja, nomor_meja, kapasitas, nama_outlet 
    FROM meja 
    WHERE status = 'tersedia' AND nomor_meja NOT LIKE 'M%'
");

if ($table_query) {
    $available_tables = $table_query->fetch_all(MYSQLI_ASSOC);
}

// Proses saat form disubmit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validasi input
    $errors = [];
    $service = $_POST['service'] ?? '';
    $metode_pembayaran_post = $_POST['metode'] ?? '';
    $nama_outlet = $_POST['outlet'] ?? '';
    $no_telepon = $_POST['phone'] ?? '';
    $alamat = $_POST['alamat'] ?? '';
    $catatan = $_POST['catatan'] ?? '';
    $id_meja = $_POST['id_meja'] ?? null;
    
    if (empty($service)) {
        $errors[] = "Layanan harus dipilih";
    }
    if (empty($metode_pembayaran_post)) {
        $errors[] = "Metode pembayaran harus dipilih";
    }
    if (empty($nama_outlet)) {
        $errors[] = "Outlet harus dipilih";
    }
    if (empty($no_telepon)) {
        $errors[] = "Nomor telepon harus diisi";
    }
    if ($service === 'Delivery' && empty($alamat)) {
        $errors[] = "Alamat harus diisi untuk layanan pengantaran";
    }

    if ($metode_pembayaran_post !== 'Tunai' && empty($_FILES['bukti_pembayaran']['name'])) {
        $errors[] = "Bukti pembayaran harus diupload";
    }
    
    if (empty($errors)) {
        // Mulai transaksi database
        $koneksi->begin_transaction();
        
        try {
            // 1. Update data user (alamat dan nomor telepon)
            $update_user = $koneksi->prepare("UPDATE users SET 
                                            no_telepon = ?, 
                                            alamat_pelanggan = ?, 
                                            updated_at = NOW() 
                                            WHERE id_user = ?");
            $update_user->bind_param("ssi", $no_telepon, $alamat, $id_user);
            $update_user->execute();
            $update_user->close();
            
            // 2. Hitung biaya pengiriman
            $delivery_fee_post = ($service === 'Delivery') ? 3000 : 0;
            $total_harga_post = $total_harga + $delivery_fee_post;
            
            // 3. Insert data pembelian (dengan catatan dan id_meja jika Take Away)
            $metode_pengambilan = ($service === 'Delivery') ? 'antar' : 'ambil di tempat';
            
            $stmt = $koneksi->prepare("INSERT INTO pembelian (id_user, tgl_pembelian, total_harga, nama_outlet, metode_pengambilan, catatan, id_meja) 
                                      VALUES (?, NOW(), ?, ?, ?, ?, ?)");
            $id_meja_param = ($service === 'Take Away' && !empty($id_meja)) ? $id_meja : null;
            $stmt->bind_param("iisssi", $id_user, $total_harga_post, $nama_outlet, $metode_pengambilan, $catatan, $id_meja_param);
            $stmt->execute();
            $id_pembelian = $stmt->insert_id;
            $stmt->close();
            
            // 4. Jika Take Away dan meja dipilih, update status meja
            if ($service === 'Take Away' && !empty($id_meja)) {
                $update_table = $koneksi->prepare("UPDATE meja SET status = 'digunakan' WHERE id_meja = ?");
                $update_table->bind_param("i", $id_meja);
                $update_table->execute();
                $update_table->close();
            }
            
            // 5. Insert data transaksi
            $bukti_pembayaran = null;
            $status_pembayaran = 'belum lunas';

            
            // Handle file upload untuk non-tunai
            if ($metode_pembayaran_post !== 'Tunai' && isset($_FILES['bukti_pembayaran'])) {
                $uploadDir = '../uploads/payments/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                
                $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'application/pdf'];
                $fileType = $_FILES['bukti_pembayaran']['type'];
                
                if (in_array($fileType, $allowedTypes)) {
                    $fileName = uniqid() . '_' . basename($_FILES['bukti_pembayaran']['name']);
                    $targetPath = $uploadDir . $fileName;
                    
                    if (move_uploaded_file($_FILES['bukti_pembayaran']['tmp_name'], $targetPath)) {
                        $bukti_pembayaran = $fileName;
                    }
                }
            }
            
            $status_pesanan = 'pesanan di proses';
            $stmt2 = $koneksi->prepare("INSERT INTO transaksi (id_pembelian, metode_pembayaran, bukti_pembayaran, status_pembayaran, status_pesanan) 
                                        VALUES (?, ?, ?, ?, ?)");
            $stmt2->bind_param("issss", $id_pembelian, $metode_pembayaran_post, $bukti_pembayaran, $status_pembayaran, $status_pesanan);
            $stmt2->execute();
            $id_transaksi = $stmt2->insert_id;
            $stmt2->close();
            
            // 6. Insert detail pembelian dan update stok
            foreach ($items as $item) {
                // Cek stok tersedia
                $check_stmt = $koneksi->prepare("SELECT stok FROM menu WHERE id_menu = ? FOR UPDATE");
                $check_stmt->bind_param("i", $item['id_menu']);
                $check_stmt->execute();
                $result = $check_stmt->get_result();
                $menu = $result->fetch_assoc();
                $check_stmt->close();
                
                if (!$menu || $menu['stok'] < $item['qty']) {
                    throw new Exception("Stok tidak mencukupi untuk menu: " . $item['nama_menu']);
                }
                
                $subtotal_item = $item['qty'] * $item['harga'];
                
                // Insert detail pembelian
                $detail_stmt = $koneksi->prepare("INSERT INTO detail_pembelian (id_pembelian, id_menu, harga_satuan, kuantitas, subtotal) 
                                                VALUES (?, ?, ?, ?, ?)");
                $detail_stmt->bind_param("iiiii", $id_pembelian, $item['id_menu'], $item['harga'], $item['qty'], $subtotal_item);
                $detail_stmt->execute();
                $detail_stmt->close();
                
                // Update stok menu
                $update_stmt = $koneksi->prepare("UPDATE menu SET stok = stok - ? WHERE id_menu = ?");
                $update_stmt->bind_param("ii", $item['qty'], $item['id_menu']);
                $update_stmt->execute();
                $update_stmt->close();
            }
            
            // 7. Hapus item dari keranjang jika bukan direct checkout
            if (!$direct_checkout && !empty($selected_ids)) {
                $placeholders = implode(',', array_fill(0, count($selected_ids), '?'));
                $types = str_repeat('i', count($selected_ids) + 1);
                $params = array_merge([$id_user], $selected_ids);
                
                // Bind parameters using call_user_func_array
                $bind_names = [];
                $bind_names[] = $types;
                for ($i=0; $i<count($params);$i++) {
                    $bind_name = 'bind' . $i;
                    $$bind_name = $params[$i];
                    $bind_names[] = &$$bind_name;
                }
                
                $delete_stmt = $koneksi->prepare("DELETE FROM keranjang WHERE id_user = ? AND id IN ($placeholders)");
                call_user_func_array(array($delete_stmt, 'bind_param'), $bind_names);
                $delete_stmt->execute();
                $delete_stmt->close();
            }
            
            // Commit transaksi
            $koneksi->commit();
            
            // Update jumlah keranjang di session
            $stmt_cart = $koneksi->prepare("SELECT SUM(qty) as total FROM keranjang WHERE id_user = ?");
            $stmt_cart->bind_param("i", $id_user);
            $stmt_cart->execute();
            $result = $stmt_cart->get_result();
            $_SESSION['cart_count'] = $result->fetch_assoc()['total'] ?? 0;
            $stmt_cart->close();
            
            // Redirect ke halaman konfirmasi
            $_SESSION['success'] = "Pembayaran berhasil diproses!";
            unset($_SESSION['direct_checkout']); // Bersihkan direct checkout setelah berhasil
            header("Location: pesanankonfirmasi.php?id_pembelian=$id_pembelian&id_transaksi=$id_transaksi");
            exit;
            
        } catch (Exception $e) {
            $koneksi->rollback();
            $_SESSION['error'] = "Terjadi kesalahan: " . $e->getMessage();
            header("Location: index.php");
            exit;
        }
    } else {
        $_SESSION['error'] = implode("<br>", $errors);
        header("Location: index.php");
        exit;
    }
}

// Ambil data user untuk ditampilkan di form
$user_stmt = $koneksi->prepare("SELECT username, no_telepon, alamat_pelanggan, nama_pelanggan FROM users WHERE id_user = ?");
$user_stmt->bind_param("i", $id_user);
$user_stmt->execute();
$user_data = $user_stmt->get_result()->fetch_assoc();

// Ambil opsi outlet dari enum pembelian.nama_outlet
$outlet_stmt = $koneksi->query("SHOW COLUMNS FROM pembelian LIKE 'nama_outlet'");
$outlet_type = $outlet_stmt->fetch_assoc()['Type'];
preg_match("/enum\(\'(.*)\'\)/", $outlet_type, $matches);
$outlets = explode("','", $matches[1]);
$outlet_options = [];
foreach ($outlets as $outlet) {
    $outlet_options[] = ['nama_outlet' => $outlet];
}

// Payment method details
$payment_details = [
    'QRIS' => [
        'type' => 'image',
        'content' => 'img/7JTN.png',
        'instructions' => 'Scan QR code di atas untuk melakukan pembayaran'
    ],
    'Dana' => [
        'type' => 'text',
        'content' => '081234567890 (Three Beans Coffee)',
        'instructions' => 'Transfer ke nomor DANA di atas'
    ],
    'Bank' => [
        'type' => 'text',
        'content' => 'BCA 1234567890 a.n Three Beans Coffee',
        'instructions' => 'Transfer ke rekening bank di atas'
    ],
    'Tunai' => [
        'type' => 'warning',
        'content' => 'Siapkan uang tunai sebesar',
        'instructions' => 'Anda akan membayar saat ' . ($service === 'Delivery' ? 'pesanan diterima' : 'mengambil pesanan')
    ]
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta content="width=device-width, initial-scale=1" name="viewport"/>
  <title>Transaksi</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet"/>
   <style>
    body {
      font-family: 'Arial', sans-serif;
      background-color: #f8f5f2;
    }
    .table-container {
      overflow-x: auto;
      border-radius: 0.5rem;
      box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    }
    .table {
      width: 100%;
      border-collapse: separate;
      border-spacing: 0;
    }
    .table th {
      background-color: #3a2925;
      color: white;
      padding: 1rem;
      text-align: left;
      font-weight: 600;
    }
    .table td {
      padding: 1.25rem 1rem;
      border-bottom: 1px solid #e5e7eb;
      vertical-align: middle;
    }
    .table tr:last-child td {
      border-bottom: none;
    }
    .table tr:hover {
      background-color: #f9fafb;
    }
    .tab-button {
      position: relative;
      color: #6b7280;
      font-weight: 500;
      padding: 0.75rem 1.5rem;
      transition: all 0.2s ease;
    }
    .tab-button:hover {
      color: #3a2925;
    }
    .tab-button.active {
      color: #3a2927;
      font-weight: 600;
    }
    .tab-button.active::after {
      content: '';
      position: absolute;
      bottom: -1px;
      left: 0;
      right: 0;
      height: 3px;
      background-color: #3a2927;
      border-radius: 3px 3px 0 0;
    }
    .input-field {
      border: 1px solid #d1d5db;
      border-radius: 0.5rem;
      padding: 0.75rem;
      width: 100%;
      transition: all 0.2s;
      font-size: 1rem;
    }
    .input-field:focus {
      outline: none;
      border-color: #3a2925;
      box-shadow: 0 0 0 2px rgba(58, 41, 37, 0.1);
    }
    .select-field {
      appearance: none;
      background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3e%3c/svg%3e");
      background-position: right 0.75rem center;
      background-repeat: no-repeat;
      background-size: 1.5em 1.5em;
      padding-right: 2.5rem;
    }
    .textarea-field {
      min-height: 120px;
      resize: vertical;
    }
    .badge {
      display: inline-block;
      padding: 0.25rem 0.5rem;
      border-radius: 0.25rem;
      font-size: 0.75rem;
      font-weight: 500;
      background-color: #f3f4f6;
      color: #4b5563;
    }
    .payment-details {
      background-color: rgba(255, 255, 255, 0.9);
      border-radius: 0.5rem;
      padding: 1.5rem;
      margin-bottom: 1rem;
      text-align: center;
      border: 1px solid #e5e7eb;
    }
    .payment-details img {
      max-width: 200px;
      margin: 0 auto;
      display: block;
    }
    .warning-box {
      background-color: rgba(255, 243, 205, 0.9);
      border-left: 4px solid #ffc107;
      color: #856404;
      padding: 1.5rem;
      border-radius: 0.5rem;
      margin-bottom: 1rem;
    }
    .table-selection {
      display: none;
      margin-top: 1rem;
      padding: 1.5rem;
      background-color: white;
      border-radius: 0.5rem;
      border: 1px solid #e5e7eb;
    }
    .table-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
      gap: 1rem;
      margin-top: 1rem;
    }
    .table-option {
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      padding: 1rem;
      border: 2px solid #e5e7eb;
      border-radius: 0.75rem;
      cursor: pointer;
      transition: all 0.2s ease;
      background-color: white;
      position: relative;
      overflow: hidden;
    }
    .table-option:hover {
      border-color: #d1d5db;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
      transform: translateY(-2px);
    }
    .table-option.selected {
      border-color: #3a2925;
      background-color: #f5f0eb;
      box-shadow: 0 4px 12px rgba(58, 41, 37, 0.15);
    }
    .table-option.selected::after {
      content: '\f00c';
      font-family: 'Font Awesome 6 Free';
      font-weight: 900;
      position: absolute;
      top: 8px;
      right: 8px;
      color: #3a2925;
      font-size: 0.8rem;
    }
    .table-option.disabled {
      opacity: 0.5;
      cursor: not-allowed;
      background-color: #f3f4f6;
      pointer-events: none;
    }
    .table-number {
      font-weight: 700;
      margin-bottom: 0.25rem;
      color: #3a2925;
      font-size: 1.1rem;
    }
    .table-capacity {
      font-size: 0.8rem;
      color: #6b7280;
      background-color: #f3f4f6;
      padding: 0.25rem 0.5rem;
      border-radius: 1rem;
    }
    .no-table-option {
      display: flex;
      align-items: center;
      gap: 0.75rem;
      padding: 1rem;
      cursor: pointer;
      border-radius: 0.75rem;
      transition: all 0.2s ease;
      background-color: white;
      border: 2px solid #e5e7eb;
      margin-bottom: 1.5rem;
    }
    .no-table-option:hover {
      background-color: #f9fafb;
      border-color: #d1d5db;
    }
    .no-table-option.selected {
      background-color: #f5f0eb;
      border-color: #3a2925;
    }
    .radio-input {
      appearance: none;
      width: 1.25rem;
      height: 1.25rem;
      border: 2px solid #d1d5db;
      border-radius: 50%;
      margin-right: 0.5rem;
      position: relative;
      cursor: pointer;
      flex-shrink: 0;
    }
    .radio-input:checked {
      border-color: #3a2925;
    }
    .radio-input:checked::after {
      content: '';
      position: absolute;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      width: 0.75rem;
      height: 0.75rem;
      background-color: #3a2925;
      border-radius: 50%;
    }
    .section-title {
      font-size: 1.125rem;
      font-weight: 600;
      color: #3a2925;
      margin-bottom: 1rem;
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }
    .section-title i {
      color: #6b7280;
    }
    .table-status {
      position: absolute;
      top: 0;
      right: 0;
      background-color: #3a2925;
      color: white;
      font-size: 0.6rem;
      padding: 0.2rem 0.4rem;
      border-bottom-left-radius: 0.5rem;
    }
    .table-selection-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 1rem;
    }
    .table-selection-title {
      font-weight: 600;
      color: #3a2925;
    }
    .table-legend {
      display: flex;
      gap: 1rem;
      font-size: 0.8rem;
    }
    .legend-item {
      display: flex;
      align-items: center;
      gap: 0.3rem;
    }
    .legend-color {
      width: 12px;
      height: 12px;
      border-radius: 2px;
    }
    .available {
      background-color: #3a2925;
    }
    .unavailable {
      background-color: #e5e7eb;
    }
    .loading-tables {
      display: flex;
      justify-content: center;
      align-items: center;
      padding: 1rem;
      color: #6b7280;
    }
    .loading-tables i {
      margin-right: 0.5rem;
      animation: spin 1s linear infinite;
    }
    @keyframes spin {
      0% { transform: rotate(0deg); }
      100% { transform: rotate(360deg); }
    }
  </style>
</head>
<body class="bg-gray-50">
  <div class="max-w-4xl mx-auto px-4 py-8">
    <!-- Header -->
    <header class="bg-white rounded-xl shadow-sm p-6 mb-6">
      <div class="flex justify-between items-center">
        <h1 class="text-2xl font-bold text-[#3a2927]">TRANSAKSI</h1>
        <a href="?cancel=true" class="text-gray-700 hover:text-[#3a2927] flex items-center gap-2 transition-colors">
          <i class="fas fa-arrow-left"></i> Kembali
        </a>
      </div>
    </header>

    <?php if (isset($_SESSION['error'])): ?>
      <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded-lg">
        <div class="flex justify-between items-center">
          <p><?= htmlspecialchars($_SESSION['error']) ?></p>
          <button onclick="this.parentElement.parentElement.remove()" class="text-red-700">
            <i class="fas fa-times"></i>
          </button>
        </div>
      </div>
      <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <!-- Main Content -->
    <main class="bg-white rounded-xl shadow-sm p-6">
      <?php if (empty($items)): ?>
        <div class="text-center py-12">
          <i class="fas fa-shopping-cart text-4xl text-gray-300 mb-4"></i>
          <p class="text-gray-500">Keranjang Anda kosong</p>
          <a href="../menu/index.php" class="mt-4 inline-block bg-[#3a2927] text-white px-6 py-2 rounded-lg hover:bg-[#4a2f2f] transition-colors">
            Belanja Sekarang
          </a>
        </div>
      <?php else: ?>
        <!-- Delivery/Pickup Tabs -->
        <div class="flex justify-center border-b border-gray-200 mb-8">
          <div class="flex space-x-1">
            <button type="button" class="tab-button active" id="deliveryBtn">
              <i class="fas fa-truck mr-2"></i>Pengantaran
            </button>
            <button type="button" class="tab-button" id="pickupBtn">
              <i class="fas fa-store mr-2"></i>Ambil di Tempat
            </button>
          </div>
        </div>

        <form id="transaksiForm" method="POST" action="" enctype="multipart/form-data" class="space-y-6">
          <!-- Hidden fields for selected items -->
          <?php if (!$direct_checkout): ?>
            <?php foreach ($selected_ids as $id): ?>
              <input type="hidden" name="selected_items[]" value="<?= $id ?>">
            <?php endforeach; ?>
          <?php endif; ?>

          <!-- User Info -->
          <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
            <label class="md:col-span-3 font-semibold pt-3" for="nama">Nama Lengkap</label>
            <input class="md:col-span-9 input-field bg-gray-50" 
                   id="nama" name="nama" readonly
                   value="<?= htmlspecialchars($user_data['nama_pelanggan'] ?? '') ?>">
            
            <label class="md:col-span-3 font-semibold pt-3" for="outlet">Pilih Outlet</label>
            <select class="md:col-span-9 input-field select-field" id="outlet" name="outlet" required>
              <option disabled selected value="">-- Pilih Outlet --</option>
              <?php foreach ($outlet_options as $outlet): ?>
                <option value="<?= htmlspecialchars($outlet['nama_outlet']) ?>">
                  <?= htmlspecialchars($outlet['nama_outlet']) ?>
                </option>
              <?php endforeach; ?>
            </select>
            
            <label class="md:col-span-3 font-semibold pt-3" for="phone">Nomor Telepon</label>
            <input class="md:col-span-9 input-field" 
                   id="phone" name="phone" required
                   value="<?= htmlspecialchars($user_data['no_telepon'] ?? '') ?>"
                   pattern="[0-9]{10,13}" title="Masukkan nomor telepon yang valid">
            
            <div id="addressSection" class="md:col-span-12">
              <label class="block font-semibold mb-2" for="alamat" id="alamatLabel">
                Alamat Lengkap
              </label>
              <textarea class="input-field textarea-field" 
                        id="alamat" name="alamat" rows="4" required
                        placeholder="Masukkan alamat lengkap termasuk nomor rumah, RT/RW, dan kode pos"><?= htmlspecialchars($user_data['alamat_pelanggan'] ?? '') ?></textarea>
            </div>
          </div>

          <!-- Table Selection (only for Take Away) -->
          <div id="tableSelectionSection" class="table-selection">
            <div class="table-selection-header">
              <div class="section-title">
                <i class="fas fa-chair"></i>
                <span>Pilihan Meja</span>
              </div>
              <div class="table-legend">
                <div class="legend-item">
                  <div class="legend-color available"></div>
                  <span>Tersedia</span>
                </div>
                <div class="legend-item">
                  <div class="legend-color unavailable"></div>
                  <span>Tidak Tersedia</span>
                </div>
              </div>
            </div>
            
            <p class="text-gray-600 mb-4">Silakan pilih outlet terlebih dahulu untuk melihat meja yang tersedia:</p>
            
            <div class="no-table-option" onclick="selectNoTable()">
              <input type="radio" id="noTable" name="tableOption" class="radio-input" value="none" checked>
              <label for="noTable">Ambil di Kasir (Tidak memilih meja)</label>
            </div>
            
            <div id="tablesLoading" class="loading-tables hidden">
              <i class="fas fa-spinner"></i>
              <span>Memuat meja yang tersedia...</span>
            </div>
            
            <div id="tablesContainer" class="table-grid">
              <!-- Tables will be loaded here dynamically -->
            </div>
            
            <input type="hidden" id="id_meja" name="id_meja" value="">
          </div>

          <!-- Items Table -->
          <div class="table-container mb-8 border border-gray-200 rounded-xl overflow-hidden">
            <table class="table">
              <thead>
                <tr>
                  <th class="w-12">No</th>
                  <th>Produk</th>
                  <th class="w-32">Harga</th>
                  <th class="w-24">Jumlah</th>
                  <th class="w-40">Subtotal</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($items as $index => $item): ?>
                <tr>
                  <td class="text-gray-500"><?= $index + 1 ?></td>
                  <td>
                    <div class="flex items-center space-x-4">
                      <img src="../menu/img/<?= htmlspecialchars($item['gambar']) ?>" 
                           alt="<?= htmlspecialchars($item['nama_menu']) ?>" 
                           class="w-16 h-16 rounded-lg object-cover border border-gray-200"
                           onerror="this.src='../menu/img/default.jpg'">
                      <div>
                        <p class="font-semibold text-gray-800"><?= htmlspecialchars($item['nama_menu']) ?></p>
                        <?php if (isset($item['jenis']) && $item['jenis'] !== 'normal'): ?>
                          <span class="badge"><?= ucfirst($item['jenis']) ?></span>
                        <?php endif; ?>
                      </div>
                    </div>
                  </td>
                  <td class="text-gray-700">Rp <?= number_format($item['harga'], 0, ',', '.') ?></td>
                  <td class="text-gray-700"><?= $item['qty'] ?></td>
                  <td class="font-semibold text-gray-900">Rp <?= number_format($item['qty'] * $item['harga'], 0, ',', '.') ?></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>

          <!-- Order Notes Section -->
          <div class="grid grid-cols-1 md:grid-cols-12 gap-4 mb-6">
            <label class="md:col-span-3 font-semibold pt-3" for="catatan">Catatan Pesanan</label>
            <div class="md:col-span-9">
              <textarea class="input-field textarea-field" 
                        id="catatan" name="catatan" rows="3"
                        placeholder="Contoh: Kurangi gula, tambah es, dll."><?= htmlspecialchars($_POST['catatan'] ?? '') ?></textarea>
              <p class="text-sm text-gray-500 mt-1">Berikan instruksi khusus untuk pesanan Anda (opsional)</p>
            </div>
          </div>

          <!-- Payment and Service Options -->
          <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
            <label class="md:col-span-3 font-semibold pt-3" for="metode">Metode Pembayaran</label>
            <select class="md:col-span-9 input-field select-field" id="metode" name="metode" required>
              <option disabled selected value="">-- Pilih Metode Pembayaran --</option>
              <?php foreach ($metode_pembayaran as $metode): ?>
                <option value="<?= htmlspecialchars($metode) ?>">
                  <?php 
                    switch($metode) {
                      case 'Tunai': echo 'Tunai'; break;
                      case 'Dana': echo 'DANA'; break;
                      case 'QRIS': echo 'QRIS'; break;
                      case 'Bank': echo 'Transfer Bank'; break;
                      default: echo htmlspecialchars($metode);
                    }
                  ?>
                </option>
              <?php endforeach; ?>
            </select>
            
            <label class="md:col-span-3 font-semibold pt-3" for="service">Layanan</label>
            <select class="md:col-span-9 input-field select-field" id="service" name="service" required>
              <?php foreach ($layanan as $value => $label): ?>
                <option value="<?= htmlspecialchars($value) ?>"><?= htmlspecialchars($label) ?></option>
              <?php endforeach; ?>
            </select>
            
            <label class="md:col-span-3 font-semibold pt-3" for="ongkir">Biaya Pengiriman</label>
            <input class="md:col-span-9 input-field bg-gray-50" 
                   id="ongkir" name="ongkir" readonly value="Rp 3.000">
          </div>

          <!-- Payment Details Section -->
          <div id="paymentDetailsSection" class="hidden">
            <div class="border-t border-gray-200 pt-6 mt-6 mb-6">
              <h3 class="text-lg font-semibold text-gray-800 mb-4">Detail Pembayaran</h3>
              
              <div id="qrisDetails" class="payment-details hidden">
                <img src="<?= $payment_details['QRIS']['content'] ?>" alt="QR Code Pembayaran">
                <p class="mt-2 text-sm text-gray-600"><?= $payment_details['QRIS']['instructions'] ?></p>
              </div>
              
              <div id="danaDetails" class="payment-details hidden">
                <p class="text-lg font-bold text-gray-800"><?= $payment_details['Dana']['content'] ?></p>
                <p class="mt-2 text-sm text-gray-600"><?= $payment_details['Dana']['instructions'] ?></p>
              </div>
              
              <div id="bankDetails" class="payment-details hidden">
                <p class="text-lg font-bold text-gray-800"><?= $payment_details['Bank']['content'] ?></p>
                <p class="mt-2 text-sm text-gray-600"><?= $payment_details['Bank']['instructions'] ?></p>
              </div>
              
              <div id="tunaiDetails" class="warning-box hidden">
                <p class="font-bold"><?= $payment_details['Tunai']['content'] ?></p>
                <p class="font-bold text-xl">Rp <span id="tunaiAmount">0</span></p>
                <p class="mt-2 text-sm"><?= $payment_details['Tunai']['instructions'] ?></p>
              </div>
              
              <!-- Form fields untuk pembayaran non-tunai -->
              <div id="nonTunaiFields" class="hidden mt-4">
                <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                  <label class="md:col-span-3 font-semibold pt-3" for="bukti_pembayaran">Bukti Pembayaran</label>
                  <input class="md:col-span-9 input-field" 
                         type="file" id="bukti_pembayaran" name="bukti_pembayaran"
                         accept="image/*,.pdf">
                </div>
              </div>
            </div>
          </div>

          <!-- Total -->
          <div class="flex justify-between items-center border-t border-gray-200 pt-6 mt-6">
            <div class="text-gray-600 space-y-1">
              <p class="text-lg">Subtotal: <span class="font-semibold">Rp <?= number_format($subtotal, 0, ',', '.') ?></span></p>
              <p class="text-lg">Biaya Pengiriman: <span id="ongkirText" class="font-semibold">Rp 3.000</span></p>
            </div>
            <div class="text-right">
              <p class="text-sm text-gray-500">Total Pembayaran:</p>
              <p class="text-2xl font-bold text-[#3a2927]" id="totalHarga">
                Rp <?= number_format($total_harga + $delivery_fee, 0, ',', '.') ?>
              </p>
              <input type="hidden" name="total_harga" value="<?= $total_harga + $delivery_fee ?>">
            </div>
          </div>

          <!-- Checkout Button -->
          <button type="submit" class="w-full bg-[#3a2927] text-white py-3 rounded-lg hover:bg-[#4a2f2f] transition-colors text-lg font-semibold mt-8">
            <i class="fas fa-shopping-bag mr-2"></i> Proses Pembayaran
          </button>
        </form>
      <?php endif; ?>
    </main>
  </div>
 
  <script>
    // DOM Elements
    const deliveryBtn = document.getElementById('deliveryBtn');
    const pickupBtn = document.getElementById('pickupBtn');
    const addressSection = document.getElementById('addressSection');
    const tableSelectionSection = document.getElementById('tableSelectionSection');
    const metodeSelect = document.getElementById('metode');
    const serviceSelect = document.getElementById('service');
    const ongkirInput = document.getElementById('ongkir');
    const ongkirText = document.getElementById('ongkirText');
    const totalHarga = document.getElementById('totalHarga');
    const form = document.getElementById('transaksiForm');
    const baseTotal = <?= $total_harga ?>;
    const baseSubtotal = <?= $subtotal ?>;
    const paymentDetailsSection = document.getElementById('paymentDetailsSection');
    const qrisDetails = document.getElementById('qrisDetails');
    const danaDetails = document.getElementById('danaDetails');
    const bankDetails = document.getElementById('bankDetails');
    const tunaiDetails = document.getElementById('tunaiDetails');
    const nonTunaiFields = document.getElementById('nonTunaiFields');
    const tunaiAmount = document.getElementById('tunaiAmount');
    const idMejaInput = document.getElementById('id_meja');
    const noTableOption = document.getElementById('noTable');
    const outletSelect = document.getElementById('outlet');
    const tablesContainer = document.getElementById('tablesContainer');
    const tablesLoading = document.getElementById('tablesLoading');

    // Available tables data from PHP
    const allTables = <?= json_encode($available_tables) ?>;

    // Delivery/Pickup Toggle
    deliveryBtn.addEventListener('click', () => {
      deliveryBtn.classList.add('active');
      pickupBtn.classList.remove('active');
      serviceSelect.value = 'Delivery';
      ongkirInput.value = 'Rp 3.000';
      ongkirText.textContent = 'Rp 3.000';
      addressSection.style.display = 'block';
      tableSelectionSection.style.display = 'none';
      document.getElementById('alamat').required = true;
      updateTotal(3000);
    });

    pickupBtn.addEventListener('click', () => {
      pickupBtn.classList.add('active');
      deliveryBtn.classList.remove('active');
      serviceSelect.value = 'Take Away';
      ongkirInput.value = 'Rp 0';
      ongkirText.textContent = 'Rp 0';
      addressSection.style.display = 'none';
      tableSelectionSection.style.display = 'block';
      document.getElementById('alamat').required = false;
      updateTotal(0);
      
      // Check if outlet is selected, then load tables
      if (outletSelect.value) {
        loadTablesForOutlet(outletSelect.value);
      }
    });

    // Initialize based on default selection
    if (serviceSelect.value === 'Take Away') {
      pickupBtn.click();
    } else {
      deliveryBtn.click();
    }

    // Service Change
    serviceSelect.addEventListener('change', () => {
      if (serviceSelect.value === 'Take Away') {
        pickupBtn.click();
      } else {
        deliveryBtn.click();
      }
    });

    // Outlet Change - Load tables for Take Away only
    outletSelect.addEventListener('change', function() {
      if (serviceSelect.value === 'Take Away') {
        loadTablesForOutlet(this.value);
      }
    });

    // Function to load tables for selected outlet
    function loadTablesForOutlet(outlet) {
      tablesContainer.innerHTML = '';
      tablesLoading.classList.remove('hidden');
      
      // Filter tables based on outlet
      let filteredTables = [];
      
      if (outlet === 'Outlet Utama - Jl. Soekarno Hatta, Purbalingga, Indonesia') {
        filteredTables = allTables.filter(table => table.nomor_meja.startsWith('A'));
      } else if (outlet === 'Outlet Kedua - Jl. Jenderal Sudirman, Purwokerto, Indonesia') {
        filteredTables = allTables.filter(table => table.nomor_meja.startsWith('B'));
      } else {
        // For other outlets or no outlet selected, show all tables
        filteredTables = allTables;
      }
      
      // Render tables
      if (filteredTables.length > 0) {
        filteredTables.forEach(table => {
          const tableElement = document.createElement('div');
          tableElement.className = 'table-option';
          tableElement.onclick = () => selectTable(tableElement, table.id_meja);
          tableElement.setAttribute('data-capacity', table.kapasitas);
          
          tableElement.innerHTML = `
            <div class="table-number">Meja ${table.nomor_meja}</div>
            <div class="table-capacity">${table.kapasitas} orang</div>
          `;
          
          tablesContainer.appendChild(tableElement);
        });
      } else {
        tablesContainer.innerHTML = '<p class="text-gray-500 col-span-full text-center py-4">Tidak ada meja tersedia untuk outlet ini</p>';
      }
      
      tablesLoading.classList.add('hidden');
    }

    // Payment Method Change
    metodeSelect.addEventListener('change', () => {
      const method = metodeSelect.value;
      paymentDetailsSection.classList.remove('hidden');
      
      // Hide all payment details first
      qrisDetails.classList.add('hidden');
      danaDetails.classList.add('hidden');
      bankDetails.classList.add('hidden');
      tunaiDetails.classList.add('hidden');
      nonTunaiFields.classList.add('hidden');
      
      // Show relevant payment details
      if (method === 'QRIS') {
        qrisDetails.classList.remove('hidden');
        nonTunaiFields.classList.remove('hidden');
        document.getElementById('bukti_pembayaran').required = true;
      } else if (method === 'Dana') {
        danaDetails.classList.remove('hidden');
        nonTunaiFields.classList.remove('hidden');
        document.getElementById('bukti_pembayaran').required = true;
      } else if (method === 'Bank') {
        bankDetails.classList.remove('hidden');
        nonTunaiFields.classList.remove('hidden');
        document.getElementById('bukti_pembayaran').required = true;
      } else if (method === 'Tunai') {
        tunaiDetails.classList.remove('hidden');
        tunaiAmount.textContent = (baseTotal + (serviceSelect.value === 'Delivery' ? 3000 : 0)).toLocaleString('id-ID');
        document.getElementById('bukti_pembayaran').required = false;
      }
    });

    // Table Selection Functions
    function selectTable(element, tableId) {
      // Deselect all tables
      document.querySelectorAll('.table-option').forEach(el => {
        el.classList.remove('selected');
      });
      
      // Deselect no table option
      document.querySelector('.no-table-option').classList.remove('selected');
      document.getElementById('noTable').checked = false;
      
      // Select clicked table
      element.classList.add('selected');
      idMejaInput.value = tableId;
    }

    function selectNoTable() {
      // Deselect all tables
      document.querySelectorAll('.table-option').forEach(el => {
        el.classList.remove('selected');
      });
      
      // Select no table option
      document.querySelector('.no-table-option').classList.add('selected');
      document.getElementById('noTable').checked = true;
      
      // Set no table selected
      idMejaInput.value = '';
    }

    // Update Total Function
    function updateTotal(ongkir) {
      const total = baseTotal + ongkir;
      totalHarga.textContent = 'Rp ' + total.toLocaleString('id-ID');
      form.total_harga.value = total;
      
      // Update tunai amount if tunai is selected
      if (metodeSelect.value === 'Tunai') {
        tunaiAmount.textContent = total.toLocaleString('id-ID');
      }
    }

    // Initialize form validation
    form.addEventListener('submit', function(e) {
      // Additional validation for Take Away service
      if (serviceSelect.value === 'Take Away') {
        // No validation needed for table selection since "no table" is default
      }
    });

    // Initialize no table option as selected by default
    selectNoTable();
  </script>
</body>
</html>