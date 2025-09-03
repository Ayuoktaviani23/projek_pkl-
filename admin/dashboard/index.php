<?php
session_start(); 
if (!isset($_SESSION['id_karyawan'])) {
    header("Location: ../login/index.php");
    exit;
}

?>
<html lang="id">
<head>
  <meta charset="utf-8"/>
  <meta content="width=device-width, initial-scale=1" name="viewport"/>
  <title>Dashboard</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet"/>
  <style>
    .font-robotoslab, 
    .font-robotoslab *:not(.fas):not(.fa):not(.far):not(.fab) {
      font-family: 'Roboto Slab', serif !important;
    }
    /* Opacity 80% for borders */
    .border-opacity-80 {
      border-color: rgba(46, 10, 10, 0.8);
    }
    .status-badge {
      padding: 5px 10px;
      border-radius: 20px;
      font-size: 12px;
      font-weight: 600;
      display: inline-block;
      min-width: 100px;
      text-align: center;
    }
    .status-badge.completed {
      background-color: #D1FAE5;
      color: #065F46;
    }
    .status-badge.inactive {
      background-color: #FEE2E2;
      color: #B91C1C;
    }
    .status-badge.processing {
      background-color: #DBEAFE;
      color: #1E40AF;
    }
    .action-btn {
      padding: 5px 10px;
      border-radius: 5px;
      margin-right: 5px;
      font-size: 12px;
      display: inline-flex;
      align-items: center;
      gap: 5px;
    }
    .detail-btn {
      background-color: #2e0a0a;
      color: white;
    }
    .edit-btn {
      background-color: #4B2E05;
      color: white;
    }
    .delete-btn {
      background-color: #B91C1C;
      color: white;
    }
    .table-responsive {
      overflow-x: auto;
      width: 100%;
    }
    .menu-image {
      width: 80px;
      height: 80px;
      object-fit: cover;
      border-radius: 4px;
      cursor: pointer;
      transition: transform 0.3s;
    }
    .menu-image:hover {
      transform: scale(1.8);
    }
    .table-cell {
      padding: 12px 15px;
      vertical-align: middle;
      white-space: nowrap;
    }
    .search-container {
      display: flex;
      margin-bottom: 20px;
      max-width: 400px;
    }
    
    /* Main content adjustments */
    .main-content {
      margin-left: 250px;
      width: calc(100% - 250px);
      padding: 20px;
    }
    
    /* Table header color */
    .table-header {
      background-color: #2e0a0a !important;
    }
    
    /* Button colors */
    .btn-primary {
      background-color: #2e0a0a;
      color: white;
    }
    .btn-primary:hover {
      background-color: #1a0505;
    }
    
    /* Add button */
    .add-btn {
      background-color: #2e0a0a;
      color: white;
    }
    .add-btn:hover {
      background-color: #1a0505;
    }

.notification {
    position: fixed;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    padding: 20px 30px;
    border-radius: 12px;
    box-shadow: 0 6px 18px rgba(0, 0, 0, 0.15);
    z-index: 9999;
    display: flex;
    align-items: center;
    max-width: 400px;
    animation: fadeIn 0.4s, fadeOut 0.6s 2.5s forwards;
    background: linear-gradient(135deg, #4CAF50 0%, #2E7D32 100%);
    color: white;
    border-left: 5px solid #81C784;
}

.notification.success {
    background: linear-gradient(135deg, #4CAF50 0%, #2E7D32 100%);
}

.notification .icon {
    margin-right: 15px;
    font-size: 28px;
    color: rgba(255, 255, 255, 0.9);
}

.notification-content {
    flex: 1;
}

.notification-title {
    font-weight: 700;
    margin-bottom: 8px;
    font-size: 18px;
    letter-spacing: 0.5px;
}

.notification-message {
    margin-bottom: 5px;
    font-size: 15px;
    line-height: 1.4;
}

.notification-greeting {
    font-style: italic;
    margin-top: 8px;
    padding-top: 8px;
    border-top: 1px dashed rgba(255, 255, 255, 0.3);
    font-size: 14px;
    display: flex;
    align-items: center;
}

.notification-greeting:before {
    content: "\f10d";
    font-family: "Font Awesome 6 Free";
    font-weight: 900;
    margin-right: 6px;
    opacity: 0.6;
}

@keyframes fadeIn {
    from { 
        opacity: 0;
        transform: translate(-50%, -40%);
    }
    to { 
        opacity: 1;
        transform: translate(-50%, -50%);
    }
}

@keyframes fadeOut {
    from { 
        opacity: 1;
        transform: translate(-50%, -50%);
    }
    to { 
        opacity: 0;
        transform: translate(-50%, -60%);
    }
}

/* Print Specific Styles */
@media print {
    body * {
        visibility: hidden;
    }
    #printableReport, #printableReport * {
        visibility: visible;
    }
    #printableReport {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        padding: 20px;
        box-shadow: none;
        border: none;
        background: white;
        color: black;
        font-family: "Times New Roman", serif;
    }
    .no-print {
        display: none !important;
    }
    .chart-container {
        page-break-inside: avoid;
        height: 300px !important;
    }
    table {
        width: 100% !important;
        border-collapse: collapse !important;
        font-size: 12px !important;
    }
    th, td {
        border: 1px solid #ddd !important;
        padding: 8px !important;
    }
    th {
        background-color: #2e0a0a !important;
        color: white !important;
    }
    .report-header {
        text-align: center;
        margin-bottom: 20px;
    }
    .report-header h2 {
        font-size: 24px !important;
        margin-bottom: 5px;
    }
    .grid {
        display: block !important;
    }
    .bg-white {
        background: white !important;
    }
    .rounded-lg {
        border-radius: 0 !important;
    }
    .shadow-sm {
        box-shadow: none !important;
    }
    .border {
        border: 1px solid #ddd !important;
    }
    .p-6 {
        padding: 15px !important;
    }
    .text-3xl {
        font-size: 24px !important;
    }
    .text-xl {
        font-size: 20px !important;
    }
    .space-y-4 > * {
        margin-bottom: 15px !important;
    }
    .mt-12 {
        margin-top: 30px !important;
    }
    .report-section {
        page-break-inside: avoid;
        margin-bottom: 30px;
    }
    @page {
        size: A4;
        margin: 15mm 10mm;
    }
}
</style>
<!-- session notif -->

