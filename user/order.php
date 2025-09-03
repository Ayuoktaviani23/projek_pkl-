<?php
session_start();
require_once '../koneksi.php';

// Cek login
if (!isset($_SESSION['id_user'])) {
    header("Location: ../login/index.php");
    exit;
}

$id_user = $_SESSION['id_user'];

// Query untuk mendapatkan data pesanan pelanggan
$query = "SELECT 
            p.id_pembelian,
            p.tgl_pembelian,
            p.total_harga,
            p.nama_outlet,
            p.metode_pengambilan,
            p.id_meja,
            m.nomor_meja,
            t.id_transaksi,
            t.metode_pembayaran,
            t.status_pembayaran,
            t.status_pesanan,
            t.id_barista,
            t.id_kasir,
            b.nama_karyawan as nama_barista,
            k.nama_karyawan as nama_kasir
         FROM pembelian p
         JOIN transaksi t ON p.id_pembelian = t.id_pembelian
         LEFT JOIN karyawan b ON t.id_barista = b.id_karyawan
         LEFT JOIN karyawan k ON t.id_kasir = k.id_karyawan
         LEFT JOIN meja m ON p.id_meja = m.id_meja
         WHERE p.id_user = ?
         ORDER BY p.tgl_pembelian DESC";
$stmt = $koneksi->prepare($query);
$stmt->bind_param("i", $id_user);
$stmt->execute();
$result = $stmt->get_result();
$pesanan = $result->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Riwayat Pesanan</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css"
  />
  <style>
    /* Scrollbar styling */
    ::-webkit-scrollbar {
      width: 10px;
    }
    ::-webkit-scrollbar-thumb {
      background: linear-gradient(180deg,rgb(43, 29, 12),rgb(36, 21, 5));
      border-radius: 12px;
      border: 3px solid #fef6e7;
    }
    ::-webkit-scrollbar-track {
      background-color: #fef6e7;
      border-radius: 12px;
    }

    body {
      background: linear-gradient(135deg, #fef6e7 0%,rgb(35, 23, 10) 100%);
      font-family: 'Georgia', serif;
      color: #3e2a12;
      margin: 0;
      min-height: 100vh;
    }

    main {
      background:rgb(56, 36, 12);
      border-radius: 1rem;
      box-shadow: 0 12px 30px rgba(62, 42, 18, 0.8);
      padding: 2.5rem 3rem;
      width: 100%;
      max-width: 1200px;
      margin: 1rem auto;
      box-sizing: border-box;
    }

    h2 {
      color: #fef6e7;
      font-weight: 900;
      font-size: 2rem;
      margin-bottom: 1.75rem;
      text-shadow: 2px 2px 6px #3e2a12cc;
      letter-spacing: 0.05em;
    }

    article {
      border-radius: 1rem;
      background: #fef6e7;
      box-shadow: 0 10px 25px rgba(62, 42, 18, 0.3);
      padding: 2rem 2.5rem;
      color: #3e2a12;
      transition: box-shadow 0.3s ease;
      border: 2px solid transparent;
      margin-bottom: 1.5rem;
    }
    article:hover {
      box-shadow: 0 15px 35px rgba(62, 42, 18, 0.5);
      border-color: #5a3e1b;
    }

    header h3 {
      font-weight: 900;
      font-size: 1.5rem;
      color: #3e2a12;
      margin-bottom: 0.25rem;
      letter-spacing: 0.03em;
    }

    time {
      font-size: 0.875rem;
      color: #5a3e1b;
      font-style: italic;
      letter-spacing: 0.02em;
    }

    .grid > div p:first-child {
      font-weight: 700;
      color: #5a3e1b;
      margin-bottom: 0.35rem;
      letter-spacing: 0.02em;
    }

    .grid > div p:last-child {
      color: #4a3210;
      line-height: 1.4;
      letter-spacing: 0.01em;
    }

    p.font-semibold.mb-2 {
      font-weight: 800;
      color: #5a3e1b;
      letter-spacing: 0.02em;
      font-size: 1.1rem;
    }

    table {
      width: 100%;
      border-collapse: separate;
      border-spacing: 0 0.75rem;
      font-size: 1rem;
      letter-spacing: 0.01em;
      background: #fef6e7;
      border-radius: 0.75rem;
      box-shadow: 0 4px 12px rgba(62, 42, 18, 0.15);
      overflow: hidden;
      color: #3e2a12;
      font-weight: 600;
    }

    thead tr {
      background: #f9f1d1;
      color: #5a3e1b;
      font-weight: 900;
      box-shadow: inset 0 -3px 6px rgba(62, 42, 18, 0.1);
    }

    thead th {
      padding: 0.75rem 1.25rem;
      text-align: left;
      user-select: none;
      border-bottom: 2px solid #d6c68a;
    }
    thead th:first-child {
      border-top-left-radius: 0.75rem;
    }
    thead th:last-child {
      border-top-right-radius: 0.75rem;
    }
    thead th:nth-child(2),
    thead th:nth-child(3),
    thead th:nth-child(4) {
      text-align: right;
    }

    tbody tr {
      background: #fffbea;
      color: #3e2a12;
      transition: background-color 0.3s ease;
      border-radius: 0.5rem;
      box-shadow: 0 2px 6px rgba(62, 42, 18, 0.1);
      font-weight: 600;
    }
    tbody tr:not(:last-child) {
      margin-bottom: 0.5rem;
    }
    tbody tr:hover {
      background: #f7f1c9;
      box-shadow: 0 4px 12px rgba(62, 42, 18, 0.2);
    }

    tbody td {
      padding: 0.75rem 1.25rem;
      vertical-align: middle;
    }
    tbody td:nth-child(2),
    tbody td:nth-child(3),
    tbody td:nth-child(4) {
      text-align: right;
      font-variant-numeric: tabular-nums;
    }

    tfoot tr {
      font-weight: 900;
      color: #3e2a12;
      font-size: 1.15rem;
      background: transparent;
    }

    tfoot td {
      padding: 0.75rem 1.25rem;
    }
    tfoot td:nth-child(3),
    tfoot td:nth-child(4) {
      text-align: right;
      font-variant-numeric: tabular-nums;
    }

    .back-btn {
      display: inline-flex;
      align-items: center;
      margin-bottom: 1rem;
      color: #fef6e7;
      text-decoration: none;
      transition: color 0.2s;
    }
    
    .back-btn:hover {
      color: #d6c68a;
    }
    
    .btn-detail {
      display: inline-block;
      padding: 0.5rem 1.5rem;
      background-color: #5a3e1b;
      color: #fef6e7;
      border-radius: 0.5rem;
      text-decoration: none;
      font-weight: 600;
      transition: background-color 0.2s;
      white-space: nowrap;
    }
    
    .btn-detail:hover {
      background-color: #3e2a12;
    }

    @media (max-width: 768px) {
      main {
        padding: 1.5rem;
        margin: 0;
        border-radius: 0;
      }
      article {
        padding: 1.5rem;
      }
      h2 {
        font-size: 1.5rem;
        margin-bottom: 1rem;
      }
      header h3 {
        font-size: 1.25rem;
      }
      p.font-semibold.mb-2 {
        font-size: 1rem;
      }
      table {
        font-size: 0.9rem;
      }
    }
  </style>
</head>
<body>
  <main>
    <section>
      <a href="../menu/index.php" class="back-btn">
        <i class="fas fa-arrow-left mr-2"></i> Kembali
      </a>
      <h2>Riwayat Pesanan</h2>
      
      <?php if (empty($pesanan)): ?>
        <article>
          <p class="text-gray-600">Anda belum memiliki pesanan</p>
        </article>
      <?php else: ?>
        <?php foreach ($pesanan as $order): ?>
          <article>
            <header>
              <h3>Order #<?= $order['id_pembelian'] ?></h3>
              <time><?= date('d M Y', strtotime($order['tgl_pembelian'])) ?></time>
            </header>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-y-3 gap-x-8 mb-6 text-sm">
              <div>
                <p>Outlet</p>
                <p><?= htmlspecialchars($order['nama_outlet']) ?></p>
              </div>
              <div>
                <p>Metode Pengambilan</p>
                <p>
                  <?= $order['metode_pengambilan'] == 'antar' ? 'Delivery' : 'Take Away' ?>
                  <?php if ($order['metode_pengambilan'] == 'meja' && !empty($order['nomor_meja'])): ?>
                    (Meja <?= htmlspecialchars($order['nomor_meja']) ?>)
                  <?php endif; ?>
                </p>
              </div>
              <div>
                <p>Status Pesanan</p>
                <p><?= ucwords(str_replace(' di ', ' ', $order['status_pesanan'])) ?></p>
              </div>
            </div>
            
            <div>
              <p class="font-semibold mb-3 text-sm">Detail Pesanan</p>
              <?php
              // Query untuk mendapatkan detail pesanan
              $detail_query = "SELECT 
                                m.nama_menu,
                                dp.harga_satuan,
                                dp.kuantitas,
                                dp.subtotal
                              FROM detail_pembelian dp
                              JOIN menu m ON dp.id_menu = m.id_menu
                              WHERE dp.id_pembelian = ?";
              $detail_stmt = $koneksi->prepare($detail_query);
              $detail_stmt->bind_param("i", $order['id_pembelian']);
              $detail_stmt->execute();
              $detail_result = $detail_stmt->get_result();
              $detail_items = $detail_result->fetch_all(MYSQLI_ASSOC);
              ?>
              
              <table>
                <thead>
                  <tr>
                    <th>Menu</th>
                    <th>Harga</th>
                    <th>Qty</th>
                    <th>Subtotal</th>
                    <th>Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($detail_items as $item): ?>
                  <tr>
                    <td><?= htmlspecialchars($item['nama_menu']) ?></td>
                    <td>Rp <?= number_format($item['harga_satuan'], 0, ',', '.') ?></td>
                    <td><?= $item['kuantitas'] ?></td>
                    <td>Rp <?= number_format($item['subtotal'], 0, ',', '.') ?></td>
                    <td></td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
                <tfoot>
                  <tr>
                    <td colspan="3" class="text-right"><strong>Total:</strong></td>
                    <td><strong>Rp <?= number_format($order['total_harga'], 0, ',', '.') ?></strong></td>
                    <td>
                      <a href="../transaksi/pesanankonfirmasi.php?id_pembelian=<?= $order['id_pembelian'] ?>&id_transaksi=<?= $order['id_transaksi'] ?>" class="btn-detail">
                        Lihat Detail
                      </a>
                    </td>
                  </tr>
                </tfoot>
              </table>
            </div>
          </article>
        <?php endforeach; ?>
      <?php endif; ?>
    </section>
  </main>
</body>
</html>