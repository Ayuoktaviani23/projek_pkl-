<?php
session_start();
include "../../koneksi.php";


if (!isset($_SESSION['id_karyawan'])) {
    header("Location: ../login/index.php");
    exit;
      
}


$is_manager = ($_SESSION['posisi'] == 'Manager');

// aktif nonaktif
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
    header("Location: karyawann.php");
    exit;
}

// Ambil data karyawan dari database dengan hitung transaksi (TIDAK termasuk Manager)
$sql = "SELECT k.*, 
        (SELECT COUNT(*) FROM transaksi WHERE id_kasir = k.id_karyawan OR id_barista = k.id_karyawan) as jumlah_transaksi
        FROM karyawan k
        WHERE k.posisi != 'Manager'"; // Filter untuk tidak menampilkan Manager
$query = mysqli_query($koneksi, $sql);

// Check for notification
$notification = null;
if (isset($_SESSION['notificationakun'])) {
    $notification = $_SESSION['notificationakun'];
    unset($_SESSION['notificationakun']);
}
include '../sidebar/sidebar.php'; 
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
        
    
    .notification-container {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        display: flex;
        justify-content: center;
        z-index: 1000;
    }
    
    .notification {
        margin-top: 20px;
        padding: 15px 25px;
        border-radius: 5px;
        color: white;
        font-weight: bold;
        box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        display: flex;
        align-items: center;
        animation: notification-animation 3s ease-in-out forwards;
    }
    
    .notification.success {
        background-color: #4CAF50;
    }
    
    .notification.error {
        background-color: #F44336;
    }
    
    .notification .close-btn {
        margin-left: 15px;
        cursor: pointer;
        font-weight: bold;
    }
    
    @keyframes notification-animation {
        0% {
            transform: translateY(-100px);
            opacity: 0;
        }
        10% {
            transform: translateY(0);
            opacity: 1;
        }
        90% {
            transform: translateY(0);
            opacity: 1;
        }
        100% {
            transform: translateY(-100px);
            opacity: 0;
        }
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
    
</head>
<body class="bg-gray-100">
<?php
 if (isset($_SESSION['notifhapuskaryawan'])): ?>
    <div class="notification-container">
        <div class="notification <?php echo $_SESSION['notifhapuskaryawan']['type']; ?>">
            <strong><?php echo $_SESSION['notifhapuskaryawan']['title']; ?></strong> - 
            <?php echo $_SESSION['notifhapuskaryawan']['message']; ?>
            <span class="close-btn" onclick="this.parentElement.style.display='none'">×</span>
        </div>
    </div>
    <?php unset($_SESSION['notifhapuskaryawan']); ?>
<?php endif; ?>
   
    
    <!-- Main Content -->
    <main class="main-content">
        <div class="bg-white p-6 rounded-lg shadow-md">
            <div class="flex justify-between items-center mb-6">
                <h1 class="text-2xl font-bold text-[#2e0a0a]">Manajemen Karyawan</h1>
                
                <!--  - Only show for manager -->
                <?php if ($is_manager): ?>
                <a href="tambah/tambahkaryawan.php" class="add-btn px-4 py-2 rounded hover:bg-green-700 transition">
                    <i class="fas fa-plus mr-2"></i> Tambah Karyawan
                </a>
                <?php else: ?>
                <button class="add-btn px-4 py-2 rounded disabled-btn" 
                        onclick="showNotManagerAlert()">
                    <i class="fas fa-plus mr-2"></i> Tambah Karyawan
                </button>
                <?php endif; ?>
            </div>
            
            <!-- Tabs -->
         <?php
$currentPage = basename($_SERVER['PHP_SELF']);
?>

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
                                        
    <div class="flex flex-wrap gap-2">
        <?php if ($is_manager): ?>
            <a href="edit/editkaryawan.php?id_karyawan=<?= urlencode($row['id_karyawan']); ?>&username=<?= urlencode($row['username']); ?>"
               class="action-btn edit-btn">
                <i class="fas fa-edit"></i> Edit
            </a>
            <a href="karyawann.php?toggle_status=1&id=<?= urlencode($row['id_karyawan']); ?>&current_status=<?= urlencode($row['status_aktif']); ?>"
               onclick="return confirm('Yakin ingin mengubah status karyawan ini?')"
               class="action-btn toggle-btn">
                <i class="fas fa-power-off"></i> <?= $row['status_aktif'] == 'Aktif' ? 'Nonaktifkan' : 'Aktifkan' ?>
            </a>
            <a href="hapus_karyawan.php?id_karyawan=<?= urlencode($row['id_karyawan']); ?>"
               onclick="return confirm('Yakin ingin menghapus karyawan ini? Jika memiliki transaksi, akan dinonaktifkan saja.')"
               class="action-btn delete-btn">
                <i class="fas fa-trash"></i> Hapus
            </a>
        <?php else: ?>
            <button class="action-btn edit-btn disabled-btn" onclick="showNotManagerAlert()">
                <i class="fas fa-edit"></i> Edit
            </button>
            <button class="action-btn toggle-btn disabled-btn" onclick="showNotManagerAlert()">
                <i class="fas fa-power-off"></i> Toggle Status
            </button>
            <button class="action-btn delete-btn disabled-btn" onclick="showNotManagerAlert()">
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
            // Auto apus notification after 5 seconds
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