<?php if (isset($_SESSION['notificationb'])): ?>
    <div class="notification <?php echo $_SESSION['notificationb']['type']; ?>">
        <i class="<?php echo $_SESSION['notificationb']['icon']; ?>"></i>
        <div class="notification-content">
            <div class="notification-title"><?php echo $_SESSION['notificationb']['title']; ?></div>
            <div class="notification-message"><?php echo $_SESSION['notificationb']['message']; ?></div>
            <?php if (isset($_SESSION['notificationb']['greeting'])): ?>
                <div class="notification-greeting"><?php echo $_SESSION['notificationb']['greeting']; ?></div>
            <?php endif; ?>
        </div>
    </div>
    <?php unset($_SESSION['notificationb']); ?>
<?php endif; ?>
</head>
<body class="bg-[#fcfbf8] text-[#2e0a0a] font-robotoslab min-h-screen flex items-start justify-start">

  <?php  include "../sidebar/sidebar.php"; ?>
  <!-- Main content -->
  <main class="main-content bg-[#fcfbf8] p-8 rounded-r-md shadow-md min-h-screen overflow-y-auto">
    <h2 class="font-extrabold text-[#2e0a0a] mb-10 select-none text-2xl" id="page-title">
      Dashboard
    </h2>
    
    <!-- Stats Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
      <!-- Total Menu Card -->
      <div class="bg-white rounded-lg p-6 shadow-sm border border-[#e2ddd5]">
        <div class="flex items-center justify-between mb-4">
          <div class="flex items-center space-x-3 text-[#5c4d42]">
            <i class="fas fa-utensils text-[#8b5a2b] text-xl"></i>
            <span class="font-medium">Total Menu</span>
          </div>
          <span class="bg-[#f3f3f3] text-[#2e0a0a] px-3 py-1 rounded-full text-sm font-semibold">
            <?php
              include "../../koneksi.php";
              $sql = "SELECT COUNT(*) as total FROM menu";
              $result = mysqli_query($koneksi, $sql);
              $row = mysqli_fetch_assoc($result);
              echo $row['total'];
            ?>
          </span>
        </div>
        <p class="font-bold text-3xl text-[#3a1a1a]"><?php echo $row['total']; ?></p>
        <div class="mt-4 pt-4 border-t border-[#e2ddd5]">
          <a href="../menu/index.php" class="text-[#2e0a0a] hover:text-[#1a0505] text-sm font-medium flex items-center">
            Lihat semua menu <i class="fas fa-arrow-right ml-2"></i>
          </a>
        </div>
      </div>
      
      <!-- Total Admin Card -->
      <div class="bg-white rounded-lg p-6 shadow-sm border border-[#e2ddd5]">
        <div class="flex items-center justify-between mb-4">
          <div class="flex items-center space-x-3 text-[#5c4d42]">
            <i class="fas fa-user-tie text-[#8b5a2b] text-xl"></i>
            <span class="font-medium">Total Manager</span>
          </div>
          <span class="bg-[#f3f3f3] text-[#2e0a0a] px-3 py-1 rounded-full text-sm font-semibold">
            <?php
              $sql = "SELECT COUNT(*) as total FROM karyawan WHERE posisi = 'Manager'";
              $result = mysqli_query($koneksi, $sql);
              $row = mysqli_fetch_assoc($result);
              echo $row['total'];
            ?>
          </span>
        </div>
        <p class="font-bold text-3xl text-[#3a1a1a]"><?php echo $row['total']; ?></p>
        <div class="mt-4 pt-4 border-t border-[#e2ddd5]">
          <a href="../akun/manager.php" class="text-[#2e0a0a] hover:text-[#1a0505] text-sm font-medium flex items-center">
            Lihat semua manager <i class="fas fa-arrow-right ml-2"></i>
          </a>
        </div>
      </div>
      
      <!-- Total Staff Card -->
      <div class="bg-white rounded-lg p-6 shadow-sm border border-[#e2ddd5]">
        <div class="flex items-center justify-between mb-4">
          <div class="flex items-center space-x-3 text-[#5c4d42]">
            <i class="fas fa-users text-[#8b5a2b] text-xl"></i>
            <span class="font-medium">Total Karyawan</span>
          </div>
          <span class="bg-[#f3f3f3] text-[#2e0a0a] px-3 py-1 rounded-full text-sm font-semibold">
            <?php
              $sql = "SELECT COUNT(*) as total FROM karyawan WHERE posisi != 'Manager'";
              $result = mysqli_query($koneksi, $sql);
              $row = mysqli_fetch_assoc($result);
              echo $row['total'];
            ?>
          </span>
        </div>
        <p class="font-bold text-3xl text-[#3a1a1a]"><?php echo $row['total']; ?></p>
        <div class="mt-4 pt-4 border-t border-[#e2ddd5]">
          <a href="../akun/karyawann.php" class="text-[#2e0a0a] hover:text-[#1a0505] text-sm font-medium flex items-center">
            Lihat semua staff <i class="fas fa-arrow-right ml-2"></i>
          </a>
        </div>
      </div>
      
      <!-- Total Customers Card -->
      <div class="bg-white rounded-lg p-6 shadow-sm border border-[#e2ddd5]">
        <div class="flex items-center justify-between mb-4">
          <div class="flex items-center space-x-3 text-[#5c4d42]">
            <i class="fas fa-user-friends text-[#8b5a2b] text-xl"></i>
            <span class="font-medium">Total Pelanggan</span>
          </div>
          <span class="bg-[#f3f3f3] text-[#2e0a0a] px-3 py-1 rounded-full text-sm font-semibold">
            <?php
              $sql = "SELECT COUNT(*) as total FROM users WHERE role = 'Pelanggan'";
              $result = mysqli_query($koneksi, $sql);
              $row = mysqli_fetch_assoc($result);
              echo $row['total'];
            ?>
          </span>
        </div>
        <p class="font-bold text-3xl text-[#3a1a1a]"><?php echo $row['total']; ?></p>
        <div class="mt-4 pt-4 border-t border-[#e2ddd5]">
          <a href="../akun/pelanggan.php" class="text-[#2e0a0a] hover:text-[#1a0505] text-sm font-medium flex items-center">
            Lihat semua pelanggan <i class="fas fa-arrow-right ml-2"></i>
          </a>
        </div>
      </div>
      
      <!-- Total Orders Card -->
      <div class="bg-white rounded-lg p-6 shadow-sm border border-[#e2ddd5]">
        <div class="flex items-center justify-between mb-4">
          <div class="flex items-center space-x-3 text-[#5c4d42]">
            <i class="fas fa-shopping-bag text-[#8b5a2b] text-xl"></i>
            <span class="font-medium">Total Pesanan</span>
          </div>
          <span class="bg-[#f3f3f3] text-[#2e0a0a] px-3 py-1 rounded-full text-sm font-semibold">
            <?php
              $sql = "SELECT COUNT(*) as total FROM pembelian";
              $result = mysqli_query($koneksi, $sql);
              $row = mysqli_fetch_assoc($result);
              echo $row['total'];
            ?>
          </span>
        </div>
        <p class="font-bold text-3xl text-[#3a1a1a]"><?php echo $row['total']; ?></p>
        <div class="mt-4 pt-4 border-t border-[#e2ddd5]">
          <a href="../pesanan/index.php" class="text-[#2e0a0a] hover:text-[#1a0505] text-sm font-medium flex items-center">
            Lihat semua pesanan <i class="fas fa-arrow-right ml-2"></i>
          </a>
        </div>
      </div>
      
      <!-- Total Transactions Card -->
      <div class="bg-white rounded-lg p-6 shadow-sm border border-[#e2ddd5]">
        <div class="flex items-center justify-between mb-4">
          <div class="flex items-center space-x-3 text-[#5c4d42]">
            <i class="fas fa-exchange-alt text-[#8b5a2b] text-xl"></i>
            <span class="font-medium">Total Transaksi</span>
          </div>
          <span class="bg-[#f3f3f3] text-[#2e0a0a] px-3 py-1 rounded-full text-sm font-semibold">
            <?php
              $sql = "SELECT COUNT(*) as total FROM transaksi";
              $result = mysqli_query($koneksi, $sql);
              $row = mysqli_fetch_assoc($result);
              echo $row['total'];
            ?>
          </span>
        </div>
        <p class="font-bold text-3xl text-[#3a1a1a]"><?php echo $row['total']; ?></p>
        <div class="mt-4 pt-4 border-t border-[#e2ddd5]">
          <a href="../transaksi/index.php" class="text-[#2e0a0a] hover:text-[#1a0505] text-sm font-medium flex items-center">
            Lihat semua transaksi <i class="fas fa-arrow-right ml-2"></i>
          </a>
        </div>
      </div>
      
    <!-- Total Revenue Card -->
