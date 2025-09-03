<?php
session_start();
if (!isset($_SESSION['id_user'])) {
    header('Location: ../login/index.php');
    exit;
}

include '../koneksi.php';

$id_user = (int)$_SESSION['id_user'];

// Get total items in cart from database
$query = "SELECT SUM(qty) as total FROM keranjang WHERE id_user = ?";
$stmt = $koneksi->prepare($query);
$stmt->bind_param("i", $id_user);
$stmt->execute();
$result = $stmt->get_result();
$total_items = $result->fetch_assoc()['total'] ?? 0;

// Initialize session variables
$_SESSION['totalcart'] = $total_items;
if (!isset($_SESSION['selected_items'])) {
    $_SESSION['selected_items'] = [];
}

// Handle update quantity and selection
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_cart'])) {
        // Update selected items in session
        if (isset($_POST['selected_items'])) {
            $_SESSION['selected_items'] = $_POST['selected_items'];
        } else {
            $_SESSION['selected_items'] = [];
        }
        
        // Process quantity updates
        if (isset($_POST['qty_updates'])) {
            foreach ($_POST['qty_updates'] as $id_keranjang => $qty) {
                $id_keranjang = (int)$id_keranjang;
                $qty = (int)$qty;
                
                if ($qty > 0) {
                    // Check stock before updating quantity
                    $stmt = $koneksi->prepare("SELECT k.id_menu, m.stok FROM keranjang k 
                                             JOIN menu m ON k.id_menu = m.id_menu 
                                             WHERE k.id = ? AND k.id_user = ?");
                    $stmt->bind_param("ii", $id_keranjang, $id_user);
                    $stmt->execute();
                    $result = $stmt->get_result()->fetch_assoc();
                    
                    if ($result) {
                        if ($qty > $result['stok']) {
                            $_SESSION['error'] = "Stok tidak mencukupi untuk item ini (stok tersedia: {$result['stok']})";
                            continue;
                        }
                        
                        // Update quantity if stock is sufficient
                        $stmt = $koneksi->prepare("UPDATE keranjang SET qty = ? WHERE id = ? AND id_user = ?");
                        $stmt->bind_param("iii", $qty, $id_keranjang, $id_user);
                        $stmt->execute();
                    }
                } else {
                    // If quantity is 0, remove item
                    $stmt = $koneksi->prepare("DELETE FROM keranjang WHERE id = ? AND id_user = ?");
                    $stmt->bind_param("ii", $id_keranjang, $id_user);
                    $stmt->execute();
                    
                    // Remove from selected_items if exists
                    if (($key = array_search($id_keranjang, $_SESSION['selected_items'])) !== false) {
                        unset($_SESSION['selected_items'][$key]);
                    }
                }
            }
        }
        
        // Update cart count after all changes
        $count_query = "SELECT SUM(qty) as total_items FROM keranjang WHERE id_user = ?";
        $stmt = $koneksi->prepare($count_query);
        $stmt->bind_param("i", $id_user);
        $stmt->execute();
        $result = $stmt->get_result();
        $total_items = $result->fetch_assoc()['total_items'];
        $_SESSION['cart_count'] = $total_items ? $total_items : 0;
        $_SESSION['totalcart'] = $total_items ? $total_items : 0;
    }
    
    header('Location: keranjang.php');
    exit;
}

// Get cart items with menu details
$query = "SELECT k.id, k.id_user, k.id_menu, k.qty, k.harga, k.jenis,
                 m.nama_menu, m.gambar, m.deskripsi, m.kategori, m.stok
          FROM keranjang k
          JOIN menu m ON k.id_menu = m.id_menu
          WHERE k.id_user = ?";

$stmt = $koneksi->prepare($query);
$stmt->bind_param("i", $id_user);
$stmt->execute();
$result = $stmt->get_result();

