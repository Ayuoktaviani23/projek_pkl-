<?php
session_start();
if (!isset($_SESSION['id_karyawan'])) {
    header("Location:../login/index.php");
    exit;
}

include '../../koneksi.php';

// Handle persetujuan review
if (isset($_POST['acc']) && isset($_POST['id_review'])) {
    $id_review = intval($_POST['id_review']);

    // Update review menjadi disetujui (approved)
    // Set is_approved = 1, is_deleted = 0, dan timestamp approved_at
    $query = "UPDATE reviews SET is_approved = 1, is_deleted = 0, approved_at = NOW() WHERE id_review = $id_review";

    if (mysqli_query($koneksi, $query)) {
        $_SESSION['success_message'] = "Review berhasil disetujui!";
        header("Location: acc_review.php");
        exit;
    } else {
        $_SESSION['error_message'] = "Gagal menyetujui review: " . mysqli_error($koneksi);
        header("Location: acc_review.php");
        exit;
    }
}

// Handle penghapusan review
if (isset($_POST['delete']) && isset($_POST['id_review'])) {
    $id_review = intval($_POST['id_review']);

    // Soft delete review 
    // Set is_approved = 0 dan is_deleted = 1
    $query = "UPDATE reviews SET is_approved = 0, is_deleted = 1 WHERE id_review = $id_review";

    if (mysqli_query($koneksi, $query)) {
        $_SESSION['success_message'] = "Review berhasil dihapus!";
        header("Location: acc_review.php");
        exit;
    } else {
        $_SESSION['error_message'] = "Gagal menghapus review: " . mysqli_error($koneksi);
        header("Location: acc_review.php");
        exit;
    }
}

// Filter status review
$status = isset($_GET['status']) ? $_GET['status'] : 'pending';

// Bangun query berdasarkan status
if ($status === 'approved') {
    // Ambil review yang disetujui (is_approved=1 dan is_deleted=0)
    $query = "SELECT reviews.*, users.nama_pelanggan, users.foto_profil 
              FROM reviews 
              JOIN users ON reviews.id_user = users.id_user 
              WHERE reviews.is_approved = 1 AND reviews.is_deleted = 0
              ORDER BY reviews.approved_at DESC";
} elseif ($status === 'deleted') {
    // Ambil review yang dihapus (is_deleted=1)
    $query = "SELECT reviews.*, users.nama_pelanggan, users.foto_profil 
              FROM reviews 
              JOIN users ON reviews.id_user = users.id_user 
              WHERE reviews.is_deleted = 1
              ORDER BY reviews.created_at DESC";
} else {
    // Ambil review pending (is_approved=0 dan is_deleted=0)
    $query = "SELECT reviews.*, users.nama_pelanggan, users.foto_profil 
              FROM reviews 
              JOIN users ON reviews.id_user = users.id_user 
              WHERE reviews.is_approved = 0 AND reviews.is_deleted = 0
              ORDER BY reviews.created_at DESC";
}

$result = mysqli_query($koneksi, $query);
$reviews = mysqli_fetch_all($result, MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Review - Coffee Inventory</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <style>
        /* CSS tetap sama seperti sebelumnya */
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
            min-width: 100px;
            text-align: center;
        }
        .status-badge.pending {
            background-color: #FEF3C7;
            color: #92400E;
        }
        .status-badge.approved {
            background-color: #D1FAE5;
            color: #065F46;
        }
        .status-badge.deleted {
            background-color: #FEE2E2;
            color: #991B1B;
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
            background-color: #065F46;
            color: white;
        }
        .approve-btn:hover {
            background-color: #064E3B;
        }
        .delete-btn {
            background-color: #991B1B;
            color: white;
        }
        .delete-btn:hover {
            background-color: #7F1D1D;
        }
        .restore-btn {
            background-color: #B45309;
            color: white;
        }
        .restore-btn:hover {
            background-color: #92400E;
        }
        .table-responsive {
            overflow-x: auto;
            width: 100%;
        }
        .profile-img {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 50%;
        }
        .table-cell {
            padding: 12px 15px;
            vertical-align: middle;
        }
        .filter-btn {
            background-color: #2e0a0a;
            color: white;
        }
        .filter-btn:hover {
            background-color: #1a0505;
        }
        .active-filter {
            background-color: #1a0505;
        }
        .main-content {
            margin-left: 250px;
            width: calc(100% - 250px);
            padding: 20px;
        }
        .table-header {
            background-color: #2e0a0a !important;
        }
        .rating-stars {
            color: #F59E0B;
            font-size: 16px;
        }
    </style>
