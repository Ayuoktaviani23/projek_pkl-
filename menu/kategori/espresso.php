<?php 
// Koneksi database
$koneksi = new mysqli("localhost", "root", "", "caffekitaa");
if ($koneksi->connect_error) {
    die("Koneksi gagal: " . $koneksi->connect_error);
}

// Get current category from URL, default 'all'
$current_category = isset($_GET['category']) ? $_GET['category'] : 'all';
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Three Beans Order</title>

  <!-- Tailwind CSS -->
  <script src="https://cdn.tailwindcss.com"></script>

  <!-- Font Awesome -->
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet" />

  <!-- Google Fonts -->
  <link href="https://fonts.googleapis.com/css2?family=Fredoka+One&family=Montserrat&display=swap" rel="stylesheet" />

  <!-- Navbar Custom Style -->
  <link rel="stylesheet" href="../navbar/style.css" />

  <style>
    body {
      font-family: 'Montserrat', sans-serif;
      background-color: #f9f9f9;
      margin: 0;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }

    .fade-in {
      animation: fadeIn 0.8s ease forwards;
      opacity: 0;
    }
    /* Grid 2 kolom */
    .menu-grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 1.5rem; /* 24px */
    }
    @media (min-width: 768px) {
      /* di atas tablet tetap 2 kolom */
      .menu-grid {
        grid-template-columns: repeat(2, 1fr);
      }
    }
    @media (min-width: 1024px) {
      /* optional, 2 kolom juga di desktop */
      .menu-grid {
        grid-template-columns: repeat(2, 1fr);
      }
    }
    article.menu-item {
      background-color: white;
      border-radius: 0.75rem; /* rounded-xl */
      box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1), 0 4px 6px -2px rgba(0,0,0,0.05);
      padding: 1.5rem;
      display: flex;
      flex-direction: row;
      align-items: center;
      gap: 1.5rem;
      width: 100%;
      height: auto;
      transition: box-shadow 0.3s ease, transform 0.3s ease;
      cursor: pointer;
    }
    article.menu-item:hover {
      box-shadow: 0 20px 25px -5px rgba(58, 41, 37, 0.4), 0 10px 10px -5px rgba(58, 41, 37, 0.3);
      transform: scale(1.03);
    }
    article.menu-item img {
      border-radius: 0.5rem;
      object-fit: cover;
      width: 150px;
      height: 150px;
      flex-shrink: 0;
    }
    .btn-order {
      background-color: #3a2925;
      color: white;
      font-size: 12px;
      border-radius: 9999px; /* rounded-full */
      padding: 0.5rem 1.5rem;
      font-weight: 600;
      transition: background-color 0.3s ease, transform 0.3s ease;
      cursor: pointer;
      user-select: none;
      border: none;
      outline: none;
    }
    .btn-order:hover {
      background-color: #5e3a1a !important;
      transform: scale(1.05); }
    .font-fredoka {
      font-family: 'Fredoka One', cursive;
    }
    main {
      flex-grow: 1;
    }
    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(20px); }
      to { opacity: 1; transform: translateY(0); }
    }
    .fade-in {
      animation: fadeIn 0.8s ease forwards;
      opacity: 0;
    }
    .hover-zoom:hover {
      transform: scale(1.05);
      transition: transform 0.3s ease;
    }
    .btn-animate {
      transition: background-color 0.3s ease, transform 0.3s ease;
    }
    .btn-animate:hover {
      transform: scale(1.05);
      background-color: #5e3a1a !important;
    }
    .sidebar-link {
      transition: all 0.3s;
    }
    .sidebar-link:hover {
      color: #3a2925;
      font-weight: 600;
    }
  </style>
</head>

<body class="flex flex-col min-h-screen">

  <!-- Navbar -->
  <?php include '../navbar/navbar.php'; ?>

  <!-- Banner -->
  <section class="relative mt-0 px-4 md:px-10 flex justify-center fade-in" style="animation-delay: 0.5s;">
    <img src="../img/MENU.png" alt="banner menu" class="w-full h-auto object-cover rounded-lg" />
  </section>

  <!-- Search Bar -->
  <div class="px-6 mt-6 max-w-[1440px] w-full mx-auto relative">
    <div class="relative">
      <form aria-label="Search coffee menu" class="flex items-center border border-dashed border-[#3a2925] rounded-full px-4 py-2 gap-2 text-[#3a2925] font-semibold text-sm" role="search" onsubmit="return false;">
        <i class="fas fa-search text-[#3f1f0f] mr-2"></i>
        <input id="searchInput" type="text" class="bg-transparent outline-none w-full font-semibold text-sm" placeholder="Cari Kopi Andal" 
               onkeyup="searchMenu()" autocomplete="off" />
        <button type="button" id="clearBtn"
            class="absolute right-2 top-1 text-[#6b4f3a] text-2xl font-bold w-9 h-9 flex items-center justify-center hover:bg-gray-200 rounded-full hidden transition-all duration-200"
            onclick="clearSearch()">&times;
        </button>
      </form>
    </div>
  </div>

  <div id="searchResults" class="mt-4 max-w-[1440px] w-full mx-auto px-6"></div>