$items = [];
$subtotal = 0;
$total_qty = 0;
$has_out_of_stock = false;
while ($row = $result->fetch_assoc()) {
    $itemSubtotal = (int)$row['qty'] * (int)$row['harga'];
    $total_qty += (int)$row['qty'];
    
    $is_out_of_stock = $row['stok'] < $row['qty'];
    if ($is_out_of_stock) {
        $has_out_of_stock = true;
    }
    
    $items[] = [
        'id_keranjang' => (int)$row['id'],
        'id_menu' => (int)$row['id_menu'],
        'nama_menu' => htmlspecialchars($row['nama_menu']),
        'qty' => (int)$row['qty'],
        'harga' => (int)$row['harga'],
        'gambar' => htmlspecialchars($row['gambar']),
        'deskripsi' => htmlspecialchars($row['deskripsi']),
        'kategori' => htmlspecialchars($row['kategori']),
        'jenis' => htmlspecialchars($row['jenis']),
        'subtotal' => $itemSubtotal,
        'selected' => in_array($row['id'], $_SESSION['selected_items']),
        'stok' => (int)$row['stok'],
        'out_of_stock' => $is_out_of_stock
    ];
}

// Calculate subtotal
$subtotal = 0;
$selected_items_count = 0;
$total_items_count = count($items);
foreach ($items as $item) {
    if ($item['selected']) {
        $subtotal += $item['subtotal'];
        $selected_items_count++;
    }
}

