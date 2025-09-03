

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1" name="viewport"/>
    <title>Three Beans Registrasi</title>
    <link rel="stylesheet" href="../navbar/style.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka+One&family=Montserrat&display=swap" rel="stylesheet"/>
    <link rel="stylesheet" href="login.css">
    <?php include '../navbar/navbar.php'; ?>
    <style>
        body {
            font-family: 'Montserrat', sans-serif;
            background-color: #f9f9f9;
            min-height: 200vh;
            margin: 0;
            display: flex;
            flex-direction: column;
        }
        .font-fredoka {
            font-family: 'Fredoka One', cursive;
        }
        main {
            flex-grow: 1;
        }
        @import url('https://fonts.googleapis.com/css2?family=Roboto+Slab&display=swap');

        /* Styling tombol close */
        .alert-close-btn {
            cursor: pointer;
            float: right;
            font-weight: bold;
            margin-left: 10px;
        }
    </style>
</head>
<body class="bg-[#1a1a1a] min-h-screen flex flex-col">

<main class="flex flex-1 justify-center items-center p-6 bg-white">
    <div class="max-w-6xl w-full flex flex-col md:flex-row gap-20 justify-center items-center">

        <!-- Notifikasi -->
        

        <form class="bg-white rounded-xl shadow-md p-8 w-full max-w-md" action="proses_registrasi.php" method="post" novalidate>
            <h2 class="text-center text-[#b22222] font-bold text-lg mb-6 font-[Roboto_Slab] uppercase" style="font-family: 'Roboto Slab', serif;">
                Registrasi
            </h2>

            <label class="block text-[14px] font-semibold mb-1" for="username">Username</label>
            <input class="w-full border border-[#D92B2B] rounded px-2 py-1 mb-4 text-[12px] text-[#D92B2B] placeholder:text-[#D92B2B]" id="username" name="username" placeholder="Masukkan username Anda" type="text" required />

            <label class="block text-[14px] font-semibold mb-1" for="password">Kata Sandi</label>
            <input class="w-full border border-[#D92B2B] rounded px-2 py-1 mb-4 text-[12px] text-[#D92B2B] placeholder:text-[#D92B2B]" id="password" name="password" placeholder="Masukkan kata sandi" type="password" required />

            <label class="block text-[14px] font-semibold mb-1" for="email">Nama</label>
            <input class="w-full border border-[#D92B2B] rounded px-2 py-1 mb-4 text-[12px] text-[#D92B2B] placeholder:text-[#D92B2B]" id="nama" name="nama" placeholder="Masukkan nama Anda" type="text" required />

            <label class="block text-[14px] font-semibold mb-1" for="phone">Nomor Telepon</label>
            <input class="w-full border border-[#D92B2B] rounded px-2 py-1 mb-6 text-[12px] text-[#D92B2B] placeholder:text-[#D92B2B]" id="phone" name="phone" placeholder="contoh: 085788348738" type="tel" required />

            <button class="bg-[#4B3222] text-white font-semibold text-[14px] rounded-full w-40 py-2 mx-auto block" type="submit">
                Lanjutkan
            </button>
        </form>
    </div>
</main>

<footer class="bg-[#e6e1de] py-6 px-6 mt-auto">
    <div class="max-w-[1440px] mx-auto flex flex-col md:flex-row items-center md:items-start gap-5">
        <div class="flex flex-col items-center md:items-start gap-2 md:w-1/4">
            <img alt="Logo Three Beans" class="rounded-lg object-cover" style="width: 150px; height: 150px;" src="img/logonya.png" />
        </div>
        <div class="md:w-3/4 text-[#3a2925] text-[15px] font-normal leading-relaxed">
            <p class="font-semibold mb-1">PT. Three Beans</p>
            <p class="mb-2">Jl. Soekarno Hatta No 23, Purbalingga Indonesia</p>
            <p>Selamat datang di Three Bean Coffee, tempat di mana cita rasa dan kualitas berpadu dalam setiap tegukan. Kami menghadirkan berbagai pilihan kopi spesial dengan biji kopi pilihan yang diproses dengan sempurna untuk menghasilkan aroma dan rasa yang kaya.</p>
        </div>
    </div>
    <hr class="border-t border-[#3a2925] mt-6"/>
</footer>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const notification = document.getElementById('notification');
        const closeBtn = document.getElementById('closeNotification');

        if (notification) {
            // Hilangkan notifikasi otomatis setelah 5 detik (5000 ms)
            setTimeout(() => {
                notification.style.transition = 'opacity 0.5s ease';
                notification.style.opacity = '0';
                setTimeout(() => notification.remove(), 500);
            }, 5000);

            // Hilangkan notifikasi saat tombol close diklik
            closeBtn.addEventListener('click', () => {
                notification.style.transition = 'opacity 0.5s ease';
                notification.style.opacity = '0';
                setTimeout(() => notification.remove(), 500);
            });
        }
    });
</script>

</body>
</html>
