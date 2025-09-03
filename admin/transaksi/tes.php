<?php
session_start();
include '../../koneksi.php';

// Check if user is logged in
if (!isset($_SESSION['id_karyawan'])) {
    header("Location: ../../login/index.php");
    exit;
}

// Get all transactions with related data
$query = "
    SELECT 
        t.id_transaksi,
        p.id_pembelian,
        u.username,
        u.nama_pelanggan,
        p.total_harga,
        t.metode_pembayaran,
        t.status_pembayaran,
        t.status_pesanan,
        t.tgl_transaksi,
        t.bukti_pembayaran,
        k.nama_karyawan AS kasir,
        p.nama_outlet,
        p.metode_pengambilan
    FROM transaksi t
    LEFT JOIN pembelian p ON t.id_pembelian = p.id_pembelian
    LEFT JOIN users u ON p.id_user = u.id_user
    LEFT JOIN karyawan k ON t.id_kasir = k.id_karyawan
    ORDER BY t.tgl_transaksi DESC
";
$result = mysqli_query($koneksi, $query);

// Handle payment verification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verify_payment'])) {
    $id_transaksi = $_POST['id_transaksi'];
    $id_kasir = $_SESSION['id_karyawan'];
    
    // Update payment status to 'lunas' and record the cashier who verified
    $update_query = "UPDATE transaksi SET status_pembayaran = 'lunas', id_kasir = ? WHERE id_transaksi = ?";
    $stmt = mysqli_prepare($koneksi, $update_query);
    mysqli_stmt_bind_param($stmt, "ii", $id_kasir, $id_transaksi);
    
    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['success'] = "Pembayaran berhasil diverifikasi dan status diperbarui menjadi Lunas!";
    } else {
        $_SESSION['error'] = "Gagal memverifikasi pembayaran: " . mysqli_error($koneksi);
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
    <title>Transaksi - Three Beans</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <style>
        .main-content {
            margin-left: 250px;
            padding: 20px;
            transition: all 0.3s;
        }
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .status-badge.completed {
            background-color: #D1FAE5;
            color: #065F46;
        }
        .status-badge.pending {
            background-color: #FEF3C7;
            color: #92400E;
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
        }
        .verify-btn {
            background-color: #10B981;
            color: white;
        }
        .detail-btn {
            background-color: #3B82F6;
            color: white;
        }
        .table-responsive {
            overflow-x: auto;
        }
        .payment-proof {
            max-width: 100px;
            max-height: 100px;
            cursor: pointer;
        }
        .payment-proof:hover {
            transform: scale(1.5);
            transition: transform 0.3s;
        }
    </style>
</head>
<body>
    <div class="flex">
        <?php include '../sidebar/sidebar.php'; ?>

        <!-- Main Content -->
        <main class="main-content w-full">
            <div class="bg-white p-6 rounded-lg shadow-md">
                <h1 class="text-2xl font-bold text-[#4B2E05] mb-6">Daftar Transaksi</h1>
                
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
                
                <div class="table-responsive">
                    <table class="min-w-full bg-white rounded-lg overflow-hidden">
                        <thead class="bg-gray-100">
                            <tr>
                                <th class="py-3 px-4 text-left">ID Transaksi</th>
                                <th class="py-3 px-4 text-left">Pelanggan</th>
                                <th class="py-3 px-4 text-left">Total Harga</th>
                                <th class="py-3 px-4 text-left">Metode Pembayaran</th>
                                <th class="py-3 px-4 text-left">Status Pembayaran</th>
                                <th class="py-3 px-4 text-left">Status Pesanan</th>
                                <th class="py-3 px-4 text-left">Tanggal</th>
                                <th class="py-3 px-4 text-left">Bukti Pembayaran</th>
                                <th class="py-3 px-4 text-left">Kasir</th>
                                <th class="py-3 px-4 text-left">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($result) > 0): ?>
                                <?php while($row = mysqli_fetch_assoc($result)): ?>
                                    <tr class="border-b border-gray-200 hover:bg-gray-50">
                                        <td class="py-3 px-4"><?= $row['id_transaksi']; ?></td>
                                        <td class="py-3 px-4">
                                            <?= $row['nama_pelanggan'] ? $row['nama_pelanggan'] : $row['username']; ?><br>
                                            <small class="text-gray-500"><?= $row['metode_pengambilan']; ?></small>
                                        </td>
                                        <td class="py-3 px-4">Rp <?= number_format($row['total_harga'], 0, ',', '.'); ?></td>
                                        <td class="py-3 px-4"><?= $row['metode_pembayaran']; ?></td>
                                        <td class="py-3 px-4">
                                            <span class="status-badge <?= $row['status_pembayaran'] === 'lunas' ? 'completed' : 'pending'; ?>">
                                                <?= $row['status_pembayaran'] === 'lunas' ? 'Lunas' : 'Belum Lunas'; ?>
                                            </span>
                                        </td>
                                        <td class="py-3 px-4">
                                            <span class="status-badge 
                                                <?= $row['status_pesanan'] === 'pesanan selesai' ? 'completed' : 
                                                   ($row['status_pesanan'] === 'pesanan di proses' ? 'processing' : 
                                                   ($row['status_pesanan'] === 'pesanan sedang di buat' ? 'processing' : 'delivered')); ?>">
                                                <?= ucfirst($row['status_pesanan']); ?>
                                            </span>
                                        </td>
                                        <td class="py-3 px-4"><?= date('d M Y H:i', strtotime($row['tgl_transaksi'])); ?></td>
                                        <td class="py-3 px-4">
                                            <?php if($row['bukti_pembayaran']): ?>
                                                <img src="../../uploads/payments/<?= $row['bukti_pembayaran']; ?>" 
                                                     alt="Bukti Pembayaran" 
                                                     class="payment-proof"
                                                     onclick="window.open('../../uploads/payments/<?= $row['bukti_pembayaran']; ?>', '_blank')">
                                            <?php else: ?>
                                                -
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-3 px-4"><?= $row['kasir'] ? $row['kasir'] : '-'; ?></td>
                                        <td class="py-3 px-4">
                                            <?php if($row['status_pembayaran'] !== 'lunas'): ?>
                                                <form method="POST" class="inline">
                                                    <input type="hidden" name="id_transaksi" value="<?= $row['id_transaksi']; ?>">
                                                    <button type="submit" name="verify_payment" class="action-btn verify-btn">
                                                        <i class="fas fa-check"></i> Verifikasi
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                            <a href="detail.php?id=<?= $row['id_transaksi']; ?>" class="action-btn detail-btn">
                                                <i class="fas fa-eye"></i> Detail
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="10" class="py-4 px-4 text-center text-gray-500">
                                        Tidak ada data transaksi.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</body>
</html>