<div class="bg-white rounded-lg p-6 shadow-sm border border-[#e2ddd5]">
    <div class="flex items-center justify-between mb-4">
        <div class="flex items-center space-x-3 text-[#5c4d42]">
            <i class="fas fa-money-bill-wave text-[#8b5a2b] text-xl"></i>
            <span class="font-medium">Total Pendapatan</span>
        </div>
        <span class="bg-[#f3f3f3] text-[#2e0a0a] px-3 py-1 rounded-full text-sm font-semibold">
            Hari Ini
        </span>
    </div>
    <p class="font-bold text-3xl text-[#3a1a1a]">
        <?php
            // Mengambil tanggal hari ini dalam format Y-m-d
            $today_start = date('Y-m-d') . ' 00:00:00';
            $today_end = date('Y-m-d') . ' 23:59:59';
            
            // Query untuk menghitung total pendapatan hari ini
            $sql = "SELECT SUM(total_harga) as total FROM pembelian 
                    WHERE tgl_pembelian BETWEEN '$today_start' AND '$today_end'";
            $result = mysqli_query($koneksi, $sql);
            
            if ($result) {
                $row = mysqli_fetch_assoc($result);
                $total = $row['total'] ?: 0;
                echo 'Rp ' . number_format($total, 0, ',', '.');
            } else {
                echo 'Rp 0';
            }
        ?>
    </p>
    <div class="mt-4 pt-4 border-t border-[#e2ddd5]">
        <a href="../transaksi/index.php" class="text-[#2e0a0a] hover:text-[#1a0505] text-sm font-medium flex items-center">
            Lihat laporan keuangan <i class="fas fa-arrow-right ml-2"></i>
        </a>
    </div>
</div>
      
      <!-- Total Reviews Card -->
      <div class="bg-white rounded-lg p-6 shadow-sm border border-[#e2ddd5]">
        <div class="flex items-center justify-between mb-4">
          <div class="flex items-center space-x-3 text-[#5c4d42]">
            <i class="fas fa-star text-[#8b5a2b] text-xl"></i>
            <span class="font-medium">Total Ulasan</span>
          </div>
          <span class="bg-[#f3f3f3] text-[#2e0a0a] px-3 py-1 rounded-full text-sm font-semibold">
            <?php
              $sql = "SELECT COUNT(*) as total FROM reviews";
              $result = mysqli_query($koneksi, $sql);
              $row = mysqli_fetch_assoc($result);
              echo $row['total'];
            ?>
          </span>
        </div>
        <p class="font-bold text-3xl text-[#3a1a1a]"><?php echo $row['total']; ?></p>
        <div class="mt-4 pt-4 border-t border-[#e2ddd5]">
          <a href="../ulasan/acc_review.php" class="text-[#2e0a0a] hover:text-[#1a0505] text-sm font-medium flex items-center">
            Lihat semua ulasan <i class="fas fa-arrow-right ml-2"></i>
          </a>
        </div>
      </div>
    </div>

    
