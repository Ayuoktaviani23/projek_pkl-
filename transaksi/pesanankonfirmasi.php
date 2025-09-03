<?php
session_start();
include '../koneksi.php';

if (!isset($_SESSION['id_user'])) {
    header("Location: ../login/index.php");
    exit;
}

$id_user = $_SESSION['id_user'];

// Cek apakah id_pembelian dan id_transaksi ada di URL
if (!isset($_GET['id_pembelian']) || !isset($_GET['id_transaksi'])) {
    $_SESSION['error'] = "Data pembelian tidak valid";
    header("Location: index.php");
    exit;
}

$id_pembelian = intval($_GET['id_pembelian']);
$id_transaksi = intval($_GET['id_transaksi']);

// Handle order completion confirmation
if (isset($_POST['confirm_order'])) {
    $check_stmt = $koneksi->prepare("
        SELECT p.id_pembelian, p.metode_pengambilan, t.status_pesanan, p.id_meja
        FROM pembelian p
        JOIN transaksi t ON p.id_pembelian = t.id_pembelian
        WHERE p.id_pembelian = ? AND t.id_transaksi = ? AND p.id_user = ?
    ");
    $check_stmt->bind_param("iii", $id_pembelian, $id_transaksi, $id_user);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();

    if ($check_result->num_rows === 1) {
        $order_data = $check_result->fetch_assoc();

        // Untuk pesanan diantar (delivery)
        if ($order_data['metode_pengambilan'] == 'antar' && 
            $order_data['status_pesanan'] == 'pesanan selesai di antar') {
            
            $new_status = 'pesanan selesai';
            
            $update_stmt = $koneksi->prepare("
                UPDATE transaksi 
                SET status_pesanan = ?
                WHERE id_transaksi = ? AND id_pembelian = ?
            ");
            $update_stmt->bind_param("sii", $new_status, $id_transaksi, $id_pembelian);
            if ($update_stmt->execute()) {
                $_SESSION['success'] = "Terima kasih telah mengkonfirmasi pesanan telah diterima!";
                header("Location: pesanankonfirmasi.php?id_pembelian=$id_pembelian&id_transaksi=$id_transaksi");
                exit;
            } else {
                $_SESSION['error'] = "Gagal mengupdate status pesanan";
            }
        } 
        // Untuk pesanan di tempat (dine-in)
        elseif ($order_data['metode_pengambilan'] == 'ambil di tempat' && 
               $order_data['status_pesanan'] == 'pesanan selesai di antar' && 
               !empty($order_data['id_meja'])) {
            
            // Mulai transaksi
            $koneksi->begin_transaction();
            
            try {
                // Update status pesanan
                $update_stmt = $koneksi->prepare("
                    UPDATE transaksi 
                    SET status_pesanan = 'pesanan selesai'
                    WHERE id_transaksi = ? AND id_pembelian = ?
                ");
                $update_stmt->bind_param("ii", $id_transaksi, $id_pembelian);
                $update_stmt->execute();
                
                // Bebaskan meja
                $free_table_stmt = $koneksi->prepare("
                    UPDATE meja 
                    SET status = 'tersedia' 
                    WHERE id_meja = ?
                ");
                $free_table_stmt->bind_param("i", $order_data['id_meja']);
                $free_table_stmt->execute();
                
                // Commit transaksi
                $koneksi->commit();
                
                $_SESSION['success'] = "Terima kasih! Meja telah dibebaskan dan siap untuk pelanggan berikutnya.";
                header("Location: pesanankonfirmasi.php?id_pembelian=$id_pembelian&id_transaksi=$id_transaksi");
                exit;
            } catch (Exception $e) {
                // Rollback jika ada error
                $koneksi->rollback();
                $_SESSION['error'] = "Gagal mengupdate status: " . $e->getMessage();
            }
        } else {
            $_SESSION['error'] = "Pesanan tidak dapat dikonfirmasi saat ini";
        }
    } else {
        $_SESSION['error'] = "Pesanan tidak ditemukan";
    }
}

// Query untuk data pembelian
$stmt = $koneksi->prepare("
    SELECT p.id_pembelian, p.tgl_pembelian, p.total_harga, p.nama_outlet, p.metode_pengambilan, p.catatan,
           t.metode_pembayaran, t.bukti_pembayaran, t.status_pembayaran, t.status_pesanan, t.tgl_transaksi,
           t.id_barista, t.id_kasir,
           p.id_meja,
           u.nama_pelanggan, u.username, u.no_telepon, u.alamat_pelanggan,
           b.nama_karyawan as nama_barista, k.nama_karyawan as nama_kasir,
           m.nomor_meja, m.kapasitas, m.status as status_meja
    FROM pembelian p
    JOIN transaksi t ON p.id_pembelian = t.id_pembelian
    JOIN users u ON p.id_user = u.id_user
    LEFT JOIN karyawan b ON t.id_barista = b.id_karyawan
    LEFT JOIN karyawan k ON t.id_kasir = k.id_karyawan
    LEFT JOIN meja m ON p.id_meja = m.id_meja
    WHERE p.id_pembelian = ? AND t.id_transaksi = ? AND p.id_user = ?
");

$stmt->bind_param("iii", $id_pembelian, $id_transaksi, $id_user);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['error'] = "Data pembelian tidak ditemukan atau Anda tidak berhak mengaksesnya.";
    header("Location: ../user/order.php");
    exit;
}

$data = $result->fetch_assoc();

// Query untuk detail pembelian
$detail_stmt = $koneksi->prepare("
    SELECT m.nama_menu, dp.harga_satuan, dp.kuantitas, dp.subtotal, k.nama_karyawan as nama_barista
    FROM detail_pembelian dp
    JOIN menu m ON dp.id_menu = m.id_menu
    LEFT JOIN karyawan k ON dp.id_karyawan = k.id_karyawan
    WHERE dp.id_pembelian = ?
");
$detail_stmt->bind_param("i", $id_pembelian);
$detail_stmt->execute();
$detail_result = $detail_stmt->get_result();

// Format tanggal
$tgl_pembelian = date('d F Y H:i', strtotime($data['tgl_pembelian']));
$tgl_transaksi = date('d F Y H:i', strtotime($data['tgl_transaksi']));

// Tampilkan pesan sukses jika ada
if (isset($_SESSION['success'])) {
    $success_message = $_SESSION['success'];
    unset($_SESSION['success']);
}

// Tampilkan pesan error jika ada
if (isset($_SESSION['error'])) {
    $error_message = $_SESSION['error'];
    unset($_SESSION['error']);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pesanan - Three Beans Coffee</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f4e9;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
        }
        .receipt-container {
            max-width: 800px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            margin: 2rem auto;
        }
        .header {
            background-color: #4B2E05;
            color: white;
        }
        .divider {
            border-top: 2px dashed #cbd5e0;
        }
        .status-badge {
            display: inline-block;
            padding: 0.35rem 0.75rem;
            border-radius: 9999px;
            font-weight: 600;
            font-size: 0.875rem;
        }
        .status-pending {
            background-color: #fef3c7;
            color: #92400e;
        }
        .status-success {
            background-color: #d1fae5;
            color: #065f46;
        }
        .status-processing {
            background-color: #dbeafe;
            color: #1e40af;
        }
        .status-delivered {
            background-color: #ede9fe;
            color: #5b21b6;
        }
        .status-waiting-confirm {
            background-color: #fef3c7;
            color: #92400e;
        }
        .btn-action {
            display: inline-block;
            padding: 0.5rem 1.5rem;
            border-radius: 0.5rem;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s;
        }
        .btn-gray {
            background-color: #4B5563;
            color: white;
        }
        .btn-gray:hover {
            background-color: #374151;
        }
        .btn-amber {
            background-color: #B45309;
            color: white;
        }
        .btn-amber:hover {
            background-color: #92400E;
        }
        .btn-green {
            background-color: #065F46;
            color: white;
        }
        .btn-green:hover {
            background-color: #064E3B;
        }
        .btn-blue {
            background-color: #1E40AF;
            color: white;
        }
        .btn-blue:hover {
            background-color: #1E3A8A;
        }
        .btn-purple {
            background-color: #6b21a8;
            color: white;
        }
        .btn-purple:hover {
            background-color: #581c87;
        }
        .confirmation-box {
            background-color: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-radius: 0.5rem;
        }
        .notes-box {
            background-color: #f5f3ff;
            border: 1px solid #ddd6fe;
            border-radius: 0.5rem;
        }
        .table-info-box {
            background-color: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 0.5rem;
        }
        .item-barista {
            font-size: 0.75rem;
            color: #6b7280;
            margin-top: 0.25rem;
        }
        .timeline {
            position: relative;
            padding-left: 2.5rem;
        }
        .timeline::before {
            content: '';
            position: absolute;
            left: 1.25rem;
            top: 0;
            bottom: 0;
            width: 2px;
            background-color: #e5e7eb;
        }
        .timeline-step {
            position: relative;
            margin-bottom: 1.5rem;
        }
        .timeline-step::before {
            content: '';
            position: absolute;
            left: -2.5rem;
            top: 0.25rem;
            width: 1.5rem;
            height: 1.5rem;
            border-radius: 50%;
            border: 2px solid #e5e7eb;
            background-color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Font Awesome 5 Free';
            font-weight: 900;
            font-size: 0.6rem;
            color: white;
        }
        .timeline-step.active::before {
            border-color: #4f46e5;
            background-color: #4f46e5;
            content: '\f017';
        }
        .timeline-step.completed::before {
            border-color: #10b981;
            background-color: #10b981;
            content: '\f00c';
        }
        .timeline-step.order-created::before {
            content: '\f46d';
        }
        .timeline-step.order-processed::before {
            content: '\f0f5';
        }
        .timeline-step.delivery::before {
            content: '\f0d1';
        }
        .timeline-step.dine-in::before {
            content: '\f5b4';
        }
        .timeline-step.order-completed::before {
            content: '\f560';
        }
        .timeline-content {
            padding-bottom: 1rem;
        }
    </style>
</head>
<body>
    <div class="receipt-container bg-white rounded-lg overflow-hidden">
        <!-- Header -->
        <div class="header p-6 text-center">
            <h1 class="text-2xl font-bold">Three Beans Coffee</h1>
            <p class="text-amber-200 mt-1">Detail Pesanan Anda</p>
        </div>

        <!-- Success Message -->
        <?php if (!empty($success_message)): ?>
        <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mx-6 mt-4 rounded">
            <p><?= htmlspecialchars($success_message) ?></p>
        </div>
        <?php endif; ?>

        <!-- Error Message -->
        <?php if (!empty($error_message)): ?>
        <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mx-6 mt-4 rounded">
            <p><?= htmlspecialchars($error_message) ?></p>
        </div>
        <?php endif; ?>

        <!-- Order Summary -->
        <div class="p-6">
            <div class="flex justify-between items-start">
                <div>
                    <h2 class="text-lg font-semibold text-gray-800">Ringkasan Pesanan</h2>
                    <p class="text-gray-600">#<?= $id_pembelian ?></p>
                </div>
                <div class="text-right">
                    <p class="text-gray-600"><?= $tgl_pembelian ?></p>
                    <?php
                    $status_class = '';
                    if ($data['status_pembayaran'] === 'lunas') {
                        if ($data['status_pesanan'] === 'pesanan selesai') {
                            $status_class = 'status-success';
                        } elseif ($data['status_pesanan'] === 'pesanan di antar' || $data['status_pesanan'] === 'pesanan selesai di antar') {
                            $status_class = 'status-delivered';
                        } elseif ($data['status_pesanan'] === 'pesanan sedang di buat') {
                            $status_class = 'status-waiting-confirm';
                        } else {
                            $status_class = 'status-processing';
                        }
                    } else {
                        $status_class = 'status-pending';
                    }
                    ?>
                    <span class="status-badge <?= $status_class ?> mt-1">
                        <?= ucwords(str_replace('_', ' ', $data['status_pesanan'])) ?>
                    </span>
                </div>
            </div>

            <!-- Customer Info -->
            <div class="mt-6">
                <h3 class="font-semibold text-gray-800">Informasi Pelanggan</h3>
                <div class="grid grid-cols-2 gap-4 mt-2">
                    <div>
                        <p class="text-sm text-gray-600">Nama</p>
                        <p class="font-medium"><?= htmlspecialchars($data['nama_pelanggan']) ?></p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Telepon</p>
                        <p class="font-medium"><?= htmlspecialchars($data['no_telepon']) ?></p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Username</p>
                        <p class="font-medium"><?= htmlspecialchars($data['username']) ?></p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Metode Pengambilan</p>
                        <p class="font-medium"><?= ucwords($data['metode_pengambilan']) ?></p>
                    </div>
                    <?php if ($data['metode_pengambilan'] === 'antar'): ?>
                    <div>
                        <p class="text-sm text-gray-600">Alamat</p>
                        <p class="font-medium"><?= ucwords($data['alamat_pelanggan']) ?></p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Table Information (for dine-in orders) -->
            <?php if ($data['metode_pengambilan'] === 'ambil di tempat' && !empty($data['nomor_meja'])): 
                // Tentukan kelas CSS berdasarkan status meja
                $status_class = 'bg-blue-100 text-blue-800';
                $status_text = 'Tersedia';
                if ($data['status_meja'] === 'digunakan') {
                    if ($data['status_pesanan'] === 'pesanan selesai') {
                        $status_class = 'bg-gray-100 text-gray-800';
                        $status_text = 'Selesai Digunakan';
                    } elseif ($data['status_pesanan'] === 'pesanan selesai di antar') {
                        $status_class = 'bg-amber-100 text-amber-800';
                        $status_text = 'Digunakan (Menunggu konfirmasi)';
                    } else {
                        $status_class = 'bg-green-100 text-green-800';
                        $status_text = 'Digunakan (Pesanan Anda)';
                    }
                }
            ?>
                <div class="mt-6 p-4 table-info-box">
                    <h3 class="font-semibold text-gray-800">Informasi Meja</h3>
                    <div class="grid grid-cols-2 gap-4 mt-2">
                        <div>
                            <p class="text-sm text-gray-600">Nomor Meja</p>
                            <p class="font-medium"><?= htmlspecialchars($data['nomor_meja']) ?></p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600">Kapasitas</p>
                            <p class="font-medium"><?= htmlspecialchars($data['kapasitas']) ?> orang</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600">Status Meja</p>
                            <span class="px-2 py-1 text-xs font-semibold rounded-full <?= $status_class ?>">
                                <?= $status_text ?>
                            </span>
                        </div>
                    </div>
                    
                    <?php if ($data['status_meja'] === 'digunakan' && $data['status_pesanan'] === 'pesanan selesai di antar'): ?>
                    <div class="mt-4 p-3 bg-amber-50 rounded-lg border border-amber-200">
                        <p class="text-sm text-amber-800 flex items-center">
                            <i class="fas fa-info-circle mr-2"></i>
                            Silakan konfirmasi bahwa Anda telah meninggalkan meja
                        </p>
                        <form method="post" class="mt-3">
                            <button type="submit" name="confirm_order" class="btn-action btn-green w-full text-center">
                                <i class="fas fa-check mr-2"></i> 
                                Konfirmasi Saya Telah Meninggalkan Meja
                            </button>
                        </form>
                    </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- Notes -->
            <?php if (!empty($data['catatan'])): ?>
            <div class="mt-6 p-4 notes-box">
                <h3 class="font-semibold text-gray-800">Catatan Pesanan</h3>
                <p class="mt-2 text-gray-700"><?= nl2br(htmlspecialchars($data['catatan'])) ?></p>
            </div>
            <?php endif; ?>

            <!-- Staff Information -->
            <div class="mt-6">
                <h3 class="font-semibold text-gray-800">Ditangani Oleh</h3>
                <div class="grid grid-cols-2 gap-4 mt-2">
                    <?php if (!empty($data['nama_barista'])): ?>
                    <div>
                        <p class="text-sm text-gray-600">Barista</p>
                        <p class="font-medium"><?= htmlspecialchars($data['nama_barista']) ?></p>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($data['nama_kasir'])): ?>
                    <div>
                        <p class="text-sm text-gray-600">Kasir</p>
                        <p class="font-medium"><?= htmlspecialchars($data['nama_kasir']) ?></p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Order Items -->
            <div class="mt-6">
                <h3 class="font-semibold text-gray-800">Detail Pesanan</h3>
                <div class="mt-4 space-y-4">
                    <?php while ($item = $detail_result->fetch_assoc()): ?>
                    <div class="flex justify-between">
                        <div>
                            <p class="font-medium"><?= htmlspecialchars($item['nama_menu']) ?></p>
                            <p class="text-sm text-gray-600"><?= $item['kuantitas'] ?> x Rp <?= number_format($item['harga_satuan'], 0, ',', '.') ?></p>
                            <?php if (!empty($item['nama_barista'])): ?>
                            <p class="item-barista">Dibuat oleh: <?= htmlspecialchars($item['nama_barista']) ?></p>
                            <?php endif; ?>
                        </div>
                        <p class="font-medium">Rp <?= number_format($item['subtotal'], 0, ',', '.') ?></p>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>

            <!-- Payment Summary -->
            <div class="mt-6 pt-4 border-t border-gray-200">
                <div class="flex justify-between py-1">
                    <span class="text-gray-600">Subtotal</span>
                    <span class="font-medium">Rp <?= number_format($data['total_harga'], 0, ',', '.') ?></span>
                </div>
                <div class="flex justify-between py-1">
                    <span class="text-gray-600">Metode Pembayaran</span>
                    <span class="font-medium"><?= htmlspecialchars($data['metode_pembayaran']) ?></span>
                </div>
                <div class="flex justify-between py-1 font-bold text-lg">
                    <span>Total</span>
                    <span>Rp <?= number_format($data['total_harga'], 0, ',', '.') ?></span>
                </div>
            </div>

            <!-- Payment Status -->
            <div class="mt-6 p-4 bg-amber-50 rounded-lg">
                <h3 class="font-semibold text-gray-800">Status Pembayaran</h3>
                <div class="mt-2 flex items-center">
                    <?php if ($data['status_pembayaran'] === 'lunas'): ?>
                        <i class="fas fa-check-circle text-green-500 mr-2"></i>
                        <span class="text-green-700">Pembayaran Lunas</span>
                    <?php else: ?>
                        <i class="fas fa-clock text-amber-500 mr-2"></i>
                        <span class="text-amber-700">Menunggu Pembayaran</span>
                    <?php endif; ?>
                </div>
                <?php if (!empty($data['bukti_pembayaran'])): ?>
                <div class="mt-3">
                    <p class="text-sm text-gray-600 mb-1">Bukti Pembayaran:</p>
                    <img src="../uploads/payments/<?= htmlspecialchars($data['bukti_pembayaran']) ?>" alt="Bukti Pembayaran" class="max-w-xs border rounded">
                </div>
                <?php endif; ?>
            </div>

            <!-- Delivery Confirmation (only shown for delivery orders that are marked as "pesanan selesai di antar") -->
            <?php if ($data['metode_pengambilan'] === 'antar' && $data['status_pesanan'] === 'pesanan selesai di antar'): ?>
            <div class="mt-6 p-4 confirmation-box">
                <h3 class="font-semibold text-gray-800">Konfirmasi Pesanan</h3>
                <p class="mt-2 text-gray-600">
                    Apakah pesanan Anda sudah diterima dengan baik?
                </p>
                
                <form method="post" class="mt-4">
                    <input type="hidden" name="confirm_order" value="1">
                    <button type="submit" class="btn-action btn-green">
                        <i class="fas fa-check mr-2"></i> Konfirmasi Pesanan Diterima
                    </button>
                </form>
            </div>
            <?php endif; ?>

            <!-- Order Timeline -->
            <div class="mt-6">
                <h3 class="font-semibold text-gray-800">Status Pesanan</h3>
                <div class="mt-4 timeline">
                    <!-- Order Created -->
                    <div class="timeline-step order-created <?= in_array($data['status_pesanan'], ['pesanan di proses', 'pesanan sedang di buat', 'pesanan di antar', 'pesanan selesai di antar', 'pesanan selesai']) ? 'completed' : 'active' ?>">
                        <div class="timeline-content">
                            <p class="font-medium">Pesanan Dibuat</p>
                            <p class="text-sm text-gray-600"><?= $tgl_transaksi ?></p>
                        </div>
                    </div>
                    
                    <!-- Order Processed -->
                    <div class="timeline-step order-processed <?= in_array($data['status_pesanan'], ['pesanan di proses', 'pesanan sedang di buat', 'pesanan di antar', 'pesanan selesai di antar', 'pesanan selesai']) ? 'completed' : '' ?>">
                        <div class="timeline-content">
                            <p class="<?= in_array($data['status_pesanan'], ['pesanan di proses', 'pesanan sedang di buat', 'pesanan di antar', 'pesanan selesai di antar', 'pesanan selesai']) ? 'font-medium' : 'text-gray-400' ?>">Pesanan Diproses</p>
                            <p class="text-sm <?= in_array($data['status_pesanan'], ['pesanan di proses', 'pesanan sedang di buat', 'pesanan di antar', 'pesanan selesai di antar', 'pesanan selesai']) ? 'text-gray-600' : 'text-gray-400' ?>">
                                <?php if ($data['status_pesanan'] === 'pesanan di proses'): ?>
                                    Sedang diproses oleh barista
                                <?php elseif ($data['status_pesanan'] === 'pesanan sedang di buat'): ?>
                                    Pesanan sedang disiapkan
                                <?php else: ?>
                                    Telah diproses
                                <?php endif; ?>
                            </p>
                            <?php if (!empty($data['nama_barista'])): ?>
                            <p class="text-xs text-gray-500 mt-1">Barista: <?= htmlspecialchars($data['nama_barista']) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Delivery Status (only for delivery orders) -->
                    <?php if ($data['metode_pengambilan'] === 'antar'): ?>
                    <div class="timeline-step delivery <?= in_array($data['status_pesanan'], ['pesanan di antar', 'pesanan selesai di antar', 'pesanan selesai']) ? 'completed' : '' ?>">
                        <div class="timeline-content">
                            <p class="<?= in_array($data['status_pesanan'], ['pesanan di antar', 'pesanan selesai di antar', 'pesanan selesai']) ? 'font-medium' : 'text-gray-400' ?>">Pengiriman Pesanan</p>
                            <p class="text-sm <?= in_array($data['status_pesanan'], ['pesanan di antar', 'pesanan selesai di antar', 'pesanan selesai']) ? 'text-gray-600' : 'text-gray-400' ?>">
                                <?php if ($data['status_pesanan'] === 'pesanan di antar'): ?>
                                    Pesanan sedang dalam perjalanan
                                <?php elseif ($data['status_pesanan'] === 'pesanan selesai di antar'): ?>
                                    Pesanan telah diantar (menunggu konfirmasi)
                                <?php elseif ($data['status_pesanan'] === 'pesanan selesai'): ?>
                                    Pesanan telah diantar dan dikonfirmasi
                                <?php else: ?>
                                    Menunggu proses pengiriman
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Dine-in Status (only for dine-in orders) -->
                    <?php if ($data['metode_pengambilan'] === 'ambil di tempat'): ?>
                    <div class="timeline-step dine-in <?= in_array($data['status_pesanan'], ['pesanan selesai di antar', 'pesanan selesai']) ? 'completed' : '' ?>">
                        <div class="timeline-content">
                            <p class="<?= in_array($data['status_pesanan'], ['pesanan selesai di antar', 'pesanan selesai']) ? 'font-medium' : 'text-gray-400' ?>">Penggunaan Meja</p>
                            <p class="text-sm <?= in_array($data['status_pesanan'], ['pesanan selesai di antar', 'pesanan selesai']) ? 'text-gray-600' : 'text-gray-400' ?>">
                                <?php if ($data['status_pesanan'] === 'pesanan selesai di antar'): ?>
                                    Meja digunakan (menunggu konfirmasi selesai)
                                <?php elseif ($data['status_pesanan'] === 'pesanan selesai'): ?>
                                    Meja telah dibebaskan
                                <?php else: ?>
                                    Meja sedang digunakan
                                <?php endif; ?>
                            </p>
                            <?php if (!empty($data['nomor_meja'])): ?>
                            <p class="text-xs text-gray-500 mt-1">Meja: <?= htmlspecialchars($data['nomor_meja']) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Order Completed -->
                    <div class="timeline-step order-completed <?= $data['status_pesanan'] === 'pesanan selesai' ? 'completed' : '' ?>">
                        <div class="timeline-content">
                            <p class="<?= $data['status_pesanan'] === 'pesanan selesai' ? 'font-medium' : 'text-gray-400' ?>">Pesanan Selesai</p>
                            <p class="text-sm <?= $data['status_pesanan'] === 'pesanan selesai' ? 'text-gray-600' : 'text-gray-400' ?>">
                                <?php if ($data['status_pesanan'] === 'pesanan selesai'): ?>
                                    <?= $data['metode_pengambilan'] === 'antar' ? 'Pesanan telah diterima' : 'Pesanan telah selesai' ?>
                                <?php else: ?>
                                    Akan diperbarui ketika selesai
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Outlet Info -->
            <div class="mt-6 p-4 bg-gray-50 rounded-lg">
                <h3 class="font-semibold text-gray-800">Informasi Outlet</h3>
                <p class="mt-2 font-medium"><?= htmlspecialchars($data['nama_outlet']) ?></p>
                <p class="text-sm text-gray-600 mt-1"><?= $data['metode_pengambilan'] === 'antar' ? 'Pesanan akan diantar ke alamat Anda' : 'Silakan mengambil pesanan di outlet' ?></p>
            </div>
        </div>

        <!-- Footer -->
        <div class="bg-gray-100 p-6 text-center">
            <p class="text-gray-600 text-sm">Terima kasih telah berbelanja di Three Beans Coffee</p>
            <div class="mt-4 flex flex-col sm:flex-row justify-center gap-4">
                <a href="../user/order.php" class="btn-action btn-gray">
                    Kembali ke Riwayat Pesanan
                </a>
                <?php if ($data['status_pesanan'] === 'pesanan selesai'): ?>
                <a href="struk.php?id_pembelian=<?= $id_pembelian ?>&id_transaksi=<?= $id_transaksi ?>" class="btn-action btn-blue">
                    <i class="fas fa-receipt mr-2"></i> Lihat Struk
                </a> 
                <?php endif; ?>
                <a href="../home/index.php" class="btn-action btn-amber">
                    Kembali ke Beranda
                </a>
            </div>
        </div>
    </div>
</body>
</html>