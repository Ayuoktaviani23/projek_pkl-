<?php
session_start();
include '../../koneksi.php';

// Check if user is logged in and is Kasir
if (!isset($_SESSION['id_karyawan'])) {
    header("Location: ../login/index.php");
    exit;
}

// Get transaction ID from URL
if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$id_transaksi = $_GET['id'];

// Get transaction details
$query = "
    SELECT 
        t.*,
        p.*,
        u.username,
        u.nama_pelanggan,
        u.alamat_pelanggan,
        u.no_telepon,
        k.nama_karyawan AS kasir,
        b.nama_karyawan AS barista,
        m.nomor_meja
    FROM transaksi t
    LEFT JOIN pembelian p ON t.id_pembelian = p.id_pembelian
    LEFT JOIN users u ON p.id_user = u.id_user
    LEFT JOIN karyawan k ON t.id_kasir = k.id_karyawan
    LEFT JOIN karyawan b ON t.id_barista = b.id_karyawan
    LEFT JOIN meja m ON p.id_meja = m.id_meja
    WHERE t.id_transaksi = ?
";
$stmt = mysqli_prepare($koneksi, $query);
mysqli_stmt_bind_param($stmt, "i", $id_transaksi);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$transaction = mysqli_fetch_assoc($result);

if (!$transaction) {
    $_SESSION['error'] = "Transaksi tidak ditemukan!";
    header("Location: index.php");
    exit;
}

// Get transaction items
$items_query = "
    SELECT 
        dp.*,
        m.nama_menu,
        m.gambar
    FROM detail_pembelian dp
    LEFT JOIN menu m ON dp.id_menu = m.id_menu
    WHERE dp.id_pembelian = ?
";
$stmt_items = mysqli_prepare($koneksi, $items_query);
mysqli_stmt_bind_param($stmt_items, "i", $transaction['id_pembelian']);
mysqli_stmt_execute($stmt_items);
$items_result = mysqli_stmt_get_result($stmt_items);

