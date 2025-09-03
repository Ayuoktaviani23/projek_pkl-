<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta content="width=device-width, initial-scale=1" name="viewport"/>
  <title>Transaksi</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet"/>
  <style>
    body {
      font-family: 'Arial', sans-serif;
    }
    .table-container {
      overflow-x: auto;
      border-radius: 0.5rem;
      box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    }
    .table {
      width: 100%;
      border-collapse: separate;
      border-spacing: 0;
    }
    .table th {
      background-color: #3a2925;
      color: white;
      padding: 1rem;
      text-align: left;
      font-weight: 600;
    }
    .table td {
      padding: 1.25rem 1rem;
      border-bottom: 1px solid #e5e7eb;
      vertical-align: middle;
    }
    .table tr:last-child td {
      border-bottom: none;
    }
    .table tr:hover {
      background-color: #f9fafb;
    }
    .tab-button {
      position: relative;
      color: #6b7280;
      font-weight: 500;
      padding: 0.75rem 1.5rem;
    }
    .tab-button.active {
      color: #3a2927;
      font-weight: 600;
    }
    .tab-button.active::after {
      content: '';
      position: absolute;
      bottom: -1px;
      left: 0;
      right: 0;
      height: 3px;
      background-color: #3a2927;
      border-radius: 3px 3px 0 0;
    }
    .input-field {
      border: 1px solid #d1d5db;
      border-radius: 0.5rem;
      padding: 0.75rem;
      width: 100%;
      transition: all 0.2s;
      font-size: 1rem;
    }
    .input-field:focus {
      outline: none;
      border-color: #3a2925;
      box-shadow: 0 0 0 2px rgba(58, 41, 37, 0.1);
    }
    .select-field {
      appearance: none;
      background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3e%3c/svg%3e");
      background-position: right 0.75rem center;
      background-repeat: no-repeat;
      background-size: 1.5em 1.5em;
      padding-right: 2.5rem;
    }
    .textarea-field {
      min-height: 120px;
      resize: vertical;
    }
    .badge {
      display: inline-block;
      padding: 0.25rem 0.5rem;
      border-radius: 0.25rem;
      font-size: 0.75rem;
      font-weight: 500;
      background-color: #f3f4f6;
      color: #4b5563;
    }
    .payment-details {
      background-color: rgba(255, 255, 255, 0.9);
      border-radius: 0.5rem;
      padding: 1rem;
      margin-bottom: 1rem;
      text-align: center;
    }
    .payment-details img {
      max-width: 200px;
      margin: 0 auto;
      display: block;
    }
    .warning-box {
      background-color: rgba(255, 243, 205, 0.9);
      border-left: 4px solid #ffc107;
      color: #856404;
      padding: 1rem;
      border-radius: 0.5rem;
      margin-bottom: 1rem;
    }
    .table-selection {
      margin-top: 1rem;
    }
    .tables-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
      gap: 1rem;
      margin-top: 1rem;
    }
    .table-btn {
      border: 2px solid #d1d5db;
      border-radius: 0.75rem;
      padding: 0.75rem;
      text-align: center;
      cursor: pointer;
      transition: all 0.3s ease;
      position: relative;
      overflow: hidden;
      background-color: white;
      box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
    }
    .table-btn:hover {
      transform: translateY(-2px);
      box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
      border-color: #3a2925;
    }
    .table-btn.selected {
      background-color: #3a2925;
      color: white;
      border-color: #3a2925;
      box-shadow: 0 4px 8px rgba(58, 41, 37, 0.2);
    }
    .table-btn.selected:hover {
      transform: none;
    }
    .table-btn.occupied {
      background-color: #f8f9fa;
      color: #adb5bd;
      cursor: not-allowed;
      position: relative;
      box-shadow: none;
    }
    .table-btn.occupied:hover {
      transform: none;
      box-shadow: none;
      border-color: #d1d5db;
    }
    .table-btn.occupied::after {
      content: '';
      position: absolute;
      top: 50%;
      left: 0;
      right: 0;
      height: 2px;
      background-color: #e63946;
      transform: translateY(-50%) rotate(-5deg);
    }
    .table-btn.cashier {
      border: 2px dashed #d1d5db;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      min-height: 80px;
    }
    .table-btn.cashier:hover {
      border-color: #3a2925;
    }
    .table-btn.cashier.selected {
      border: 2px dashed #3a2925;
      background-color: rgba(58, 41, 37, 0.05);
      color: #3a2925;
    }
    .table-info {
      font-size: 0.75rem;
      color: #6b7280;
      margin-top: 0.25rem;
    }
    .table-number {
      font-weight: bold;
      font-size: 1.25rem;
      margin-bottom: 0.25rem;
    }
    .table-capacity {
      font-size: 0.8rem;
      opacity: 0.8;
    }
    .table-section {
      display: none;
      margin-top: 1rem;
    }
    .table-section.active {
      display: block;
    }
    .cashier-icon {
      font-size: 1.5rem;
      margin-bottom: 0.5rem;
      color: inherit;
    }
    .table-status {
      position: absolute;
      top: 4px;
      right: 4px;
      font-size: 0.6rem;
      padding: 0.15rem 0.3rem;
      border-radius: 0.25rem;
      background-color: #e63946;
      color: white;
    }
    .table-btn.selected .table-status {
      background-color: white;
      color: #3a2925;
    }
  </style>
