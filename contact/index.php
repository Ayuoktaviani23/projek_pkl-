<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Contact Us - CoffeePay</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="../navbar/style.css">
  
  <style>
    body {
      font-family: 'Montserrat', sans-serif;
      background: url('https://images.unsplash.com/photo-1459755486867-b55449bb39ff?ixlib=rb-1.2.1&auto=format&fit=crop&w=1600&q=80') no-repeat center center fixed;
      background-size: cover;
      position: relative;
    }
    body::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background: rgba(40, 28, 13, 0.7);
      z-index: -1;
    }
    .contact-card {
      background: rgba(255, 255, 255, 0.92);
      backdrop-filter: blur(8px);
      box-shadow: 0 12px 30px rgba(0, 0, 0, 0.25);
      width: 100%;
      max-width: 520px;
      transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.1);
    }
    .contact-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3);
    }
    .btn-coffee {
      background: #4A2C12;
      transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.1);
      position: relative;
      overflow: hidden;
    }
    .btn-coffee:hover {
      background: #3A2310;
      transform: translateY(-3px) scale(1.02);
      box-shadow: 0 8px 20px rgba(74, 44, 18, 0.4);
    }
    .btn-coffee:active {
      transform: translateY(1px);
    }
    .btn-coffee::after {
      content: '';
      position: absolute;
      top: 50%;
      left: 50%;
      width: 5px;
      height: 5px;
      background: rgba(255, 255, 255, 0.5);
      opacity: 0;
      border-radius: 100%;
      transform: scale(1, 1) translate(-50%, -50%);
      transform-origin: 50% 50%;
    }
    .btn-coffee:focus:not(:active)::after {
      animation: ripple 1s ease-out;
    }
    @keyframes ripple {
      0% {
        transform: scale(0, 0);
        opacity: 0.5;
      }
      100% {
        transform: scale(50, 50);
        opacity: 0;
      }
    }
    .input-focus-effect {
      transition: all 0.3s ease, box-shadow 0.3s ease;
    }
    .input-focus-effect:focus {
      border-color: #4A2C12;
      box-shadow: 0 0 0 3px rgba(74, 44, 18, 0.3);
      background-color: rgba(255, 255, 255, 0.95);
      outline: none;
      transform: scale(1.01);
      animation: pulse 2s infinite;
    }
    @keyframes pulse {
      0% {
        box-shadow: 0 0 0 0 rgba(74, 44, 18, 0.3);
      }
      70% {
        box-shadow: 0 0 0 8px rgba(74, 44, 18, 0);
      }
      100% {
        box-shadow: 0 0 0 0 rgba(74, 44, 18, 0);
      }
    }
    .glow-text {
      transition: text-shadow 0.3s ease;
    }
    .glow-text:hover {
      text-shadow: 0 0 8px rgba(74, 44, 18, 0.6);
    }
    .back-btn {
      position: absolute;
      top: 20px;
      left: 20px;
      background: rgba(255, 255, 255, 0.9);
      border: 2px solid #4A2C12;
      color: #4A2C12;
      padding: 8px 16px;
      border-radius: 9999px;
      font-weight: 600;
      transition: all 0.3s ease;
      display: flex;
      align-items: center;
      gap: 5px;
    }
    .back-btn:hover {
      background: #4A2C12;
      color: white;
      transform: translateX(-3px);
    }
    .contact-person {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 12px 16px;
      background: rgba(255, 255, 255, 0.9);
      border-radius: 12px;
      margin-bottom: 10px;
      transition: all 0.3s ease;
      border: 1px solid #e2e8f0;
    }
    .contact-person:hover {
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
      background: white;
    }
    .contact-person-name {
      font-weight: 600;
      color: #4A2C12;
    }
    .contact-person-number {
      color: #64748b;
      font-size: 0.9em;
    }
    .contact-person-btn {
      background: #4A2C12;
      color: white;
      border: none;
      padding: 6px 12px;
      border-radius: 8px;
      font-size: 0.9em;
      cursor: pointer;
      transition: all 0.3s ease;
    }
    .contact-person-btn:hover {
      background: #3A2310;
      transform: scale(1.05);
    }
  </style>