<!-- Main content -->
 <main class="max-w-[1440px] w-full mx-auto px-6 mt-6 mb-12 flex flex-col md:flex-row gap-6 flex-grow">
  <!-- Left menu categories -->
  <aside class="hidden md:block w-1/4 text-[#3a2925] text-lg font-semibold space-y-3">
    <div><a href="kategori/all.php" class="sidebar-link <?= $current_category == 'all' ? 'text-[#7a4513]' : '' ?>">All Menu</a></div>
    <div><a href="kategori/espresso.php" class="sidebar-link <?= $current_category == 'Espresso' ? 'text-[#7a4513]' : '' ?>">Espresso</a></div>
    <div><a href="kategori/milk-based-coffe.php" class="sidebar-link <?= $current_category == 'Milk Based Coffe' ? 'text-[#7a4513]' : '' ?>">Milk Based Coffee</a></div>
    <div><a href="kategori/black-coffe.php" class="sidebar-link <?= $current_category == 'Black Coffe' ? 'text-[#7a4513]' : '' ?>">Black Coffee</a></div>
    <div><a href="kategori/specialty-coffe.php" class="sidebar-link <?= $current_category == 'Specialty Coffe' ? 'text-[#7a4513]' : '' ?>">Specialty Coffee</a></div>
    <div><a href="kategori/non-coffe-spesials.php" class="sidebar-link <?= $current_category == 'Non Caffe Spesials' ? 'text-[#7a4513]' : '' ?>">Non Coffee Specials</a></div>
  </aside>

    
    <!-- Right menu items -->
    <section class="md:w-3/4">
      <?php
      // Build SQL query based on selected category
      $sql = "SELECT * FROM menu WHERE kategori = 'Espresso' AND nama_menu IS NOT NULL AND harga IS NOT NULL ORDER BY nama_menu";

$result = $koneksi->query($sql);

if ($result && $result->num_rows > 0):
    echo '<div class="menu-grid">'; // buka grid satu kali saja
    while ($row = $result->fetch_assoc()):
?>
   
        <article class="menu-item">
          <img alt="<?= htmlspecialchars($row['nama_menu']) ?>" 
               src="img/<?= htmlspecialchars($row['gambar']) ?>" />
          <div class="flex flex-col justify-between h-full text-[#3a2925] w-full">
            <div>
              <p class="font-semibold text-lg"><?= htmlspecialchars($row['nama_menu']) ?></p>
              <p class="text-[#7a4513] font-semibold text-[15px] mb-1">Rp <?= number_format($row['harga'], 0, ',', '.') ?></p>
              <p class="text-[17px] text-[#7a4513] font-light leading-tight">
                <?= htmlspecialchars($row['deskripsi']) ?>
              </p>
            </div>
            <a href="../order/order.php?id=<?= $row['id_menu'] ?>" class="self-start mt-2">
              <button class="btn-order">
                + Order
              </button>
            </a>
          </div>
        </article>
      <?php 
        endwhile; 
        if ($open_grid) {
          echo '</div>'; // tutup grid terakhir
        }
      else{
        echo "<p class='col-span-full text-center text-gray-500'>Menu tidak ditemukan.</p>";
      }
      endif;
      ?>
    </section>
  </main>

  <script>
    function searchMenu() {
      const input = document.getElementById('searchInput');
      const filter = input.value.trim();
      const resultsDiv = document.getElementById('searchResults');
      const clearBtn = document.getElementById('clearBtn');

      if (filter.length < 2) {
        resultsDiv.innerHTML = '';
        clearBtn.classList.add('hidden');
        return;
      }

      clearBtn.classList.remove('hidden');

      fetch(`search_menu.php?q=${encodeURIComponent(filter)}`)
        .then(response => response.json())
        .then(data => {
          if (data.length === 0) {
            resultsDiv.innerHTML = '<p class="text-center text-gray-500 mt-4">Tidak ada hasil pencarian.</p>';
            return;
          }

          let html = '<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">';
          data.forEach(item => {
            html += `
              <article class="bg-white rounded-xl shadow-lg p-6 flex flex-col sm:flex-row items-center gap-6 w-full h-auto sm:h-[260px] hover:shadow-xl transition-shadow duration-300">
                <img alt="${item.nama_menu}" class="rounded-lg object-cover flex-shrink-0" style="width: 150px; height: 150px;" src="img/${item.gambar}" />
                <div class="flex flex-col justify-between h-full text-[#3a2925] w-full">
                  <div>
                    <p class="font-semibold text-lg">${item.nama_menu}</p>
                    <p class="text-[#7a4513] font-semibold text-[15px] mb-1">Rp ${Number(item.harga).toLocaleString('id-ID')}</p>
                    <p class="text-[17px] text-[#7a4513] font-light leading-tight">${item.deskripsi}</p>
                  </div>
                  <a href="order/order.php?id=${item.id_menu}" class="self-start mt-2">
                    <button class="bg-[#3a2925] text-white text-[12px] rounded-full px-6 py-2 font-semibold hover:bg-[#5e3a1a] transition w-max">
                      + Order
                    </button>
                  </a>
                </div>
              </article>
            `;
          });
          html += '</div>';
          resultsDiv.innerHTML = html;
        })
        .catch(error => {
          resultsDiv.innerHTML = '<p class="text-center text-red-500 mt-4">Terjadi kesalahan saat pencarian.</p>';
          console.error('Error fetching search:', error);
        });
    }

    function clearSearch() {
      const input = document.getElementById('searchInput');
      const resultsDiv = document.getElementById('searchResults');
      const clearBtn = document.getElementById('clearBtn');

      input.value = '';
      resultsDiv.innerHTML = '';
      clearBtn.classList.add('hidden');
      input.focus();
    }
  </script>
</body>
</html>