<!-- Add this after the Recent Transactions Section -->
<div class="bg-white rounded-lg p-6 shadow-sm border border-[#e2ddd5] mb-8">
    <div class="flex justify-between items-center mb-6">
        <h3 class="text-xl font-bold text-[#2e0a0a]">Pendapatan Bulanan</h3>
        <div class="flex space-x-2">
            <button id="downloadChart" class="text-sm font-medium text-[#2e0a0a] hover:text-[#1a0505] bg-[#f3f3f3] px-3 py-1 rounded">
                <i class="fas fa-download mr-1"></i> Download Chart
            </button>
            <select id="yearSelect" class="text-sm font-medium text-[#2e0a0a] bg-[#f3f3f3] px-3 py-1 rounded border border-[#e2ddd5]">
                <?php
                // Generate year options from 2020 to current year
                $currentYear = date('Y');
                for ($year = 2020; $year <= $currentYear; $year++) {
                    $selected = ($year == $currentYear) ? 'selected' : '';
                    echo "<option value='$year' $selected>$year</option>";
                }
                ?>
            </select>
        </div>
    </div>
    
    <div class="chart-container" style="position: relative; height:400px; width:100%">
        <canvas id="revenueChart"></canvas>
    </div>
</div>
    
    <!-- Recent Orders Section -->
    <div class="bg-white rounded-lg p-6 shadow-sm border border-[#e2ddd5] mb-8">
      <div class="flex justify-between items-center mb-6">
        <h3 class="text-xl font-bold text-[#2e0a0a]">Pesanan Terbaru</h3>
        <a href="../pesanan/index.php" class="text-sm font-medium text-[#2e0a0a] hover:text-[#1a0505]">
          Lihat Semua <i class="fas fa-arrow-right ml-1"></i>
        </a>
      </div>
      
      <div class="table-responsive">
        <table class="min-w-full bg-white rounded-lg overflow-hidden">
          <thead class="bg-[#2e0a0a] text-white">
            <tr>
              <th class="py-3 px-4 text-left">ID Pesanan</th>
              <th class="py-3 px-4 text-left">Pelanggan</th>
              <th class="py-3 px-4 text-left">Tanggal</th>
              <th class="py-3 px-4 text-left">Total</th>
              <th class="py-3 px-4 text-left">Status</th>
    
            </tr>
          </thead>
          <tbody>
            <?php
              $sql = "SELECT p.id_pembelian, u.nama_pelanggan, p.tgl_pembelian, p.total_harga, t.status_pesanan 
                      FROM pembelian p
                      LEFT JOIN users u ON p.id_user = u.id_user
                      LEFT JOIN transaksi t ON p.id_pembelian = t.id_pembelian
                      ORDER BY p.tgl_pembelian DESC LIMIT 5";
              $result = mysqli_query($koneksi, $sql);
              
              if (mysqli_num_rows($result) > 0) {
                while($order = mysqli_fetch_assoc($result)) {
                  echo '<tr class="border-b border-gray-200 hover:bg-gray-50">';
                  echo '<td class="py-3 px-4">#' . $order['id_pembelian'] . '</td>';
                  echo '<td class="py-3 px-4">' . htmlspecialchars($order['nama_pelanggan'] ?: 'Tamu') . '</td>';
                  echo '<td class="py-3 px-4">' . date('d M Y', strtotime($order['tgl_pembelian'])) . '</td>';
                  echo '<td class="py-3 px-4">Rp ' . number_format($order['total_harga'], 0, ',', '.') . '</td>';
                  
                  // Status badge
                  $status = $order['status_pesanan'] ?? 'pesanan di proses';
                  $statusClass = '';
                  if ($status === 'pesanan selesai') $statusClass = 'completed';
                  elseif ($status === 'pesanan di proses') $statusClass = 'processing';
                  else $statusClass = 'inactive';
                  
                  echo '<td class="py-3 px-4"><span class="status-badge ' . $statusClass . '">' . ucfirst(str_replace('pesanan ', '', $status)) . '</span></td>';
                  
               
                }
              } else {
                echo '<tr><td colspan="6" class="py-4 px-4 text-center text-gray-500">Tidak ada pesanan terbaru</td></tr>';
              }
            ?>
          </tbody>
        </table>
      </div>
    </div>
    
    <!-- Recent Transactions Section -->
    <div class="bg-white rounded-lg p-6 shadow-sm border border-[#e2ddd5]">
      <div class="flex justify-between items-center mb-6">
        <h3 class="text-xl font-bold text-[#2e0a0a]">Transaksi Terbaru</h3>
        <a href="../transaksi/index.php" class="text-sm font-medium text-[#2e0a0a] hover:text-[#1a0505]">
          Lihat Semua <i class="fas fa-arrow-right ml-1"></i>
        </a>
      </div>
      
      <div class="table-responsive">
        <table class="min-w-full bg-white rounded-lg overflow-hidden">
          <thead class="bg-[#2e0a0a] text-white">
            <tr>
              <th class="py-3 px-4 text-left">ID Transaksi</th>
              <th class="py-3 px-4 text-left">ID Pesanan</th>
              <th class="py-3 px-4 text-left">Tanggal</th>
              <th class="py-3 px-4 text-left">Metode Pembayaran</th>
              <th class="py-3 px-4 text-left">Status</th>
              <th class="py-3 px-4 text-left">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php
              $sql = "SELECT t.id_transaksi, t.id_pembelian, t.tgl_transaksi, t.metode_pembayaran, t.status_pembayaran, 
                      k.nama_karyawan as kasir
                      FROM transaksi t
                      LEFT JOIN karyawan k ON t.id_kasir = k.id_karyawan
                      ORDER BY t.tgl_transaksi DESC LIMIT 5";
              $result = mysqli_query($koneksi, $sql);
              
              if (mysqli_num_rows($result) > 0) {
                while($transaction = mysqli_fetch_assoc($result)) {
                  echo '<tr class="border-b border-gray-200 hover:bg-gray-50">';
                  echo '<td class="py-3 px-4">#' . $transaction['id_transaksi'] . '</td>';
                  echo '<td class="py-3 px-4">#' . $transaction['id_pembelian'] . '</td>';
                  echo '<td class="py-3 px-4">' . date('d M Y H:i', strtotime($transaction['tgl_transaksi'])) . '</td>';
                  echo '<td class="py-3 px-4">' . ucfirst($transaction['metode_pembayaran']) . '</td>';
                  
                  // Payment status badge
                  $status = $transaction['status_pembayaran'];
                  $statusClass = $status === 'lunas' ? 'completed' : 'inactive';
                  
                  echo '<td class="py-3 px-4"><span class="status-badge ' . $statusClass . '">' . ucfirst($status) . '</span></td>';
                  
                  echo '<td class="py-3 px-4">';
                  echo '<div class="flex space-x-2">';
                  echo '<a href="../transaksi/detail.php?id=' . $transaction['id_transaksi'] . '" class="action-btn detail-btn">';
                  echo '<i class="fas fa-eye"></i> Lihat';
                  echo '</a>';
                  echo '</div>';
                  echo '</td>';
                  echo '</tr>';
                }
              } else {
                echo '<tr><td colspan="6" class="py-4 px-4 text-center text-gray-500">Tidak ada transaksi terbaru</td></tr>';
              }
            ?>
          </tbody>
        </table>
      </div>
    </div>
    <!-- Printable Report Section -->
