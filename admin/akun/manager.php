<?php
session_start();
include "../../koneksi.php";

// Cek apakah user sudah login sebagai admin
if (!isset($_SESSION['id_karyawan'])) {
    header("Location: ../login/index.php");
    exit;
}

// Check if user is manager
$is_manager = ($_SESSION['posisi'] == 'Manager');

// Handle deactivation request
if ($is_manager && isset($_GET['toggle_status']) && isset($_GET['id'])) {
    $id = mysqli_real_escape_string($koneksi, $_GET['id']);
    $current_status = mysqli_real_escape_string($koneksi, $_GET['current_status']);
    $new_status = ($current_status == 'Aktif') ? 'Nonaktif' : 'Aktif';
    
    $update_sql = "UPDATE karyawan SET status_aktif = '$new_status' WHERE id_karyawan = '$id'";
    if (mysqli_query($koneksi, $update_sql)) {
        $_SESSION['notificationakun'] = [
            'type' => 'success',
            'title' => 'Berhasil!',
            'message' => 'Status karyawan berhasil diubah'
        ];
    } else {
        $_SESSION['notificationakun'] = [
            'type' => 'error',
            'title' => 'Gagal!',
            'message' => 'Gagal mengubah status karyawan'
        ];
    }
    header("Location: manager.php");
    exit;
}

// Handle delete request
if ($is_manager && isset($_GET['delete']) && isset($_GET['id'])) {
    $id = mysqli_real_escape_string($koneksi, $_GET['id']);
    
    // First, check if this manager has any transactions
    $check_sql = "SELECT COUNT(*) as total FROM transaksi WHERE id_kasir = '$id' OR id_barista = '$id'";
    $check_result = mysqli_query($koneksi, $check_sql);
    $check_row = mysqli_fetch_assoc($check_result);
    
    if ($check_row['total'] > 0) {
        $_SESSION['notificationakun'] = [
            'type' => 'error',
            'title' => 'Gagal!',
            'message' => 'Tidak dapat menghapus manager yang memiliki transaksi terkait'
        ];
    } else {
        $delete_sql = "DELETE FROM karyawan WHERE id_karyawan = '$id' AND posisi = 'Manager'";
        if (mysqli_query($koneksi, $delete_sql)) {
            $_SESSION['notificationakun'] = [
                'type' => 'success',
                'title' => 'Berhasil!',
                'message' => 'Manager berhasil dihapus'
            ];
        } else {
            $_SESSION['notificationakun'] = [
                'type' => 'error',
                'title' => 'Gagal!',
                'message' => 'Gagal menghapus manager'
            ];
        }
    }
    header("Location: manager.php");
    exit;
}

// Ambil data karyawan dari database dengan hitung transaksi
$sql = "SELECT k.*, 
        (SELECT COUNT(*) FROM transaksi WHERE id_kasir = k.id_karyawan OR id_barista = k.id_karyawan) as jumlah_transaksi
        FROM karyawan k
        WHERE k.posisi = 'Manager'";
$query = mysqli_query($koneksi, $sql);

