<?php
session_start();
// session hanya karyawan yang bisa masuk
if (!isset($_SESSION['id_karyawan'])) {
    header("Location:../login/index.php");
    exit;
}

include "../../koneksi.php";

// pencarian 
$search = isset($_GET['search']) ? mysqli_real_escape_string($koneksi, $_GET['search']) : '';

$sql = "SELECT * FROM meja";
if (!empty($search)) {
    $sql .= " WHERE 
        nomor_meja LIKE '%$search%' OR 
        kapasitas LIKE '%$search%' OR 
        status LIKE '%$search%' OR 
        nama_outlet LIKE '%$search%'";
}
$query = mysqli_query($koneksi, $sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Meja - Three Beans</title>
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
        .status-badge.tersedia {
            background-color: #D1FAE5;
            color: #065F46;
        }
        .status-badge.digunakan {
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
        .main-content {
            margin-left: 250px;
            width: calc(100% - 250px);
            padding: 20px;
        }
        .table-header {
            background-color: #2e0a0a !important;
        }
        .btn-primary {
            background-color: #2e0a0a;
            color: white;
        }
        .btn-primary:hover {
            background-color: #1a0505;
        }
        .add-btn {
            background-color: #2e0a0a;
            color: white;
        }
        .add-btn:hover {
            background-color: #1a0505;
        }
        .menu-btn {
            background-color: #4B2E05;
            color: white;
        }
        .menu-btn:hover {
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
                <h1 class="text-2xl font-bold text-[#2e0a0a]">Manajemen Meja</h1>
                
                <!-- Search Form -->
                <form method="GET" class="search-container">
                    <input type="text" name="search" placeholder="Cari nomor/kategori/outlet..." 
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
                <a href="index.php" class="menu-btn px-4 py-2 rounded hover:bg-[#3a2404] transition">
                    <i class="fas fa-utensils mr-2"></i>Ke Menu
                </a>
                <a href="meja/tambahmeja.php" class="add-btn px-4 py-2 rounded hover:bg-[#1a0505] transition">
                    <i class="fas fa-plus mr-2"></i>Tambah Meja
                </a>
            </div>
            
            <div class="table-responsive">
                <table class="min-w-full bg-white rounded-lg overflow-hidden">
                    <thead class="table-header text-white">
                        <tr>
                            <th class="py-3 px-4 text-left">ID Meja</th>
                            <th class="py-3 px-4 text-left">Nomor Meja</th>
                            <th class="py-3 px-4 text-left">Kapasitas</th>
                            <th class="py-3 px-4 text-left">Status</th>
                            <th class="py-3 px-4 text-left">Outlet</th>
                            <th class="py-3 px-4 text-left">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($query) > 0): ?>
                            <?php while($meja = mysqli_fetch_assoc($query)): ?>
                                <tr class="border-b border-gray-200 hover:bg-gray-50">
                                    <td class="table-cell"><?= $meja['id_meja'] ?></td>
                                    <td class="table-cell font-medium"><?= htmlspecialchars($meja['nomor_meja']) ?></td>
                                    <td class="table-cell"><?= $meja['kapasitas'] ?> orang</td>
                                    <td class="table-cell">
                                        <span class="status-badge <?= $meja['status'] ?>">
                                            <?= ucfirst($meja['status']) ?>
                                        </span>
                                    </td>
                                    <td class="table-cell"><?= $meja['nama_outlet'] ?? '-' ?></td>
                                    <td class="table-cell">
                                        <div class="flex flex-wrap gap-2">
                                            <a href="meja/editmeja.php?id_meja=<?= $meja['id_meja'] ?>" class="action-btn edit-btn">
                                                <i class="fas fa-edit"></i> Edit
                                            </a>
                                            <a href="meja/hapusmeja.php?id_meja=<?= $meja['id_meja'] ?>" 
                                               class="action-btn delete-btn"
                                               onclick="return confirm('Apakah Anda yakin ingin menghapus meja ini?');">
                                                <i class="fas fa-trash"></i> Hapus
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="py-4 px-4 text-center text-gray-500">
                                    Tidak ada data meja yang ditemukan.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</body>
</html>
