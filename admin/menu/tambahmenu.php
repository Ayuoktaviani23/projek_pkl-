<?php include '../../koneksi.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta content="width=device-width, initial-scale=1" name="viewport" />
  <title>Tambah Menu</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    @import url('https://fonts.googleapis.com/css2?family=Montserrat:wght@700&family=Roboto&display=swap');

    body {
      font-family: 'Roboto', sans-serif;
      background-color: #f3f4f6;
    }

    .container {
      max-width: 800px;
      margin: 2rem auto;
      padding: 2rem;
      background-color: white;
      border-radius: 0.5rem;
      box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    }

    h2 {
      font-family: 'Montserrat', sans-serif;
      font-weight: 700;
      color: #4b3429;
      margin-bottom: 1.5rem;
      text-align: center;
    }

    .btn {
      padding: 0.5rem 1rem;
      border-radius: 0.375rem;
      font-weight: 500;
      transition: all 0.3s ease;
    }

    .btn-primary {
      background-color: #4b3429;
      color: white;
    }

    .btn-primary:hover {
      background-color: #3e2723;
    }

    .btn-back {
      background-color: #6b7280;
      color: white;
      margin-bottom: 1rem;
    }

    .btn-back:hover {
      background-color: #4b5563;
    }
  </style>
</head>
<body>
  <div class="container">
    <a href="index.php" class="btn btn-back inline-block">Kembali</a>
    <h2>TAMBAH MENU</h2>

    <form action="proses_tambahmenu.php" method="POST" enctype="multipart/form-data">
      <div class="mb-4">
        <label class="block mb-1 font-medium">Nama Menu:</label>
        <input type="text" name="nama_menu" 
               class="w-full border border-gray-300 rounded px-3 py-2" required>
      </div>

      <div class="mb-4">
        <label class="block mb-1 font-medium">Kategori:</label>
        <input type="text" name="kategori" 
               class="w-full border border-gray-300 rounded px-3 py-2" required>
      </div>

      <div class="mb-4">
        <label class="block mb-1 font-medium">Stok:</label>
        <input type="number" name="stok" 
               class="w-full border border-gray-300 rounded px-3 py-2" required>
      </div>

      <div class="mb-4">
        <label class="block mb-1 font-medium">Harga:</label>
        <input type="number" name="harga" 
               class="w-full border border-gray-300 rounded px-3 py-2" required>
      </div>

     

      <div class="mb-4">
        <label class="block mb-1 font-medium">Deskripsi:</label>
        <textarea name="deskripsi" class="w-full border border-gray-300 rounded px-3 py-2" rows="3" required></textarea>
      </div>

      <div class="mb-4">
        <label class="block mb-1 font-medium">Jumlah Beli (default 0):</label>
        <input type="number" name="jumlahbeli" value="0" 
               class="w-full border border-gray-300 rounded px-3 py-2" required>
      </div>

      <div class="mb-6">
        <label class="block mb-1 font-medium">Gambar:</label>
        <input type="file" name="gambar" accept="image/*" 
               class="w-full border border-gray-300 rounded px-3 py-2" required>
      </div>

      <button type="submit" class="btn btn-primary w-full py-2">
        Tambah Menu
      </button>
    </form>
  </div>
</body>
</html>