$_SESSION['totalcart'] = $total_qty;
$total = $subtotal;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang Belanja - Three Beans Coffee</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #6F4E37;
            --secondary-color: #C4A484;
            --accent-color: #E6B325;
            --dark-color: #3A2925;
            --light-color: #F9F5F0;
            --danger-color: #E74C3C;
            --success-color: #2ECC71;
            --info-color: #3498DB;
        }
        
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Poppins', sans-serif;
        }
        
        body {
            background-color: var(--light-color);
            color: #333;
            line-height: 1.6;
        }
        
        /* Notification Styles */
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 20px;
            border-radius: 5px;
            color: white;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            z-index: 1000;
            display: flex;
            align-items: center;
            transform: translateX(150%);
            transition: transform 0.3s ease;
        }
        
        .notification.show {
            transform: translateX(0);
        }
        
        .notification.success {
            background-color: var(--success-color);
        }
        
        .notification.error {
            background-color: var(--danger-color);
        }
        
        .notification i {
            margin-right: 10px;
            font-size: 20px;
        }
        
        /* Modal Dialog Styles */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: rgba(0,0,0,0.5);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 2000;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }
        
        .modal-overlay.active {
            opacity: 1;
            visibility: visible;
        }
        
        .modal-dialog {
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
            width: 90%;
            max-width: 400px;
            transform: translateY(-20px);
            transition: transform 0.3s ease;
        }
        
        .modal-overlay.active .modal-dialog {
            transform: translateY(0);
        }
        
        .modal-header {
            padding: 15px 20px;
            border-bottom: 1px solid #eee;
            display: flex;
            align-items: center;
        }
        
        .modal-header i {
            font-size: 20px;
            margin-right: 10px;
        }
        
        .modal-header.warning i {
            color: var(--accent-color);
        }
        
        .modal-header.danger i {
            color: var(--danger-color);
        }
        
        .modal-header.info i {
            color: var(--info-color);
        }
        
        .modal-header.success i {
            color: var(--success-color);
        }
        
        .modal-title {
            font-weight: 600;
            font-size: 18px;
        }
        
        .modal-body {
            padding: 20px;
        }
        
        .modal-message {
            margin-bottom: 20px;
            line-height: 1.5;
        }
        
        .modal-footer {
            padding: 15px 20px;
            border-top: 1px solid #eee;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }
        
        .modal-btn {
            padding: 8px 15px;
            border-radius: 5px;
            font-weight: 500;
            cursor: pointer;
            border: none;
            transition: background-color 0.3s;
        }
        
        .modal-btn-primary {
            background-color: var(--primary-color);
            color: white;
        }
        
        .modal-btn-primary:hover {
            background-color: var(--dark-color);
        }
        
        .modal-btn-secondary {
            background-color: #f0f0f0;
            color: #333;
        }
        
        .modal-btn-secondary:hover {
            background-color: #e0e0e0;
        }
        
        .modal-btn-danger {
            background-color: var(--danger-color);
            color: white;
        }
        
        .modal-btn-danger:hover {
            background-color: #c0392b;
        }
        
        /* Rest of your existing styles... */
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .back-btn {
            display: inline-flex;
            align-items: center;
            color: var(--primary-color);
            text-decoration: none;
            margin-bottom: 20px;
            font-weight: 500;
        }
        
        .back-btn i {
            margin-right: 8px;
        }
        
        .page-title {
            font-size: 28px;
            font-weight: 600;
            margin: 20px 0;
            color: var(--dark-color);
            position: relative;
            padding-bottom: 10px;
        }
        
        .page-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 60px;
            height: 3px;
            background-color: var(--accent-color);
        }
        
        .cart-badge {
            font-size: 18px;
            color: var(--primary-color);
            margin-left: 10px;
        }
        
        .cart-layout {
            display: flex;
            gap: 30px;
            margin-bottom: 40px;
        }
        
        .cart-items {
            flex: 2;
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.05);
        }
        
        .cart-items-title {
            font-size: 22px;
            font-weight: 600;
            margin-bottom: 25px;
            color: var(--dark-color);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        
        .cart-items-title i {
            margin-right: 10px;
            color: var(--primary-color);
        }
        
        .cart-count {
            background-color: var(--primary-color);
            color: white;
            padding: 3px 8px;
            border-radius: 50px;
            font-size: 14px;
        }
        
        .delete-all {
            color: var(--danger-color);
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            display: flex;
            align-items: center;
            text-decoration: none;
        }
        
        .delete-all i {
            margin-right: 5px;
        }
        
        .empty-cart {
            text-align: center;
            padding: 40px 0;
            color: #777;
        }
        
        .empty-cart i {
            font-size: 50px;
            color: #ddd;
            margin-bottom: 15px;
        }
        
        .empty-cart p {
            margin-bottom: 20px;
        }
        
        .shop-btn {
            display: inline-block;
            background-color: var(--primary-color);
            color: white;
            padding: 10px 20px;
            border-radius: 5px;
            text-decoration: none;
            font-weight: 500;
            transition: background-color 0.3s;
        }
        
        .shop-btn:hover {
            background-color: var(--dark-color);
        }
        
        .select-all {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }
        
        .select-all input {
            margin-right: 10px;
            width: 18px;
            height: 18px;
            cursor: pointer;
        }
        
        .select-all label {
            font-weight: 500;
            cursor: pointer;
        }
        
        .cart-item {
            display: flex;
            padding: 20px 0;
            border-bottom: 1px solid #eee;
            position: relative;
        }
        
        .cart-item:last-child {
            border-bottom: none;
        }
        
        .item-checkbox {
            margin-right: 15px;
            align-self: center;
        }
        
        .item-checkbox input {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }
        
        .item-checkbox.disabled {
            opacity: 0.6;
            pointer-events: none;
        }
        
        .item-checkbox.disabled input {
            cursor: not-allowed;
        }
        
        .item-image {
            width: 80px;
            height: 80px;
            border-radius: 8px;
            object-fit: cover;
            margin-right: 20px;
        }
        
        .item-details {
            flex: 1;
        }
        
        .item-name {
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 5px;
        }
        
        .item-price {
            color: var(--primary-color);
            font-weight: 600;
        }
        
        .item-jenis {
            display: flex;
            align-items: center;
            margin-top: 5px;
            font-size: 14px;
            color: #666;
        }
        
        .jenis-value {
            margin-right: 5px;
        }
        
        .edit-jenis {
            color: var(--primary-color);
            cursor: pointer;
            font-size: 12px;
            margin-left: 5px;
        }
        
        .jenis-form {
            display: none;
            margin-top: 5px;
        }
        
        .jenis-select {
            padding: 3px 8px;
            border-radius: 4px;
            border: 1px solid #ddd;
            font-size: 13px;
            margin-right: 5px;
        }
        
        .save-jenis {
            background-color: var(--primary-color);
            color: white;
            border: none;
            border-radius: 4px;
            padding: 3px 8px;
            font-size: 12px;
            cursor: pointer;
        }
        
        .out-of-stock {
            color: var(--danger-color);
            font-size: 13px;
            margin-top: 5px;
            font-weight: 500;
        }
        
        .out-of-stock i {
            margin-right: 5px;
        }
        
        .item-actions {
            display: flex;
            align-items: center;
            margin-top: 10px;
        }
        
        .qty-control {
            display: flex;
            align-items: center;
            margin-right: 20px;
        }
        
        .qty-btn {
            width: 30px;
            height: 30px;
            background-color: #f0f0f0;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
        }
        
        .qty-input {
            width: 40px;
            height: 30px;
            text-align: center;
            border: 1px solid #ddd;
            border-radius: 4px;
            margin: 0 5px;
        }
        
        .remove-btn {
            color: #dc3545;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 14px;
            display: block;
            margin: 0 auto;
            padding: 8px 12px;
        }
        .remove-btn i {
            margin-right: 5px;
        }
        
        .item-subtotal {
            font-weight: 600;
            color: var(--dark-color);
            min-width: 100px;
            text-align: right;
        }
        
        .order-summary {
            flex: 1;
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.05);
            position: sticky;
            top: 100px;
            align-self: flex-start;
        }
        
        .order-summary-title {
            font-size: 22px;
            font-weight: 600;
            margin-bottom: 25px;
            color: var(--dark-color);
            display: flex;
            align-items: center;
        }
        
        .order-summary-title i {
            margin-right: 10px;
            color: var(--primary-color);
        }
        
        .summary-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 12px;
        }
        
        .summary-label {
            color: #666;
        }
        
        .summary-value {
            font-weight: 500;
        }
        
        .divider {
            border-top: 1px solid #eee;
            margin: 20px 0;
        }
        
        .total-section {
            display: flex;
            justify-content: space-between;
            margin: 20px 0;
            font-size: 18px;
            font-weight: 600;
            color: var(--dark-color);
        }
        
        .checkout-btn {
            width: 100%;
            background-color: var(--accent-color);
            color: var(--dark-color);
            border: none;
            padding: 14px;
            border-radius: 6px;
            font-weight: 600;
            margin-top: 10px;
            cursor: pointer;
            transition: background-color 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .checkout-btn i {
            margin-right: 8px;
        }
        
        .checkout-btn:hover {
            background-color: #e0a800;
        }
        
        .checkout-btn:disabled {
            background-color: #ccc;
            cursor: not-allowed;
        }
        
        .cancel-jenis {
            background-color: #f0f0f0;
            color: #333;
            border: none;
            border-radius: 4px;
            padding: 3px 8px;
            font-size: 12px;
            cursor: pointer;
            margin-left: 5px;
        }

        .cancel-jenis:hover {
            background-color: #e0e0e0;
        }
        
        @media (max-width: 768px) {
            .cart-layout {
                flex-direction: column;
            }
            
            .order-summary {
                position: static;
            }
            
            .cart-item {
                flex-direction: column;
            }
            
            .item-image {
                margin-bottom: 15px;
            }
            
            .item-subtotal {
                text-align: left;
                margin-top: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="../menu/index.php" class="back-btn">
            <i class="fas fa-arrow-left"></i> Kembali ke Menu
        </a>
    
        <!-- Notification -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="notification success show">
                <i class="fas fa-check-circle"></i>
                <span><?= $_SESSION['success'] ?></span>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php elseif (isset($_SESSION['error'])): ?>
            <div class="notification error show">
                <i class="fas fa-exclamation-circle"></i>
                <span><?= $_SESSION['error'] ?></span>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <h1 class="page-title">Keranjang Belanja Anda <span class="cart-badge">(<?= $_SESSION['totalcart'] ?> item)</span></h1>
        
        <div class="cart-layout">
            <form method="post" id="cartForm">
                <input type="hidden" name="update_cart" value="1">
                <div class="cart-items">
                    <h2 class="cart-items-title">
                        <i class="fas fa-shopping-cart"></i> Daftar Pesanan
                        <?php if (!empty($items)): ?>
                            <span class="cart-count"><?= $total_qty ?></span>
                            <a href="#" class="delete-all" onclick="showDeleteAllModal()">
                                <i class="fas fa-trash-alt"></i> Hapus Semua
                            </a>
                        <?php endif; ?>
                    </h2>
                    
                    <?php if (empty($items)) : ?>
                        <div class="empty-cart">
                            <i class="fas fa-shopping-cart"></i>
                            <p>Keranjang belanja Anda masih kosong</p>
                            <a href="../menu/index.php" class="shop-btn">
                                <i class="fas fa-arrow-left"></i> Lanjutkan Belanja
                            </a>
                        </div>
                    <?php else : ?>
                        <div class="select-all">
                            <input type="checkbox" id="selectAll" <?= $selected_items_count == $total_items_count ? 'checked' : '' ?>>
                            <label for="selectAll">Pilih Semua (<?= $total_items_count ?> item)</label>
                        </div>
                        
                        <?php foreach ($items as $item): ?>
                            <div class="cart-item">
                                <div class="item-checkbox <?= $item['out_of_stock'] ? 'disabled' : '' ?>">
                                    <input type="checkbox" name="selected_items[]" value="<?= $item['id_keranjang'] ?>" 
                                           <?= $item['selected'] ? 'checked' : '' ?> class="item-select"
                                           <?= $item['out_of_stock'] ? 'disabled' : '' ?>>
                                </div>
                                <img src="../menu/img/<?= $item['gambar'] ?>" alt="<?= $item['nama_menu'] ?>" class="item-image">
                                <div class="item-details">
                                    <div class="item-name"><?= $item['nama_menu'] ?></div>
                                    <?php if (strtolower($item['kategori']) != 'snack'): ?>
                                        <span class="jenis-value"><?= ucfirst($item['jenis']) ?></span>
                                    <?php endif; ?>
                                    <div class="item-price">Rp <?= number_format($item['harga'], 0, ',', '.') ?></div>
                                    
                                    <?php if ($item['out_of_stock']): ?>
                                        <div class="out-of-stock">
                                            <i class="fas fa-exclamation-circle"></i>
                                            Stok tidak mencukupi (tersedia: <?= $item['stok'] ?>)
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="item-actions">
                                        <div class="qty-control">
                                            <button type="button" class="qty-btn minus" onclick="updateQty(<?= $item['id_keranjang'] ?>, -1)" <?= $item['out_of_stock'] ? 'disabled' : '' ?>>-</button>
                                            <input type="number" name="qty_updates[<?= $item['id_keranjang'] ?>]" class="qty-input" 
                                                   value="<?= $item['qty'] ?>" min="1" onchange="updateCart()" <?= $item['out_of_stock'] ? 'disabled' : '' ?>
                                                   data-max-stock="<?= $item['stok'] ?>" data-menu-name="<?= htmlspecialchars($item['nama_menu']) ?>">
                                            <button type="button" class="qty-btn plus" onclick="updateQty(<?= $item['id_keranjang'] ?>, 1)" <?= $item['out_of_stock'] ? 'disabled' : '' ?>>+</button>
                                        </div>
                                        
                                        <a href="#" class="remove-btn" onclick="showDeleteModal(<?= $item['id_keranjang'] ?>, '<?= htmlspecialchars(addslashes($item['nama_menu'])) ?>')">
                                            <i class="fas fa-trash"></i> Hapus
                                        </a>
                                    </div>
                                </div>
                                <div class="item-subtotal">Rp <?= number_format($item['subtotal'], 0, ',', '.') ?></div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </form>
            
            <div class="order-summary">
                <h2 class="order-summary-title">
                    <i class="fas fa-receipt"></i> Ringkasan Pesanan
                </h2>
                
                <div class="summary-item">
                    <span class="summary-label">Total Item</span>
                    <span class="summary-value"><?= $selected_items_count ?> item</span>
                </div>
                
                <div class="summary-item">
                    <span class="summary-label">Subtotal</span>
                    <span class="summary-value">Rp <?= number_format($subtotal, 0, ',', '.') ?></span>
                </div>
                
                <div class="divider"></div>
                
                <div class="total-section">
                    <span>Total Pembayaran</span>
                    <span>Rp <?= number_format($total, 0, ',', '.') ?></span>
                </div>
                
                <button class="checkout-btn" <?= $selected_items_count == 0 || $has_out_of_stock ? 'disabled' : '' ?> onclick="checkout()">
                    <i class="fas fa-credit-card"></i> Lanjutkan ke Pembayaran
                </button>
                
                <?php if ($has_out_of_stock): ?>
                    <div class="out-of-stock" style="margin-top: 15px; text-align: center;">
                        <i class="fas fa-exclamation-circle"></i>
                        Tidak dapat checkout karena ada item yang stoknya tidak mencukupi
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Delete All Modal -->
    <div class="modal-overlay" id="deleteAllModal">
        <div class="modal-dialog">
            <div class="modal-header danger">
                <i class="fas fa-exclamation-triangle"></i>
                <div class="modal-title">Hapus Semua Item</div>
            </div>
            <div class="modal-body">
                <div class="modal-message">Apakah Anda yakin ingin menghapus semua item dari keranjang belanja?</div>
            </div>
            <div class="modal-footer">
                <button class="modal-btn modal-btn-secondary" onclick="hideDeleteAllModal()">Batal</button>
                <a href="hapus_semuakeranjang.php" class="modal-btn modal-btn-danger">Hapus Semua</a>
            </div>
        </div>
    </div>
    
    <!-- Delete Single Item Modal -->
    <div class="modal-overlay" id="deleteModal">
        <div class="modal-dialog">
            <div class="modal-header danger">
                <i class="fas fa-exclamation-triangle"></i>
                <div class="modal-title">Hapus Item</div>
            </div>
            <div class="modal-body">
                <div class="modal-message" id="deleteModalMessage">Apakah Anda yakin ingin menghapus item ini dari keranjang belanja?</div>
            </div>
            <div class="modal-footer">
                <button class="modal-btn modal-btn-secondary" onclick="hideDeleteModal()">Batal</button>
                <a href="#" id="deleteItemLink" class="modal-btn modal-btn-danger">Hapus</a>
            </div>
        </div>
    </div>
    
    <!-- Stock Warning Modal -->
    <div class="modal-overlay" id="stockWarningModal">
        <div class="modal-dialog">
            <div class="modal-header warning">
                <i class="fas fa-exclamation-triangle"></i>
                <div class="modal-title">Stok Tidak Mencukupi</div>
            </div>
            <div class="modal-body">
                <div class="modal-message" id="stockWarningMessage"></div>
            </div>
            <div class="modal-footer">
                <button class="modal-btn modal-btn-primary" onclick="hideStockWarningModal()">OK</button>
            </div>
        </div>
    </div>
    
    <!-- Checkout Warning Modal -->
    <div class="modal-overlay" id="checkoutWarningModal">
        <div class="modal-dialog">
            <div class="modal-header warning">
                <i class="fas fa-exclamation-triangle"></i>
                <div class="modal-title">Tidak Dapat Checkout</div>
            </div>
            <div class="modal-body">
                <div class="modal-message" id="checkoutWarningMessage"></div>
            </div>
            <div class="modal-footer">
                <button class="modal-btn modal-btn-primary" onclick="hideCheckoutWarningModal()">OK</button>
            </div>
        </div>
    </div>

    <script>
        // Show notification and hide after 5 seconds
        const notifications = document.querySelectorAll('.notification.show');
        notifications.forEach(notification => {
            setTimeout(() => {
                notification.classList.remove('show');
            }, 5000);
        });
        
        // Modal functions
        function showDeleteAllModal() {
            document.getElementById('deleteAllModal').classList.add('active');
        }
        
        function hideDeleteAllModal() {
            document.getElementById('deleteAllModal').classList.remove('active');
        }
        
        function showDeleteModal(id, name) {
            const modal = document.getElementById('deleteModal');
            const message = modal.querySelector('.modal-message');
            const deleteLink = modal.querySelector('#deleteItemLink');
            
            message.textContent = `Apakah Anda yakin ingin menghapus "${name}" dari keranjang belanja?`;
            deleteLink.href = `hapus_keranjang.php?id=${id}`;
            
            modal.classList.add('active');
        }
        
        function hideDeleteModal() {
            document.getElementById('deleteModal').classList.remove('active');
        }
        
        function showStockWarning(message) {
            const modal = document.getElementById('stockWarningModal');
            const messageElement = document.getElementById('stockWarningMessage');
            
            messageElement.textContent = message;
            modal.classList.add('active');
        }
        
        function hideStockWarningModal() {
            document.getElementById('stockWarningModal').classList.remove('active');
        }
        
        function showCheckoutWarning(message) {
            const modal = document.getElementById('checkoutWarningModal');
            const messageElement = document.getElementById('checkoutWarningMessage');
            
            messageElement.textContent = message;
            modal.classList.add('active');
        }
        
        function hideCheckoutWarningModal() {
            document.getElementById('checkoutWarningModal').classList.remove('active');
        }
        
        // Function to update quantity with + and - buttons
        function updateQty(id, change) {
            const input = document.querySelector(`input[name="qty_updates[${id}]"]`);
            const currentQty = parseInt(input.value);
            const maxStock = parseInt(input.dataset.maxStock);
            const menuName = input.dataset.menuName;
            let newQty = currentQty + change;
            
            // Validate minimum quantity
            if (newQty < 1) {
                newQty = 1;
            }
            
            // Validate maximum stock
            if (newQty > maxStock) {
                showStockWarning(`Stok tidak mencukupi!\n${menuName} hanya tersedia ${maxStock} item`);
                newQty = maxStock;
            }
            
            input.value = newQty;
            updateCart();
        }
        
        // Function to update cart
        function updateCart() {
            // Validate all quantity inputs before submit
            let isValid = true;
            const qtyInputs = document.querySelectorAll('.qty-input');
            
            qtyInputs.forEach(input => {
                const currentQty = parseInt(input.value);
                const maxStock = parseInt(input.dataset.maxStock);
                const menuName = input.dataset.menuName;
                
                if (currentQty > maxStock) {
                    showStockWarning(`Stok tidak mencukupi!\n${menuName} hanya tersedia ${maxStock} item`);
                    input.value = maxStock;
                    isValid = false;
                }
            });
            
            if (isValid) {
                document.getElementById('cartForm').submit();
            }
        }
        
        // Checkout function
        function checkout() {
            const checkoutBtn = document.querySelector('.checkout-btn');
            if (checkoutBtn.disabled) return;
            
            // Validate stock first
            let canCheckout = true;
            const errorMessages = [];
            
            document.querySelectorAll('.item-select:checked').forEach(checkbox => {
                const id = checkbox.value;
                const input = document.querySelector(`input[name="qty_updates[${id}]"]`);
                const currentQty = parseInt(input.value);
                const maxStock = parseInt(input.dataset.maxStock);
                const menuName = input.dataset.menuName;
                
                if (currentQty > maxStock) {
                    errorMessages.push(`${menuName} (stok tersedia: ${maxStock})`);
                    canCheckout = false;
                }
            });
            
            if (!canCheckout) {
                showCheckoutWarning('Tidak dapat checkout karena stok tidak mencukupi untuk:\n' + errorMessages.join('\n'));
                return;
            }
            
            // Get selected items
            const selectedItems = Array.from(document.querySelectorAll('.item-select:checked')).map(el => el.value);
            
            if (selectedItems.length > 0) {
                // Redirect to transaction page with selected items
                window.location.href = '../transaksi/index.php?selected=' + selectedItems.join(',');
            } else {
                showCheckoutWarning('Pilih setidaknya satu item untuk checkout');
            }
        }
        
        // Select all functionality (only selects in-stock items)
        document.getElementById('selectAll').addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('.item-select:not(:disabled)');
            checkboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
            
            // Update the form immediately
            updateCart();
        });
        
        // Individual checkbox functionality
        document.querySelectorAll('.item-select').forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                // Check if all in-stock items are selected
                const allInStockChecked = document.querySelectorAll('.item-select:not(:disabled):not(:checked)').length === 0;
                document.getElementById('selectAll').checked = allInStockChecked;
                
                // Update the form immediately
                updateCart();
            });
        });
        
        // Show jenis form when edit pencil is clicked
        function showJenisForm(id) {
            const form = document.getElementById(`jenis-form-${id}`);
            form.style.display = 'block';
        }
        
        // Hide jenis form when cancel is clicked
        function hideJenisForm(id) {
            const form = document.getElementById(`jenis-form-${id}`);
            form.style.display = 'none';
        }
    </script>
</body>
</html>