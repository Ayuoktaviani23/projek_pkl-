<?php
session_start();
// Check if admin is logged in
if (!isset($_SESSION['id_karyawan'])) {
    header("Location:../login/index.php");
    exit;
}

include '../../koneksi.php';

// Get user position from session or database
$user_position = $_SESSION['posisi'] ?? '';
$is_barista = ($user_position == 'Barista');

// Handle search and filters
$search = isset($_GET['search']) ? mysqli_real_escape_string($koneksi, $_GET['search']) : '';
$status_pembayaran = isset($_GET['status_pembayaran']) ? $_GET['status_pembayaran'] : '';
$status_pesanan = isset($_GET['status_pesanan']) ? $_GET['status_pesanan'] : '';
$date_range = isset($_GET['date_range']) ? $_GET['date_range'] : '';
$metode_pengambilan = isset($_GET['metode_pengambilan']) ? $_GET['metode_pengambilan'] : '';

// Pagination setup
$per_page = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$start = ($page > 1) ? ($page * $per_page) - $per_page : 0;

// Build base query
$query = "
    SELECT 
        p.id_pembelian,
        t.id_transaksi,
        u.username,
        u.nama_pelanggan,
        u.no_telepon,
        GROUP_CONCAT(m.nama_menu SEPARATOR ', ') AS menu_items,
        GROUP_CONCAT(dp.kuantitas SEPARATOR ', ') AS quantities,
        SUM(dp.kuantitas) AS total_quantity,
        p.total_harga,
        p.metode_pengambilan,
        p.nama_outlet,
        p.tgl_pembelian,
        t.metode_pembayaran,
        t.status_pembayaran,
        t.status_pesanan,
        t.bukti_pembayaran,
        k.nama_karyawan AS nama_barista,
        t.id_barista,
        t.nama_pengirim,
        p.id_meja,
        meja.nomor_meja
    FROM 
        pembelian p
    JOIN 
        transaksi t ON p.id_pembelian = t.id_pembelian
    JOIN 
        users u ON p.id_user = u.id_user
    JOIN 
        detail_pembelian dp ON p.id_pembelian = dp.id_pembelian
    JOIN 
        menu m ON dp.id_menu = m.id_menu
    LEFT JOIN 
        karyawan k ON t.id_barista = k.id_karyawan
    LEFT JOIN
        meja ON p.id_meja = meja.id_meja
    WHERE 1=1
";

// Add search condition
if (!empty($search)) {
    $query .= " AND (p.id_pembelian LIKE '%$search%' 
              OR u.nama_pelanggan LIKE '%$search%' 
              OR u.username LIKE '%$search%'
              OR m.nama_menu LIKE '%$search%')";
}

// Add payment status filter
if (!empty($status_pembayaran) && $status_pembayaran != 'all') {
    $query .= " AND t.status_pembayaran = '$status_pembayaran'";
}

// Add order status filter
if (!empty($status_pesanan) && $status_pesanan != 'all') {
    $query .= " AND t.status_pesanan = '$status_pesanan'";
}

// Add delivery method filter
if (!empty($metode_pengambilan) && $metode_pengambilan != 'all') {
    $query .= " AND p.metode_pengambilan = '$metode_pengambilan'";
}

// Add date range filter
if (!empty($date_range)) {
    $dates = explode(' - ', $date_range);
    if (count($dates) == 2) {
        $start_date = date('Y-m-d', strtotime(trim($dates[0])));
        $end_date = date('Y-m-d', strtotime(trim($dates[1])));
        $query .= " AND DATE(p.tgl_pembelian) BETWEEN '$start_date' AND '$end_date'";
    }
}

$query .= " GROUP BY p.id_pembelian, t.id_transaksi";
$query .= " ORDER BY p.tgl_pembelian DESC, p.id_pembelian DESC";

// Count total orders for pagination
$countQuery = str_replace("GROUP_CONCAT(m.nama_menu SEPARATOR ', ') AS menu_items, GROUP_CONCAT(dp.kuantitas SEPARATOR ', ') AS quantities, SUM(dp.kuantitas) AS total_quantity,", "", $query);
$countQuery = "SELECT COUNT(*) as total FROM (" . str_replace("LIMIT $start, $per_page", "", $countQuery) . ") as counted";
$countResult = mysqli_query($koneksi, $countQuery);
$totalOrders = mysqli_fetch_assoc($countResult)['total'];
$total_pages = ceil($totalOrders / $per_page);

// Add pagination to main query
$query .= " LIMIT $start, $per_page";

