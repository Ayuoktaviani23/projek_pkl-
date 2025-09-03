<?php

include '../koneksi.php';


$transactionId = isset($_GET['id_transaksi']) ? (int)$_GET['id_transaksi'] : 0;

if ($transactionId <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid transaction ID']);
    exit;
}


$downloadType = isset($_GET['download']) ? $_GET['download'] : '';

// Initialize response array
$response = [];

try {
    // Query to get transaction data with the updated structure
    $query = "
        SELECT 
            t.id_transaksi,
            t.tgl_transaksi,
            t.metode_pembayaran,
            t.status_pembayaran,
            t.status_pesanan,
            t.uang_diberikan,
            t.kembalian,
            t.bukti_pembayaran,
            t.nama_pengirim,
            meja.nomor_meja, -- diperbaiki
            p.id_pembelian,
            p.tgl_pembelian,
            p.total_harga,
            p.nama_outlet,
            p.metode_pengambilan,
            p.catatan,
            u.nama_pelanggan,
            u.alamat_pelanggan,
            u.no_telepon,
            k1.nama_karyawan AS nama_kasir,
            k2.nama_karyawan AS nama_barista
        FROM transaksi t
        JOIN pembelian p ON t.id_pembelian = p.id_pembelian
        JOIN users u ON p.id_user = u.id_user
        LEFT JOIN karyawan k1 ON t.id_kasir = k1.id_karyawan
        LEFT JOIN karyawan k2 ON t.id_barista = k2.id_karyawan
        LEFT JOIN meja ON p.id_meja = meja.id_meja -- join tambahan
        WHERE t.id_transaksi = ?
    ";

    $stmt = $koneksi->prepare($query);
    $stmt->bind_param('i', $transactionId);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Transaction not found']);
        exit;
    }

    $transaction = $result->fetch_assoc();

    // Query to get purchase items
    $itemsQuery = "
        SELECT 
            m.nama_menu,
            dp.harga_satuan,
            dp.kuantitas,
            dp.subtotal
        FROM detail_pembelian dp
        JOIN menu m ON dp.id_menu = m.id_menu
        WHERE dp.id_pembelian = ?
    ";

    $stmtItems = $koneksi->prepare($itemsQuery);
    $stmtItems->bind_param('i', $transaction['id_pembelian']);
    $stmtItems->execute();
    $itemsResult = $stmtItems->get_result();

    $items = [];
    while ($item = $itemsResult->fetch_assoc()) {
        $items[] = [
            'name' => $item['nama_menu'],
            'quantity' => (int)$item['kuantitas'],
            'price' => (int)$item['harga_satuan'],
            'subtotal' => (int)$item['subtotal']
        ];
    }

    // Extract address from outlet name if it contains the full address
    $outletParts = explode(' - ', $transaction['nama_outlet']);
    $outletName = $outletParts[0] ?? $transaction['nama_outlet'];
    $outletAddress = $outletParts[1] ?? '';

    // Format response with new fields
    $response = [
        'transactionId' => 'TB-' . date('Ymd', strtotime($transaction['tgl_transaksi'])) . '-' . $transaction['id_transaksi'],
        'date' => $transaction['tgl_transaksi'],
        'outlet' => $outletName,
        'address' => $outletAddress,
        'tableNumber' => $transaction['no_meja'] ?? null,
        'cashier' => $transaction['nama_kasir'] ?? 'Not assigned',
        'barista' => $transaction['nama_barista'] ?? 'Not assigned',
        'customer' => $transaction['nama_pelanggan'],
        'customerPhone' => $transaction['no_telepon'] ?? '',
        'customerAddress' => $transaction['alamat_pelanggan'] ?? '',
        'deliveryMethod' => $transaction['metode_pengambilan'],
        'paymentMethod' => $transaction['metode_pembayaran'],
        'paymentStatus' => $transaction['status_pembayaran'],
        'paymentProof' => $transaction['bukti_pembayaran'],
        'cashGiven' => (int)$transaction['uang_diberikan'],
        'change' => (int)$transaction['kembalian'],
        'orderStatus' => $transaction['status_pesanan'],
        'courierName' => $transaction['nama_pengirim'] ?? '',
        'note' => $transaction['catatan'] ?? '',
        'items' => $items,
        'subtotal' => (int)$transaction['total_harga'],
        'total' => (int)$transaction['total_harga'],
    ];

    // Handle PDF download using TCPDF
    if ($downloadType === 'pdf') {
        require_once('../libs/TCPDF-main/tcpdf.php');
        
        // Create new PDF document with longer size (80mm width x 200mm height)
        $pdf = new TCPDF('P', 'mm', array(80, 200), true, 'UTF-8', false);
        
        // Set document information
        $pdf->SetCreator('Three Beans Coffee');
        $pdf->SetAuthor('Three Beans Coffee');
        $pdf->SetTitle('Struk Pembelian - ' . $response['transactionId']);
        $pdf->SetSubject('Struk Pembelian');
        
        // Remove default header/footer
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        
        // Set margins
        $pdf->SetMargins(5, 5, 5);
        $pdf->SetAutoPageBreak(TRUE, 5);
        
        // Add a page
        $pdf->AddPage();
        
        // Set font
        $pdf->SetFont('helvetica', '', 9);
        
        // Content
        $html = '
        <style>
            .header { text-align: center; margin-bottom: 3px; }
            .logo { font-size: 14px; font-weight: bold; margin-bottom: 2px; }
            .outlet-info { font-size: 8px; margin: 1px 0; }
            .transaction-info { margin: 3px 0; font-size: 8px; }
            .transaction-info div { display: flex; justify-content: space-between; margin: 1px 0; }
            .transaction-info .label { font-weight: bold; width: 35%; }
            .transaction-info .value { width: 65%; text-align: right; }
            .items-table { width: 100%; border-collapse: collapse; margin: 3px 0; font-size: 8px; }
            .items-table th { text-align: left; border-bottom: 1px solid #000; padding: 1px 0; font-weight: bold; }
            .items-table td { padding: 1px 0; vertical-align: top; }
            .items-table .item-name { width: 60%; }
            .items-table .item-price { width: 40%; text-align: right; }
            .item-quantity { font-size: 7px; color: #666; }
            .totals { margin: 3px 0; text-align: right; font-size: 8px; }
            .total-row { font-weight: bold; }
            .payment-details { margin: 3px 0; font-size: 8px; border-top: 1px dashed #000; padding-top: 2px; }
            .payment-details div { display: flex; justify-content: space-between; margin: 1px 0; }
            .payment-details .label { font-weight: bold; width: 50%; }
            .payment-details .value { width: 50%; text-align: right; }
            .note { margin: 3px 0; font-size: 8px; border-top: 1px dashed #000; padding-top: 2px; }
            .footer { text-align: center; margin-top: 3px; font-size: 7px; border-top: 1px dashed #000; padding-top: 2px; }
            .divider { border-top: 1px dashed #000; margin: 2px 0; }
            .text-center { text-align: center; }
            .text-bold { font-weight: bold; }
            .text-uppercase { text-transform: uppercase; }
            .barcode { font-family: "Libre Barcode 39", sans-serif; font-size: 20px; text-align: center; letter-spacing: 2px; }
        </style>
        
        <div class="header">
            <div class="logo">THREE BEANS COFFEE</div>
            <div class="outlet-info">' . htmlspecialchars($response['outlet']) . '</div>
            <div class="outlet-info">' . htmlspecialchars($response['address']) . '</div>
            <div class="outlet-info">Telp: 0812-3456-7890</div>
        </div>

        <div class="divider"></div>

        <div class="transaction-info">
            <div>
                <span class="label">No. Transaksi:</span>
                <span class="value">' . htmlspecialchars($response['transactionId']) . '</span>
            </div>
            <div>
                <span class="label">Tanggal:</span>
                <span class="value">' . date('d/m/Y H:i', strtotime($response['date'])) . '</span>
            </div>';
            
            if ($response['tableNumber']) {
                $html .= '
                <div>
                    <span class="label">No. Meja:</span>
                    <span class="value">' . htmlspecialchars($response['tableNumber']) . '</span>
                </div>';
            }
            
            $html .= '
            <div>
                <span class="label">Kasir:</span>
                <span class="value">' . htmlspecialchars($response['cashier']) . '</span>
            </div>';
            
            if (!empty($response['barista']) && $response['barista'] !== 'Tidak ada') {
                $html .= '
                <div>
                    <span class="label">Barista:</span>
                    <span class="value">' . htmlspecialchars($response['barista']) . '</span>
                </div>';
            }
            
            $html .= '
            <div>
                <span class="label">Pelanggan:</span>
                <span class="value">' . htmlspecialchars($response['customer']) . '</span>
            </div>';
            
            if (!empty($response['customerPhone'])) {
                $html .= '
                <div>
                    <span class="label">Telp:</span>
                    <span class="value">' . htmlspecialchars($response['customerPhone']) . '</span>
                </div>';
            }
            
            if ($response['deliveryMethod'] === 'antar' && !empty($response['customerAddress'])) {
                $html .= '
                <div>
                    <span class="label">Alamat:</span>
                    <span class="value">' . htmlspecialchars($response['customerAddress']) . '</span>
                </div>';
            }
            
            if ($response['deliveryMethod'] === 'antar' && !empty($response['courierName'])) {
                $html .= '
                <div>
                    <span class="label">Kurir:</span>
                    <span class="value">' . htmlspecialchars($response['courierName']) . '</span>
                </div>';
            }
            
            $html .= '
            <div>
                <span class="label">Metode:</span>
                <span class="value text-uppercase">' . ($response['deliveryMethod'] === 'antar' ? 'ANTAR' : 'AMBIL DI TEMPAT') . '</span>
            </div>
        </div>

        <div class="divider"></div>

        <table class="items-table">
            <thead>
                <tr>
                    <th class="item-name">Item</th>
                    <th class="item-price">Harga</th>
                </tr>
            </thead>
            <tbody>';
            
            foreach ($response['items'] as $item) {
                $html .= '
                <tr>
                    <td class="item-name">
                        ' . htmlspecialchars($item['name']) . '
                        <div class="item-quantity">' . $item['quantity'] . ' x Rp ' . number_format($item['price'], 0, ',', '.') . '</div>
                    </td>
                    <td class="item-price">Rp ' . number_format($item['subtotal'], 0, ',', '.') . '</td>
                </tr>';
            }
            
            $html .= '
            </tbody>
        </table>

        <div class="divider"></div>

        <div class="totals">
            <div>Subtotal: Rp ' . number_format($response['subtotal'], 0, ',', '.') . '</div>
            <div class="total-row">TOTAL: Rp ' . number_format($response['total'], 0, ',', '.') . '</div>
        </div>

        <div class="payment-details">
            <div>
                <span class="label">Metode Pembayaran:</span>
                <span class="value">' . htmlspecialchars(ucfirst($response['paymentMethod'])) . '</span>
            </div>
            <div>
                <span class="label">Status Pembayaran:</span>
                <span class="value">' . ($response['paymentStatus'] === 'lunas' ? 'LUNAS' : 'BELUM LUNAS') . '</span>
            </div>';
            
            if ($response['paymentMethod'] === 'Tunai') {
                $html .= '
                <div>
                    <span class="label">Uang Diberikan:</span>
                    <span class="value">Rp ' . number_format($response['cashGiven'], 0, ',', '.') . '</span>
                </div>
                <div>
                    <span class="label">Kembalian:</span>
                    <span class="value">Rp ' . number_format($response['change'], 0, ',', '.') . '</span>
                </div>';
            }
            
            if (!empty($response['paymentProof'])) {
                $html .= '
                <div>
                    <span class="label">Bukti Pembayaran:</span>
                    <span class="value">' . htmlspecialchars($response['paymentProof']) . '</span>
                </div>';
            }
            
            $html .= '
        </div>';

        if (!empty($response['note'])) {
            $html .= '
            <div class="note">
                <div class="text-bold">Catatan:</div>
                <div>' . htmlspecialchars($response['note']) . '</div>
            </div>';
        }

        $html .= '
        <div class="barcode">*' . $response['transactionId'] . '*</div>';

        $html .= '
        <div class="footer">
            <div class="text-center">Terima kasih telah berkunjung</div>
            <div class="text-center">***</div>
            <div>Struk ini sebagai bukti pembelian</div>
            <div>Barang yang sudah dibeli tidak dapat dikembalikan</div>
        </div>';
        
        // Print text using writeHTMLCell()
        $pdf->writeHTMLCell(0, 0, '', '', $html, 0, 1, 0, true, '', true);
        
        // Close and output PDF document
        $filename = 'Struk-' . $response['transactionId'] . '.pdf';
        $pdf->Output($filename, 'D');
        exit;
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Pembelian - Three Beans Coffee</title>
    <style>
        @media print {
            @page {
                size: 80mm auto;
                margin: 0;
            }
            body {
                width: 80mm;
                margin: 0 auto;
                padding: 2mm;
                font-size: 10px;
                line-height: 1.2;
            }
            .no-print {
                display: none !important;
            }
        }
        
        body {
            font-family: 'Courier New', monospace;
            width: 80mm;
            margin: 0 auto;
            padding: 2mm;
            font-size: 10px;
            line-height: 1.2;
            color: #000;
            background-color: #fff;
        }
        .header {
            text-align: center;
            margin-bottom: 3px;
            padding-bottom: 2px;
            border-bottom: 1px dashed #000;
        }
        .logo-text {
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 2px;
            letter-spacing: 1px;
        }
        .outlet-info {
            font-size: 8px;
            margin: 1px 0;
        }
        .transaction-info {
            margin: 3px 0;
            font-size: 8px;
        }
        .transaction-info div {
            display: flex;
            justify-content: space-between;
            margin: 1px 0;
        }
        .transaction-info .label {
            font-weight: bold;
            width: 35%;
        }
        .transaction-info .value {
            width: 65%;
            text-align: right;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin: 3px 0;
            font-size: 8px;
        }
        .items-table th {
            text-align: left;
            border-bottom: 1px solid #000;
            padding: 1px 0;
            font-weight: bold;
        }
        .items-table td {
            padding: 1px 0;
            vertical-align: top;
            border-bottom: 1px dashed #eee;
        }
        .items-table .item-name {
            width: 60%;
        }
        .items-table .item-price {
            width: 40%;
            text-align: right;
        }
        .item-quantity {
            font-size: 7px;
            color: #666;
        }
        .totals {
            margin: 3px 0;
            text-align: right;
            font-size: 8px;
        }
        .total-row {
            font-weight: bold;
        }
        .payment-details {
            margin: 3px 0;
            font-size: 8px;
            border-top: 1px dashed #000;
            padding-top: 2px;
        }
        .payment-details div {
            display: flex;
            justify-content: space-between;
            margin: 1px 0;
        }
        .payment-details .label {
            font-weight: bold;
            width: 50%;
        }
        .payment-details .value {
            width: 50%;
            text-align: right;
        }
        .note {
            margin: 3px 0;
            font-size: 8px;
            border-top: 1px dashed #000;
            padding-top: 2px;
        }
        .footer {
            text-align: center;
            margin-top: 3px;
            font-size: 7px;
            border-top: 1px dashed #000;
            padding-top: 2px;
        }
        .divider {
            border-top: 1px dashed #000;
            margin: 2px 0;
        }
        .text-center {
            text-align: center;
        }
        .text-bold {
            font-weight: bold;
        }
        .text-uppercase {
            text-transform: uppercase;
        }
        .barcode {
            font-family: "Libre Barcode 39", sans-serif;
            font-size: 20px;
            text-align: center;
            letter-spacing: 2px;
            margin: 3px 0;
        }
        
        /* Button container styling */
        .button-container {
            display: flex;
            gap: 5px;
            margin: 5px 0;
            flex-wrap: wrap;
            justify-content: center;
        }
        
        /* Button styling */
        .action-button {
            flex: 1;
            min-width: 60px;
            border: none;
            color: white;
            padding: 5px;
            text-align: center;
            text-decoration: none;
            display: inline-block;
            font-size: 8px;
            cursor: pointer;
            border-radius: 3px;
            transition: all 0.3s ease;
        }
        
        .action-button:hover {
            opacity: 0.9;
        }
        
        .download-pdf-button {
            background-color: #2196F3;
        }
        
        .download-png-button {
            background-color: #673AB7;
        }
        
        .back-button {
            background-color: #f44336;
        }
        
        .print-button {
            background-color: #4CAF50;
        }
    </style>
</head>
<body>
    <div id="struk-content">
        <div class="header">
            <div class="logo-text">THREE BEANS COFFEE</div>
            <div class="outlet-info"><?php echo htmlspecialchars($response['outlet']); ?></div>
            <div class="outlet-info"><?php echo htmlspecialchars($response['address']); ?></div>
            <div class="outlet-info">Telp: 0812-3456-7890</div>
        </div>

        <div class="divider"></div>

        <div class="transaction-info">
            <div>
                <span class="label">No. Transaksi:</span>
                <span class="value"><?php echo htmlspecialchars($response['transactionId']); ?></span>
            </div>
            <div>
                <span class="label">Tanggal:</span>
                <span class="value"><?php echo date('d/m/Y H:i', strtotime($response['date'])); ?></span>
            </div>
            <?php if (!empty($response['tableNumber'])): ?>
            <div>
                <span class="label">No. Meja:</span>
                <span class="value"><?php echo htmlspecialchars($response['tableNumber']); ?></span>
            </div>
            <?php endif; ?>
            <div>
                <span class="label">Kasir:</span>
                <span class="value"><?php echo htmlspecialchars($response['cashier']); ?></span>
            </div>
            <?php if (!empty($response['barista']) && $response['barista'] !== 'Not assigned'): ?>
            <div>
                <span class="label">Barista:</span>
                <span class="value"><?php echo htmlspecialchars($response['barista']); ?></span>
            </div>
            <?php endif; ?>
            <div>
                <span class="label">Pelanggan:</span>
                <span class="value"><?php echo htmlspecialchars($response['customer']); ?></span>
            </div>
            <?php if (!empty($response['customerPhone'])): ?>
            <div>
                <span class="label">Telp:</span>
                <span class="value"><?php echo htmlspecialchars($response['customerPhone']); ?></span>
            </div>
            <?php endif; ?>
            <?php if ($response['deliveryMethod'] === 'antar' && !empty($response['customerAddress'])): ?>
            <div>
                <span class="label">Alamat:</span>
                <span class="value"><?php echo htmlspecialchars($response['customerAddress']); ?></span>
            </div>
            <?php endif; ?>
            <?php if ($response['deliveryMethod'] === 'antar' && !empty($response['courierName'])): ?>
            <div>
                <span class="label">Kurir:</span>
                <span class="value"><?php echo htmlspecialchars($response['courierName']); ?></span>
            </div>
            <?php endif; ?>
            <div>
                <span class="label">Metode:</span>
                <span class="value text-uppercase"><?php 
                    echo $response['deliveryMethod'] === 'antar' ? 'DELIVERY' : 'TAKE AWAY';
                ?></span>
            </div>
        </div>

        <div class="divider"></div>

        <table class="items-table">
            <thead>
                <tr>
                    <th class="item-name">Item</th>
                    <th class="item-price">Harga</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($response['items'] as $item): ?>
                <tr>
                    <td class="item-name">
                        <?php echo htmlspecialchars($item['name']); ?>
                        <div class="item-quantity"><?php echo $item['quantity']; ?> x Rp <?php echo number_format($item['price'], 0, ',', '.'); ?></div>
                    </td>
                    <td class="item-price">Rp <?php echo number_format($item['subtotal'], 0, ',', '.'); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="divider"></div>

        <div class="totals">
            <div>Subtotal: Rp <?php echo number_format($response['subtotal'], 0, ',', '.'); ?></div>
            <div class="total-row">TOTAL: Rp <?php echo number_format($response['total'], 0, ',', '.'); ?></div>
        </div>

        <div class="payment-details">
            <div>
                <span class="label">Metode Pembayaran:</span>
                <span class="value"><?php echo htmlspecialchars(ucfirst($response['paymentMethod'])); ?></span>
            </div>
            <div>
                <span class="label">Status Pembayaran:</span>
                <span class="value"><?php echo ($response['paymentStatus'] === 'lunas' ? 'PAID' : 'UNPAID'); ?></span>
            </div>
            <?php if ($response['paymentMethod'] === 'Tunai'): ?>
            <div>
                <span class="label">Uang Diberikan:</span>
                <span class="value">Rp <?php echo number_format($response['cashGiven'], 0, ',', '.'); ?></span>
            </div>
            <div>
                <span class="label">Kembalian:</span>
                <span class="value">Rp <?php echo number_format($response['change'], 0, ',', '.'); ?></span>
            </div>
            <?php endif; ?>
            <?php if (!empty($response['paymentProof'])): ?>
            <div>
                <span class="label">Bukti Pembayaran:</span>
                <span class="value"><?php echo htmlspecialchars($response['paymentProof']); ?></span>
            </div>
            <?php endif; ?>
        </div>

        <?php if (!empty($response['note'])): ?>
        <div class="note">
            <div class="text-bold">Catatan:</div>
            <div><?php echo htmlspecialchars($response['note']); ?></div>
        </div>
        <?php endif; ?>

        <div class="barcode">*<?php echo $response['transactionId']; ?>*</div>

        <div class="footer">
            <div class="text-center">Terima kasih telah berkunjung</div>
            <div class="text-center">***</div>
            <div>Struk ini sebagai bukti pembelian</div>
            <div>Barang yang sudah dibeli tidak dapat dikembalikan</div>
        </div>
    </div>
    
    <!-- Button container at the bottom -->
    <div class="button-container no-print">
      
        <button id="download-png" class="action-button download-png-button">
            <i class="fas fa-image"></i> PNG
        </button>
        <button class="action-button back-button" onclick="window.history.back()">
            <i class="fas fa-arrow-left"></i> Kembali
        </button>
        <button class="action-button print-button" onclick="window.print()">
            <i class="fas fa-print"></i> Cetak
        </button>
    </div>
    
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    
    <!-- Libraries -->
    <script src="https://html2canvas.hertzen.com/dist/html2canvas.min.js"></script>
    
    <script>
        // PNG Download
        document.getElementById('download-png').addEventListener('click', function() {
            // Hide buttons temporarily
            document.querySelector('.button-container').style.display = 'none';
            
            // Capture the struk content
            html2canvas(document.getElementById('struk-content'), {
                scale: 2,
                logging: false,
                useCORS: true,
                allowTaint: true
            }).then(canvas => {
                // Convert canvas to PNG and download
                const link = document.createElement('a');
                link.download = 'Struk-<?php echo $response["transactionId"]; ?>.png';
                link.href = canvas.toDataURL('image/png');
                link.click();
                
                // Show buttons again
                document.querySelector('.button-container').style.display = 'flex';
            });
        });
        
        // Print styling
        window.addEventListener('beforeprint', function() {
            document.body.style.width = '80mm';
        });
    </script>
</body>
</html>