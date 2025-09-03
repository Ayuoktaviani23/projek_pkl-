<?php
// Mulai session dan sertakan file koneksi database
session_start();
include '../../koneksi.php';

// Cek apakah user sudah login, jika tidak redirect ke halaman login
if (!isset($_SESSION['id_karyawan'])) {
    header("Location: ../login/index.php");
    exit;
}

// ==============================================
// 1. HANDLING FILTER DAN PENCARIAN
// ==============================================

// Ambil parameter pencarian dan filter dari URL
$search = isset($_GET['search']) ? mysqli_real_escape_string($koneksi, $_GET['search']) : '';
$status_pembayaran = $_GET['status_pembayaran'] ?? '';
$status_pesanan = $_GET['status_pesanan'] ?? '';
$date_range = $_GET['date_range'] ?? '';

// Query dasar untuk mengambil data transaksi
$query = "SELECT 
            t.id_transaksi,
            t.id_pembelian,
            IFNULL(u.username, 'Guest') as username,
            IFNULL(u.nama_pelanggan, 'Pelanggan') as nama_pelanggan,
            IFNULL(p.total_harga, 0) as total_harga,
            t.metode_pembayaran,
            t.status_pembayaran,
            t.status_pesanan,
            t.tgl_transaksi,
            t.bukti_pembayaran,
            IFNULL(k.nama_karyawan, '-') AS kasir,
            IFNULL(p.nama_outlet, '-') as nama_outlet,
            IFNULL(p.metode_pengambilan, '-') as metode_pengambilan,
            t.uang_diberikan,
            t.kembalian
          FROM transaksi t
          LEFT JOIN pembelian p ON t.id_pembelian = p.id_pembelian
          LEFT JOIN users u ON p.id_user = u.id_user
          LEFT JOIN karyawan k ON t.id_kasir = k.id_karyawan
          WHERE 1=1";

// Tambahkan kondisi pencarian jika ada
if (!empty($search)) {
    $query .= " AND (t.id_transaksi LIKE '%$search%' 
                  OR u.nama_pelanggan LIKE '%$search%' 
                  OR u.username LIKE '%$search%')";
}

// Tambahkan filter status pembayaran
if (!empty($status_pembayaran) && $status_pembayaran != 'all') {
    $query .= " AND t.status_pembayaran = '$status_pembayaran'";
}

// Tambahkan filter status pesanan
if (!empty($status_pesanan) && $status_pesanan != 'all') {
    $query .= " AND t.status_pesanan = '$status_pesanan'";
}

// Tambahkan filter rentang tanggal
if (!empty($date_range)) {
    $dates = explode(' - ', $date_range);
    if (count($dates) == 2) {
        $start_date = date('Y-m-d', strtotime(trim($dates[0])));
        $end_date = date('Y-m-d', strtotime(trim($dates[1])));
        $query .= " AND DATE(t.tgl_transaksi) BETWEEN '$start_date' AND '$end_date'";
    }
}

// Urutkan berdasarkan tanggal transaksi terbaru
$query .= " ORDER BY t.tgl_transaksi DESC";

// ==============================================
// 2. HANDLING PAGINATION
// ==============================================

$results_per_page = 10; // Jumlah hasil per halaman
$page = $_GET['page'] ?? 1; // Halaman saat ini
$offset = ($page - 1) * $results_per_page;

// Eksekusi query dengan pagination
$result_count = mysqli_query($koneksi, str_replace('SELECT', 'SELECT SQL_CALC_FOUND_ROWS', $query) . " LIMIT $offset, $results_per_page");

// Hitung total hasil dan total halaman
$total_results = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT FOUND_ROWS() as total"))['total'];
$total_pages = ceil($total_results / $results_per_page);