<div class="bg-white rounded-lg p-6 shadow-sm border border-[#e2ddd5] mt-8" id="printableReport">
    <div class="flex justify-between items-center mb-6 no-print">
        <h3 class="text-xl font-bold text-[#2e0a0a]">Laporan Lengkap Restoran</h3>
        <div class="flex space-x-2">
            <button onclick="printReport()" class="bg-[#2e0a0a] text-white px-4 py-2 rounded hover:bg-[#1a0505] flex items-center">
                <i class="fas fa-print mr-2"></i> Cetak Laporan
            </button>
            <button onclick="generatePDF()" class="bg-[#B91C1C] text-white px-4 py-2 rounded hover:bg-[#991B1B] flex items-center">
                <i class="fas fa-file-pdf mr-2"></i> Export PDF
            </button>
        </div>
    </div>
    
    <div class="report-header mb-8 text-center">

        <h2 class="text-3xl font-bold text-[#2e0a0a]">Laporan Restoran</h2>
        <p class="text-lg text-gray-600">Periode: <?php echo date('F Y'); ?></p>
        <p class="text-sm text-gray-500">Dibuat pada: <?php echo date('d F Y H:i'); ?></p>
    </div>
    
    <!-- Summary Section -->
    <div class="mb-8 report-section">
        <h4 class="text-xl font-bold text-[#2e0a0a] border-b pb-2 mb-4">Ringkasan Bisnis</h4>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <?php
            // Total Revenue this month
            $currentMonth = date('m');
            $currentYear = date('Y');
            $sql = "SELECT SUM(total_harga) as total FROM pembelian 
                    WHERE MONTH(tgl_pembelian) = $currentMonth AND YEAR(tgl_pembelian) = $currentYear";
            $result = mysqli_query($koneksi, $sql);
            $monthlyTotal = mysqli_fetch_assoc($result)['total'] ?? 0;
            
            // Total Revenue all time
            $sql = "SELECT SUM(total_harga) as total FROM pembelian";
            $result = mysqli_query($koneksi, $sql);
            $allTimeTotal = mysqli_fetch_assoc($result)['total'] ?? 0;
            
            // Most popular menu item
            $sql = "SELECT m.nama_menu, COUNT(dp.id_menu) as total 
                    FROM detail_pembelian dp
                    JOIN menu m ON dp.id_menu = m.id_menu
                    GROUP BY dp.id_menu
                    ORDER BY total DESC LIMIT 1";
            $result = mysqli_query($koneksi, $sql);
            $popularMenu = mysqli_fetch_assoc($result);
            ?>
            
            <div class="bg-gray-50 p-4 rounded border">
                <p class="text-gray-600">Pendapatan Bulan Ini</p>
                <p class="text-2xl font-bold">Rp <?php echo number_format($monthlyTotal, 0, ',', '.'); ?></p>
                <p class="text-sm text-gray-500 mt-1"><?php echo date('F Y'); ?></p>
            </div>
            
            <div class="bg-gray-50 p-4 rounded border">
                <p class="text-gray-600">Total Pendapatan</p>
                <p class="text-2xl font-bold">Rp <?php echo number_format($allTimeTotal, 0, ',', '.'); ?></p>
                <p class="text-sm text-gray-500 mt-1">Sejak awal bisnis</p>
            </div>
            
            <div class="bg-gray-50 p-4 rounded border">
                <p class="text-gray-600">Menu Paling Laris</p>
                <p class="text-xl font-bold"><?php echo $popularMenu['nama_menu'] ?? '-'; ?></p>
                <p class="text-sm"><?php echo ($popularMenu['total'] ?? 0) . ' kali dipesan'; ?></p>
            </div>
        </div>
    </div>
    
    <!-- Detailed Sections -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-8 report-section">
        <!-- Customer Data -->
        <div>
            <h4 class="text-xl font-bold text-[#2e0a0a] border-b pb-2 mb-4">5 Pelanggan Teratas</h4>
            <div class="overflow-x-auto">
                <table class="min-w-full bg-white">
                    <thead class="bg-[#2e0a0a] text-white">
                        <tr>
                            <th class="py-2 px-4 text-left">No</th>
                            <th class="py-2 px-4 text-left">Nama</th>
                            <th class="py-2 px-4 text-left">Total Pesanan</th>
                            <th class="py-2 px-4 text-left">Total Belanja</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $sql = "SELECT u.nama_pelanggan, u.username, 
                                COUNT(p.id_pembelian) as total_orders,
                                SUM(p.total_harga) as total_spent
                                FROM users u
                                LEFT JOIN pembelian p ON u.id_user = p.id_user
                                WHERE u.role = 'Pelanggan'
                                GROUP BY u.id_user
                                ORDER BY total_spent DESC
                                LIMIT 5";
                        $result = mysqli_query($koneksi, $sql);
                        
                        if (mysqli_num_rows($result) > 0) {
                            $no = 1;
                            while($customer = mysqli_fetch_assoc($result)) {
                                echo '<tr class="border-b">';
                                echo '<td class="py-2 px-4">' . $no++ . '</td>';
                                echo '<td class="py-2 px-4">' . htmlspecialchars($customer['nama_pelanggan']) . '</td>';
                                echo '<td class="py-2 px-4">' . $customer['total_orders'] . '</td>';
                                echo '<td class="py-2 px-4">Rp ' . number_format($customer['total_spent'] ?? 0, 0, ',', '.') . '</td>';
                                echo '</tr>';
                            }
                        } else {
                            echo '<tr><td colspan="4" class="py-2 px-4 text-center">Tidak ada data pelanggan</td></tr>';
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Staff Data -->
        <div>
            <h4 class="text-xl font-bold text-[#2e0a0a] border-b pb-2 mb-4">5 Karyawan Teratas</h4>
            <div class="overflow-x-auto">
                <table class="min-w-full bg-white">
                    <thead class="bg-[#2e0a0a] text-white">
                        <tr>
                            <th class="py-2 px-4 text-left">No</th>
                            <th class="py-2 px-4 text-left">Nama</th>
                            <th class="py-2 px-4 text-left">Posisi</th>
                            <th class="py-2 px-4 text-left">Total Transaksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $sql = "SELECT k.nama_karyawan, k.posisi, COUNT(t.id_transaksi) as total_transactions
                                FROM karyawan k
                                LEFT JOIN transaksi t ON k.id_karyawan = t.id_kasir
                                GROUP BY k.id_karyawan
                                ORDER BY total_transactions DESC
                                LIMIT 5";
                        $result = mysqli_query($koneksi, $sql);
                        
                        if (mysqli_num_rows($result) > 0) {
                            $no = 1;
                            while($staff = mysqli_fetch_assoc($result)) {
                                echo '<tr class="border-b">';
                                echo '<td class="py-2 px-4">' . $no++ . '</td>';
                                echo '<td class="py-2 px-4">' . htmlspecialchars($staff['nama_karyawan']) . '</td>';
                                echo '<td class="py-2 px-4">' . htmlspecialchars($staff['posisi']) . '</td>';
                                echo '<td class="py-2 px-4">' . $staff['total_transactions'] . '</td>';
                                echo '</tr>';
                            }
                        } else {
                            echo '<tr><td colspan="4" class="py-2 px-4 text-center">Tidak ada data karyawan</td></tr>';
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Monthly Performance -->
    <div class="mb-8 report-section">
        <h4 class="text-xl font-bold text-[#2e0a0a] border-b pb-2 mb-4">Performa Bulanan</h4>
        <div class="chart-container" style="position: relative; height:300px; width:100%">
            <canvas id="reportChart"></canvas>
        </div>
    </div>
    
    <!-- Recent Orders -->
    <div class="mb-8 report-section">
        <h4 class="text-xl font-bold text-[#2e0a0a] border-b pb-2 mb-4">5 Pesanan Terakhir</h4>
        <div class="overflow-x-auto">
            <table class="min-w-full bg-white">
                <thead class="bg-[#2e0a0a] text-white">
                    <tr>
                        <th class="py-2 px-4 text-left">ID Pesanan</th>
                        <th class="py-2 px-4 text-left">Pelanggan</th>
                        <th class="py-2 px-4 text-left">Tanggal</th>
                        <th class="py-2 px-4 text-left">Total</th>
                        <th class="py-2 px-4 text-left">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sql = "SELECT p.id_pembelian, u.nama_pelanggan, p.tgl_pembelian, p.total_harga, t.status_pesanan 
                            FROM pembelian p
                            LEFT JOIN users u ON p.id_user = u.id_user
                            LEFT JOIN transaksi t ON p.id_pembelian = t.id_pembelian
                            ORDER BY p.tgl_pembelian DESC LIMIT 5";
                    $result = mysqli_query($koneksi, $sql);
                    
                    if (mysqli_num_rows($result) > 0) {
                        while($order = mysqli_fetch_assoc($result)) {
                            echo '<tr class="border-b">';
                            echo '<td class="py-2 px-4">#' . $order['id_pembelian'] . '</td>';
                            echo '<td class="py-2 px-4">' . htmlspecialchars($order['nama_pelanggan'] ?: 'Tamu') . '</td>';
                            echo '<td class="py-2 px-4">' . date('d M Y', strtotime($order['tgl_pembelian'])) . '</td>';
                            echo '<td class="py-2 px-4">Rp ' . number_format($order['total_harga'], 0, ',', '.') . '</td>';
                            
                            // Status
                            $status = $order['status_pesanan'] ?? 'pesanan di proses';
                            echo '<td class="py-2 px-4">' . ucfirst(str_replace('pesanan ', '', $status)) . '</td>';
                            echo '</tr>';
                        }
                    } else {
                        echo '<tr><td colspan="5" class="py-2 px-4 text-center">Tidak ada pesanan</td></tr>';
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Recent Reviews -->
    <div class="report-section">
        <h4 class="text-xl font-bold text-[#2e0a0a] border-b pb-2 mb-4">Ulasan Terbaru</h4>
        <div class="space-y-4">
            <?php
            $sql = "SELECT r.rating, r.review, r.created_at, u.nama_pelanggan
                    FROM reviews r
                    JOIN users u ON r.id_user = u.id_user
                    WHERE r.is_approved = 1 AND r.is_deleted = 0
                    ORDER BY r.created_at DESC
                    LIMIT 3";
            $result = mysqli_query($koneksi, $sql);

            if (mysqli_num_rows($result)) {
                while ($review = mysqli_fetch_assoc($result)) {
                    $stars = str_repeat('★', $review['rating']) . str_repeat('☆', 5 - $review['rating']);
                    echo '<div class="border rounded p-4">';
                    echo '<div class="flex justify-between items-start mb-2">';
                    echo '<div>';
                    echo '<p class="font-bold">' . htmlspecialchars($review['nama_pelanggan']) . '</p>';
                    echo '</div>';
                    echo '<div class="text-yellow-500">' . $stars . '</div>';
                    echo '</div>';
                    echo '<p class="text-gray-700">' . nl2br(htmlspecialchars($review['review'])) . '</p>';
                    echo '<p class="text-sm text-gray-500 mt-2">' . date('d F Y', strtotime($review['created_at'])) . '</p>';
                    echo '</div>';
                }
            } else {
                echo '<p class="text-gray-500">Belum ada ulasan</p>';
            }
            ?>
        </div>
    </div>

    <!-- Report Footer -->
    <div class="mt-12 pt-4 border-t text-center text-sm text-gray-500">
        <p>Laporan ini dibuat secara otomatis oleh Sistem Manajemen Restoran</p>
        <p class="mt-2">© <?php echo date('Y'); ?> Restoran Anda. All rights reserved.</p>
    </div>
</div>
  </main>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.0.0"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script>
// Function to fetch monthly revenue data
function fetchMonthlyRevenue(year) {
    return fetch(`get_monthly_revenue.php?year=${year}`)
        .then(response => response.json())
        .then(data => {
            return data;
        });
}

// Initialize chart
let revenueChart;
async function initChart() {
    const year = document.getElementById('yearSelect').value;
    const data = await fetchMonthlyRevenue(year);
    
    const ctx = document.getElementById('revenueChart').getContext('2d');
    
    if (revenueChart) {
        revenueChart.destroy();
    }
    
    revenueChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Ags', 'Sep', 'Okt', 'Nov', 'Des'],
            datasets: [{
                label: 'Pendapatan (Rp)',
                data: data.monthlyRevenue,
                backgroundColor: 'rgba(46, 10, 10, 0.7)',
                borderColor: 'rgba(46, 10, 10, 1)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return 'Rp ' + value.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
                        }
                    }
                }
            },
            plugins: {
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return 'Rp ' + context.raw.toLocaleString('id-ID');
                        }
                    }
                },
                datalabels: {
                    display: false
                }
            }
        },
        plugins: [ChartDataLabels]
    });
}