// Handle payment verification
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_payment_status'])) {
        $new_status = $_POST['status_pembayaran'];
        $id_karyawan = $_SESSION['id_karyawan'];
        
        $update_query = "UPDATE transaksi SET status_pembayaran = ?, id_kasir = ? WHERE id_transaksi = ?";
        $stmt_update = mysqli_prepare($koneksi, $update_query);
        mysqli_stmt_bind_param($stmt_update, "sii", $new_status, $id_karyawan, $id_transaksi);
        
        if (mysqli_stmt_execute($stmt_update)) {
            $_SESSION['success'] = "Status pembayaran berhasil diperbarui!";
            header("Location: detail.php?id=$id_transaksi");
            exit;
        } else {
            $_SESSION['error'] = "Gagal memperbarui status pembayaran: " . mysqli_error($koneksi);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Transaksi - Three Beans</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <style>
        body {
            background-image: url('../img/backround.jpg');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-attachment: fixed;
            font-family: 'Poppins', sans-serif;
        }
        .main-content {
            margin-left: 250px;
            padding: 20px;
            transition: all 0.3s;
        }
        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
            }
        }
        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
            text-transform: capitalize;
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
        .payment-proof {
            max-width: 300px;
            max-height: 300px;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s;
        }
        .payment-proof:hover {
            transform: scale(1.05);
        }
        .menu-image {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 5px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        .notes-box {
            background-color: #f8f4e8;
            border-left: 4px solid #4B2E05;
            padding: 15px;
            margin-top: 10px;
            border-radius: 0 5px 5px 0;
            font-style: italic;
        }
        .btn-primary {
            background-color: #4B2E05;
            color: #F3E9D2;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 500;
            transition: all 0.3s;
        }
        .btn-primary:hover {
            background-color: #3A2200;
            transform: translateY(-1px);
        }
        .btn-receipt {
            background-color: #1E40AF;
            color: white;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 500;
            transition: all 0.3s;
        }
        .btn-receipt:hover {
            background-color: #1E3A8A;
            transform: translateY(-1px);
        }
        .info-card {
            background-color: #F3E9D2;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s;
        }
        .info-card:hover {
            transform: translateY(-3px);
        }
        .table-row:hover {
            background-color: #F8F4E8;
        }
    </style>
</head>
<body>
    <div class="flex">
        <!-- Sidebar -->
        <aside class="sidebar">
            <!-- Sidebar content -->
        </aside>

        <!-- Main Content -->
        <main class="main-content w-full">
            <div class="bg-white p-6 rounded-lg shadow-md">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-2xl font-bold text-[#4B2E05]">Detail Transaksi #<?= $id_transaksi ?></h2>
                    <div class="flex space-x-2">
                        <?php if ($transaction['status_pesanan'] === 'pesanan selesai' || $transaction['status_pesanan'] === 'pesanan selesai di antar'): ?>
                            <a href="../../transaksi/struk.php?id_pembelian=<?= $transaction['id_pembelian'] ?>&id_transaksi=<?= $id_transaksi ?>" 
                               class="btn-receipt flex items-center">
                                <i class="fas fa-receipt mr-2"></i> Lihat Struk
                            </a>
                        <?php endif; ?>
                        <a href="index.php" class="btn-primary flex items-center">
                            <i class="fas fa-arrow-left mr-2"></i> Kembali
                        </a>
                    </div>
                </div>
                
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
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <!-- Transaction Info -->
                    <div class="info-card p-4">
                        <h3 class="font-bold text-lg mb-3 text-[#4B2E05]">Informasi Transaksi</h3>
                        <div class="space-y-2">
                            <p><span class="font-semibold">ID Pembelian:</span> <?= $transaction['id_pembelian'] ?></p>
                            <p><span class="font-semibold">Tanggal:</span> <?= date('d M Y H:i', strtotime($transaction['tgl_transaksi'])) ?></p>
                            <p><span class="font-semibold">Total Harga:</span> Rp <?= number_format($transaction['total_harga'], 0, ',', '.') ?></p>
                            <p><span class="font-semibold">Metode Pembayaran:</span> <?= $transaction['metode_pembayaran'] ?></p>
                            <p><span class="font-semibold">Status Pembayaran:</span> 
                                <span class="status-badge <?= $transaction['status_pembayaran'] === 'lunas' ? 'completed' : 'pending' ?>">
                                    <?= $transaction['status_pembayaran'] === 'lunas' ? 'Lunas' : 'Belum Lunas' ?>
                                </span>
                            </p>
                            <p><span class="font-semibold">Status Pesanan:</span> 
                                <span class="status-badge 
                                    <?= $transaction['status_pesanan'] === 'pesanan selesai' || $transaction['status_pesanan'] === 'pesanan selesai di antar' ? 'completed' : 
                                       ($transaction['status_pesanan'] === 'pesanan di antar' ? 'delivered' : 'processing') ?>">
                                    <?= ucfirst(str_replace('_', ' ', $transaction['status_pesanan'])) ?>
                                </span>
                            </p>
                            <?php if ($transaction['metode_pembayaran'] === 'Tunai'): ?>
                                <p><span class="font-semibold">Uang Diberikan:</span> Rp <?= number_format($transaction['uang_diberikan'], 0, ',', '.') ?></p>
                                <p><span class="font-semibold">Kembalian:</span> Rp <?= number_format($transaction['kembalian'], 0, ',', '.') ?></p>
                            <?php endif; ?>
                            <?php if (!empty($transaction['nomor_meja'])): ?>
                                <p><span class="font-semibold">Nomor Meja:</span> <?= $transaction['nomor_meja'] ?></p>
                            <?php endif; ?>
                            <p><span class="font-semibold">Kasir:</span> <?= $transaction['kasir'] ?? '-' ?></p>
                            <p><span class="font-semibold">Barista:</span> <?= $transaction['barista'] ?? '-' ?></p>
                        </div>
                    </div>
                    
                    <!-- Customer Info -->
                    <div class="info-card p-4">
                        <h3 class="font-bold text-lg mb-3 text-[#4B2E05]">Informasi Pelanggan</h3>
                        <div class="space-y-2">
                            <p><span class="font-semibold">Nama:</span> <?= htmlspecialchars($transaction['nama_pelanggan']) ?></p>
                            <p><span class="font-semibold">Username:</span> @<?= htmlspecialchars($transaction['username']) ?></p>
                            <p><span class="font-semibold">Alamat:</span> <?= htmlspecialchars($transaction['alamat_pelanggan']) ?></p>
                            <p><span class="font-semibold">No. Telepon:</span> <?= htmlspecialchars($transaction['no_telepon']) ?></p>
                            
                            <!-- Customer Notes -->
                            <?php if (!empty($transaction['catatan'])): ?>
                                <div class="mt-3">
                                    <p class="font-semibold">Catatan Pelanggan:</p>
                                    <div class="notes-box">
                                        <?= nl2br(htmlspecialchars($transaction['catatan'])) ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Order Details -->
                <div class="info-card p-4 mb-6">
                    <h3 class="font-bold text-lg mb-3 text-[#4B2E05]">Detail Pesanan</h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full bg-white">
                            <thead>
                                <tr class="bg-[#4B2E05] text-amber-100">
                                    <th class="py-3 px-4 text-left">Menu</th>
                                    <th class="py-3 px-4 text-left">Harga</th>
                                    <th class="py-3 px-4 text-left">Qty</th>
                                    <th class="py-3 px-4 text-left">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php while ($item = mysqli_fetch_assoc($items_result)): ?>
                                    <tr class="table-row">
                                        <td class="py-3 px-4 flex items-center">
                                            <?php if (!empty($item['gambar'])): ?>
                                                <img src="../../menu/img/<?= htmlspecialchars($item['gambar']) ?>" 
                                                     alt="<?= htmlspecialchars($item['nama_menu']) ?>" class="menu-image mr-3">
                                            <?php endif; ?>
                                            <span><?= htmlspecialchars($item['nama_menu']) ?></span>
                                        </td>
                                        <td class="py-3 px-4">Rp <?= number_format($item['harga_satuan'], 0, ',', '.') ?></td>
                                        <td class="py-3 px-4"><?= $item['kuantitas'] ?></td>
                                        <td class="py-3 px-4">Rp <?= number_format($item['subtotal'], 0, ',', '.') ?></td>
                                    </tr>
                                <?php endwhile; ?>
                                <tr class="font-bold bg-gray-50">
                                    <td colspan="3" class="py-3 px-4 text-right">Total</td>
                                    <td class="py-3 px-4">Rp <?= number_format($transaction['total_harga'], 0, ',', '.') ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- Payment Proof -->
                <?php if (!empty($transaction['bukti_pembayaran']) && $transaction['metode_pembayaran'] !== 'Tunai'): ?>
                    <div class="info-card p-4 mb-6">
                        <h3 class="font-bold text-lg mb-3 text-[#4B2E05]">Bukti Pembayaran</h3>
                        <div class="flex flex-col items-center">
                            <a href="../../uploads/payments/<?= htmlspecialchars($transaction['bukti_pembayaran']) ?>" target="_blank">
                                <img src="../../uploads/payments/<?= htmlspecialchars($transaction['bukti_pembayaran']) ?>" 
                                     alt="Bukti Pembayaran" class="payment-proof">
                            </a>
                            <?php if (!empty($transaction['nama_pengirim'])): ?>
                                <p class="mt-3"><span class="font-semibold">Nama Pengirim:</span> <?= htmlspecialchars($transaction['nama_pengirim']) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
                

            </div>
        </main>
    </div>
</body>
</html>