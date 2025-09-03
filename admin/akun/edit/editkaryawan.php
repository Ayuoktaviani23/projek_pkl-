<?php
include "../../../koneksi.php";

// Ambil data karyawan berdasarkan ID
$karyawan = [];
if (isset($_GET['id_karyawan'])) {
    $id_karyawan = $_GET['id_karyawan'];
    $sql = "SELECT * FROM karyawan WHERE id_karyawan = ?";
    $stmt = mysqli_prepare($koneksi, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id_karyawan);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $karyawan = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    
    if (!$karyawan) {
        header("Location: ../karyawann.php");
        exit;
    }
} else {
    header("Location: ../karyawann.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Edit Karyawan - Three Beans Admin</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet" />
  <style>
    body {
      background-color: #f5f5f5;
    }
    .form-container {
      max-width: 800px;
      margin: 2rem auto;
      padding: 2rem;
      background: white;
      border-radius: 0.5rem;
      box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    }
    .form-title {
      font-size: 1.5rem;
      font-weight: 600;
      margin-bottom: 1.5rem;
      color: #4E342E;
      border-bottom: 2px solid #4E342E;
      padding-bottom: 0.5rem;
    }
    .form-group {
      margin-bottom: 1.25rem;
    }
    .form-label {
      display: block;
      margin-bottom: 0.5rem;
      font-weight: 500;
      color: #4E342E;
    }
    .form-input {
      width: 100%;
      padding: 0.5rem 0.75rem;
      border: 1px solid #d1d5db;
      border-radius: 0.375rem;
      background-color: #f9fafb;
    }
    .form-input:focus {
      outline: none;
      border-color: #4E342E;
      background-color: white;
    }
    .btn-primary {
      background-color: #4E342E;
      color: white;
      padding: 0.5rem 1rem;
      border-radius: 0.375rem;
      font-weight: 500;
      transition: background-color 0.2s;
    }
    .btn-primary:hover {
      background-color: #3E2723;
    }
    .btn-secondary {
      background-color: #6b7280;
      color: white;
      padding: 0.5rem 1rem;
      border-radius: 0.375rem;
      font-weight: 500;
      transition: background-color 0.2s;
    }
    .btn-secondary:hover {
      background-color: #4b5563;
    }
    .button-group {
      display: flex;
      gap: 0.5rem;
      margin-top: 1.5rem;
    }
    .current-photo {
      margin-top: 0.5rem;
      display: flex;
      align-items: center;
      gap: 1rem;
    }
    .current-photo img {
      width: 80px;
      height: 80px;
      border-radius: 50%;
      object-fit: cover;
    }
  </style>
</head>
<body>
  <div class="form-container">
    <h1 class="form-title">EDIT DATA KARYAWAN</h1>

    <form action="proses_editkaryawan.php" method="POST" enctype="multipart/form-data">
      <input type="hidden" name="id_karyawan" value="<?= htmlspecialchars($karyawan['id_karyawan'] ?? '') ?>">

      <div class="form-group">
        <label class="form-label">Nama Karyawan:</label>
        <input type="text" name="nama_karyawan" value="<?= htmlspecialchars($karyawan['nama_karyawan'] ?? '') ?>" class="form-input" required>
      </div>

      <div class="form-group">
        <label class="form-label">Username:</label>
        <input type="text" name="username" value="<?= htmlspecialchars($karyawan['username'] ?? '') ?>" class="form-input" required>
      </div>

 
      <div class="form-group">
        <label class="form-label">Posisi:</label>
        <select name="posisi" class="form-input" required>
          <option value="Kasir" <?= (($karyawan['posisi'] ?? '') === 'Kasir') ? 'selected' : '' ?>>Kasir</option>
          <option value="Barista" <?= (($karyawan['posisi'] ?? '') === 'Barista') ? 'selected' : '' ?>>Barista</option>
          <option value="Manager" <?= (($karyawan['posisi'] ?? '') === 'Manager') ? 'selected' : '' ?>>Manager</option>
        </select>
      </div>

      <div class="form-group">
        <label class="form-label">No Telepon:</label>
        <input type="text" name="no_telepon" value="<?= htmlspecialchars($karyawan['no_telepon'] ?? '') ?>" class="form-input" required>
      </div>

      <div class="form-group">
        <label class="form-label">Status Aktif:</label>
        <select name="status_aktif" class="form-input" required>
          <option value="Aktif" <?= (($karyawan['status_aktif'] ?? '') === 'Aktif') ? 'selected' : '' ?>>Aktif</option>
          <option value="Nonaktif" <?= (($karyawan['status_aktif'] ?? '') === 'Nonaktif') ? 'selected' : '' ?>>Nonaktif</option>
        </select>
      </div>

      <div class="form-group">
        <label class="form-label">Alamat:</label>
        <textarea name="alamat" rows="3" class="form-input" required><?= htmlspecialchars($karyawan['alamat'] ?? '') ?></textarea>
      </div>

      <div class="form-group">
        <label class="form-label">Foto Profil (opsional):</label>
        <input type="file" name="foto_profil" class="form-input">
        <?php if (!empty($karyawan['foto_profil'])): ?>
          <div class="current-photo">
            <img src="../../profil/<?= htmlspecialchars($karyawan['foto_profil']) ?>" alt="Foto Profil">
            <span>Foto saat ini: <?= htmlspecialchars($karyawan['foto_profil']) ?></span>
          </div>
        <?php endif; ?>
      </div>

      <div class="button-group">
        <button type="submit" class="btn-primary">
          <i class="fas fa-save mr-2"></i>Simpan Perubahan
        </button>
        <a href="../karyawann.php" class="btn-secondary">
          <i class="fas fa-arrow-left mr-2"></i>Kembali
        </a>
      </div>
    </form>
  </div>
</body>
</html>