// Year select change event
document.getElementById('yearSelect').addEventListener('change', initChart);

// Download chart as image
document.getElementById('downloadChart').addEventListener('click', function() {
    const chartElement = document.getElementById('revenueChart');
    
    html2canvas(chartElement).then(canvas => {
        const link = document.createElement('a');
        link.download = 'Pendapatan-Bulanan-' + document.getElementById('yearSelect').value + '.png';
        link.href = canvas.toDataURL('image/png');
        link.click();
    });
});

// Initialize chart on page load
document.addEventListener('DOMContentLoaded', initChart);
    const navButtons = {
      dashboard: document.getElementById('nav-dashboard'),
      akun: document.getElementById('nav-akun'),
      menu: document.getElementById('nav-menu'),
      pesanan: document.getElementById('nav-pesanan'),
      transaksi: document.getElementById('nav-transaksi'),
      review: document.getElementById('nav-review'),
    };

    function clearActiveNav() {
      Object.values(navButtons).forEach(btn => {
        if (btn) {
          btn.classList.remove('bg-[#3a1a1a]', 'rounded-md', 'px-4', 'py-2', 'cursor-default', 'font-extrabold');
          btn.disabled = false;
        }
      });
    }

    function setActivePage(pageKey) {
      clearActiveNav();

      // active nav button style
      const btn = navButtons[pageKey];
      if (btn) {
        btn.classList.add('bg-[#3a1a1a]', 'rounded-md', 'px-4', 'py-2', 'cursor-default', 'font-extrabold');
        btn.disabled = true;
      }

      // Update page 
      let titles = {
        dashboard: 'Dashboard',
        akun: 'Manajemen Akun',
        menu: 'Manajemen Menu',
        pesanan: 'Manajemen Pesanan',
        transaksi: 'Transaksi',
        review: 'Ulasan',
      };
      document.getElementById('page-title').textContent = titles[pageKey];
    }

    
    Object.entries(navButtons).forEach(([key, btn]) => {
      if (btn) {
        btn.addEventListener('click', () => setActivePage(key));
      }
    }); 
    
    
    setActivePage('dashboard');

    // Function to print the report