</head>
<body class="flex items-center justify-center min-h-screen p-4 md:p-8">
  <!-- Back Button -->
  <a href="../home/index.php" class="back-btn">
    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
      <path fill-rule="evenodd" d="M9.707 16.707a1 1 0 01-1.414 0l-6-6a1 1 0 010-1.414l6-6a1 1 0 011.414 1.414L5.414 9H17a1 1 0 110 2H5.414l4.293 4.293a1 1 0 010 1.414z" clip-rule="evenodd" />
    </svg>
    Kembali
  </a>

  <div class="contact-card rounded-2xl p-8 md:p-10">
    <div class="text-center mb-10 transform transition hover:scale-105">
      <h1 class="text-3xl md:text-4xl font-bold text-gray-800 mb-3 glow-text">Hubungi Kami</h1>
      <p class="text-lg text-gray-600 transition transform hover:scale-102">Three Beans siap membantu Anda</p>
    </div>
    
    <form id="contactForm" class="space-y-6">
      <div>
        <label for="name" class="block text-lg font-medium mb-2 text-gray-700 transition transform hover:-translate-y-0.5">
          Nama
          <span class="text-amber-700">*</span>
        </label>
        <input type="text" id="name" name="name" required 
               class="w-full px-5 py-3 text-lg rounded-xl border-2 border-gray-200 input-focus-effect" 
               placeholder="Masukkan nama Anda">
      </div>
      
      <div>
        <label for="phone" class="block text-lg font-medium mb-2 text-gray-700 transition transform hover:-translate-y-0.5">
          Nomor Telepon
          <span class="text-amber-700">*</span>
        </label>
        <input type="tel" id="phone" name="phone" required 
               class="w-full px-5 py-3 text-lg rounded-xl border-2 border-gray-200 input-focus-effect" 
               placeholder="+62 812 3456 7890">
      </div>
      
      <div>
        <label for="message" class="block text-lg font-medium mb-2 text-gray-700 transition transform hover:-translate-y-0.5">
          Pesan
          <span class="text-amber-700">*</span>
        </label>
        <textarea id="message" name="message" rows="5" required 
                  class="w-full px-5 py-3 text-lg rounded-xl border-2 border-gray-200 input-focus-effect" 
                  placeholder="Tulis pesan Anda di sini"></textarea>
      </div>
      
      <button type="submit" 
              class="w-full btn-coffee text-white text-lg font-semibold py-4 px-6 rounded-xl mt-8 hover:shadow-lg transform transition hover:-translate-y-1">
        Kirim Pesan
        <span class="ml-2 transition transform group-hover:translate-x-1">→</span>
      </button>
    </form>
    
    <div class="mt-10 pt-8 border-t border-gray-200">
      <p class="mb-4 text-center text-base text-gray-600 transition transform hover:scale-105">Atau hubungi tim kami langsung:</p>
      
      <div class="space-y-3">
        <div class="contact-person">
          <div>
            <div class="contact-person-name">Ayu</div>
            <div class="contact-person-number">085780648970</div>
          </div>
          <button onclick="openWhatsApp('085780648970')" class="contact-person-btn">
            WhatsApp
          </button>
        </div>
        
        <div class="contact-person">
          <div>
            <div class="contact-person-name">Afi</div>
            <div class="contact-person-number">+62 838-9723-6849</div>
          </div>
          <button onclick="openWhatsApp('6283897236849')" class="contact-person-btn">
            WhatsApp
          </button>
        </div>
        
        <div class="contact-person">
          <div>
            <div class="contact-person-name">Aurel</div>
            <div class="contact-person-number">+62 895-0217-7076</div>
          </div>
          <button onclick="openWhatsApp('6289502177076')" class="contact-person-btn">
            WhatsApp
          </button>
        </div>
      </div>
    </div>
  </div>

  <script>
    document.getElementById('contactForm').addEventListener('submit', (e) => {
      e.preventDefault();
      
      const btn = e.target.querySelector('button');
      const originalText = btn.innerHTML;
      
      // Get form values
      const name = document.getElementById('name').value;
      const phone = document.getElementById('phone').value;
      const message = document.getElementById('message').value;
      
      // Format WhatsApp message
      const whatsappMessage = `Halo, saya ${name} (${phone}).\n${message}`;
      const encodedMessage = encodeURIComponent(whatsappMessage);
      const whatsappUrl = `https://wa.me/6285780648970?text=${encodedMessage}`;
      
      // Glow effect on submit
      btn.style.boxShadow = '0 0 15px rgba(74, 44, 18, 0.7)';
      btn.innerHTML = 'Mengirim <span class="animate-pulse">...</span>';
      btn.classList.add('opacity-90');
      
      setTimeout(() => {
        btn.style.boxShadow = '0 0 20px rgba(94, 194, 65, 0.7)';
        btn.innerHTML = 'Membuka WhatsApp...';
        
        // Redirect to WhatsApp after short delay
        setTimeout(() => {
          window.open(whatsappUrl, '_blank');
          
          // Reset button
          setTimeout(() => {
            btn.style.boxShadow = '';
            btn.innerHTML = originalText;
            btn.classList.remove('opacity-90');
            e.target.reset();
            
            // Show floating notification
            const notification = document.createElement('div');
            notification.className = 'fixed bottom-6 right-6 bg-green-500 text-white px-6 py-3 rounded-lg shadow-lg transform transition-all duration-500';
            notification.textContent = 'Sedang membuka WhatsApp...';
            document.body.appendChild(notification);
            
            setTimeout(() => {
              notification.style.transform = 'translateY(100px)';
              notification.style.opacity = '0';
              setTimeout(() => notification.remove(), 500);
            }, 3000);
          }, 1000);
        }, 500);
      }, 1000);
    });

    // Function to open WhatsApp for specific contact
    function openWhatsApp(phoneNumber) {
      // Clean the phone number (remove +, -, and spaces)
      const cleanNumber = phoneNumber.replace(/[+\-\s]/g, '');
      
      // Get form values if filled
      const name = document.getElementById('name').value || '';
      const phone = document.getElementById('phone').value || '';
      const message = document.getElementById('message').value || '';
      
      // Format WhatsApp message
      let whatsappMessage = '';
      if (name || phone || message) {
        whatsappMessage = `Halo, saya ${name} ${phone ? `(${phone})` : ''}.\n${message}`;
      }
      
      const encodedMessage = encodeURIComponent(whatsappMessage);
      const whatsappUrl = `https://wa.me/${cleanNumber}${whatsappMessage ? `?text=${encodedMessage}` : ''}`;
      
      window.open(whatsappUrl, '_blank');
    }

    // Add glow effect when focusing inputs
    document.querySelectorAll('input, textarea').forEach(input => {
      input.addEventListener('focus', function() {
        this.style.animation = 'pulse 2s infinite';
      });
      input.addEventListener('blur', function() {
        this.style.animation = '';
      });
    });
  </script>
  
</body>
</html>