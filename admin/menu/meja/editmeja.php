<?php
session_start();
if (!isset($_SESSION['id_karyawan'])) {
    header("Location:../login/index.php");
    exit;
}

include "../../../koneksi.php";

$id_meja = isset($_GET['id_meja']) ? $_GET['id_meja'] : null;

if (!$id_meja) {
    $_SESSION['error_message'] = "ID meja tidak valid!";
    header("Location: index.php");
    exit;
}

// Ambil data meja yang akan diedit
$sql = "SELECT * FROM meja WHERE id_meja = $id_meja";
$result = mysqli_query($koneksi, $sql);
$meja = mysqli_fetch_assoc($result);

if (!$meja) {
    $_SESSION['error_message'] = "Meja tidak ditemukan!";
    header("Location: ../meja.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nomor_meja = mysqli_real_escape_string($koneksi, $_POST['nomor_meja']);
    $kapasitas = mysqli_real_escape_string($koneksi, $_POST['kapasitas']);
    $status = mysqli_real_escape_string($koneksi, $_POST['status']);

    // Validasi nomor meja unik (kecuali untuk meja ini)
    $check_sql = "SELECT * FROM meja WHERE nomor_meja = '$nomor_meja' AND id_meja != $id_meja";
    $check_result = mysqli_query($koneksi, $check_sql);

    if (mysqli_num_rows($check_result) > 0) {
        $_SESSION['error_message'] = "Nomor meja sudah digunakan oleh meja lain!";
        header("Location: editmeja.php?id_meja=$id_meja");
        exit;
    }

    $update_sql = "UPDATE meja SET 
                  nomor_meja = '$nomor_meja',
                  kapasitas = '$kapasitas',
                  status = '$status'
                  WHERE id_meja = $id_meja";

    if (mysqli_query($koneksi, $update_sql)) {
        $_SESSION['success_message'] = "Data meja berhasil diperbarui!";
        header("Location: index.php");
        exit;
    } else {
        $_SESSION['error_message'] = "Gagal memperbarui data meja: " . mysqli_error($koneksi);
        header("Location: editmeja.php?id_meja=$id_meja");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Meja - Three Beans</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #2e0a0a;
            --primary-dark: #1a0505;
            --secondary: #f5f5f5;
            --accent: #e2e8f0;
        }
        
        body {
            background-color: #f8f9fa;
        }
        
        .main-content {
            width: 100%;
            padding: 2rem;
        }
        
        .form-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 2.5rem;
            border-radius: 0.75rem;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.05);
        }
        
        .page-title {
            color: var(--primary);
            font-size: 1.75rem;
            font-weight: 700;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--accent);
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .page-title i {
            font-size: 1.5rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #4a5568;
            font-size: 0.95rem;
        }
        
        .form-input {
            width: 100%;
            padding: 0.875rem 1rem;
            border: 1px solid #e2e8f0;
            border-radius: 0.5rem;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            background-color: #f9fafb;
        }
        
        .form-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(46, 10, 10, 0.1);
            background-color: white;
        }
        
        .btn-submit {
            background-color: var(--primary);
            color: white;
            padding: 0.875rem 1.75rem;
            border: none;
            border-radius: 0.5rem;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .btn-submit:hover {
            background-color: var(--primary-dark);
            transform: translateY(-2px);
        }
        
        .btn-back {
            background-color: var(--accent);
            color: #4a5568;
            padding: 0.875rem 1.75rem;
            border: none;
            border-radius: 0.5rem;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .btn-back:hover {
            background-color: #d1d5db;
            transform: translateY(-2px);
        }
        
        .alert-error {
            background-color: #fef2f2;
            border: 1px solid #fecaca;
            color: #dc2626;
            padding: 1rem;
            border-radius: 0.5rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .alert-success {
            background-color: #f0fdf4;
            border: 1px solid #bbf7d0;
            color: #16a34a;
            padding: 1rem;
            border-radius: 0.5rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .action-buttons {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 2rem;
        }
    </style>
</head>
<body>
    <main class="main-content">
        <div class="form-container">
            <h1 class="page-title">
                <i class="fas fa-edit"></i>Edit Meja
            </h1>
            
            <?php if (isset($_SESSION['error_message'])): ?>
                <div class="alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?= $_SESSION['error_message']; unset($_SESSION['error_message']); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="form-group">
                    <label for="nomor_meja" class="form-label">Nomor Meja</label>
                    <input type="text" id="nomor_meja" name="nomor_meja" class="form-input" 
                           value="<?= htmlspecialchars($meja['nomor_meja']) ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="kapasitas" class="form-label">Kapasitas</label>
                    <input type="number" id="kapasitas" name="kapasitas" min="1" max="20" 
                           class="form-input" value="<?= $meja['kapasitas'] ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="status" class="form-label">Status</label>
                    <select id="status" name="status" class="form-input" required>
                        <option value="tersedia" <?= $meja['status'] == 'tersedia' ? 'selected' : '' ?>>Tersedia</option>
                        <option value="digunakan" <?= $meja['status'] == 'digunakan' ? 'selected' : '' ?>>Digunakan</option>
                    </select>
                </div>
                
                <div class="action-buttons">
                    <a href="../meja.php" class="btn-back">
                        <i class="fas fa-arrow-left"></i>Kembali
                    </a>
                    <button type="submit" class="btn-submit">
                        <i class="fas fa-save"></i>Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </main>
</body>
</html>