<?php
session_start();
include '../koneksi.php';

// Cek apakah user sudah login
if (!isset($_SESSION['id_user'])) {
    header("Location: ../login/index.php");
    exit();
}

// Proses saat form dikirim
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Ambil data dari POST dan session
    $id_user = $_SESSION['id_user'];
    $id_menu = filter_input(INPUT_POST, 'id_menu', FILTER_VALIDATE_INT);
    $qty = filter_input(INPUT_POST, 'qty', FILTER_VALIDATE_INT);

    // Validasi input
    if (!$id_menu || !$qty || $qty <= 0) {
        echo "Input tidak valid.";
        exit();
    }

    // Ambil data menu dari database
    $stmt = $koneksi->prepare("SELECT nama_menu, harga FROM menu WHERE id_menu = ?");
    if (!$stmt) {
        echo "Prepare gagal: " . $koneksi->error;
        exit();
    }

    $stmt->bind_param("i", $id_menu);
    $stmt->execute();
    $result = $stmt->get_result();

    // Cek apakah menu ditemukan
    if ($menu = $result->fetch_assoc()) {
        $nama_produk = $menu['nama_menu'];
        $harga_satuan = $menu['harga'];
        $total_harga = $harga_satuan * $qty;

        // Cek apakah produk sudah ada di keranjang
        $cekStmt = $koneksi->prepare("SELECT qty, harga FROM keranjang WHERE id_user = ? AND id_menu = ?");
        $cekStmt->bind_param("ii", $id_user, $id_menu);
        $cekStmt->execute();
        $cekResult = $cekStmt->get_result();

        if ($cekResult->num_rows > 0) {
            // Produk sudah ada, update qty dan harga
            $keranjang = $cekResult->fetch_assoc();
            $new_qty = $keranjang['qty'] + $qty;
            $new_harga = $keranjang['harga'] + $total_harga;

            $updateStmt = $koneksi->prepare("UPDATE keranjang SET qty = ?, harga = ? WHERE id_user = ? AND id_menu = ?");
            $updateStmt->bind_param("iiii", $new_qty, $new_harga, $id_user, $id_menu);
            if (!$updateStmt->execute()) {
                echo "Gagal update keranjang: " . $updateStmt->error;
                exit();
            }
            $updateStmt->close();
        } else {
            // Produk belum ada, insert baru
            $insertStmt = $koneksi->prepare("INSERT INTO keranjang (id_user, id_menu, nama_produk, harga, qty) VALUES (?, ?, ?, ?, ?)");
            $insertStmt->bind_param("iisii", $id_user, $id_menu, $nama_produk, $total_harga, $qty);
            if (!$insertStmt->execute()) {
                echo "Gagal tambah ke keranjang: " . $insertStmt->error;
                exit();
            }
            $insertStmt->close();
        }

        // Tutup statement
        $cekStmt->close();
        $stmt->close();

        // Redirect ke halaman keranjang
        header("Location: keranjang.php");
        exit();
    } else {
        echo "Produk tidak ditemukan.";
        exit();
    }
} else {
    echo "Akses tidak diizinkan.";
    exit();
}
?>