$result = mysqli_query($koneksi, $query);
$orders = mysqli_fetch_all($result, MYSQLI_ASSOC);

// Function to get status badge class
function getStatusBadgeClass($status) {
    switch(strtolower($status)) {
        case 'pesanan selesai':
        case 'pesanan selesai di antar':
        case 'lunas':
            return 'completed';
        case 'dibatalkan':
            return 'inactive';
        case 'pesanan di proses':
            return 'processing';
        case 'pesanan sedang di buat':
            return 'processing';
        case 'pesanan di antar':
            return 'delivered';
        default:
            return '';
    }
}

// Handle update status pesanan - only for Baristas
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status']) && $is_barista) {
    $id_transaksi = $_POST['id_transaksi'];
    $status_pesanan = $_POST['status_pesanan'];
    $nama_pengirim = isset($_POST['nama_pengirim']) ? $_POST['nama_pengirim'] : null;
    $id_barista = $_SESSION['id_karyawan'];

    // Start transaction
    mysqli_begin_transaction($koneksi);

    try {
        // Update transaction status
        $update_query = "UPDATE transaksi SET status_pesanan = ?, id_barista = ?";
        
        // For delivery orders, add delivery person name
        if ($status_pesanan === 'pesanan di antar' && $nama_pengirim) {
            $update_query .= ", nama_pengirim = ?";
        }
        
        $update_query .= " WHERE id_transaksi = ?";
        
        $stmt = mysqli_prepare($koneksi, $update_query);
        
        if ($status_pesanan === 'pesanan di antar' && $nama_pengirim) {
            mysqli_stmt_bind_param($stmt, "sisi", $status_pesanan, $id_barista, $nama_pengirim, $id_transaksi);
        } else {
            mysqli_stmt_bind_param($stmt, "sii", $status_pesanan, $id_barista, $id_transaksi);
        }
        
        mysqli_stmt_execute($stmt);
        
        // Commit transaction
        mysqli_commit($koneksi);
        $_SESSION['success_message'] = "Status pesanan berhasil diperbarui!";
    } catch (Exception $e) {
        // Rollback transaction on error
        mysqli_rollback($koneksi);
        $_SESSION['error_message'] = "Gagal memperbarui status pesanan: " . $e->getMessage();
    }
    
    header("Location: index.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Pesanan - Coffee Inventory</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css">
    <style>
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
        .status-badge.delivered {
            background-color: #E0E7FF;
            color: #3730A3;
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
        .status-btn {
            background-color: #4B2E05;
            color: white;
        }
        .table-responsive {
            overflow-x: auto;
            width: 100%;
        }
        .payment-proof {
            width: 80px;
            height: 50px;
            object-fit: cover;
            border-radius: 4px;
            cursor: pointer;
            transition: transform 0.3s;
        }
        .payment-proof:hover {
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
        .filter-container {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        .filter-item {
            display: flex;
            flex-direction: column;
            min-width: 200px;
        }
        .filter-label {
            margin-bottom: 5px;
            font-weight: 500;
        }
        .modal {
            display: none;
            position: fixed;
            z-index: 100;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.7);
        }
        .modal-content {
            background-color: #fefefe;
            margin: 10% auto;
            padding: 20px;
            border-radius: 8px;
            max-width: 500px;
        }
        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        .pagination {
            display: flex;
            justify-content: center;
            margin-top: 20px;
        }
        .pagination a {
            padding: 8px 16px;
            margin: 0 4px;
            border: 1px solid #ddd;
            color: #333;
            text-decoration: none;
            border-radius: 4px;
        }
        .pagination a.active {
            background-color: #2e0a0a;
            color: white;
            border: 1px solid #2e0a0a;
        }
        .pagination a:hover:not(.active) {
            background-color: #ddd;
        }
        .table-row:hover {
            background-color: #F9FAFB;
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
        
        /* Filter button */
        .filter-btn {
            background-color: #2e0a0a;
            color: white;
        }
        .filter-btn:hover {
            background-color: #1a0505;
        }
        
        /* Reset button */
        .reset-btn {
            background-color: #6b7280;
            color: white;
        }
        .reset-btn:hover {
            background-color: #4b5563;
        }
    </style>
</head>
<body class="bg-gray-100">
    <!-- Include sidebar -->
    <?php include '../sidebar/sidebar.php'; ?>
    
    <!-- Main Content -->
    <main class="main-content">
        <div class="bg-white p-6 rounded-lg shadow-md">
            <div class="flex justify-between items-center mb-6">
                <h1 class="text-2xl font-bold text-[#2e0a0a]">Manajemen Pesanan</h1>
                
                <!-- Search Form -->
                <form method="GET" class="search-container">
                    <input type="text" name="search" placeholder="Cari ID/Nama/Menu..." 
                           class="search-input border border-gray-300 rounded-l px-4 py-2 focus:outline-none focus:ring-2 focus:ring-[#2e0a0a] focus:border-transparent" 
                           value="<?= htmlspecialchars($search) ?>">
                    <button type="submit" class="btn-primary px-4 py-2 rounded-r hover:bg-[#1a0505] transition">
                        <i class="fas fa-search"></i>
                    </button>
                </form>
            </div>
            
            <!-- Filter Section -->
            <form method="GET" class="mb-6">
                <div class="filter-container">
                    <div class="filter-item">
                        <label class="filter-label">Status Pembayaran</label>
                        <select name="status_pembayaran" class="border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#2e0a0a]">
                            <option value="all" <?= $status_pembayaran == 'all' ? 'selected' : '' ?>>Semua Status</option>
                            <option value="lunas" <?= $status_pembayaran == 'lunas' ? 'selected' : '' ?>>Lunas</option>
                            <option value="belum lunas" <?= $status_pembayaran == 'belum lunas' ? 'selected' : '' ?>>Belum Lunas</option>
                        </select>
                    </div>
                    
                    <div class="filter-item">
                        <label class="filter-label">Status Pesanan</label>
                        <select name="status_pesanan" class="border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#2e0a0a]">
                            <option value="all" <?= $status_pesanan == 'all' ? 'selected' : '' ?>>Semua Status</option>
                            <option value="pesanan di proses" <?= $status_pesanan == 'pesanan di proses' ? 'selected' : '' ?>>Pesanan di Proses</option>
                            <option value="pesanan sedang di buat" <?= $status_pesanan == 'pesanan sedang di buat' ? 'selected' : '' ?>>Pesanan Sedang di Buat</option>
                            <option value="pesanan di antar" <?= $status_pesanan == 'pesanan di antar' ? 'selected' : '' ?>>Pesanan di Antar</option>
                            <option value="pesanan selesai di antar" <?= $status_pesanan == 'pesanan selesai di antar' ? 'selected' : '' ?>>Pesanan Selesai di Antar</option>
                            <option value="pesanan selesai" <?= $status_pesanan == 'pesanan selesai' ? 'selected' : '' ?>>Pesanan Selesai</option>
                        </select>
                    </div>
                    <div class="filter-item">
                        <label class="filter-label">Metode Pengambilan</label>
                        <select name="metode_pengambilan" class="border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#2e0a0a]">
                            <option value="all" <?= $metode_pengambilan == 'all' ? 'selected' : '' ?>>Semua Metode</option>
                            <option value="ambil di tempat" <?= $metode_pengambilan == 'ambil di tempat' ? 'selected' : '' ?>>Ambil di Tempat</option>
                            <option value="antar" <?= $metode_pengambilan == 'antar' ? 'selected' : '' ?>>Antar</option>
                        </select>
                    </div>                
                    <div class="filter-item">
                        <label class="filter-label">Tanggal Pesanan</label>
                        <input type="text" name="date_range" id="date_range" class="border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#2e0a0a]" 
                               value="<?= htmlspecialchars($date_range) ?>" placeholder="Pilih rentang tanggal">
                    </div>
                    
                    <div class="filter-item self-end">
                        <button type="submit" class="filter-btn text-white px-4 py-2 rounded hover:bg-[#1a0505] transition">
                            <i class="fas fa-filter mr-2"></i>Filter
                        </button>
                        <a href="index.php" class="ml-2 reset-btn px-4 py-2 rounded hover:bg-gray-600 transition">
                            <i class="fas fa-sync-alt mr-2"></i>Reset
                        </a>
                    </div>
                </div>
            </form>
            
            <!-- Success/Error messages -->
            <?php if (isset($_SESSION['success_message'])): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                    <?= $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error_message'])): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                    <?= $_SESSION['error_message']; unset($_SESSION['error_message']); ?>
                </div>
            <?php endif; ?>
            
            <div class="table-responsive">
                <table class="min-w-full bg-white rounded-lg overflow-hidden">
                    <thead class="table-header text-white">
                        <tr>
                            <th class="py-3 px-4 text-left">ID Pesanan</th>
                            <th class="py-3 px-4 text-left">Pelanggan</th>
                            <th class="py-3 px-4 text-left">Menu</th>
                            <th class="py-3 px-4 text-left">Total</th>
                            <th class="py-3 px-4 text-left">Metode</th>
                            <th class="py-3 px-4 text-left">Meja</th>
                            <th class="py-3 px-4 text-left">Status Bayar</th>
                            <th class="py-3 px-4 text-left">Status Pesanan</th>
                            <th class="py-3 px-4 text-left">Tanggal</th>
                            <th class="py-3 px-4 text-left">Barista</th>
                            <th class="py-3 px-4 text-left">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($orders) > 0): ?>
                            <?php foreach ($orders as $index => $order): ?>
                                <tr class="border-b border-gray-200 hover:bg-gray-50">
                                    <td class="table-cell"><?= $order['id_pembelian'] ?></td>
                                    <td class="table-cell">
                                        <div class="font-medium"><?= htmlspecialchars($order['nama_pelanggan']) ?></div>
                                        <div class="text-sm text-gray-500">
                                            @<?= htmlspecialchars($order['username']) ?>
                                        </div>
                                    </td>
                                    <td class="table-cell">
                                        <div class="font-medium"><?= htmlspecialchars($order['menu_items']) ?></div>
                                        <div class="text-sm text-gray-500">
                                            Total: <?= $order['total_quantity'] ?> item
                                        </div>
                                    </td>
                                    <td class="table-cell">Rp <?= number_format($order['total_harga'], 0, ',', '.') ?></td>
                                    <td class="table-cell">
                                        <div class="font-medium"><?= htmlspecialchars($order['metode_pembayaran']) ?></div>
                                        <div class="text-sm text-gray-500">
                                            <?= htmlspecialchars($order['metode_pengambilan']) ?>
                                        </div>
                                    </td>
                                    <td class="table-cell">
                                        <?= $order['nomor_meja'] ? 'Meja ' . htmlspecialchars($order['nomor_meja']) : '-' ?>
                                    </td>
                                    <td class="table-cell">
                                        <span class="status-badge <?= $order['status_pembayaran'] === 'lunas' ? 'completed' : 'inactive' ?>">
                                            <?= ucfirst($order['status_pembayaran']) ?>
                                        </span>
                                    </td>
                                    <td class="table-cell">
                                        <span class="status-badge <?= getStatusBadgeClass($order['status_pesanan']) ?>">
                                            <?= ucfirst($order['status_pesanan']) ?>
                                        </span>
                                    </td>
                                    <td class="table-cell"><?= date('d M Y H:i', strtotime($order['tgl_pembelian'])) ?></td>
                                    <td class="table-cell"><?= $order['nama_barista'] ? htmlspecialchars($order['nama_barista']) : '-' ?></td>
                                    <td class="table-cell">
                                        <div class="flex flex-wrap gap-2">
                                            <a href="../transaksi/detail.php?id=<?= $order['id_transaksi']; ?>" class="action-btn detail-btn">
                                                <i class="fas fa-eye"></i> Detail
                                            </a>
                                            <?php if ($is_barista && $order['status_pesanan'] !== 'pesanan selesai' && $order['status_pesanan'] !== 'pesanan selesai di antar' && $order['status_pesanan'] !== 'dibatalkan'): ?>
                                            <button onclick="showEditModal(<?= htmlspecialchars(json_encode($order)) ?>)" class="action-btn status-btn">
                                                <i class="fas fa-edit"></i> Status
                                            </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="11" class="py-4 px-4 text-center text-gray-500">
                                    Tidak ada data pesanan yang ditemukan.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
            <div class="pagination mt-6">
                <?php if ($page > 1): ?>
                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => 1])) ?>">&laquo; First</a>
                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">&lsaquo; Prev</a>
                <?php endif; ?>
                
                <?php 
                $start_page = max(1, $page - 2);
                $end_page = min($total_pages, $start_page + 4);
                $start_page = max(1, $end_page - 4);
                
                for ($i = $start_page; $i <= $end_page; $i++): ?>
                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" <?= $i == $page ? 'class="active"' : '' ?>>
                        <?= $i ?>
                    </a>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">Next &rsaquo;</a>
                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $total_pages])) ?>">Last &raquo;</a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </main>
    <!-- Edit Status Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h2 class="text-xl font-bold mb-4">Update Status Pesanan #<span id="editModalOrderId"></span></h2>
            <form id="statusForm" method="POST">
                <input type="hidden" name="id_transaksi" id="editIdTransaksi">
                <input type="hidden" name="update_status" value="1">
                
                <div class="mb-4">
                    <label class="block text-gray-700 mb-2">Metode Pengambilan:</label>
                    <div id="editMetodePengambilan" class="p-2 bg-gray-100 rounded"></div>
                </div>
                
                <div class="mb-4">
                    <label class="block text-gray-700 mb-2">Status Saat Ini:</label>
                    <div id="editCurrentStatus" class="p-2 bg-gray-100 rounded"></div>
                </div>
                
                <div class="mb-4">
                    <label for="statusSelect" class="block text-gray-700 mb-2">Status Baru:</label>
                    <select name="status_pesanan" id="statusSelect" class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#2e0a0a]">
                        <option value="pesanan di proses">Pesanan di Proses</option>
                        <option value="pesanan sedang di buat">Pesanan Sedang di Buat</option>
                        <option value="pesanan di antar">Pesanan di Antar</option>
                        <option value="pesanan selesai di antar">Pesanan Selesai di Antar</option>
                        <option value="pesanan selesai">Pesanan Selesai</option>
                    </select>
                </div>
                
                <div class="mb-4 hidden" id="deliveryPersonRow">
                    <label for="namaPengirim" class="block text-gray-700 mb-2">Nama Pengirim:</label>
                    <input type="text" name="nama_pengirim" id="namaPengirim" class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#2e0a0a]" 
                           placeholder="Masukkan nama pengirim">
                </div>
                
                <button type="submit" class="w-full btn-primary text-white py-2 rounded hover:bg-[#1a0505] transition">
                    <i class="fas fa-save mr-2"></i> Simpan Perubahan
                </button>
            </form>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/moment@2.29.1/moment.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>
    <script>
        // Initialize date range picker
        $(function() {
            $('#date_range').daterangepicker({
                locale: {
                    format: 'YYYY-MM-DD',
                    applyLabel: 'Pilih',
                    cancelLabel: 'Batal',
                    fromLabel: 'Dari',
                    toLabel: 'Sampai',
                    customRangeLabel: 'Custom',
                    daysOfWeek: ['Mg', 'Sn', 'Sl', 'Rb', 'Km', 'Jm', 'Sb'],
                    monthNames: ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'],
                    firstDay: 1
                },
                opens: 'right',
                autoUpdateInput: false
            });

            $('#date_range').on('apply.daterangepicker', function(ev, picker) {
                $(this).val(picker.startDate.format('YYYY-MM-DD') + ' - ' + picker.endDate.format('YYYY-MM-DD'));
            });

            $('#date_range').on('cancel.daterangepicker', function(ev, picker) {
                $(this).val('');
            });
        });

        // Modal functions
        function showEditModal(order) {
            const modal = document.getElementById('editModal');
            document.getElementById('editModalOrderId').textContent = order.id_pembelian;
            document.getElementById('editIdTransaksi').value = order.id_transaksi;
            
            // Show metode pengambilan
            document.getElementById('editMetodePengambilan').textContent = order.metode_pengambilan;
            
            const currentStatus = document.getElementById('editCurrentStatus');
            currentStatus.innerHTML = `<span class="status-badge ${getStatusBadgeClass(order.status_pesanan)}">${order.status_pesanan}</span>`;
            
            // Set current status as selected in dropdown
            const statusSelect = document.getElementById('statusSelect');
            statusSelect.value = order.status_pesanan;
            
            // Show/hide delivery person field based on current selection
            toggleDeliveryPersonField(order.status_pesanan);
            
            // Show modal
            modal.style.display = 'block';
        }

        function getStatusBadgeClass(status) {
            switch(status.toLowerCase()) {
                case 'pesanan selesai':
                case 'pesanan selesai di antar':
                case 'lunas':
                    return 'completed';
                case 'dibatalkan':
                    return 'inactive';
                case 'pesanan di proses':
                    return 'processing';
                case 'pesanan sedang di buat':
                    return 'processing';
                case 'pesanan di antar':
                    return 'delivered';
                default:
                    return '';
            }
        }
        
        // Toggle delivery person field based on status selection
        document.getElementById('statusSelect').addEventListener('change', function() {
            toggleDeliveryPersonField(this.value);
        });
        
        function toggleDeliveryPersonField(status) {
            const deliveryPersonRow = document.getElementById('deliveryPersonRow');
            const metodePengambilan = document.getElementById('editMetodePengambilan').textContent;
            
            if (status === 'pesanan di antar' && metodePengambilan === 'antar') {
                deliveryPersonRow.classList.remove('hidden');
            } else {
                deliveryPersonRow.classList.add('hidden');
            }
        }
        
        function closeModal() {
            document.getElementById('editModal').style.display = 'none';
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('editModal');
            if (event.target === modal) {
                closeModal();
            }
        };
    </script>
</body>
</html>