<?php 
include '../../koneksi.php'; 
include_once '../../navbar/navbar.php';

// Ambil kategori dari parameter URL atau default 'all'
$current_category = isset($_GET['kategori']) ? $_GET['kategori'] : 'all';

// Ambil semua kategori unik dari tabel menu (kecuali kategori 'Combo')
$kategori_result = $koneksi->query("SELECT DISTINCT kategori FROM menu WHERE kategori IS NOT NULL AND kategori != 'Combo' ORDER BY kategori ASC");
$kategori_list = [];
while ($row = $kategori_result->fetch_assoc()) {
    $kategori_list[] = $row['kategori'];
}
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
  <link rel="stylesheet" href="../../navbar/style.css" />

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
      animation: fadeIn 1s cubic-bezier(0.22, 1, 0.36, 1) forwards;
      opacity: 0;
    }
    @keyframes fadeIn {
      from { 
        opacity: 0; 
        transform: translateY(20px); 
      }
      to { 
        opacity: 1; 
        transform: translateY(0); 
      }
    }

    .menu-grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 2rem;
    }
    @media (min-width: 768px) {
      .menu-grid {
        grid-template-columns: repeat(2, 1fr);
      }
    }
    @media (min-width: 1024px) {
      .menu-grid {
        grid-template-columns: repeat(2, 1fr);
      }
    }

    article.menu-item {
      background-color: white;
      border-radius: 0.75rem;
      box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1), 0 4px 6px -2px rgba(0,0,0,0.05);
      padding: 1.5rem;
      display: flex;
      flex-direction: row;
      align-items: center;
      gap: 1.5rem;
      width: 100%;
      height: auto;
      transition: all 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
      cursor: pointer;
      will-change: transform, box-shadow;
    }
    article.menu-item:hover {
      box-shadow: 0 20px 25px -5px rgba(58, 41, 37, 0.4), 0 10px 10px -5px rgba(58, 41, 37, 0.3);
      transform: translateY(-5px) scale(1.02);
    }
    article.menu-item img {
      border-radius: 0.5rem;
      object-fit: cover;
      width: 150px;
      height: 150px;
      flex-shrink: 0;
      transition: transform 0.4s ease;
    }
    article.menu-item:hover img {
      transform: scale(1.05);
    }

    .btn-order {
      background-color: #3a2925;
      color: white;
      font-size: 12px;
      border-radius: 9999px;
      padding: 0.5rem 1.5rem;
      font-weight: 600;
      transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
      cursor: pointer;
      user-select: none;
      border: none;
      outline: none;
      position: relative;
      overflow: hidden;
    }
    .btn-order:hover {
      background-color: #5e3a1a !important;
      transform: translateY(-2px);
      box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    }
    .btn-order:active {
      transform: translateY(0);
    }

    .font-fredoka {
      font-family: 'Fredoka One', cursive;
    }

    main {
      flex-grow: 1;
    }

    .sidebar-link {
      transition: all 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
      display: inline-block;
      padding: 0.25rem 0;
      position: relative;
      color: #3a2925;
      text-decoration: none;
    }
    .sidebar-link::after {
      content: '';
      position: absolute;
      bottom: 0;
      left: 0;
      width: 0;
      height: 2px;
      background-color: #7a4513;
      transition: width 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
    }
    .sidebar-link:hover {
      color: #7a4513;
      transform: translateX(5px);
    }
    .sidebar-link:hover::after {
      width: 100%;
    }
    .sidebar-link.active {
      color: #7a4513;
      font-weight: 600;
    }
    .sidebar-link.active::after {
      width: 100%;
    }

    #searchResults {
      transition: all 0.5s cubic-bezier(0.25, 0.8, 0.25, 1);
    }

    html {
      scroll-behavior: smooth;
    }

    .category-title {
      position: relative;
      display: inline-block;
      margin-bottom: 1.5rem;
      color: #7a4513;
    }
    .category-title::after {
      content: '';
      position: absolute;
      bottom: -5px;
      left: 0;
      width: 50%;
      height: 3px;
      background: linear-gradient(90deg, #7a4513, transparent);
      border-radius: 3px;
    }
  </style>
</head>

<body class="flex flex-col min-h-screen">

  <!-- Navbar included from PHP -->

  <!-- Banner -->
  <section class="relative mt-0 px-4 md:px-10 flex justify-center fade-in" style="animation-delay: 0.3s;">
    <img src="../img/MENU.png" alt="banner menu" class="w-full h-auto object-cover rounded-lg shadow-md transition duration-500 hover:shadow-lg" />
  </section>

  <!-- Search Bar -->
  <div class="px-6 mt-8 max-w-[1440px] w-full mx-auto relative fade-in" style="animation-delay: 0.5s;">
    <div class="relative">
      <form aria-label="Search coffee menu" class="flex items-center border border-dashed border-[#3a2925] rounded-full px-4 py-2 gap-2 text-[#3a2925] font-semibold text-sm transition-all duration-300 hover:border-solid hover:shadow-md" role="search" onsubmit="return false;">
        <i class="fas fa-search text-[#3f1f0f] mr-2 transition-transform duration-300 group-hover:scale-110"></i>
        <input id="searchInput" type="text" class="bg-transparent outline-none w-full font-semibold text-sm placeholder-[#6b4f3a]" placeholder="Cari Kopi Andal" onkeyup="searchMenu()" autocomplete="off" />
        <button type="button" id="clearBtn"
            class="absolute right-2 top-1 text-[#6b4f3a] text-2xl font-bold w-9 h-9 flex items-center justify-center hover:bg-gray-200 rounded-full hidden transition-all duration-300 hover:rotate-90 hover:scale-110"
            onclick="clearSearch()">&times;
        </button>
      </form>
    </div>
  </div>

  <div id="searchResults" class="mt-6 max-w-[1440px] w-full mx-auto px-6 fade-in" style="animation-delay: 0.7s;"></div>

  <!-- Main content -->
  <main class="max-w-[1440px] w-full mx-auto px-6 mt-8 mb-16 flex flex-col md:flex-row gap-8 flex-grow">

    <!-- Left menu categories -->
    <aside class="hidden md:block w-1/4 text-[#3a2925] font-semibold text-lg space-y-4 border-r border-[#3a2925] pr-6 sticky top-20 self-start fade-in" style="animation-delay: 0.8s;">
      <p class="text-2xl mb-4 font-fredoka">Kategori Kopi</p>
      <?php foreach ($kategori_list as $kat) : 
          $active = ($kat === $current_category) ? 'active' : '';
      ?>
        <a href="?category=<?= urlencode($kat) ?>" class="sidebar-link <?= $active ?>" tabindex="0"><?= htmlspecialchars($kat) ?></a><br />
      <?php endforeach; ?>
      <a href="?category=all" class="sidebar-link <?= ($current_category === 'all') ? 'active' : '' ?>" tabindex="0">Semua</a>
    </aside>

    <!-- Right menu items -->
    <section class="flex-1 fade-in" style="animation-delay: 0.9s;">

      <?php 
      // Ambil data menu berdasarkan kategori (atau semua jika 'all')
      if ($current_category === 'all') {
        $sql = "SELECT * FROM menu WHERE kategori IS NOT NULL AND kategori != 'Combo' ORDER BY nama_meni ASC";
        $stmt = $koneksi->query($sql);
      } else {
        $stmt = $koneksi->prepare("SELECT * FROM menu WHERE kategori = ? ORDER BY nama_menu ASC");
        $stmt->bind_param("s", $current_category);
        $stmt->execute();
        $stmt = $stmt->get_result();
      }

      if ($stmt->num_rows > 0):
      ?>
        <h2 class="category-title text-3xl font-bold mb-6"><?= ($current_category === 'all') ? 'Semua Menu Kopi' : htmlspecialchars($current_category) ?></h2>
        <div class="menu-grid">
          <?php while ($menu = $stmt->fetch_assoc()) : ?>
            <article class="menu-item" tabindex="0">
              <img src="../img/<?= htmlspecialchars($menu['gambar']) ?>" alt="Gambar <?= htmlspecialchars($menu['nama_menu']) ?>" loading="lazy" />
              <div class="flex flex-col justify-between flex-grow">
                <div>
                  <p class="font-semibold text-xl text-[#3a2925] mb-2" title="<?= htmlspecialchars($menu['nama_menu']) ?>"><?= htmlspecialchars($menu['nama_menu']) ?></p>
                  <p class="text-[17px] text-[#6b4f3a] mb-4" title="<?= htmlspecialchars($menu['deskripsi']) ?>"><?= htmlspecialchars($menu['deskripsi']) ?></p>
                </div>
                <div class="flex items-center justify-between mt-auto">
                  <p class="text-xl font-bold text-[#3a2925]">Rp<?= number_format($menu['harga'], 0, ',', '.') ?></p>
                  <a href="../../order/order.php?id=<?= $menu['id_menu'] ?>" class="btn-order" aria-label="Order <?= htmlspecialchars($menu['nama_menu']) ?>">+ Order</a>
                </div>
              </div>
            </article>
          <?php endwhile; ?>
        </div>

      <?php else: ?>
        <div class="text-center text-gray-500 py-12 fade-in" style="animation-delay: 1.1s;">
          Menu tidak ditemukan untuk kategori ini.
        </div>
      <?php endif; ?>

    </section>

  </main>

<script>
  // Pencarian menu secara sederhana dengan filter DOM
  function searchMenu() {
    const input = document.getElementById('searchInput');
    const filter = input.value.toLowerCase().trim();
    const menuItems = document.querySelectorAll('article.menu-item');
    const mainContent = document.querySelector('main');
    const resultsContainer = document.getElementById('searchResults');
    const clearBtn = document.getElementById('clearBtn');

    resultsContainer.innerHTML = '';

    if (filter === '') {
      // Tampilkan main content dan sembunyikan hasil pencarian
      mainContent.style.display = 'flex';
      resultsContainer.style.display = 'none';
      clearBtn.style.display = 'none';
      return;
    }

    // Sembunyikan main content, tampilkan hasil pencarian
    mainContent.style.display = 'none';
    resultsContainer.style.display = 'grid';
    resultsContainer.style.gridTemplateColumns = 'repeat(auto-fit, minmax(320px, 1fr))';
    resultsContainer.style.gap = '1.5rem';
    clearBtn.style.display = 'flex';

    let foundCount = 0;
    menuItems.forEach(item => {
      const nama = item.querySelector('p.font-semibold').textContent.toLowerCase();
      const deskripsi = item.querySelector('p.text-[17px]').textContent.toLowerCase();

      if (nama.includes(filter) || deskripsi.includes(filter)) {
        resultsContainer.appendChild(item.cloneNode(true));
        foundCount++;
      }
    });

    if (foundCount === 0) {
      resultsContainer.innerHTML = '<p class="text-center text-gray-500 py-12">Menu tidak ditemukan untuk kata kunci "' + filter + '".</p>';
    }
  }

  function clearSearch() {
    document.getElementById('searchInput').value = '';
    searchMenu();
  }
</script>

</body>
</html>