function printReport() {
    // Create a new window
    const printWindow = window.open('', '_blank');
    
    // Add styles
    printWindow.document.write(`
        <html>
        <head>
            <title>Laporan Restoran - <?php echo date('F Y'); ?></title>
            <style>
                @page {
                    size: A4;
                    margin: 15mm 10mm;
                }
                body { 
                    font-family: "Times New Roman", serif; 
                    margin: 0; 
                    padding: 0; 
                    color: #000;
                    font-size: 12pt;
                }
                .report-header { 
                    text-align: center; 
                    margin-bottom: 20px;
                    padding-bottom: 20px;
                    border-bottom: 1px solid #ddd;
                }
                .report-header h2 { 
                    font-size: 24pt; 
                    margin-bottom: 5px; 
                    color: #2e0a0a;
                }
                .report-header p { 
                    margin: 5px 0; 
                    font-size: 11pt;
                }
                table { 
                    width: 100%; 
                    border-collapse: collapse; 
                    margin-bottom: 20px;
                    font-size: 10pt;
                }
                th, td { 
                    border: 1px solid #ddd; 
                    padding: 8px; 
                    text-align: left;
                }
                th { 
                    background-color: #2e0a0a; 
                    color: white; 
                    font-weight: bold;
                }
                .chart-container { 
                    height: 300px; 
                    margin-bottom: 30px;
                    page-break-inside: avoid;
                }
                .report-section { 
                    margin-bottom: 30px;
                    page-break-inside: avoid;
                }
                .text-center { text-align: center; }
                .text-right { text-align: right; }
                .text-bold { font-weight: bold; }
                .border-b { border-bottom: 1px solid #ddd; }
                .pb-2 { padding-bottom: 8px; }
                .mb-4 { margin-bottom: 16px; }
                .mt-12 { margin-top: 48px; }
                .pt-4 { padding-top: 16px; }
                .border-t { border-top: 1px solid #ddd; }
                .review-box {
                    border: 1px solid #ddd;
                    border-radius: 4px;
                    padding: 12px;
                    margin-bottom: 12px;
                }
                .stars {
                    color: #FFD700;
                    font-size: 14pt;
                    margin-bottom: 8px;
                }
            </style>
        </head>
        <body>
    `);
    
    // Add the report content
    const reportContent = document.getElementById('printableReport').innerHTML;
    
    // Clean up the content for printing
    let cleanContent = reportContent
        .replace(/<div class="no-print[^"]*">.*?<\/div>/g, '') // Remove no-print elements
        .replace(/<button[^>]*>.*?<\/button>/g, '') // Remove all buttons
        .replace(/<canvas[^>]*>.*?<\/canvas>/g, '<div class="chart-container"><p>Chart akan ditampilkan di PDF</p></div>') // Replace canvas
        .replace(/<img[^>]*>/g, '') // Remove images
        .replace(/class="[^"]*"/g, '') // Remove all classes
        .replace(/style="[^"]*"/g, ''); // Remove all styles
    
    printWindow.document.write(cleanContent);
    printWindow.document.write('</body></html>');
    
    // Close the document
    printWindow.document.close();
    
    // Wait for content to load before printing
    printWindow.onload = function() {
        setTimeout(() => {
            printWindow.print();
            printWindow.close();
        }, 500);
    };
}

