<?php
include '../koneksi.php';
$query = "SELECT gambar FROM menu WHERE gambar IS NOT NULL";
$result = $koneksi->query($query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Galeri Gambar Menu</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100 text-gray-800">

<div class="container mx-auto px-4 py-8">
    <h1 class="text-3xl font-bold text-center mb-8">Galeri Gambar Menu</h1>
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
        <?php while ($row = $result->fetch_assoc()): ?>
            <div class="bg-white p-2 rounded-lg shadow-md">
                <img src="../<?= htmlspecialchars($row['gambar']) ?>" alt="Gambar Menu" class="w-full h-48 object-cover rounded">
            </div>
        <?php endwhile; ?>
    </div>
</div>

</body>
</html>
