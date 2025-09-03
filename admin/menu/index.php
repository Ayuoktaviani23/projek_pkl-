<?php
session_start();
// session hanya karyawan yang bisa masuk
if (!isset($_SESSION['id_karyawan'])) {
    header("Location:../login/index.php");
    exit;
}

include "../../koneksi.php";

$sql = "SELECT * FROM menu where aktif = 1"; 
$query = mysqli_query($koneksi, $sql);

// pencariann 
$search = isset($_GET['search']) ? mysqli_real_escape_string($koneksi, $_GET['search']) : '';

if (!empty($search)) {
    $sql = "SELECT * FROM menu WHERE 
            nama_menu LIKE '%$search%' OR 
            kategori LIKE '%$search%' OR 
            deskripsi LIKE '%$search%'";
    $query = mysqli_query($koneksi, $sql);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Menu - Three Beans</title>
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
        .table-btn {
            background-color: #4B2E05;
            color: white;
        }
        .table-btn:hover {
            background-color: #3a2404;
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
                <h1 class="text-2xl font-bold text-[#2e0a0a]">Manajemen Menu</h1>
                
                <!-- Search Form -->
                <form method="GET" class="search-container">
                    <input type="text" name="search" placeholder="Cari nama/kategori menu..." 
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
            
            <div class="flex justify-between mb-4">
                <a href="meja.php" class="table-btn px-4 py-2 rounded hover:bg-[#3a2404] transition">
                    <i class="fas fa-table mr-2"></i>Ke Meja
                </a>
                <a href="tambahmenu.php" class="add-btn px-4 py-2 rounded hover:bg-[#1a0505] transition">
                    <i class="fas fa-plus mr-2"></i>Tambah Menu
                </a>
            </div>
            
            <div class="table-responsive">
                <table class="min-w-full bg-white rounded-lg overflow-hidden">
                    <thead class="table-header text-white">
                        <tr>
                            <th class="py-3 px-4 text-left">ID Menu</th>
                            <th class="py-3 px-4 text-left">Gambar</th>
                            <th class="py-3 px-4 text-left">Nama Menu</th>
                            <th class="py-3 px-4 text-left">Kategori</th>
                            <th class="py-3 px-4 text-left">Harga</th>
                            <th class="py-3 px-4 text-left">Stok</th>
                            <th class="py-3 px-4 text-left">Deskripsi</th>
                            <th class="py-3 px-4 text-left">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($query) > 0): ?>
                            <?php while($menu = mysqli_fetch_assoc($query)): ?>
                                <tr class="border-b border-gray-200 hover:bg-gray-50">
                                    <td class="table-cell"><?= $menu['id_menu'] ?></td>
                                    <td class="table-cell">
                                        <img src="../../menu/img/<?= $menu['gambar'] ?>" alt="<?= htmlspecialchars($menu['nama_menu']) ?>" 
                                             class="menu-image" onerror="this.src='https://via.placeholder.com/80?text=No+Image'">
                                    </td>
                                    <td class="table-cell font-medium"><?= htmlspecialchars($menu['nama_menu']) ?></td>
                                    <td class="table-cell"><?= htmlspecialchars($menu['kategori']) ?></td>
                                    <td class="table-cell">Rp <?= number_format($menu['harga'], 0, ',', '.') ?></td>
                                    <td class="table-cell"><?= $menu['stok'] ?></td>
                                    <td class="table-cell"><?= htmlspecialchars($menu['deskripsi']) ?></td>
                                    <td class="table-cell">
                                        <div class="flex flex-wrap gap-2">
                                            <a href="editmenu.php?id_menu=<?= $menu['id_menu'] ?>" class="action-btn edit-btn">
                                                <i class="fas fa-edit"></i> Edit
                                            </a>
                                            <a href="hapusmenu.php?id_menu=<?= $menu['id_menu'] ?>" 
                                               class="action-btn delete-btn"
                                               onclick="return confirm('Apakah Anda yakin ingin menghapus menu ini?');">
                                                <i class="fas fa-trash"></i> Hapus
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="py-4 px-4 text-center text-gray-500">
                                    Tidak ada data menu yang ditemukan.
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
        // Confirm before deleting
        function confirmDelete(id) {
            if (confirm('Apakah Anda yakin ingin menghapus menu ini?')) {
                window.location.href = 'akunmenu.php?delete_id=' + id;
            }
        }
        
        // Image modal functionality
        $(document).ready(function() {
            $('.menu-image').click(function() {
                const imgSrc = $(this).attr('src');
                const imgAlt = $(this).attr('alt');
                
                // Create modal overlay
                const modal = $('<div>').addClass('fixed inset-0 bg-black bg-opacity-75 flex items-center justify-center z-50');
                
                // Create modal content
                const modalContent = $('<div>').addClass('relative max-w-4xl max-h-screen');
                
                // Create close button
                const closeBtn = $('<button>').html('&times;').addClass('absolute top-4 right-4 text-white text-4xl z-10 hover:text-gray-300');
                
                // Create image
                const modalImg = $('<img>').attr('src', imgSrc).attr('alt', imgAlt).addClass('max-w-full max-h-screen');
                
                // Assemble modal
                modalContent.append(closeBtn, modalImg);
                modal.append(modalContent);
                
                // Add to body
                $('body').append(modal);
                
                // Close modal on click
                closeBtn.click(function() {
                    modal.remove();
                });
                
                modal.click(function(e) {
                    if (e.target === modal[0]) {
                        modal.remove();
                    }
                });
            });
        });
    </script>
</body>
</html>