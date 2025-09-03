// script.js

function getCart() {
    return JSON.parse(localStorage.getItem("cart")) || [];
  }
  
  function saveCart(cart) {
    localStorage.setItem("cart", JSON.stringify(cart));
    updateCartBadge();
  }
  
  function addToCart(product) {
    const cart = getCart();
    const index = cart.findIndex(item => item.id === product.id);
    if (index !== -1) {
      cart[index].qty += 1;
    } else {
      product.qty = 1;
      product.selected = true;
      cart.push(product);
    }
    saveCart(cart);
  }
  
  function removeFromCart(id) {
    const cart = getCart().filter(item => item.id !== id);
    saveCart(cart);
    renderCartItems();
  }
  
  function clearCart() {
    localStorage.removeItem("cart");
    renderCartItems();
  }
  
  function toggleSelect(id) {
    const cart = getCart().map(item => {
      if (item.id === id) item.selected = !item.selected;
      return item;
    });
    saveCart(cart);
    renderCartItems();
  }
  
  function updateCartBadge() {
    const cart = getCart();
    const totalQty = cart.reduce((sum, item) => sum + item.qty, 0);
    const badge = document.querySelector(".cart-badge");
    if (badge) {
      badge.textContent = totalQty > 0 ? totalQty : "";
    }
  }
  
  function renderCartItems() {
    const container = document.querySelector("#cart-items");
    const summary = document.querySelector("#cart-summary");
    const cart = getCart();
    container.innerHTML = "";
    
    let subtotal = 0;
  
    if (cart.length === 0) {
      container.innerHTML = "<p class='text-center'>Keranjang kosong.</p>";
      summary.innerHTML = `
        <h2 class="font-bold text-lg mb-4">Ringkasan Pesanan</h2>
        <p>Subtotal: Rp. 0</p>
        <p>Diskon: -Rp. 0</p>
        <hr class="my-2"/>
        <p>Total: Rp. 0</p>
      `;
      updateCartBadge();
      return;
    }
  
    cart.forEach(item => {
      if (item.selected) {
        subtotal += item.harga * item.qty;
      }
  
      const el = document.createElement("div");
      el.className = "flex items-center space-x-4 mb-4";
      el.innerHTML = `
        <input type="checkbox" ${item.selected ? "checked" : ""} onchange="toggleSelect('${item.id}')"/>
        <img src="${item.img}" class="w-20 h-20 rounded-lg object-cover" />
        <div class="flex-grow">
          <h2 class="font-bold">${item.nama}</h2>
          <p>Harga: Rp. ${item.harga.toLocaleString()}</p>
          <p>Qty: ${item.qty}</p>
          <button onclick="removeFromCart('${item.id}')" class="text-red-500 text-sm">Hapus</button>
        </div>
      `;
      container.appendChild(el);
    });
  
    summary.innerHTML = `
      <h2 class="font-bold text-lg mb-4">Ringkasan Pesanan</h2>
      <p>Subtotal: Rp. ${subtotal.toLocaleString()}</p>
      <p>Diskon: -Rp. 0</p>
      <hr class="my-2"/>
      <p>Total: Rp. ${subtotal.toLocaleString()}</p>
    `;
    
    updateCartBadge();
  }
  