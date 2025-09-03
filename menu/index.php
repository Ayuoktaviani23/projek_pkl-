<?php 
include '../koneksi.php'; 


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

  <?php include '../navbar/navbar.php'; ?>
  
  <style>
    body {
      font-family: 'Montserrat', sans-serif;
      background-color: #f9f9f9;
      margin: 0;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }

    /* Enhanced fade-in animation */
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
    
    /* Enhanced menu grid with better spacing */
    .menu-grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 2rem; /* Increased gap for better spacing */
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
    
    /* Enhanced menu item with smoother transitions */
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
    
    /* Enhanced button animation */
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
    
    .btn-order::after {
      content: '';
      position: absolute;
      top: 50%;
      left: 50%;
      width: 5px;
      height: 5px;
      background: rgba(255, 255, 255, 0.5);
      opacity: 0;
      border-radius: 100%;
      transform: scale(1, 1) translate(-50%);
      transform-origin: 50% 50%;
    }
    
    .btn-order:focus:not(:active)::after {
      animation: ripple 0.6s ease-out;
    }
    
    @keyframes ripple {
      0% {
        transform: scale(0, 0);
        opacity: 0.5;
      }
      100% {
        transform: scale(20, 20);
        opacity: 0;
      }
    }
    
    .font-fredoka {
      font-family: 'Fredoka One', cursive;
    }
    
    main {
      flex-grow: 1;
    }
    
    /* Enhanced sidebar transitions */
    .sidebar-link {
      transition: all 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
      display: inline-block;
      padding: 0.25rem 0;
      position: relative;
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
    
    /* Enhanced search results animation */
    #searchResults {
      transition: all 0.5s cubic-bezier(0.25, 0.8, 0.25, 1);
    }
    
    /* Smooth scrolling */
    html {
      scroll-behavior: smooth;
    }
    
    /* Enhanced category title */
    .category-title {
      position: relative;
      display: inline-block;
      margin-bottom: 1.5rem;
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
    
    /* Stock indicator */
    .stock-indicator {
      font-size: 12px;
      padding: 2px 8px;
      border-radius: 10px;
      font-weight: 600;
    }
    
    .in-stock {
      display: none; /* Sembunyikan indikator stok untuk produk yang tersedia */
    }
    
    .out-of-stock {
      background-color: #fee2e2;
      color: #b91c1c;
    }
    
    /* Style for unavailable items */
    .menu-item.unavailable {
      opacity: 0.7;
      cursor: not-allowed;
    }
    
    .menu-item.unavailable:hover {
      transform: none;
      box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1), 0 4px 6px -2px rgba(0,0,0,0.05);
    }
  </style>
</head>