</head>
<body class="bg-gray-50">
  <div class="max-w-4xl mx-auto px-4 py-8">
    <!-- Header -->
    <header class="bg-white rounded-xl shadow-sm p-6 mb-6">
      <div class="flex justify-between items-center">
        <h1 class="text-2xl font-bold text-[#3a2927]">TRANSAKSI</h1>
        <a href="?cancel=true" class="text-gray-700 hover:text-[#3a2927] flex items-center gap-2 transition-colors">
          <i class="fas fa-arrow-left"></i> Kembali
        </a>
      </div>
    </header>

    <!-- Main Content -->
    <main class="bg-white rounded-xl shadow-sm p-6">
      <!-- Delivery/Pickup Tabs -->
      <div class="flex justify-center border-b border-gray-200 mb-8">
        <div class="flex space-x-1">
          <button type="button" class="tab-button active" id="deliveryBtn">
            <i class="fas fa-truck mr-2"></i>Pengantaran
          </button>
          <button type="button" class="tab-button" id="pickupBtn">
            <i class="fas fa-store mr-2"></i>Ambil di Tempat
          </button>
        </div>
      </div>

      <form id="transaksiForm" method="POST" action="" enctype="multipart/form-data" class="space-y-6">
        <!-- User Info -->
        <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
          <label class="md:col-span-3 font-semibold pt-3" for="nama">Nama Lengkap</label>
          <input class="md:col-span-9 input-field bg-gray-50" 
                 id="nama" name="nama" readonly
                 value="John Doe">
          
          <label class="md:col-span-3 font-semibold pt-3" for="outlet">Pilih Outlet</label>
          <select class="md:col-span-9 input-field select-field" id="outlet" name="outlet" required>
            <option disabled selected value="">-- Pilih Outlet --</option>
            <option value="Outlet A">Outlet A</option>
            <option value="Outlet B">Outlet B</option>
            <option value="Outlet C">Outlet C</option>
          </select>
          
          <label class="md:col-span-3 font-semibold pt-3" for="phone">Nomor Telepon</label>
          <input class="md:col-span-9 input-field" 
                 id="phone" name="phone" required
                 value="08123456789"
                 pattern="[0-9]{10,13}" title="Masukkan nomor telepon yang valid">
          
          <div id="addressSection" class="md:col-span-12">
            <label class="block font-semibold mb-2" for="alamat" id="alamatLabel">
              Alamat Lengkap
            </label>
            <textarea class="input-field textarea-field" 
                      id="alamat" name="alamat" rows="4" required
                      placeholder="Masukkan alamat lengkap termasuk nomor rumah, RT/RW, dan kode pos">Jl. Contoh No. 123</textarea>
          </div>

          <!-- Table Selection Section (hidden by default) -->
          <div id="tableSection" class="md:col-span-12 table-section">
            <label class="block font-semibold mb-2">Pilih Meja</label>
            <p class="text-sm text-gray-500 mb-3">Silakan pilih meja yang tersedia untuk dine-in atau pilih ambil di kasir</p>
            
            <div class="tables-grid">
              <!-- Table 1 -->
              <div class="table-btn" data-table="1" data-capacity="2">
                <span class="table-number">1</span>
                <span class="table-capacity">2 orang</span>
              </div>
              
              <!-- Table 2 -->
              <div class="table-btn" data-table="2" data-capacity="4">
                <span class="table-number">2</span>
                <span class="table-capacity">4 orang</span>
              </div>
              
              <!-- Table 3 (Occupied) -->
              <div class="table-btn occupied" data-table="3" data-capacity="4">
                <span class="table-status">Terisi</span>
                <span class="table-number">3</span>
                <span class="table-capacity">4 orang</span>
              </div>
              
              <!-- Table 4 -->
              <div class="table-btn" data-table="4" data-capacity="6">
                <span class="table-number">4</span>
                <span class="table-capacity">6 orang</span>
              </div>
              
              <!-- Table 5 -->
              <div class="table-btn" data-table="5" data-capacity="2">
                <span class="table-number">5</span>
                <span class="table-capacity">2 orang</span>
              </div>
              
              <!-- Table 6 (Occupied) -->
              <div class="table-btn occupied" data-table="6" data-capacity="8">
                <span class="table-status">Terisi</span>
                <span class="table-number">6</span>
                <span class="table-capacity">8 orang</span>
              </div>
              
              <!-- Cashier Option -->
              <div class="table-btn cashier" data-table="cashier" data-capacity="0">
                <i class="fas fa-cash-register cashier-icon"></i>
                <span class="table-number">Ambil di Kasir</span>
                <span class="table-capacity">Tanpa meja</span>
              </div>
            </div>
            
            <input type="hidden" id="selectedTable" name="selectedTable" value="">
            <input type="hidden" id="tableCapacity" name="tableCapacity" value="">
            
            <div id="tableInfo" class="mt-3 p-3 bg-blue-50 rounded-lg hidden">
              <p class="text-sm text-blue-800">
                <i class="fas fa-info-circle mr-1"></i>
                <span id="selectedTableInfo">Anda memilih Meja 1 untuk 2 orang</span>
              </p>
            </div>
          </div>
        </div>

        <!-- Order Notes Section -->
        <div class="grid grid-cols-1 md:grid-cols-12 gap-4 mb-6">
          <label class="md:col-span-3 font-semibold pt-3" for="catatan">Catatan Pesanan</label>
          <div class="md:col-span-9">
            <textarea class="input-field textarea-field" 
                      id="catatan" name="catatan" rows="3"
                      placeholder="Contoh: Kurangi gula, tambah es, dll."></textarea>
            <p class="text-sm text-gray-500 mt-1">Berikan instruksi khusus untuk pesanan Anda (opsional)</p>
          </div>
        </div>

        <!-- Items Table -->
        <div class="table-container mb-8 border border-gray-200 rounded-xl overflow-hidden">
          <table class="table">
            <thead>
              <tr>
                <th class="w-12">No</th>
                <th>Produk</th>
                <th class="w-32">Harga</th>
                <th class="w-24">Jumlah</th>
                <th class="w-40">Subtotal</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td class="text-gray-500">1</td>
                <td>
                  <div class="flex items-center space-x-4">
                    <img src="../menu/img/default.jpg" 
                         alt="Americano" 
                         class="w-16 h-16 rounded-lg object-cover border border-gray-200">
                    <div>
                      <p class="font-semibold text-gray-800">Americano</p>
                    </div>
                  </div>
                </td>
                <td class="text-gray-700">Rp 18.000</td>
                <td class="text-gray-700">1</td>
                <td class="font-semibold text-gray-900">Rp 18.000</td>
              </tr>
              <tr>
                <td class="text-gray-500">2</td>
                <td>
                  <div class="flex items-center space-x-4">
                    <img src="../menu/img/default.jpg" 
                         alt="Croissant" 
                         class="w-16 h-16 rounded-lg object-cover border border-gray-200">
                    <div>
                      <p class="font-semibold text-gray-800">Croissant</p>
                    </div>
                  </div>
                </td>
                <td class="text-gray-700">Rp 25.000</td>
                <td class="text-gray-700">2</td>
                <td class="font-semibold text-gray-900">Rp 50.000</td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Payment and Service Options -->
        <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
          <label class="md:col-span-3 font-semibold pt-3" for="metode">Metode Pembayaran</label>
          <select class="md:col-span-9 input-field select-field" id="metode" name="metode" required>
            <option disabled selected value="">-- Pilih Metode Pembayaran --</option>
            <option value="Tunai">Tunai</option>
            <option value="Dana">DANA</option>
            <option value="QRIS">QRIS</option>
            <option value="Bank">Transfer Bank</option>
          </select>
          
          <label class="md:col-span-3 font-semibold pt-3" for="service">Layanan</label>
          <select class="md:col-span-9 input-field select-field" id="service" name="service" required>
            <option value="Delivery">Pengantaran</option>
            <option value="Take Away">Ambil di Tempat</option>
          </select>
          
          <label class="md:col-span-3 font-semibold pt-3" for="ongkir">Biaya Pengiriman</label>
          <input class="md:col-span-9 input-field bg-gray-50" 
                 id="ongkir" name="ongkir" readonly value="Rp 3.000">
        </div>

        <!-- Payment Details Section -->
        <div id="paymentDetailsSection" class="hidden">
          <div class="border-t border-gray-200 pt-6 mt-6 mb-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Detail Pembayaran</h3>
            
            <div id="qrisDetails" class="payment-details hidden">
              <img src="img/7JTN.png" alt="QR Code Pembayaran">
              <p class="mt-2 text-sm text-gray-600">Scan QR code di atas untuk melakukan pembayaran</p>
            </div>
            
            <div id="danaDetails" class="payment-details hidden">
              <p class="text-lg font-bold text-gray-800">081234567890 (Three Beans Coffee)</p>
              <p class="mt-2 text-sm text-gray-600">Transfer ke nomor DANA di atas</p>
            </div>
            
            <div id="bankDetails" class="payment-details hidden">
              <p class="text-lg font-bold text-gray-800">BCA 1234567890 a.n Three Beans Coffee</p>
              <p class="mt-2 text-sm text-gray-600">Transfer ke rekening bank di atas</p>
            </div>
            
            <div id="tunaiDetails" class="warning-box hidden">
              <p class="font-bold">Siapkan uang tunai sebesar</p>
              <p class="font-bold text-xl">Rp <span id="tunaiAmount">68.000</span></p>
              <p class="mt-2 text-sm">Anda akan membayar saat pesanan diterima</p>
            </div>
            
            <!-- Form fields untuk pembayaran non-tunai -->
            <div id="nonTunaiFields" class="hidden mt-4">
              <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                <label class="md:col-span-3 font-semibold pt-3" for="nama_ewalet">Nama Pengirim</label>
                <input class="md:col-span-9 input-field" 
                       type="text" id="nama_ewalet" name="nama_ewalet"
                       placeholder="Nama sesuai rekening/dompet digital">
                
                <label class="md:col-span-3 font-semibold pt-3" for="bukti_pembayaran">Bukti Pembayaran</label>
                <input class="md:col-span-9 input-field" 
                       type="file" id="bukti_pembayaran" name="bukti_pembayaran"
                       accept="image/*,.pdf">
              </div>
            </div>
          </div>
        </div>

        <!-- Total -->
        <div class="flex justify-between items-center border-t border-gray-200 pt-6 mt-6">
          <div class="text-gray-600 space-y-1">
            <p class="text-lg">Subtotal: <span class="font-semibold">Rp 68.000</span></p>
            <p class="text-lg">Biaya Pengiriman: <span id="ongkirText" class="font-semibold">Rp 3.000</span></p>
          </div>
          <div class="text-right">
            <p class="text-sm text-gray-500">Total Pembayaran:</p>
            <p class="text-2xl font-bold text-[#3a2927]" id="totalHarga">
              Rp 71.000
            </p>
            <input type="hidden" name="total_harga" value="71000">
          </div>
        </div>

        <!-- Checkout Button -->
        <button type="submit" class="w-full bg-[#3a2927] text-white py-3 rounded-lg hover:bg-[#4a2f2f] transition-colors text-lg font-semibold mt-8">
          <i class="fas fa-shopping-bag mr-2"></i> Proses Pembayaran
        </button>
      </form>
    </main>
  </div>
 
  <script>
    // DOM Elements
    const deliveryBtn = document.getElementById('deliveryBtn');
    const pickupBtn = document.getElementById('pickupBtn');
    const addressSection = document.getElementById('addressSection');
    const tableSection = document.getElementById('tableSection');
    const metodeSelect = document.getElementById('metode');
    const serviceSelect = document.getElementById('service');
    const ongkirInput = document.getElementById('ongkir');
    const ongkirText = document.getElementById('ongkirText');
    const totalHarga = document.getElementById('totalHarga');
    const form = document.getElementById('transaksiForm');
    const baseTotal = 68000;
    const baseSubtotal = 68000;
    const paymentDetailsSection = document.getElementById('paymentDetailsSection');
    const qrisDetails = document.getElementById('qrisDetails');
    const danaDetails = document.getElementById('danaDetails');
    const bankDetails = document.getElementById('bankDetails');
    const tunaiDetails = document.getElementById('tunaiDetails');
    const nonTunaiFields = document.getElementById('nonTunaiFields');
    const tunaiAmount = document.getElementById('tunaiAmount');
    const tableButtons = document.querySelectorAll('.table-btn');
    const selectedTableInput = document.getElementById('selectedTable');
    const tableCapacityInput = document.getElementById('tableCapacity');
    const tableInfo = document.getElementById('tableInfo');
    const selectedTableInfo = document.getElementById('selectedTableInfo');
    const selectedCapacityInfo = document.getElementById('selectedCapacityInfo');

    // Delivery/Pickup Toggle
    deliveryBtn.addEventListener('click', () => {
      deliveryBtn.classList.add('active');
      pickupBtn.classList.remove('active');
      serviceSelect.value = 'Delivery';
      ongkirInput.value = 'Rp 3.000';
      ongkirText.textContent = 'Rp 3.000';
      addressSection.style.display = 'block';
      tableSection.classList.remove('active');
      document.getElementById('alamat').required = true;
      selectedTableInput.value = '';
      tableCapacityInput.value = '';
      tableInfo.classList.add('hidden');
      updateTotal(3000);
    });

    pickupBtn.addEventListener('click', () => {
      pickupBtn.classList.add('active');
      deliveryBtn.classList.remove('active');
      serviceSelect.value = 'Take Away';
      ongkirInput.value = 'Rp 0';
      ongkirText.textContent = 'Rp 0';
      addressSection.style.display = 'none';
      tableSection.classList.add('active');
      document.getElementById('alamat').required = false;
      updateTotal(0);
    });

    // Initialize based on default selection
    if (serviceSelect.value === 'Take Away') {
      pickupBtn.click();
    } else {
      deliveryBtn.click();
    }

    // Service Change
    serviceSelect.addEventListener('change', () => {
      if (serviceSelect.value === 'Take Away') {
        pickupBtn.click();
      } else {
        deliveryBtn.click();
      }
    });

    // Table Selection
    tableButtons.forEach(button => {
      button.addEventListener('click', function() {
        if (this.classList.contains('occupied')) return;
        
        // Remove selected class from all buttons
        tableButtons.forEach(btn => {
          if (!btn.classList.contains('occupied')) {
            btn.classList.remove('selected');
          }
        });
        
        // Add selected class to clicked button
        this.classList.add('selected');
        
        // Set the selected table and capacity
        const tableNumber = this.getAttribute('data-table');
        const tableCapacity = this.getAttribute('data-capacity');
        
        selectedTableInput.value = tableNumber;
        tableCapacityInput.value = tableCapacity;
        
        // Show table info
        if (tableNumber === 'cashier') {
          selectedTableInfo.textContent = 'Anda memilih untuk mengambil pesanan di kasir';
        } else {
          selectedTableInfo.textContent = `Anda memilih Meja ${tableNumber} untuk ${tableCapacity} orang`;
        }
        tableInfo.classList.remove('hidden');
      });
    });

    // Payment Method Change
    metodeSelect.addEventListener('change', () => {
      const method = metodeSelect.value;
      paymentDetailsSection.classList.remove('hidden');
      
      // Hide all payment details first
      qrisDetails.classList.add('hidden');
      danaDetails.classList.add('hidden');
      bankDetails.classList.add('hidden');
      tunaiDetails.classList.add('hidden');
      nonTunaiFields.classList.add('hidden');
      
      // Show relevant payment details
      if (method === 'QRIS') {
        qrisDetails.classList.remove('hidden');
        nonTunaiFields.classList.remove('hidden');
        document.getElementById('nama_ewalet').required = true;
        document.getElementById('bukti_pembayaran').required = true;
      } else if (method === 'Dana') {
        danaDetails.classList.remove('hidden');
        nonTunaiFields.classList.remove('hidden');
        document.getElementById('nama_ewalet').required = true;
        document.getElementById('bukti_pembayaran').required = true;
      } else if (method === 'Bank') {
        bankDetails.classList.remove('hidden');
        nonTunaiFields.classList.remove('hidden');
        document.getElementById('nama_ewalet').required = true;
        document.getElementById('bukti_pembayaran').required = true;
      } else if (method === 'Tunai') {
        tunaiDetails.classList.remove('hidden');
        tunaiAmount.textContent = (baseTotal + (serviceSelect.value === 'Delivery' ? 3000 : 0)).toLocaleString('id-ID');
        document.getElementById('nama_ewalet').required = false;
        document.getElementById('bukti_pembayaran').required = false;
      }
    });

    // Update Total Function
    function updateTotal(ongkir) {
      const total = baseTotal + ongkir;
      totalHarga.textContent = 'Rp ' + total.toLocaleString('id-ID');
      form.total_harga.value = total;
    }
  </script>
</body>
</html>