</head>
<body class="bg-gray-100">
    <!-- Sertakan sidebar -->
    <?php include '../sidebar/sidebar.php'; ?>
    
    <!-- Konten Utama -->
    <main class="main-content">
        <div class="bg-white p-6 rounded-lg shadow-md">
            <div class="flex justify-between items-center mb-6">
                <h1 class="text-2xl font-bold text-[#2e0a0a]">Manajemen Review Pelanggan</h1>
            </div>
            
            <!-- Bagian Filter -->
            <div class="mb-6">
                <div class="flex space-x-2">
                    <a href="?status=pending" class="filter-btn px-4 py-2 rounded hover:bg-[#1a0505] transition <?= $status === 'pending' ? 'active-filter' : '' ?>">
                        <i class="fas fa-clock mr-2"></i> Review Pending
                    </a>
                    <a href="?status=approved" class="filter-btn px-4 py-2 rounded hover:bg-[#1a0505] transition <?= $status === 'approved' ? 'active-filter' : '' ?>">
                        <i class="fas fa-check mr-2"></i> Review Disetujui
                    </a>
                    <a href="?status=deleted" class="filter-btn px-4 py-2 rounded hover:bg-[#1a0505] transition <?= $status === 'deleted' ? 'active-filter' : '' ?>">
                        <i class="fas fa-trash mr-2"></i> Review Terhapus
                    </a>
                </div>
            </div>
            
            <!-- Pesan Sukses/Error -->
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
                            <th class="py-3 px-4 text-left">Foto</th>
                            <th class="py-3 px-4 text-left">Pelanggan</th>
                            <th class="py-3 px-4 text-left">Review</th>
                            <th class="py-3 px-4 text-left">Rating</th>
                            <th class="py-3 px-4 text-left">Tanggal</th>
                            <th class="py-3 px-4 text-left">Status</th>
                            <th class="py-3 px-4 text-left">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($reviews) > 0): ?>
                          <?php foreach ($reviews as $review): ?>
    <?php
        // Ambil nama file dari database
        $foto = isset($review['foto_profil']) ? $review['foto_profil'] : '';
        $pathFoto = '../../user/uploads/' . $foto;

        // Gunakan foto default jika file tidak ditemukan atau kosong
        $userPhoto = (!empty($foto) && file_exists($pathFoto)) ? $foto : 'default.jpg';
    ?>
    <tr class="border-b border-gray-200 hover:bg-gray-50">
        <td class="table-cell">
            <img src="../../user/uploads/<?= htmlspecialchars($userPhoto) ?>" alt="Foto Profil" class="profile-img">
  

                                    <td class="table-cell font-medium"><?= htmlspecialchars($review['nama_pelanggan']) ?></td>
                                    <td class="table-cell"><?= htmlspecialchars($review['review']) ?></td>
                                    <td class="table-cell">
                                        <div class="rating-stars">
                                            <?php 
                                            $rating = intval($review['rating']);
                                            for ($i = 1; $i <= 5; $i++): 
                                                if ($i <= $rating): ?>
                                                    <i class="fas fa-star"></i>
                                                <?php else: ?>
                                                    <i class="far fa-star"></i>
                                                <?php endif;
                                            endfor; ?>
                                            <span class="text-gray-600 ml-1">(<?= $rating ?>/5)</span>
                                        </div>
                                    </td>
                                    <td class="table-cell">
                                        <?= date('d M Y H:i', strtotime($review['created_at'])) ?>
                                        <?php if ($review['approved_at']): ?>
                                            <div class="text-xs text-gray-500">
                                                Disetujui: <?= date('d M Y H:i', strtotime($review['approved_at'])) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="table-cell">
                                        <?php if ($review['is_deleted']): ?>
                                            <span class="status-badge deleted">
                                                <i class="fas fa-trash mr-1"></i> Terhapus
                                            </span>
                                        <?php elseif ($review['is_approved']): ?>
                                            <span class="status-badge approved">
                                                <i class="fas fa-check mr-1"></i> Disetujui
                                            </span>
                                        <?php else: ?>
                                            <span class="status-badge pending">
                                                <i class="fas fa-clock mr-1"></i> Pending
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="table-cell">
                                        <?php if ($status === 'pending'): ?>
                                            <!-- Tombol untuk menyetujui review pending -->
                                            <form method="POST" action="acc_review.php" onsubmit="return confirm('Setujui review ini?');">
                                                <input type="hidden" name="id_review" value="<?= $review['id_review'] ?>">
                                                <button type="submit" name="acc" class="action-btn approve-btn">
                                                    <i class="fas fa-check mr-1"></i> Setujui
                                                </button>
                                            </form>
                                        <?php elseif ($status === 'approved'): ?>
                                            <!-- Tombol untuk menghapus review yang sudah disetujui -->
                                            <form method="POST" action="acc_review.php" onsubmit="return confirm('Hapus review ini?');">
                                                <input type="hidden" name="id_review" value="<?= $review['id_review'] ?>">
                                                <button type="submit" name="delete" class="action-btn delete-btn">
                                                    <i class="fas fa-trash mr-1"></i> Hapus
                                                </button>
                                            </form>
                                        <?php elseif ($status === 'deleted'): ?>
                                            <!-- Tombol untuk mengembalikan review yang terhapus -->
                                            <form method="POST" action="acc_review.php" onsubmit="return confirm('Setujui dan kembalikan review ini?');">
                                                <input type="hidden" name="id_review" value="<?= $review['id_review'] ?>">
                                                <button type="submit" name="acc" class="action-btn restore-btn">
                                                    <i class="fas fa-undo mr-1"></i> Kembalikan
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="py-4 px-4 text-center text-gray-500">
                                    Tidak ada review <?php 
                                    if ($status === 'approved') echo 'yang sudah disetujui.';
                                    elseif ($status === 'deleted') echo 'yang terhapus.';
                                    else echo 'yang menunggu persetujuan.';
                                    ?>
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
        // Konfirmasi untuk aksi
        function confirmAction(action) {
            return confirm('Apakah Anda yakin ingin ' + action + ' review ini?');
        }
    </script>
</body>
</html>