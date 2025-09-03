<?php
session_start();
include '../../koneksi.php';

// Cek apakah user adalah manager
if ($_SESSION['posisi'] != 'Manager') {
    header("Location: ../login/index.php");
    exit;
}

// Ambil data pendaftar yang menunggu persetujuan
$query = "SELECT id_karyawan, nama_karyawan, username, posisi, no_telepon, alamat, tanggal_masuk 
          FROM karyawan 
          WHERE status_pendaftaran = 'Menunggu' 
          ORDER BY tanggal_masuk DESC";
$result = mysqli_query($koneksi, $query);

// Pencarian
$search = isset($_GET['search']) ? mysqli_real_escape_string($koneksi, $_GET['search']) : '';

if (!empty($search)) {
    $query = "SELECT id_karyawan, nama_karyawan, username, posisi, no_telepon, alamat, tanggal_masuk 
              FROM karyawan 
              WHERE status_pendaftaran = 'Menunggu' AND
                    (nama_karyawan LIKE '%$search%' OR 
                     username LIKE '%$search%' OR 
                     posisi LIKE '%$search%' OR 
                     no_telepon LIKE '%$search%')
              ORDER BY tanggal_masuk DESC";
    $result = mysqli_query($koneksi, $query);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Pendaftar - Three Beans</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
        .approve-btn {
            background-color: #28a745;
            color: white;
        }
        .reject-btn {
            background-color: #dc3545;
            color: white;
        }
        .table-responsive {
            overflow-x: auto;
            width: 100%;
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
    </style>
</head>
<body class="bg-gray-100">
    <!-- Include Sidebar -->
    <?php include "../sidebar/sidebar.php"; ?>
    
    <!-- Main Content -->
    <main class="main-content">
        <div class="bg-white p-6 rounded-lg shadow-md">
            <div class="flex justify-between items-center mb-6">
                <h1 class="text-2xl font-bold text-[#2e0a0a]">Daftar Pendaftar yang Menunggu Persetujuan</h1>
                
                <!-- Search Form -->
                <form method="GET" class="search-container">
                    <input type="text" name="search" placeholder="Cari nama/username/posisi..." 
                           class="search-input border border-gray-300 rounded-l px-4 py-2 focus:outline-none focus:ring-2 focus:ring-[#2e0a0a] focus:border-transparent" 
                           value="<?= htmlspecialchars($search) ?>">
                    <button type="submit" class="btn-primary px-4 py-2 rounded-r hover:bg-[#1a0505] transition">
                        <i class="fas fa-search"></i>
                    </button>
                </form>
            </div>
            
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
                            <th class="py-3 px-4 text-left">Nama Karyawan</th>
                            <th class="py-3 px-4 text-left">Username</th>
                            <th class="py-3 px-4 text-left">Posisi</th>
                            <th class="py-3 px-4 text-left">No. Telepon</th>
                            <th class="py-3 px-4 text-left">Alamat</th>
                            <th class="py-3 px-4 text-left">Tanggal Daftar</th>
                            <th class="py-3 px-4 text-left">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($result) > 0): ?>
                            <?php while($row = mysqli_fetch_assoc($result)): ?>
                                <tr class="border-b border-gray-200 hover:bg-gray-50">
                                    <td class="table-cell font-medium"><?= htmlspecialchars($row['nama_karyawan']) ?></td>
                                    <td class="table-cell"><?= htmlspecialchars($row['username']) ?></td>
                                    <td class="table-cell"><?= htmlspecialchars($row['posisi']) ?></td>
                                    <td class="table-cell"><?= htmlspecialchars($row['no_telepon']) ?></td>
                                    <td class="table-cell"><?= htmlspecialchars($row['alamat']) ?></td>
                                    <td class="table-cell"><?= htmlspecialchars($row['tanggal_masuk']) ?></td>
                                    <td class="table-cell">
                                        <div class="flex flex-wrap gap-2">
                                            <form action="proses_persetujuan.php" method="post">
                                                <input type="hidden" name="id_karyawan" value="<?= $row['id_karyawan'] ?>">
                                                <input type="hidden" name="action" value="approve">
                                                <button type="submit" class="action-btn approve-btn">
                                                    <i class="fas fa-check"></i> Setujui
                                                </button>
                                            </form>
                                            <form action="proses_persetujuan.php" method="post">
                                                <input type="hidden" name="id_karyawan" value="<?= $row['id_karyawan'] ?>">
                                                <input type="hidden" name="action" value="reject">
                                                <button type="submit" class="action-btn reject-btn">
                                                    <i class="fas fa-times"></i> Tolak
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="py-4 px-4 text-center text-gray-500">
                                    Tidak ada pendaftar yang menunggu persetujuan.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        // Confirm before rejecting
        $(document).ready(function() {
            $('form[action="proses_persetujuan.php"]').submit(function(e) {
                if ($(this).find('input[name="action"]').val() === 'reject') {
                    if (!confirm('Apakah Anda yakin ingin menolak pendaftaran ini?')) {
                        e.preventDefault();
                    }
                }
            });
        });
    </script>
</body>
</html>