//<?php
// ==============================================
// 3. HANDLING VERIFIKASI PEMBAYARAN
// ==============================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // ============================
    // Verifikasi Pembayaran Umum
    // ============================
    if (isset($_POST['verify_payment'])) {
        $id_transaksi = $_POST['id_transaksi'];
        $id_kasir = $_SESSION['id_karyawan'];

        // Cek apakah user yang login adalah kasir aktif
        $stmt = mysqli_prepare($koneksi, "SELECT posisi FROM karyawan WHERE id_karyawan = ? AND status_aktif = 'Aktif'");
        mysqli_stmt_bind_param($stmt, "i", $id_kasir);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $posisi);
        mysqli_stmt_fetch($stmt);
        mysqli_stmt_close($stmt);

        if ($posisi === 'Kasir') {
            // Update status pembayaran menjadi lunas
            $update_stmt = mysqli_prepare($koneksi, "UPDATE transaksi SET status_pembayaran = 'lunas', id_kasir = ? WHERE id_transaksi = ?");
            mysqli_stmt_bind_param($update_stmt, "ii", $id_kasir, $id_transaksi);

            if (mysqli_stmt_execute($update_stmt)) {
                $_SESSION['success'] = "Pembayaran berhasil diverifikasi!";
            } else {
                $_SESSION['error'] = "Gagal memverifikasi pembayaran: " . mysqli_error($koneksi);
            }

            mysqli_stmt_close($update_stmt);
        } else {
            $_SESSION['error'] = "Akses ditolak. Hanya kasir yang dapat memverifikasi pembayaran.";
        }

        header("Location: index.php");
        exit;
    }

    // ============================
    // Proses Pembayaran Tunai
    // ============================
    if (isset($_POST['process_cash_payment'])) {
        $id_transaksi = $_POST['id_transaksi'];
        $id_kasir = $_SESSION['id_karyawan'];
        $uang_diberikan = $_POST['uang_diberikan'];

        // Cek apakah user yang login adalah kasir aktif
        $stmt = mysqli_prepare($koneksi, "SELECT posisi FROM karyawan WHERE id_karyawan = ? AND status_aktif = 'Aktif'");
        mysqli_stmt_bind_param($stmt, "i", $id_kasir);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $posisi);
        mysqli_stmt_fetch($stmt);
        mysqli_stmt_close($stmt);

        if ($posisi === 'Kasir') {
            // Ambil detail transaksi
            $get_transaction = mysqli_query($koneksi, "SELECT t.*, p.total_harga 
                                                      FROM transaksi t 
                                                      JOIN pembelian p ON t.id_pembelian = p.id_pembelian 
                                                      WHERE t.id_transaksi = '$id_transaksi'");
            $transaction = mysqli_fetch_assoc($get_transaction);

            if ($transaction) {
                $total_harga = $transaction['total_harga'];

                if ($uang_diberikan < $total_harga) {
                    $_SESSION['error'] = "Uang yang diberikan kurang dari total harga!";
                    header("Location: index.php");
                    exit;
                }

                $kembalian = $uang_diberikan - $total_harga;

                // Update transaksi
                $update_stmt = mysqli_prepare($koneksi, "UPDATE transaksi 
                                                        SET status_pembayaran = 'lunas', 
                                                            id_kasir = ?, 
                                                            uang_diberikan = ?, 
                                                            kembalian = ?
                                                        WHERE id_transaksi = ?");
                mysqli_stmt_bind_param($update_stmt, "iddi", $id_kasir, $uang_diberikan, $kembalian, $id_transaksi);

                if (mysqli_stmt_execute($update_stmt)) {
                    $_SESSION['success'] = "Pembayaran tunai berhasil diproses! Kembalian: Rp " . number_format($kembalian, 0, ',', '.');
                } else {
                    $_SESSION['error'] = "Gagal memproses pembayaran tunai: " . mysqli_error($koneksi);
                }

                mysqli_stmt_close($update_stmt);
            } else {
                $_SESSION['error'] = "Transaksi tidak ditemukan!";
            }
        } else {
            $_SESSION['error'] = "Akses ditolak. Hanya kasir yang dapat memproses pembayaran tunai.";
        }

        header("Location: index.php");
        exit;
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Transaksi - Three Beans</title>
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
        .status-badge.lunas {
            background-color: #D1FAE5;
            color: #065F46;
        }
        .status-badge.belum-lunas {
            background-color: #FEF3C7;
            color: #92400E;
        }
        .status-badge.proses {
            background-color: #DBEAFE;
            color: #1E40AF;
        }
        .status-badge.dibuat {
            background-color: #E0E7FF;
            color: #3730A3;
        }
        .status-badge.selesai {
            background-color: #D1FAE5;
            color: #065F46;
        }
        .status-badge.batal {
            background-color: #FEE2E2;
            color: #B91C1C;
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
        .verify-btn {
            background-color: #10B981;
            color: white;
        }
        .detail-btn {
            background-color: #3B82F6;
            color: white;
        }
        .cash-btn {
            background-color: #F59E0B;
            color: white;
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
        .main-content {
            margin-left: 250px;
            width: calc(100% - 250px);
            padding: 20px;
        }
        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                width: 100%;
            }
        }
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0,0,0,0.4);
        }
        .modal-content {
            background-color: #fefefe;
            margin: 15% auto;
            padding: 20px;
            border: 1px solid #888;
            width: 400px;
            border-radius: 8px;
        }
        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        .close:hover {
            color: black;
        }
        .cash-input {
            width: 100%;
            padding: 10px;
            margin: 10px 0;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        .cash-submit {
            background-color: #2e0a0a;
            color: white;
            padding: 10px 15px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        .cash-submit:hover {
            background-color: #3a2927;
        }
        .cash-info {
            margin-top: 10px;
            padding: 10px;
            background-color: #f8f9fa;
            border-radius: 4px;
        }
    </style>
</head>
<body class="bg-gray-100">
    <!-- Include Sidebar -->
    <?php include '../sidebar/sidebar.php'; ?>

    <!-- Main Content -->
    <main class="main-content">
        <div class="bg-white p-6 rounded-lg shadow-md">
            <div class="flex justify-between items-center mb-6">
                <h1 class="text-2xl font-bold text-[#4B2E05]">Manajemen Transaksi</h1>
                
                <!-- Search Form -->
                <form method="GET" class="search-container">
                    <input type="text" name="search" placeholder="Cari ID/Nama..." 
                           class="search-input border border-gray-300 rounded-l px-4 py-2 focus:outline-none focus:ring-2 focus:ring-[#2e0a0a] focus:border-transparent" 
                           value="<?= htmlspecialchars($search) ?>">
                    <button type="submit" class="bg-[#2e0a0a] text-white px-4 py-2 rounded-r hover:bg-[#3a2927] transition">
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
                            <option value="pesanan sedang di buat" <?= $status_pesanan == 'pesanan sedang di buat' ? 'selected' : '' ?>>Sedang Dibuat</option>
                            <option value="pesanan di proses" <?= $status_pesanan == 'pesanan di proses' ? 'selected' : '' ?>>Diproses</option>
                            <option value="pesanan selesai" <?= $status_pesanan == 'pesanan selesai' ? 'selected' : '' ?>>Selesai</option>
                            <option value="pesanan dibatalkan" <?= $status_pesanan == 'pesanan dibatalkan' ? 'selected' : '' ?>>Dibatalkan</option>
                        </select>
                    </div>
                    
                    <div class="filter-item">
                        <label class="filter-label">Tanggal Transaksi</label>
                        <input type="text" name="date_range" id="date_range" class="border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#2e0a0a]" 
                               value="<?= htmlspecialchars($date_range) ?>" placeholder="Pilih rentang tanggal">
                    </div>
                    
                    <div class="filter-item self-end">
                        <button type="submit" class="bg-[#2e0a0a] text-white px-4 py-2 rounded hover:bg-[#3a2927] transition">
                            <i class="fas fa-filter mr-2"></i>Filter
                        </button>
                        <a href="index.php" class="ml-2 bg-gray-300 text-gray-800 px-4 py-2 rounded hover:bg-gray-400 transition">
                            <i class="fas fa-sync-alt mr-2"></i>Reset
                        </a>
                    </div>
                </div>
            </form>
            
            <!-- Success/Error messages -->
            <?php if (isset($_SESSION['success'])): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                    <?= $_SESSION['success']; unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                    <?= $_SESSION['error']; unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>
            
            <div class="overflow-x-auto">
                <table class="min-w-full bg-white rounded-lg overflow-hidden">
                    <thead class="bg-[#2e0a0a] text-white">
                        <tr>
                            <th class="py-3 px-4 text-left">ID transaksi</th>
                            <th class="py-3 px-4 text-left">Pelanggan</th>
                            <th class="py-3 px-4 text-left">Total</th>
                            <th class="py-3 px-4 text-left">Metode</th>
                            <th class="py-3 px-4 text-left">Status Bayar</th>
                            <th class="py-3 px-4 text-left">Status Pesanan</th>
                            <th class="py-3 px-4 text-left">Tanggal</th>
                            <th class="py-3 px-4 text-left">Bukti</th>
                            <th class="py-3 px-4 text-left">Kasir</th>
                            <th class="py-3 px-4 text-left">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($result_count) > 0): ?>
                            <?php while($row = mysqli_fetch_assoc($result_count)): ?>
                                <tr class="border-b border-gray-200 hover:bg-gray-50">
                                    <td class="table-cell"><?= $row['id_transaksi']; ?></td>
                                    <td class="table-cell">
                                        <div class="font-medium"><?= htmlspecialchars($row['nama_pelanggan'] ?: $row['username']); ?></div>
                                        <div class="text-sm text-gray-500">
                                            <?= htmlspecialchars($row['nama_outlet']) ?> • 
                                            <?= htmlspecialchars($row['metode_pengambilan']); ?>
                                        </div>
                                    </td>
                                    <td class="table-cell">
                                        Rp <?= number_format($row['total_harga'], 0, ',', '.'); ?>
                                        <?php if ($row['metode_pembayaran'] === 'Tunai' && $row['status_pembayaran'] === 'lunas'): ?>
                                            <div class="text-xs text-gray-500 mt-1">
                                                Diberikan: Rp <?= number_format($row['uang_diberikan'], 0, ',', '.'); ?><br>
                                                Kembalian: Rp <?= number_format($row['kembalian'], 0, ',', '.'); ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="table-cell"><?= htmlspecialchars($row['metode_pembayaran']); ?></td>
                                    <td class="table-cell">
                                        <span class="status-badge <?= $row['status_pembayaran'] === 'lunas' ? 'lunas' : 'belum-lunas'; ?>">
                                            <?= ucfirst($row['status_pembayaran']); ?>
                                        </span>
                                    </td>
                                    <td class="table-cell">
                                        <span class="status-badge 
                                            <?= $row['status_pesanan'] === 'pesanan selesai' ? 'selesai' : 
                                               ($row['status_pesanan'] === 'pesanan di proses' ? 'proses' : 
                                               ($row['status_pesanan'] === 'pesanan sedang di buat' ? 'dibuat' : 'batal')); ?>">
                                            <?= ucfirst($row['status_pesanan']); ?>
                                        </span>
                                    </td>
                                    <td class="table-cell"><?= date('d M Y H:i', strtotime($row['tgl_transaksi'])); ?></td>
                                    <td class="table-cell">
                                        <?php if($row['bukti_pembayaran']): ?>
                                            <img src="../../uploads/payments/<?= htmlspecialchars($row['bukti_pembayaran']); ?>" 
                                                 alt="Bukti Pembayaran" 
                                                 class="payment-proof"
                                                 onclick="window.open('../../uploads/payments/<?= htmlspecialchars($row['bukti_pembayaran']); ?>', '_blank')">
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                    <td class="table-cell"><?= $row['kasir'] ? htmlspecialchars($row['kasir']) : '-'; ?></td>
                                    <td class="table-cell">
                                        <div class="flex flex-wrap gap-2">
                                            <?php if($row['status_pembayaran'] !== 'lunas'): ?>
                                                <?php if($row['metode_pembayaran'] !== 'Tunai'): ?>
                                                    <form method="POST">
                                                        <input type="hidden" name="id_transaksi" value="<?= $row['id_transaksi']; ?>">
                                                        <button type="submit" name="verify_payment" class="action-btn verify-btn">
                                                            <i class="fas fa-check"></i> Verifikasi
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <button onclick="openCashModal('<?= $row['id_transaksi']; ?>', <?= $row['total_harga']; ?>)" class="action-btn cash-btn">
                                                        <i class="fas fa-money-bill-wave"></i> Bayar Tunai
                                                    </button>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                            <a href="detail.php?id=<?= $row['id_transaksi']; ?>" class="action-btn detail-btn">
                                                <i class="fas fa-eye"></i> Detail
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="10" class="py-4 px-4 text-center text-gray-500">
                                    Tidak ada data transaksi yang ditemukan.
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

    <!-- Cash Payment Modal -->
    <div id="cashModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeCashModal()">&times;</span>
            <h2 class="text-xl font-bold mb-4">Proses Pembayaran Tunai</h2>
            <form id="cashPaymentForm" method="POST">
                <input type="hidden" name="id_transaksi" id="modal_transaction_id">
                <div class="mb-4">
                    <label class="block text-gray-700 mb-2">Total Harga:</label>
                    <div id="modal_total_price" class="font-bold text-lg"></div>
                </div>
                <div class="mb-4">
                    <label for="uang_diberikan" class="block text-gray-700 mb-2">Uang Diberikan:</label>
                    <input type="number" id="uang_diberikan" name="uang_diberikan" class="cash-input" required>
                </div>
                <div id="change_info" class="cash-info" style="display: none;">
                    <label class="block text-gray-700 mb-2">Kembalian:</label>
                    <div id="change_amount" class="font-bold"></div>
                </div>
                <button type="submit" name="process_cash_payment" class="cash-submit mt-4">Proses Pembayaran</button>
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

        // Cash payment modal functions
        function openCashModal(transactionId, totalPrice) {
            document.getElementById('modal_transaction_id').value = transactionId;
            document.getElementById('modal_total_price').textContent = 'Rp ' + totalPrice.toLocaleString('id-ID');
            document.getElementById('cashModal').style.display = 'block';
        }

        function closeCashModal() {
            document.getElementById('cashModal').style.display = 'none';
        }

        // Calculate change when cash amount is entered
        document.getElementById('uang_diberikan').addEventListener('input', function() {
            const totalPrice = parseFloat(document.getElementById('modal_total_price').textContent.replace(/[^\d]/g, ''));
            const cashGiven = parseFloat(this.value);
            
            if (cashGiven >= totalPrice) {
                const change = cashGiven - totalPrice;
                document.getElementById('change_amount').textContent = 'Rp ' + change.toLocaleString('id-ID');
                document.getElementById('change_info').style.display = 'block';
            } else {
                document.getElementById('change_info').style.display = 'none';
            }
        });

        // Close modal when clicking outside of it
        window.onclick = function(event) {
            const modal = document.getElementById('cashModal');
            if (event.target == modal) {
                closeCashModal();
            }
        }
    </script>
</body>
</html>