<body class="flex flex-col min-h-screen">
  <!-- Banner -->
  <section class="relative mt-0 px-4 md:px-10 flex justify-center fade-in" style="animation-delay: 0.3s;">
    <img src="img/MENU.png" alt="banner menu" class="w-full h-auto object-cover rounded-lg shadow-md transition duration-500 hover:shadow-lg" />
  </section>
  
  <!-- Konten Order di sini -->
  <main class="flex flex-col items-center justify-center mt-10"></main>

  <!-- Search Bar -->
  <div class="px-6 mt-8 max-w-[1440px] w-full mx-auto relative fade-in" style="animation-delay: 0.5s;">
    <div class="relative">
      <form aria-label="Search coffee menu" class="flex items-center border border-dashed border-[#3a2925] rounded-full px-4 py-2 gap-2 text-[#3a2925] font-semibold text-sm transition-all duration-300 hover:border-solid hover:shadow-md" role="search" onsubmit="return false;">
        <i class="fas fa-search text-[#3f1f0f] mr-2 transition-transform duration-300 group-hover:scale-110"></i>
        <input id="searchInput" type="text" class="bg-transparent outline-none w-full font-semibold text-sm placeholder-[#6b4f3a]" placeholder="Cari Kopi Andal" 
               onkeyup="searchMenu()" autocomplete="off" />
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
    <aside class="hidden md:block w-1/4 text-[#3a2925] text-lg font-semibold space-y-4 fade-in" style="animation-delay: 0.9s;">
      <div><a href="?category=all" class="sidebar-link <?= $current_category == 'all' ? 'active' : '' ?>">All Menu</a></div>
      <?php
      // Query untuk mendapatkan semua kategori kecuali NULL, empty string, dan Combo
      $category_query = "SELECT DISTINCT kategori FROM menu 
                        WHERE kategori IS NOT NULL 
                        AND kategori != '' 
                        AND kategori != 'Combo'
                        AND aktif = 1
                        ORDER BY kategori";
      $category_result = $koneksi->query($category_query);
      
      if ($category_result && $category_result->num_rows > 0) {
          while ($category_row = $category_result->fetch_assoc()) {
              $category = $category_row['kategori'];
              echo '<div><a href="?category='.urlencode($category).'" class="sidebar-link ';
              echo ($current_category == $category) ? 'active' : '';
              echo '">'.htmlspecialchars($category).'</a></div>';
          }
      }
      ?>
    </aside>
    
    <!-- Right menu items -->
    <section class="md:w-3/4">
      <?php
      $animation_delay = 1.1;
      
      // Build the SQL query based on selected category
      if ($current_category == 'all') {
          // Show all categories except Combo
          $menu_query = "SELECT * FROM menu 
                        WHERE kategori != 'Combo'
                        AND nama_menu IS NOT NULL 
                        AND harga IS NOT NULL 
                        AND aktif = 1
                        ORDER BY kategori, nama_menu";
      } else {
          // Show only selected category
        $menu_query = "SELECT * FROM menu 
               WHERE kategori = '".$koneksi->real_escape_string($current_category)."' 
               AND nama_menu IS NOT NULL 
               AND harga IS NOT NULL 
               AND aktif = 1 
               ORDER BY nama_menu";
      }
      
      $menu_result = $koneksi->query($menu_query);
      
      if ($menu_result && $menu_result->num_rows > 0):
          // Group menu items by category if showing all
          if ($current_category == 'all') {
              $menu_items = [];
              while ($row = $menu_result->fetch_assoc()) {
                  $menu_items[$row['kategori']][] = $row;
              }
              
              // Display each category group
              foreach ($menu_items as $category => $items):
                  echo '<h1 class="font-fredoka text-[#7a4513] text-xl mb-6 mt-8 category-title fade-in" style="animation-delay: '.$animation_delay.'s">';
                  echo htmlspecialchars($category);
                  echo '</h1>';
                  
                  echo '<div class="menu-grid fade-in" style="animation-delay: '.($animation_delay + 0.2).'s">';
                  $animation_delay += 0.3;
                  
                  foreach ($items as $menu_row):
                      $is_available = $menu_row['stok'] > 0;
                      $stock_class = $is_available ? 'in-stock' : 'out-of-stock';
                      $stock_text = $is_available ? '' : 'Stok Habis';
                      $item_class = $is_available ? '' : 'unavailable';
                      ?>
                      <article class="menu-item fade-in <?= $item_class ?>" style="animation-delay: <?= $animation_delay ?>s">
                          <img alt="<?= htmlspecialchars($menu_row['nama_menu']) ?>" 
                               src="img/<?= htmlspecialchars($menu_row['gambar']) ?>" />
                          <div class="flex flex-col justify-between h-full text-[#3a2925] w-full">
                              <div>
                                  <p class="font-semibold text-lg mb-1"><?= htmlspecialchars($menu_row['nama_menu']) ?></p>
                                  <p class="text-[#7a4513] font-semibold text-[15px] mb-2">Rp <?= number_format($menu_row['harga'], 0, ',', '.') ?></p>
                                  <p class="text-[17px] text-[#7a4513] font-light leading-tight">
                                      <?= htmlspecialchars($menu_row['deskripsi']) ?>
                                  </p>
                                  <?php if (!$is_available): ?>
                                      <span class="stock-indicator <?= $stock_class ?> mt-2 inline-block">
                                          <?= $stock_text ?>
                                      </span>
                                  <?php endif; ?>
                              </div>
                              <?php if ($is_available): ?>
                                  <a href="../order/order.php?id=<?= $menu_row['id_menu'] ?>" class="self-start mt-3">
                                      <button class="btn-order">
                                          + Order
                                      </button>
                                  </a>
                              <?php else: ?>
                                  <button class="btn-order bg-gray-400 cursor-not-allowed self-start mt-3" disabled>
                                      Stok Habis
                                  </button>
                              <?php endif; ?>
                          </div>
                      </article>
                      <?php
                      $animation_delay += 0.1;
                  endforeach;
                  
                  echo '</div>';
              endforeach;
          } else {
              // Display single category
              echo '<h1 class="font-fredoka text-[#7a4513] text-xl mb-6 mt-8 category-title fade-in" style="animation-delay: '.$animation_delay.'s">';
              echo htmlspecialchars($current_category);
              echo '</h1>';
              
              echo '<div class="menu-grid fade-in" style="animation-delay: '.($animation_delay + 0.2).'s">';
              $animation_delay += 0.3;
              
              while ($menu_row = $menu_result->fetch_assoc()):
                  $is_available = $menu_row['stok'] > 0;
                  $stock_class = $is_available ? 'in-stock' : 'out-of-stock';
                  $stock_text = $is_available ? '' : 'Stok Habis';
                  $item_class = $is_available ? '' : 'unavailable';
                  ?>
                  <article class="menu-item fade-in <?= $item_class ?>" style="animation-delay: <?= $animation_delay ?>s">
                      <img alt="<?= htmlspecialchars($menu_row['nama_menu']) ?>" 
                           src="img/<?= htmlspecialchars($menu_row['gambar']) ?>" />
                      <div class="flex flex-col justify-between h-full text-[#3a2925] w-full">
                          <div>
                              <p class="font-semibold text-lg mb-1"><?= htmlspecialchars($menu_row['nama_menu']) ?></p>
                              <p class="text-[#7a4513] font-semibold text-[15px] mb-2">Rp <?= number_format($menu_row['harga'], 0, ',', '.') ?></p>
                              <p class="text-[17px] text-[#7a4513] font-light leading-tight">
                                  <?= htmlspecialchars($menu_row['deskripsi']) ?>
                              </p>
                              <?php if (!$is_available): ?>
                                  <span class="stock-indicator <?= $stock_class ?> mt-2 inline-block">
                                      <?= $stock_text ?>
                                  </span>
                              <?php endif; ?>
                          </div>
                          <?php if ($is_available): ?>
                              <a href="../order/order.php?id=<?= $menu_row['id_menu'] ?>" class="self-start mt-3">
                                  <button class="btn-order">
                                      + Order
                                  </button>
                              </a>
                          <?php else: ?>
                              <button class="btn-order bg-gray-400 cursor-not-allowed self-start mt-3" disabled>
                                  Stok Habis
                              </button>
                          <?php endif; ?>
                      </div>
                  </article>
                  <?php
                  $animation_delay += 0.1;
              endwhile;
              
              echo '</div>';
          }
      else:
          echo '<div class="col-span-full text-center text-gray-500 py-12 fade-in" style="animation-delay: 1.1s">';
          echo '<p>Tidak ada menu yang tersedia.</p>';
          echo '</div>';
      endif;
      ?>
    </section>
  </main>