// Check for notification
$notification = null;
if (isset($_SESSION['notificationakun'])) {
    $notification = $_SESSION['notificationakun'];
    unset($_SESSION['notificationakun']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Karyawan - Three Beans</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <style>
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
        .status-badge.active {
            background-color: #D1FAE5;
            color: #065F46;
        }
        .status-badge.inactive {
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
        .edit-btn {
            background-color: #4B2E05;
            color: white;
        }
        .delete-btn {
            background-color: #B91C1C;
            color: white;
        }
        .add-btn {
            background-color: #065F46;
            color: white;
        }
        .toggle-btn {
            background-color: #3B82F6;
            color: white;
        }
        .disabled-btn {
            background-color: #E5E7EB;
            color: #9CA3AF;
            cursor: not-allowed;
        }
        .table-responsive {
            overflow-x: auto;
            width: 100%;
        }
        .profile-img {
            width: 40px;
            height: 40px;
            object-fit: cover;
            border-radius: 50%;
        }
        .table-cell {
            padding: 12px 15px;
            vertical-align: middle;
            white-space: nowrap;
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
        
        /* Notification styles */
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 20px;
            border-radius: 5px;
            color: white;
            display: flex;
            align-items: center;
            gap: 10px;
            z-index: 1000;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transform: translateX(150%);
            transition: transform 0.3s ease-in-out;
        }
        .notification.show {
            transform: translateX(0);
        }
        .notification.success {
            background-color: #10B981;
        }
        .notification.error {
            background-color: #EF4444;
        }
        .notification.warning {
            background-color: #F59E0B;
        }
        .notification.info {
            background-color: #3B82F6;
        }
        
        /* Tab styles */
        .tab-container {
            display: flex;
            border-bottom: 2px solid #e5e7eb;
            margin-bottom: 20px;
        }
        .tab-button {
            padding: 10px 20px;
            font-weight: 600;
            border: none;
            background: none;
            cursor: pointer;
            position: relative;
            color: #6b7280;
            transition: all 0.3s;
        }
        .tab-button.active {
            color: #2e0a0a;
        }
        .tab-button.active:after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 100%;
            height: 2px;
            background-color: #2e0a0a;
        }
        .tab-button:hover {
            color: #2e0a0a;
        }
        
        /* Performance badge */
        .performance-badge {
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            background-color: #EFF6FF;
            color: #1D4ED8;
        }
    </style>
    </style>
</head>
<body class="bg-gray-100">
    <!-- Include sidebar -->
    <?php include '../sidebar/sidebar.php'; ?>
    
    <!-- Main Content -->
    <main class="main-content">
        <div class="bg-white p-6 rounded-lg shadow-md">
            <div class="flex justify-between items-center mb-6">
                <h1 class="text-2xl font-bold text-[#2e0a0a]">Manajemen Manager</h1>
                
                <!-- Add Employee Button - Only show for manager -->
                <?php if ($is_manager): ?>
                <a href="tambah/tambahkaryawan.php" class="add-btn px-4 py-2 rounded hover:bg-green-700 transition">
                    <i class="fas fa-plus mr-2"></i> Tambah Manager
                </a>
                <?php else: ?>
                <button class="add-btn px-4 py-2 rounded disabled-btn" 
                        onclick="showNotManagerAlert()">
                    <i class="fas fa-plus mr-2"></i> Tambah Manager
                </button>
                <?php endif; ?>
            </div>
            
            <!-- Tabs -->
            <div class="tab-container">
                <button
                    type="button"
                    class="tab-button <?= $currentPage == 'karyawann.php' ? 'active' : '' ?>"
                    onclick="window.location.href='karyawann.php'"
                >
                    Karyawan
                </button>
                <button
                    type="button"
                    class="tab-button <?= $currentPage == 'manager.php' ? 'active' : '' ?>"
                    onclick="window.location.href='manager.php'"
                >
                    Manager
                </button>
                <button
                    type="button"
                    class="tab-button <?= $currentPage == 'pelanggan.php' ? 'active' : '' ?>"
                    onclick="window.location.href='pelanggan.php'"
                >
                    Pelanggan
                </button>
            </div>

            <div class="table-responsive">
                <table class="min-w-full bg-white rounded-lg overflow-hidden">
                    <thead class="table-header text-white">
                        <tr>
                            <th class="py-3 px-4 text-left">Profil</th>
                            <th class="py-3 px-4 text-left">ID Karyawan</th>
                            <th class="py-3 px-4 text-left">Nama</th>
                            <th class="py-3 px-4 text-left">Username</th>
                            <th class="py-3 px-4 text-left">Password</th>
                            <th class="py-3 px-4 text-left">Posisi</th>
                            <th class="py-3 px-4 text-left">Tanggal Bergabung</th>
                            <th class="py-3 px-4 text-left">Status</th>
                            <th class="py-3 px-4 text-left">Transaksi</th>
                            <th class="py-3 px-4 text-left">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = mysqli_fetch_assoc($query)) : ?>
                            <tr class="border-b border-gray-200 hover:bg-gray-50">
                                <td class="table-cell">
                                     <img src="<?= file_exists('../profil/' . htmlspecialchars($row['foto_profil'])) ? '../profil/' . htmlspecialchars($row['foto_profil']) : '../../user/uploads/default.jpg' ?>" 
                                     alt="Profil" 
                                     class="profile-img" 
                                      onerror="this.onerror=null;this.src='../../user/uploads/default.jpg'"/>
                                </td>
                                <td class="table-cell"><?= htmlspecialchars($row['id_karyawan']); ?></td>
                                <td class="table-cell"><?= htmlspecialchars($row['nama_karyawan']); ?></td>
                                <td class="table-cell"><?= htmlspecialchars($row['username']); ?></td>
                                <td class="table-cell">
                                    <?php if ($is_manager): ?>
                                        <?= htmlspecialchars($row['password']); ?>
                                    <?php else: ?>
                                        ***
                                    <?php endif; ?>
                                </td>
                                <td class="table-cell"><?= htmlspecialchars($row['posisi']); ?></td>
                                <td class="table-cell"><?= date('d M Y', strtotime($row['tanggal_masuk'])); ?></td>
                                <td class="table-cell">
                                    <span class="status-badge <?= strtolower($row['status_aktif']) === 'aktif' ? 'active' : 'inactive' ?>">
                                        <?= ucfirst(strtolower($row['status_aktif'])) ?>
                                    </span>
                                </td>
                                <td class="table-cell">
                                    <span class="performance-badge">
                                        <?= $row['jumlah_transaksi'] ?> transaksi
                                    </span>
                                </td>
                                <td class="table-cell">
                                    <div class="flex flex-wrap gap-2">
                                        <?php if ($is_manager): ?>
                                        <a href="edit/editkaryawan.php?id_karyawan=<?= urlencode($row['id_karyawan']); ?>&username=<?= urlencode($row['username']); ?>"
                                           class="action-btn edit-btn">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                        <a href="manager.php?toggle_status=1&id=<?= urlencode($row['id_karyawan']); ?>&current_status=<?= urlencode($row['status_aktif']); ?>"
                                           onclick="return confirm('Yakin ingin mengubah status manager ini?')"
                                           class="action-btn toggle-btn">
                                            <i class="fas fa-power-off"></i> <?= $row['status_aktif'] == 'Aktif' ? 'Nonaktifkan' : 'Aktifkan' ?>
                                        </a>
                                        <a href="manager.php?delete=1&id=<?= urlencode($row['id_karyawan']); ?>"
                                           onclick="return confirm('Yakin ingin menghapus manager ini?')"
                                           class="action-btn delete-btn">
                                            <i class="fas fa-trash"></i> Hapus
                                        </a>
                                        <?php else: ?>
                                        <button class="action-btn edit-btn disabled-btn" 
                                                onclick="showNotManagerAlert()">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <button class="action-btn toggle-btn disabled-btn" 
                                                onclick="showNotManagerAlert()">
                                            <i class="fas fa-power-off"></i> Toggle Status
                                        </button>
                                        <button class="action-btn delete-btn disabled-btn" 
                                                onclick="showNotManagerAlert()">
                                            <i class="fas fa-trash"></i> Hapus
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        // Notification handling
        $(document).ready(function() {
            // Auto hide notification after 5 seconds
            setTimeout(() => {
                $('#notification').removeClass('show');
            }, 5000);
        });

        function showNotManagerAlert() {
            alert('Anda bukan Manager! Hanya Manager yang dapat melakukan aksi ini.');
        }
    </script>
</body>
</html>