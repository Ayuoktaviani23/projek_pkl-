<?php
session_start();
include '../koneksi.php';
$menuQuery = "SELECT * FROM menu WHERE aktif = 1 AND kategori != 'combo' AND stok != 0 ORDER BY RAND() LIMIT 4";
$menuResult = mysqli_query($koneksi, $menuQuery);
$menuItems = [];
while($row = mysqli_fetch_assoc($menuResult)) {
    $menuItems[] = $row;
}

// ambil review user yg login
$userReview = null;
if (isset($_SESSION['id_user'])) {
    $userId = $_SESSION['id_user'];
    $reviewQuery = "SELECT r.* FROM reviews r 
                   WHERE r.id_user = ? 
                   ORDER BY r.created_at DESC 
                   LIMIT 1";
    $stmt = mysqli_prepare($koneksi, $reviewQuery);
    mysqli_stmt_bind_param($stmt, "i", $userId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $userReview = mysqli_fetch_assoc($result);
}

// review  yg di acc
$reviewsQuery = "SELECT r.*, u.nama_pelanggan, u.foto_profil 
                 FROM reviews r 
                 JOIN users u ON r.id_user = u.id_user 
                 WHERE r.is_approved = 1 
                 ORDER BY r.created_at DESC 
                 LIMIT 4";
$reviewsResult = mysqli_query($koneksi, $reviewsQuery);
$reviews = [];
while($row = mysqli_fetch_assoc($reviewsResult)) {
    $reviews[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Three Beans About</title>

  <!-- Tailwind CSS -->
  <script src="https://cdn.tailwindcss.com"></script>

  <!-- Font Awesome -->
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet" />

  <!-- Google Fonts -->
  <link href="https://fonts.googleapis.com/css2?family=Fredoka+One&family=Montserrat&family=Baloo+2&display=swap" rel="stylesheet" />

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

    .font-fredoka {
      font-family: 'Fredoka One', cursive;
    }

    .font-baloo {
      font-family: 'Baloo 2', cursive;
    }

    main {
      flex-grow: 1;
    }

    .hover-zoom:hover {
      transform: scale(1.05);
      transition: transform 0.3s ease;
    }

    .fade-in {
      opacity: 0;
      transform: translateY(20px);
      transition: opacity 0.8s ease, transform 0.8s ease;
    }

    .fade-in.show {
      opacity: 1;
      transform: translateY(0);
    }
    
    /* Cafe Gallery Styles */
    .gallery-container {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(270px, 1fr));
      gap: 20px;
      padding: 20px;
      max-width: 1200px;
      margin: 0 auto;
    }
    
    .gallery-item {
      position: relative;
      overflow: hidden;
      border-radius: 10px;
      box-shadow: 0 5px 15px rgba(0,0,0,0.1);
      transition: all 0.3s ease;
      aspect-ratio: 4/3;
    }
    
    .gallery-item:hover {
      transform: translateY(-5px);
      box-shadow: 0 15px 30px rgba(0,0,0,0.2);
    }
    
    .gallery-image {
      width: 100%;
      height: 100%;
      object-fit: cover;
      transition: transform 0.5s ease;
    }
    
    .gallery-item:hover .gallery-image {
      transform: scale(1.1);
    }
    
    .gallery-caption {
      position: absolute;
      bottom: 0;
      left: 0;
      right: 0;
      background: linear-gradient(to top, rgba(0,0,0,0.7), transparent);
      color: white;
      padding: 20px;
      transform: translateY(100%);
      transition: transform 0.3s ease;
    }
    
    .gallery-item:hover .gallery-caption {
      transform: translateY(0);
    }
    
    /* Reviews Section */
    .reviews-container {
      max-width: 1200px;
      margin: 0 auto;
      padding: 40px 20px;
    }
    
    .review-card {
      background: white;
      border-radius: 10px;
      padding: 25px;
      box-shadow: 0 5px 15px rgba(0,0,0,0.05);
      margin-bottom: 20px;
      transition: all 0.3s ease;
      position: relative;
    }
    
    .review-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 10px 25px rgba(0,0,0,0.1);
    }
    
    .review-header {
      display: flex;
      align-items: center;
      margin-bottom: 15px;
    }
    
    .review-avatar {
      width: 50px;
      height: 50px;
      border-radius: 50%;
      object-fit: cover;
      margin-right: 15px;
    }
    
    .review-stars {
      color: #FFD700;
      margin-left: auto;
    }
    
    .review-date {
      font-size: 0.8em;
      color: #777;
      margin-top: 5px;
    }
    
    /* Featured Menu */
    .menu-container {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 30px;
      max-width: 1200px;
      margin: 0 auto;
      padding: 20px;
    }
    
    .menu-card {
      background: white;
      border-radius: 10px;
      overflow: hidden;
      box-shadow: 0 5px 15px rgba(0,0,0,0.1);
      transition: all 0.3s ease;
      position: relative;
    }
    
    .menu-card:hover {
      transform: translateY(-10px);
      box-shadow: 0 15px 30px rgba(0,0,0,0.15);
    }
    
    .menu-image {
      width: 100%;
      height: 200px;
      object-fit: cover;
    }
    
    .menu-content {
      padding: 20px;
    }
    
    .menu-title {
      font-weight: bold;
      font-size: 1.2em;
      margin-bottom: 10px;
    }
    
    .menu-price {
      color:rgb(77, 57, 32);
      font-weight: bold;
      font-size: 1.1em;
    }
    
    .menu-badge {
      position: absolute;
      top: 10px;
      right: 10px;
      background:rgb(65, 46, 22);
      color: white;
      padding: 5px 10px;
      border-radius: 20px;
      font-size: 0.8em;
      z-index: 1;
    }
    
    /* Review Form */
    .review-form {
      max-width: 600px;
      margin: 0 auto;
      padding: 30px;
      background: white;
      border-radius: 10px;
      box-shadow: 0 5px 15px rgba(0,0,0,0.05);
    }
    
    .rating-container {
      display: flex;
      justify-content: center;
      margin: 15px 0;
    }
    
    .rating-input {
      display: none;
    }
    
    .rating-label {
      cursor: pointer;
      font-size: 2rem;
      color: #ddd;
      transition: color 0.2s;
    }
    
    .rating-input:checked ~ .rating-label {
      color: #FFD700;
    }
    
    .rating-label:hover,
    .rating-label:hover ~ .rating-label {
      color: #FFD700;
    }
    
    /* Section Headers */
    .section-header {
      text-align: center;
      margin: 40px 0;
      position: relative;
    }
    
    .section-header h2 {
      font-size: 2.5em;
      color: #3a2925;
      display: inline-block;
      padding: 0 20px;
      background: #f9f9f9;
      position: relative;
      z-index: 1;
      font-family: 'Baloo 2', cursive;
    }
    
    .section-header::after {
      content: "";
      position: absolute;
      top: 50%;
      left: 0;
      right: 0;
      height: 2px;
      background:rgb(81, 58, 30);
      z-index: 0;
    }
    
    /* Minimalist Form */
    .minimalist-input {
      border: none;
      border-bottom: 1px solid #ddd;
      border-radius: 0;
      padding: 10px 0;
      margin-bottom: 20px;
      width: 100%;
      transition: border-color 0.3s;
    }
    
    .minimalist-input:focus {
      outline: none;
      border-color: #C69B67;
    }
    
    .minimalist-textarea {
      border: 1px solid #ddd;
      border-radius: 4px;
      padding: 10px;
      width: 100%;
      min-height: 100px;
      resize: vertical;
      transition: border-color 0.3s;
    }
    
    .minimalist-textarea:focus {
      outline: none;
      border-color: #C69B67;
    }
    
    .submit-btn {
      background:rgb(55, 41, 24);
      color: white;
      border: none;
      padding: 12px 24px;
      border-radius: 4px;
      cursor: pointer;
      font-size: 1rem;
      transition: background 0.3s;
      width: 100%;
    }
    
    .submit-btn:hover {
      background:rgb(15, 10, 5);
    }
    
    @keyframes fade-in {
      from { opacity: 0; transform: translateY(-10px); }
      to { opacity: 1; transform: translateY(0); }
    }
    .animate-fade-in {
      animation: fade-in 0.5s ease-out forwards;
    }
    
    .edited-badge {
      background-color: #f0f0f0;
      color: #666;
      font-size: 0.7em;
      padding: 2px 6px;
      border-radius: 3px;
      margin-left: 5px;
    }
    
    .pending-badge {
      background-color: #FFF3CD;
      color: #856404;
      padding: 3px 8px;
      border-radius: 10px;
      font-size: 0.8em;
      margin-left: 10px;
    }
    
    .edited-badge {
      background-color: #E2E3E5;
      color: #383D41;
      padding: 3px 8px;
      border-radius: 10px;
      font-size: 0.8em;
      margin-left: 10px;
    }
    
    .user-review-card {
      border: 2px solid #C69B67;
      background-color: #FFF9F0;
    }
  </style>
</head>

<body class="flex flex-col min-h-screen">

  
  <!-- Main content -->
  <main class="px-3 py-0">
    <?php if (isset($_SESSION['review'])): ?>
    <div class="flex items-start gap-3 p-4 mt-6 text-sm text-green-800 bg-green-100 border-l-4 border-green-500 rounded-md shadow-md animate-fade-in">
      <i class="<?= $_SESSION['review']['icon'] ?> mt-1 text-green-600"></i>
      <div>
        <strong class="font-semibold"><?= $_SESSION['review']['title'] ?></strong>
        <div><?= $_SESSION['review']['message'] ?></div>
      </div>
    </div>
    <?php unset($_SESSION['review']); ?>
    <?php endif; ?>

    <!-- Banner -->
    <div class="max-w-full mx-auto py-0.9 fade-in">
      <section class="relative mt-0 px-4 md:px-10 flex justify-center fade-in" style="animation-delay: 0.3s;">
        <img src="img/MENU (1).png" alt="banner menu" class="w-full h-auto object-cover rounded-lg shadow-md transition duration-500 hover:shadow-lg" />
      </section>
    </div>

    <!-- cerita -->
    <div class="text-center mt-10 fade-in">
      <h2 class="text-xl md:text-4xl font-bold mb-3 font-baloo">Mari Berkenalan Dengan Tim Kami.</h2>
    </div>

    <section class="flex flex-col md:flex-row items-center md:items-start gap-9 md:gap-16 max-w-7xl mx-auto px-6 py-8 fade-in">
      <div class="flex flex-col items-center md:items-start text-center md:text-left">
        <span class="text-lg italic mb-2">– our story</span>
        <img src="img/logonya1.png" alt="Three Beans Logo" class="w-40 hover:scale-110 transition-transform duration-500">
      </div>

      <div class="max-w-4xl mx-auto space-y-7 text-left text-gray-900">
        <div class="bg-white rounded-md p-6 shadow-lg fade-in transition-all duration-700">
          <p class="text-[18px] md:text-[20px] leading-relaxed">
            <strong>Three Beans Coffee</strong> didirikan oleh tiga barista yang memiliki pengalaman dan keahlian dalam meracik kopi. 
            Dengan latar belakang yang berbeda tetapi visi yang sama, kami membangun <strong>Three Beans Coffee</strong> untuk menghadirkan kopi berkualitas tinggi dengan rasa yang konsisten.
          </p>
          <p class="mt-4">
            Nama <strong>Three Beans Coffee</strong> melambangkan tiga jenis biji kopi pilihan yang menjadi dasar dalam setiap racikan kami. 
            Kami bekerja sama dengan petani lokal, menggunakan metode pemanggangan yang tepat, dan memastikan setiap cangkir kopi yang kami sajikan memiliki cita rasa terbaik.
          </p>
        </div>

        <div class="bg-white rounded-md p-6 shadow-lg fade-in transition-all duration-700">
          <h2 class="font-bold text-[20px] md:text-[22px] mb-4 text-center">KOMITMEN KAMI</h2>
          <ul class="list-disc space-y-3 px-4 text-[18px] md:text-[20px]">
            <li>✓ Menggunakan biji kopi berkualitas dari sumber terbaik.</li>
            <li>✓ Menjaga konsistensi rasa dengan proses pemanggangan dan penyeduhan yang tepat.</li>
            <li>✓ Menciptakan suasana kedai yang nyaman dan ramah bagi setiap pelanggan.</li>
          </ul>
          <p class="mt-4">
            Kami percaya bahwa kopi yang baik bukan hanya soal rasa, tetapi juga pengalaman. Three Beans Coffee hadir untuk memberikan yang terbaik bagi para pecinta kopi.
          </p>
        </div>
      </div>
    </section>

    <!-- Gallery  -->
    <div class="section-header fade-in">
      <h2>Suasana Three Beans</h2>
    </div>

    <div class="gallery-container fade-in">
      <div class="gallery-item">
        <img src="img/cafe interior.jpg" alt="Cafe interior" class="gallery-image">
        <div class="gallery-caption">
          <h3>Interior Nyaman</h3>
          <p>Tempat yang cocok untuk bekerja atau bersantai</p>
        </div>
      </div>
      
      <div class="gallery-item">
        <img src="img/caffe barista.jpg" alt="Coffee bar" class="gallery-image">
        <div class="gallery-caption">
          <h3>Barista Profesional</h3>
          <p>Tim kami siap membuat kopi terbaik untuk Anda</p>
        </div>
      </div>
      
      <div class="gallery-item">
        <img src="img/outdoor seating.webp" alt="Outdoor seating" class="gallery-image">
        <div class="gallery-caption">
          <h3>Area Outdoor</h3>
          <p>Nikmati kopi dengan udara segar</p>
        </div>
      </div>
      
      <div class="gallery-item">
        <img src="img/caffe brewing.jpg" alt="Coffee brewing" class="gallery-image">
        <div class="gallery-caption">
          <h3>Proses Penyeduhan</h3>
          <p>Setiap kopi dibuat dengan penuh perhatian</p>
        </div>
      </div>
    </div>

    <!-- Customer Reviews -->
    <div class="reviews-container fade-in">
      <div class="section-header">
        <h2>Ulasan Pelanggan</h2>
      </div>
      
   <!-- Not approved -->
<?php if (isset($_SESSION['id_user']) && $userReview && !$userReview['is_approved']): ?>
  <div class="review-card user-review-card mb-8">
    <div class="review-header">
      <?php 
      $userPhoto = file_exists('../user/uploads/' . htmlspecialchars($_SESSION['foto_profil'])) ? 
                  htmlspecialchars($_SESSION['foto_profil']) : '../user/uploads/default.jpg';
      ?>
      <img src="../user/uploads/<?= $userPhoto ?>" alt="User" class="review-avatar">
      <div>
        <h3 class="font-bold"><?= htmlspecialchars($_SESSION['nama_pelanggan']) ?></h3>
        <div class="review-date">
          <?= date('d F Y', strtotime($userReview['created_at'])) ?>
          <span class="pending-badge">Menunggu Persetujuan</span>
        </div>
      </div>
      <div class="review-stars">
        <?php for ($i = 1; $i <= 5; $i++): ?>
          <?php if ($i <= $userReview['rating']): ?>
            <i class="fas fa-star"></i>
          <?php else: ?>
            <i class="far fa-star"></i>
          <?php endif; ?>
        <?php endfor; ?>
      </div>
    </div>
    <p class="text-gray-700"><?= htmlspecialchars($userReview['review']) ?></p>
  </div>
<?php endif; ?>

<!-- approved reviews -->
<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
  <?php 
  $reviewCount = 0;
  foreach($reviews as $review): 
    if ($reviewCount >= 8) break;
  ?>
    <div class="review-card">
      <div class="review-header">
        <?php 
        $reviewerPhoto = file_exists('../user/uploads/' . htmlspecialchars($review['foto_profil'])) ? 
                       htmlspecialchars($review['foto_profil']) : 'default.jpg';
        ?>
        <img src="../user/uploads/<?= $reviewerPhoto ?>" alt="User" class="review-avatar">
        <div>
          <h3 class="font-bold"><?= htmlspecialchars($review['nama_pelanggan']) ?></h3>
          <div class="review-date">
            <?= date('d F Y', strtotime($review['created_at'])) ?>
            <?php if ($review['created_at'] != $review['approved_at']): ?>
              <span class="edited-badge">Diperbarui</span>
            <?php endif; ?>
          </div>
        </div>
        <div class="review-stars">
          <?php for ($i = 1; $i <= 5; $i++): ?>
            <?php if ($i <= $review['rating']): ?>
              <i class="fas fa-star"></i>
            <?php else: ?>
              <i class="far fa-star"></i>
            <?php endif; ?>
          <?php endfor; ?>
        </div>
      </div>
      <p class="text-gray-700"><?= htmlspecialchars($review['review']) ?></p>
    </div>
  <?php 
    $reviewCount++;
  endforeach; 
  ?>
</div>
      <!-- Review Form -->
      <div class="review-form mt-12 fade-in">
        <h3 class="text-center text-xl font-semibold mb-6"><?= isset($userReview) ? 'Perbarui Ulasan Anda' : 'Bagikan Pengalaman Anda' ?></h3>
        <form id="reviewForm" class="space-y-4" action="prosestambah_review.php" method="POST">
          <!-- Rating Bintang -->
          <div class="flex flex-row-reverse justify-center gap-1 rating-container">
            <?php for ($i = 5; $i >= 1; $i--): ?>
              <input type="radio" id="star<?= $i ?>" name="rating" value="<?= $i ?>" 
                     class="sr-only peer" required 
                     <?= (isset($userReview) && $userReview['rating'] == $i) ? 'checked' : '' ?>>
              <label for="star<?= $i ?>" class="text-3xl cursor-pointer text-gray-300 peer-checked:text-yellow-400 hover:text-yellow-300 transition">
                ★
              </label>
            <?php endfor; ?>
          </div>

          <!-- Textarea Review -->
          <div>
            <textarea id="review" name="review" rows="4" 
                      class="w-full p-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-400 minimalist-textarea" 
                      placeholder="Bagikan pengalaman Anda..." required><?= isset($userReview) ? htmlspecialchars($userReview['review']) : '' ?></textarea>
          </div>

          <!-- Tombol Kirim -->
          <button type="submit" class="bg-yellow-400 hover:bg-yellow-500 text-white px-6 py-2 rounded-lg font-semibold transition submit-btn">
            <?= isset($userReview) ? 'Perbarui Ulasan' : 'Kirim Ulasan' ?>
          </button>
          
          <?php if (isset($userReview)): ?>
            <p class="text-sm text-gray-500 text-center mt-2">
              Ulasan Anda akan menggantikan ulasan sebelumnya dan memerlukan persetujuan admin sebelum ditampilkan.
            </p>
          <?php endif; ?>
        </form>
      </div>
    </div>

 <!-- Featured Menu Section -->
<section class="py-10 px-4 sm:px-8 md:px-16">
  <div class="section-header fade-in mb-6">
    <h2 class="text-2xl font-bold text-center">Menu Andalan Kami</h2>
  </div>

  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 fade-in">
    <?php
    $animation_delay = 0.2;
    foreach ($menuItems as $menu):
      $is_available = $menu['stok'] > 0;
      // Assuming each menu item has a 'rating' field (value between 1-5)
      $rating = isset($menu['rating']) ? $menu['rating'] : 4.5; // Default to 4.5 if not set
    ?>
    <article class="menu-item fade-in bg-white shadow rounded-lg overflow-hidden p-4 flex flex-col justify-between h-full"
             style="animation-delay: <?= $animation_delay ?>s">
     <div class="w-full overflow-hidden rounded mb-4 aspect-w-4 aspect-h-3">
       <img src="../menu/img/<?= htmlspecialchars($menu['gambar']) ?>"
            alt="<?= htmlspecialchars($menu['nama_menu']) ?>"
            class="w-full h-full object-scale-down object-center" />
     </div>

      <div class="flex flex-col justify-between h-full text-[#3a2925] w-full">
        <div>
          <p class="font-semibold text-lg mb-1"><?= htmlspecialchars($menu['nama_menu']) ?></p>
          <!-- Star Rating Display -->
          <div class="flex items-center mb-2">
            <div class="flex">
              <?php
              $fullStars = floor($rating);
              $hasHalfStar = ($rating - $fullStars) >= 0.5;
              
              // Full stars
              for ($i = 0; $i < $fullStars; $i++) {
                echo '<svg class="w-4 h-4 text-yellow-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"></path></svg>';
              }
              
              // Half star
              if ($hasHalfStar) {
                echo '<svg class="w-4 h-4 text-yellow-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"></path></svg>';
                $fullStars++; // To account for the half star in empty stars calculation
              }
              
              // Empty stars
              for ($i = 0; $i < (5 - $fullStars); $i++) {
                echo '<svg class="w-4 h-4 text-gray-300" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"></path></svg>';
              }
              ?>
            </div>
            <span class="text-xs text-gray-500 ml-1"><?= number_format($rating, 1) ?></span>
          </div>
          
          <p class="text-[#7a4513] font-semibold text-[15px] mb-2">
            Rp <?= number_format($menu['harga'], 0, ',', '.') ?>
          </p>
          <p class="text-[17px] text-[#7a4513] font-light leading-tight">
            <?= htmlspecialchars($menu['deskripsi']) ?>
          </p>
        </div>
        <?php if ($is_available): ?>
          <a href="../order/order.php?id=<?= $menu['id_menu'] ?>" class="self-start mt-3">
            <button class="btn-order bg-[#7a4513] text-white py-2 px-4 rounded hover:bg-[#5e3210] transition">
              + Order
            </button>
          </a>
        <?php endif; ?>
      </div>
    </article>
    <?php
    $animation_delay += 0.1;
    endforeach;
    ?>
  </div>
</section>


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

  <!-- Scroll Animation Script -->
  <script>
    const fadeElements = document.querySelectorAll('.fade-in');

    const observer = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add('show');
        }
      });
    }, { threshold: 0.1 });

    fadeElements.forEach(el => observer.observe(el));
  </script>
</body>
</html>