<!-- Footer -->
  <footer class="bg-[#e6e1de] py-6 px-6 mt-auto fade-in">
    <div class="max-w-[1440px] mx-auto flex flex-col md:flex-row items-center md:items-start gap-5">
      <div class="flex flex-col items-center md:items-start gap-2 md:w-1/4">
        <img alt="Three Beans Logo" class="rounded-lg object-cover" style="width: 150px; height: 150px;" src="img/logonya.png" />
      </div>
      <div class="md:w-3/4 text-[#3a2925] text-[15px] leading-relaxed">
        <p class="font-semibold mb-1">PT. Three Beans</p>
        <p class="mb-2">Jl. Soekarno Hatta No 23, Purbalingga Indonesia</p>
        <p>
          Selamat datang di Three Bean Coffee, tempat di mana cita rasa dan kualitas berpadu dalam setiap tegukan. Kami menghadirkan berbagai pilihan kopi spesial dengan biji kopi pilihan yang diproses dengan sempurna untuk menghasilkan aroma dan rasa yang kaya.
        </p>
      </div>
    </div>
    <hr class="border-t border-[#3a2925] mt-6"/>
  </footer>

  <script>
    function searchMenu() {
      const input = document.getElementById('searchInput');
      const filter = input.value.trim();
      const resultsDiv = document.getElementById('searchResults');
      const clearBtn = document.getElementById('clearBtn');
      const currentCategory = '<?= $current_category ?>';

      if (filter.length < 2) {
        resultsDiv.innerHTML = '';
        clearBtn.classList.add('hidden');
        return;
      }

      clearBtn.classList.remove('hidden');

      fetch(`search_menu.php?q=${encodeURIComponent(filter)}&category=${encodeURIComponent(currentCategory)}`)
        .then(response => response.json())
        .then(data => {
          if (data.length === 0) {
            resultsDiv.innerHTML = '<div class="bg-white rounded-xl p-6 shadow-md text-center text-gray-500 mt-4 fade-in">Tidak ada hasil pencarian.</div>';
            return;
          }

          let html = '<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 fade-in">';
          data.forEach((item, index) => {
            const isAvailable = item.stok > 0;
            const stockClass = isAvailable ? 'in-stock' : 'out-of-stock';
            const stockText = isAvailable ? '' : 'Stok Habis';
            const itemClass = isAvailable ? '' : 'unavailable';
            
            html += `
              <article class="bg-white rounded-xl shadow-lg p-6 flex flex-col sm:flex-row items-center gap-6 w-full h-auto sm:h-[260px] transition-all duration-300 hover:shadow-xl hover:transform hover:-translate-y-1 ${itemClass}" style="animation-delay: ${index * 0.05}s">
                <img alt="${item.nama_menu}" class="rounded-lg object-cover flex-shrink-0 transition-transform duration-300 hover:scale-105" style="width: 150px; height: 150px;" src="img/${item.gambar}" />
                <div class="flex flex-col justify-between h-full text-[#3a2925] w-full">
                  <div>
                    <p class="font-semibold text-lg mb-1">${item.nama_menu}</p>
                    <p class="text-[#7a4513] font-semibold text-[15px] mb-2">Rp ${Number(item.harga).toLocaleString('id-ID')}</p>
                    <p class="text-[17px] text-[#7a4513] font-light leading-tight">${item.deskripsi}</p>
                    ${!isAvailable ? 
                      `<span class="stock-indicator ${stockClass} mt-2 inline-block">
                        ${stockText}
                      </span>` : ''}
                  </div>
                  ${isAvailable ? 
                    `<a href="../order/order.php?id=${item.id_menu}" class="self-start mt-3">
                      <button class="btn-order">
                        + Order
                      </button>
                    </a>` : 
                    `<button class="btn-order bg-gray-400 cursor-not-allowed self-start mt-3" disabled>
                      Stok Habis
                    </button>`}
                </div>
              </article>
            `;
          });
          html += '</div>';
          resultsDiv.innerHTML = html;
        })
        .catch(error => {
          resultsDiv.innerHTML = '<div class="bg-white rounded-xl p-6 shadow-md text-center text-red-500 mt-4 fade-in">Terjadi kesalahan saat pencarian.</div>';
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
    
    // Add animation to elements when they come into view
    document.addEventListener('DOMContentLoaded', function() {
      const animateOnScroll = function() {
        const elements = document.querySelectorAll('.fade-in');
        
        elements.forEach(element => {
          const elementPosition = element.getBoundingClientRect().top;
          const windowHeight = window.innerHeight;
          
          if (elementPosition < windowHeight - 100) {
            element.style.opacity = '1';
            element.style.transform = 'translateY(0)';
          }
        });
      };
      
      // Run once on load
      animateOnScroll();
      
      // Then run on scroll
      window.addEventListener('scroll', animateOnScroll);
    });
  </script>
</body>
</html>