// Function to generate PDF
function generatePDF() {
    // Show loading message
    const loadingDiv = document.createElement('div');
    loadingDiv.style.position = 'fixed';
    loadingDiv.style.top = '0';
    loadingDiv.style.left = '0';
    loadingDiv.style.width = '100%';
    loadingDiv.style.height = '100%';
    loadingDiv.style.backgroundColor = 'rgba(0,0,0,0.7)';
    loadingDiv.style.display = 'flex';
    loadingDiv.style.justifyContent = 'center';
    loadingDiv.style.alignItems = 'center';
    loadingDiv.style.zIndex = '9999';
    loadingDiv.innerHTML = `
        <div style="background: white; padding: 30px; border-radius: 8px; text-align: center;">
            <i class="fas fa-spinner fa-spin fa-3x" style="color: #2e0a0a;"></i>
            <p style="margin-top: 20px; font-size: 18px;">Mempersiapkan PDF...</p>
        </div>
    `;
    document.body.appendChild(loadingDiv);
    
    // Get the report element
    const element = document.getElementById('printableReport');
    
    // Options for html2canvas
    const options = {
        scale: 2, // Higher quality
        useCORS: true, // Allow cross-origin images
        allowTaint: true, // Allow tainted images
        scrollX: 0,
        scrollY: 0,
        windowWidth: element.scrollWidth,
        windowHeight: element.scrollHeight
    };
    
    // Use html2canvas to capture the report
    html2canvas(element, options).then(canvas => {
        // Create PDF
        const { jsPDF } = window.jspdf;
        const pdf = new jsPDF('p', 'mm', 'a4');
        
        // Calculate the PDF dimensions
        const imgWidth = 190; // A4 width in mm (210 - margins)
        const pageHeight = 277; // A4 height in mm (297 - margins)
        const imgHeight = canvas.height * imgWidth / canvas.width;
        
        let heightLeft = imgHeight;
        let position = 10; // Top margin
        const imgData = canvas.toDataURL('image/png', 1.0);
        
        // Add first page
        pdf.addImage(imgData, 'PNG', 10, position, imgWidth, imgHeight);
        heightLeft -= pageHeight;
        
        // Add additional pages if needed
        while (heightLeft >= 0) {
            position = heightLeft - imgHeight;
            pdf.addPage();
            pdf.addImage(imgData, 'PNG', 10, position, imgWidth, imgHeight);
            heightLeft -= pageHeight;
        }
        
        // Save the PDF
        pdf.save('Laporan_Restoran_' + new Date().toISOString().slice(0, 10) + '.pdf');
        
        // Remove loading message
        document.body.removeChild(loadingDiv);
    }).catch(error => {
        console.error('Error generating PDF:', error);
        document.body.removeChild(loadingDiv);
        alert('Gagal membuat PDF. Silakan coba lagi.');
    });
}

// Initialize report chart
let reportChart;
async function initReportChart() {
    const year = document.getElementById('yearSelect').value;
    const data = await fetchMonthlyRevenue(year);
    
    const ctx = document.getElementById('reportChart').getContext('2d');
    
    if (reportChart) {
        reportChart.destroy();
    }
    
    reportChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Ags', 'Sep', 'Okt', 'Nov', 'Des'],
            datasets: [{
                label: 'Pendapatan Bulanan (Rp)',
                data: data.monthlyRevenue,
                backgroundColor: 'rgba(46, 10, 10, 0.1)',
                borderColor: 'rgba(46, 10, 10, 1)',
                borderWidth: 2,
                tension: 0.3,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            if (value >= 1000000) {
                                return 'Rp ' + (value/1000000).toFixed(1) + ' jt';
                            } else if (value >= 1000) {
                                return 'Rp ' + (value/1000).toFixed(1) + ' rb';
                            }
                            return 'Rp ' + value;
                        }
                    }
                }
            },
            plugins: {
                legend: {
                    position: 'top',
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return 'Rp ' + context.raw.toLocaleString('id-ID');
                        }
                    }
                }
            }
        }
    });
}

// Initialize all charts when page loads
document.addEventListener('DOMContentLoaded', function() {
    initChart();
    initReportChart();
});
</script>
</body>
</html>