// State Management
let currentOrderType = 'dinein';
let currentTable = '1';
let cart = [];
let currentItem = null;
let currentCustomizations = {};
let selectedPaymentMethod = 'cash';
let lastOrder = null;
let currentCustomerName = ''; // Store current customer name

// DOM Elements
const cartCount = document.getElementById('cartCount');
const cartItems = document.getElementById('cartItems');
const cartSubtotal = document.getElementById('cartSubtotal');
const taxAmount = document.getElementById('taxAmount');
const totalAmount = document.getElementById('totalAmount');
const toast = document.getElementById('toast');
const categoryTabs = document.querySelectorAll('.category-tab');
const menuGrid = document.getElementById('menuGrid');
const categoryTitle = document.getElementById('categoryTitle');
const itemCount = document.getElementById('itemCount');
const tableSelection = document.getElementById('tableSelection');
const orderNumber = document.getElementById('orderNumber');
const customizationPanel = document.getElementById('customizationPanel');
const customizationOverlay = document.getElementById('customizationOverlay');
const customizationContent = document.getElementById('customizationContent');
const customizationTitle = document.getElementById('customizationTitle');
const paymentModal = document.getElementById('paymentModal');
const invoiceModal = document.getElementById('invoiceModal');
const invoiceContent = document.getElementById('invoiceContent');
const historyModal = document.getElementById('historyModal');
const historyPhone = document.getElementById('historyPhone');
const orderHistoryList = document.getElementById('orderHistoryList');
const customerNameInput = document.getElementById('customerName');
const customerPhoneInput = document.getElementById('customerPhone');

// Audio context for notifications
let audioContext = null;

// Initialize
document.addEventListener('DOMContentLoaded', () => {
    loadCartFromStorage();
    updateCartDisplay();
    updateCurrentOrdersCount();
    startStatusCheck(); // Start checking for status updates
    initAudio(); // Initialize audio on load
    loadCustomerInfo(); // Load saved customer info
    
    // Auto-load history if phone exists
    const savedPhone = document.getElementById('customerPhone')?.value;
    if (savedPhone) {
        setTimeout(() => loadOrderHistory(), 500);
    }
    
    // Request notification permission
    if ('Notification' in window && Notification.permission === 'default') {
        Notification.requestPermission();
    }
});

// Load saved customer info
function loadCustomerInfo() {
    const savedName = localStorage.getItem('customer_name');
    const savedPhone = localStorage.getItem('customer_phone');
    
    if (savedName && customerNameInput) {
        customerNameInput.value = savedName;
        currentCustomerName = savedName;
    }
    
    if (savedPhone && customerPhoneInput) {
        customerPhoneInput.value = savedPhone;
    }
}

// Save customer info
function saveCustomerInfo(name, phone) {
    if (name) {
        localStorage.setItem('customer_name', name);
        currentCustomerName = name;
    }
    if (phone) {
        localStorage.setItem('customer_phone', phone);
    }
}

// Initialize audio
function initAudio() {
    if (!audioContext) {
        try {
            audioContext = new (window.AudioContext || window.webkitAudioContext)();
        } catch (e) {
            console.log('Audio not supported');
        }
    }
}

// Play notification sound
function playNotificationSound(type = 'ready') {
    try {
        if (!audioContext) {
            audioContext = new (window.AudioContext || window.webkitAudioContext)();
        }
        
        if (audioContext.state === 'suspended') {
            audioContext.resume();
        }
        
        const oscillator = audioContext.createOscillator();
        const gainNode = audioContext.createGain();
        
        if (type === 'ready') {
            // Happy sound for ready
            oscillator.frequency.value = 800;
            gainNode.gain.value = 0.3;
            
            oscillator.connect(gainNode);
            gainNode.connect(audioContext.destination);
            
            oscillator.start();
            oscillator.stop(audioContext.currentTime + 0.2);
            
            // Second beep
            setTimeout(() => {
                const osc2 = audioContext.createOscillator();
                const gain2 = audioContext.createGain();
                osc2.frequency.value = 1000;
                gain2.gain.value = 0.3;
                osc2.connect(gain2);
                gain2.connect(audioContext.destination);
                osc2.start();
                osc2.stop(audioContext.currentTime + 0.15);
            }, 250);
        } else if (type === 'preparing') {
            // Simple beep for preparing
            oscillator.frequency.value = 600;
            gainNode.gain.value = 0.2;
            oscillator.connect(gainNode);
            gainNode.connect(audioContext.destination);
            oscillator.start();
            oscillator.stop(audioContext.currentTime + 0.1);
        } else if (type === 'completed') {
            // Two quick beeps for completed
            oscillator.frequency.value = 700;
            gainNode.gain.value = 0.25;
            oscillator.connect(gainNode);
            gainNode.connect(audioContext.destination);
            oscillator.start();
            oscillator.stop(audioContext.currentTime + 0.1);
            
            setTimeout(() => {
                const osc2 = audioContext.createOscillator();
                const gain2 = audioContext.createGain();
                osc2.frequency.value = 700;
                gain2.gain.value = 0.25;
                osc2.connect(gain2);
                gain2.connect(audioContext.destination);
                osc2.start();
                osc2.stop(audioContext.currentTime + 0.1);
            }, 150);
        }
    } catch (error) {
        console.log('Audio error:', error);
    }
}

// Load cart from localStorage
function loadCartFromStorage() {
    const savedCart = localStorage.getItem('cafedash_cart');
    if (savedCart) {
        cart = JSON.parse(savedCart);
    }
}

// Save cart to localStorage
function saveCartToStorage() {
    localStorage.setItem('cafedash_cart', JSON.stringify(cart));
}

// Set Order Type
function setOrderType(type) {
    currentOrderType = type;
    
    document.querySelectorAll('.order-type-btn').forEach(btn => {
        btn.classList.remove('active');
        if ((type === 'dinein' && btn.dataset.type === 'dinein') ||
            (type === 'takeaway' && btn.dataset.type === 'takeaway')) {
            btn.classList.add('active');
        }
    });
    
    if (type === 'dinein') {
        tableSelection.style.display = 'flex';
    } else {
        tableSelection.style.display = 'none';
    }
    
    showToast(`Order type set to ${type === 'dinein' ? 'Dine In' : 'Take Away'}`, 'info');
}

// Select Table
function selectTable(table) {
    currentTable = table;
    document.querySelectorAll('.table-btn').forEach(btn => {
        btn.classList.remove('selected');
        if (btn.dataset.table === table) {
            btn.classList.add('selected');
        }
    });
    showToast(`Table T${table} selected`, 'info');
}

// Filter by Category
function filterByCategory(category) {
    categoryTabs.forEach(tab => {
        tab.classList.remove('active');
        if (tab.dataset.category === category) {
            tab.classList.add('active');
        }
    });
    
    const items = document.querySelectorAll('.menu-item-card');
    let visibleCount = 0;
    
    items.forEach(item => {
        if (category === 'all' || item.dataset.category === category) {
            item.style.display = 'block';
            visibleCount++;
        } else {
            item.style.display = 'none';
        }
    });
    
    const categoryNames = {
        all: 'All Items',
        pizza: 'Pizza',
        burger: 'Burgers',
        rice: 'Rice Dishes',
        snacks: 'Snacks',
        drinks: 'Drinks'
    };
    
    categoryTitle.textContent = categoryNames[category] || 'Menu Items';
    itemCount.textContent = `${visibleCount} Items`;
}

// Open Customization Panel
function openCustomization(itemId) {
    const item = menuItems.find(i => i.id == itemId);
    if (!item) return;
    
    currentItem = item;
    currentCustomizations = {
        id: item.id,
        name: item.name,
        price: parseFloat(item.price),
        quantity: 1,
        options: {}
    };
    
    customizationTitle.textContent = `Customize ${item.name}`;
    
    const options = typeof item.customization_options === 'string' 
        ? JSON.parse(item.customization_options) 
        : item.customization_options;
    
    let html = `
        <div class="mb-4">
            ${item.image ? `<img src="${item.image}" alt="${item.name}" class="w-full h-40 object-cover rounded-lg mb-3">` : ''}
            <p class="text-[#6b5a48] text-sm mb-2">${item.description || ''}</p>
            <p class="text-[#b48c5c] font-bold text-xl">$${parseFloat(item.price).toFixed(2)}</p>
        </div>
        
        <div class="mb-4">
            <label class="block font-semibold text-[#3e2c1b] mb-2">Quantity</label>
            <div class="quantity-selector inline-flex">
                <button class="quantity-btn" onclick="updateCustomizationQuantity(-1)">−</button>
                <span class="quantity-input" id="customizationQty">1</span>
                <button class="quantity-btn" onclick="updateCustomizationQuantity(1)">+</button>
            </div>
        </div>
    `;
    
    if (options) {
        for (const [key, values] of Object.entries(options)) {
            if (Array.isArray(values)) {
                html += `
                    <div class="mb-4">
                        <label class="block font-semibold text-[#3e2c1b] mb-2">${key.charAt(0).toUpperCase() + key.slice(1)}</label>
                        <div class="flex flex-wrap gap-2">
                            ${values.map(opt => `
                                <button class="option-btn px-3 py-1 border-2 border-[#e0d6cc] rounded-full text-sm" onclick="selectOption('${key}', '${opt}')">${opt}</button>
                            `).join('')}
                        </div>
                    </div>
                `;
            }
        }
    }
    
    html += `
        <div class="mb-4">
            <label class="block font-semibold text-[#3e2c1b] mb-2">Special Instructions</label>
            <textarea id="specialInstructions" class="w-full px-3 py-2 border border-[#e0d6cc] rounded-lg focus:outline-none focus:ring-2 focus:ring-[#b48c5c]" rows="2" placeholder="Any special requests?"></textarea>
        </div>
    `;
    
    customizationContent.innerHTML = html;
    
    customizationPanel.classList.add('open');
    customizationOverlay.classList.add('show');
}

// Update Customization Quantity
function updateCustomizationQuantity(change) {
    const qtyEl = document.getElementById('customizationQty');
    let qty = parseInt(qtyEl.textContent) + change;
    if (qty < 1) qty = 1;
    if (currentItem && qty > currentItem.stock) {
        showToast(`Only ${currentItem.stock} available!`, 'error');
        return;
    }
    qtyEl.textContent = qty;
    currentCustomizations.quantity = qty;
}

// Select Option
function selectOption(type, value) {
    const btn = event.target;
    const siblings = document.querySelectorAll(`[onclick*="selectOption('${type}"]`);
    siblings.forEach(b => b.classList.remove('selected'));
    btn.classList.add('selected');
    
    if (!currentCustomizations.options) {
        currentCustomizations.options = {};
    }
    currentCustomizations.options[type] = value;
}

// Add to Cart
function addToCart() {
    if (!currentCustomizations) return;
    
    const specialInstructions = document.getElementById('specialInstructions')?.value || '';
    
    const cartItem = {
        id: currentItem.id,
        name: currentItem.name,
        basePrice: currentItem.price,
        price: currentItem.price,
        quantity: currentCustomizations.quantity,
        options: currentCustomizations.options,
        instructions: specialInstructions,
        uniqueId: Date.now() + Math.random()
    };
    
    cart.push(cartItem);
    updateCartDisplay();
    saveCartToStorage();
    
    showToast(`${currentItem.name} added to cart!`);
    closeCustomization();
}

// Remove from Cart
function removeFromCart(uniqueId) {
    const item = cart.find(i => i.uniqueId === uniqueId);
    cart = cart.filter(i => i.uniqueId !== uniqueId);
    updateCartDisplay();
    saveCartToStorage();
    showToast(`${item.name} removed from cart`, 'info');
}

// Update Cart Item Quantity
function updateCartItemQuantity(uniqueId, change) {
    const item = cart.find(i => i.uniqueId === uniqueId);
    if (!item) return;
    
    const newQty = item.quantity + change;
    if (newQty < 1) {
        removeFromCart(uniqueId);
        return;
    }
    
    const menuItem = menuItems.find(m => m.id == item.id);
    if (menuItem && newQty > menuItem.stock) {
        showToast(`Only ${menuItem.stock} available!`, 'error');
        return;
    }
    
    item.quantity = newQty;
    updateCartDisplay();
    saveCartToStorage();
}

// Clear Cart
function clearCart() {
    if (cart.length === 0) return;
    
    if (confirm('Are you sure you want to clear your cart?')) {
        cart = [];
        updateCartDisplay();
        saveCartToStorage();
        showToast('Cart cleared', 'info');
    }
}

// Update Cart Display
function updateCartDisplay() {
    const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
    cartCount.textContent = totalItems;

    if (cart.length === 0) {
        cartItems.innerHTML = '<div class="text-center py-8 text-[#a7927c]"><i class="fas fa-shopping-bag text-4xl mb-3 opacity-50"></i><p>Your cart is empty</p><p class="text-sm">Click on items to customize and add</p></div>';
    } else {
        cartItems.innerHTML = cart.map(item => `
            <div class="cart-item pb-3">
                <div class="flex justify-between mb-1">
                    <div>
                        <span class="font-semibold text-[#3e2c1b]">${item.name}</span>
                        ${item.instructions ? `<p class="text-xs text-[#b48c5c]">Note: ${item.instructions}</p>` : ''}
                    </div>
                    <span class="font-bold text-[#3e2c1b]">$${(item.price * item.quantity).toFixed(2)}</span>
                </div>
                <div class="flex justify-between items-center">
                    <div class="flex items-center gap-2">
                        <button class="text-[#b48c5c] hover:text-[#3e2c1b] text-xs" onclick="updateCartItemQuantity(${item.uniqueId}, -1)">
                            <i class="fas fa-minus-circle"></i>
                        </button>
                        <span class="text-sm">${item.quantity}</span>
                        <button class="text-[#b48c5c] hover:text-[#3e2c1b] text-xs" onclick="updateCartItemQuantity(${item.uniqueId}, 1)">
                            <i class="fas fa-plus-circle"></i>
                        </button>
                    </div>
                    <button class="text-red-500 hover:text-red-700 text-xs" onclick="removeFromCart(${item.uniqueId})">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>
        `).join('');
    }

    const subtotal = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    const tax = subtotal * 0.10;
    const total = subtotal + tax;

    cartSubtotal.textContent = `$${subtotal.toFixed(2)}`;
    taxAmount.textContent = `$${tax.toFixed(2)}`;
    totalAmount.textContent = `$${total.toFixed(2)}`;
}

// Open Payment Modal
function openPaymentModal() {
    if (cart.length === 0) {
        showToast('Your cart is empty!', 'error');
        return;
    }
    
    const subtotal = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    const tax = subtotal * 0.10;
    const total = subtotal + tax;
    
    document.getElementById('paymentSubtotal').textContent = `$${subtotal.toFixed(2)}`;
    document.getElementById('paymentTax').textContent = `$${tax.toFixed(2)}`;
    document.getElementById('paymentTotal').textContent = `$${total.toFixed(2)}`;
    
    const itemsHtml = cart.map(item => `
        <div class="flex justify-between text-sm">
            <span>${item.name} x${item.quantity}</span>
            <span class="font-semibold">$${(item.price * item.quantity).toFixed(2)}</span>
        </div>
    `).join('');
    
    document.getElementById('paymentOrderItems').innerHTML = itemsHtml;
    
    paymentModal.classList.add('show');
}

// Close Payment Modal
function closePaymentModal() {
    paymentModal.classList.remove('show');
}

// Select Payment Method
function selectPaymentMethod(method) {
    selectedPaymentMethod = method;
    
    document.querySelectorAll('.payment-method').forEach(el => {
        el.classList.remove('selected');
    });
    
    event.currentTarget.classList.add('selected');
}

// Process Payment
function processPayment() {
    if (cart.length === 0) {
        showToast('Your cart is empty!', 'error');
        return;
    }

    const customerName = document.getElementById('customerName').value.trim();
    const customerPhone = document.getElementById('customerPhone').value.trim();

    if (!customerName) {
        showToast('Please enter your name', 'error');
        return;
    }

    if (!customerPhone) {
        showToast('Please enter your phone number for order tracking', 'error');
        return;
    }

    // Save customer info
    saveCustomerInfo(customerName, customerPhone);

    const subtotal = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    const tax = subtotal * 0.10;
    const total = subtotal + tax;

    // Create order object
    const order = {
        id: 'ORD-' + orderNumber.textContent,
        orderType: currentOrderType,
        table: currentOrderType === 'dinein' ? currentTable : null,
        customer: {
            name: customerName,
            phone: customerPhone
        },
        items: cart.map(item => ({
            id: item.id,
            name: item.name,
            price: item.price,
            quantity: item.quantity,
            options: item.options,
            instructions: item.instructions
        })),
        subtotal: subtotal,
        tax: tax,
        total: total,
        paymentMethod: selectedPaymentMethod,
        status: 'pending',
        orderDate: new Date().toISOString(),
        timestamp: new Date().getTime()
    };

    // Save last order for invoice
    lastOrder = order;

    // Save to localStorage for dashboard
    let orders = JSON.parse(localStorage.getItem('cafedash_orders')) || [];
    orders.unshift(order);
    localStorage.setItem('cafedash_orders', JSON.stringify(orders));

    // Clear cart
    cart = [];
    updateCartDisplay();
    saveCartToStorage();
    
    // Close payment modal
    closePaymentModal();
    
    // Generate new order number
    generateOrderNumber();
    
    // Show invoice
    showInvoice(order);
    
    // Trigger BOTH events to ensure dashboard updates
    window.dispatchEvent(new Event('storage')); // For other tabs
    window.dispatchEvent(new CustomEvent('ordersUpdated')); // For same tab
    
    // Update current orders count
    updateCurrentOrdersCount();
    
    // Show welcome notification
    showToast(`Welcome ${customerName}! Your order has been placed.`, 'success');
}

// Generate Order Number
function generateOrderNumber() {
    const randomNum = Math.floor(100000 + Math.random() * 900000);
    orderNumber.textContent = randomNum;
}

// Show Invoice
function showInvoice(order) {
    const date = new Date(order.orderDate);
    
    const formattedDate = date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
    const formattedTime = date.toLocaleTimeString('en-US', {
        hour: '2-digit',
        minute: '2-digit'
    });
    
    invoiceContent.innerHTML = `
        <div class="invoice-header">
            <div class="invoice-title">🧾 CAFEDASH</div>
            <p style="color: #b48c5c; font-size: 1.1rem;">Order Receipt</p>
        </div>
        
        <div class="invoice-info">
            <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                <span style="color: #6b5a48;">Order #:</span>
                <span style="font-weight: bold; color: #3e2c1b;">${order.id}</span>
            </div>
            <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                <span style="color: #6b5a48;">Date:</span>
                <span style="font-weight: bold; color: #3e2c1b;">${formattedDate}</span>
            </div>
            <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                <span style="color: #6b5a48;">Time:</span>
                <span style="font-weight: bold; color: #3e2c1b;">${formattedTime}</span>
            </div>
            <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                <span style="color: #6b5a48;">Customer:</span>
                <span style="font-weight: bold; color: #3e2c1b;">${order.customer.name}</span>
            </div>
            <div style="display: flex; justify-content: space-between;">
                <span style="color: #6b5a48;">Phone:</span>
                <span style="font-weight: bold; color: #3e2c1b;">${order.customer.phone}</span>
            </div>
            <div style="display: flex; justify-content: space-between; margin-top: 10px; padding-top: 10px; border-top: 1px dashed #e0d6cc;">
                <span style="color: #6b5a48;">Order Type:</span>
                <span style="font-weight: bold; color: #3e2c1b;">${order.orderType === 'dinein' ? 'Dine In' : 'Take Away'} ${order.table ? '· Table T' + order.table : ''}</span>
            </div>
        </div>
        
        <table class="invoice-items">
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Qty</th>
                    <th>Price</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                ${order.items.map(item => `
                    <tr>
                        <td>
                            <span style="font-weight: 500; color: #3e2c1b;">${item.name}</span>
                            ${item.instructions ? `<br><small style="color: #b48c5c;">Note: ${item.instructions}</small>` : ''}
                        </td>
                        <td style="text-align: center;">${item.quantity}</td>
                        <td>$${item.price.toFixed(2)}</td>
                        <td style="font-weight: 500;">$${(item.price * item.quantity).toFixed(2)}</td>
                    </tr>
                `).join('')}
            </tbody>
        </table>
        
        <div class="invoice-total">
            <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                <span style="color: #6b5a48;">Subtotal:</span>
                <span style="font-weight: 500;">$${order.subtotal.toFixed(2)}</span>
            </div>
            <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                <span style="color: #6b5a48;">Tax (10%):</span>
                <span style="font-weight: 500;">$${order.tax.toFixed(2)}</span>
            </div>
            <div style="display: flex; justify-content: space-between; font-size: 1.2rem; font-weight: bold; color: #3e2c1b; margin-top: 8px; padding-top: 8px; border-top: 2px solid #e0d6cc;">
                <span>TOTAL:</span>
                <span>$${order.total.toFixed(2)}</span>
            </div>
            <div style="margin-top: 10px; text-align: right; color: #b48c5c;">
                Payment: ${order.paymentMethod.toUpperCase()}
            </div>
        </div>
        
        <div class="invoice-footer">
            <p style="margin-bottom: 5px;">Thank you for dining with us!</p>
            <p style="font-size: 0.8rem;">Please come again</p>
            <p style="font-size: 0.7rem; margin-top: 10px;">This is your official receipt</p>
        </div>
    `;
    
    invoiceModal.classList.add('show');
}

// Close Invoice Modal
function closeInvoiceModal() {
    invoiceModal.classList.remove('show');
}

// Print Invoice
function printInvoice() {
    if (!lastOrder) return;
    
    const printWindow = window.open('', '_blank');
    const date = new Date(lastOrder.orderDate);
    const formattedDate = date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
    const formattedTime = date.toLocaleTimeString('en-US', {
        hour: '2-digit',
        minute: '2-digit'
    });
    
    printWindow.document.write(`
        <html>
            <head>
                <title>Receipt #${lastOrder.id}</title>
                <style>
                    body {
                        font-family: 'Courier New', monospace;
                        padding: 40px;
                        max-width: 400px;
                        margin: 0 auto;
                        background: white;
                    }
                    .receipt {
                        border: 2px dashed #3e2c1b;
                        padding: 30px;
                        background: white;
                    }
                    h1 {
                        text-align: center;
                        color: #3e2c1b;
                        font-size: 28px;
                        margin-bottom: 5px;
                    }
                    .subtitle {
                        text-align: center;
                        color: #b48c5c;
                        margin-bottom: 30px;
                        font-size: 14px;
                    }
                    .info {
                        margin-bottom: 20px;
                        padding-bottom: 20px;
                        border-bottom: 1px dashed #e0d6cc;
                    }
                    .info-row {
                        display: flex;
                        justify-content: space-between;
                        margin-bottom: 5px;
                        font-size: 14px;
                    }
                    table {
                        width: 100%;
                        border-collapse: collapse;
                        margin-bottom: 20px;
                    }
                    th {
                        text-align: left;
                        padding: 10px 5px;
                        border-bottom: 2px solid #3e2c1b;
                        color: #3e2c1b;
                        font-size: 12px;
                    }
                    td {
                        padding: 8px 5px;
                        border-bottom: 1px dashed #e0d6cc;
                        font-size: 12px;
                    }
                    .total {
                        margin-top: 20px;
                        padding-top: 20px;
                        border-top: 2px solid #3e2c1b;
                    }
                    .total-row {
                        display: flex;
                        justify-content: space-between;
                        margin-bottom: 5px;
                        font-size: 14px;
                    }
                    .grand-total {
                        font-size: 18px;
                        font-weight: bold;
                        color: #3e2c1b;
                        margin-top: 10px;
                        padding-top: 10px;
                        border-top: 2px dashed #e0d6cc;
                    }
                    .footer {
                        text-align: center;
                        margin-top: 30px;
                        padding-top: 20px;
                        border-top: 1px dashed #e0d6cc;
                        color: #6b5a48;
                        font-size: 12px;
                    }
                    .thank-you {
                        text-align: center;
                        margin-top: 20px;
                        font-size: 14px;
                        font-weight: bold;
                        color: #3e2c1b;
                    }
                </style>
            </head>
            <body>
                <div class="receipt">
                    <h1>🧾 CAFEDASH</h1>
                    <div class="subtitle">Official Receipt</div>
                    
                    <div class="info">
                        <div class="info-row">
                            <span>Order #:</span>
                            <span style="font-weight: bold;">${lastOrder.id}</span>
                        </div>
                        <div class="info-row">
                            <span>Date:</span>
                            <span>${formattedDate}</span>
                        </div>
                        <div class="info-row">
                            <span>Time:</span>
                            <span>${formattedTime}</span>
                        </div>
                        <div class="info-row">
                            <span>Customer:</span>
                            <span style="font-weight: bold;">${lastOrder.customer.name}</span>
                        </div>
                        <div class="info-row">
                            <span>Phone:</span>
                            <span>${lastOrder.customer.phone}</span>
                        </div>
                        <div class="info-row" style="margin-top: 10px;">
                            <span>Type:</span>
                            <span>${lastOrder.orderType === 'dinein' ? 'Dine In' : 'Take Away'} ${lastOrder.table ? '· Table T' + lastOrder.table : ''}</span>
                        </div>
                    </div>
                    
                    <table>
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Qty</th>
                                <th>Price</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${lastOrder.items.map(item => `
                                <tr>
                                    <td>
                                        ${item.name}
                                        ${item.instructions ? `<br><small style="color: #b48c5c;">Note: ${item.instructions}</small>` : ''}
                                    </td>
                                    <td style="text-align: center;">${item.quantity}</td>
                                    <td>$${item.price.toFixed(2)}</td>
                                    <td>$${(item.price * item.quantity).toFixed(2)}</td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                    
                    <div class="total">
                        <div class="total-row">
                            <span>Subtotal:</span>
                            <span>$${lastOrder.subtotal.toFixed(2)}</span>
                        </div>
                        <div class="total-row">
                            <span>Tax (10%):</span>
                            <span>$${lastOrder.tax.toFixed(2)}</span>
                        </div>
                        <div class="grand-total total-row">
                            <span>TOTAL:</span>
                            <span>$${lastOrder.total.toFixed(2)}</span>
                        </div>
                        <div style="text-align: right; margin-top: 10px; color: #b48c5c;">
                            Payment: ${lastOrder.paymentMethod.toUpperCase()}
                        </div>
                    </div>
                    
                    <div class="thank-you">Thank you for dining with us, ${lastOrder.customer.name}!</div>
                    <div class="footer">
                        <p>This is your official receipt</p>
                        <p style="margin-top: 5px;">Please come again</p>
                    </div>
                </div>
            </body>
        </html>
    `);
    printWindow.document.close();
    printWindow.print();
}

// Download Invoice as PDF
function downloadInvoice() {
    if (!lastOrder) return;
    printInvoice();
}

// Open Order History
function openOrderHistory() {
    historyModal.classList.add('show');
    const savedPhone = document.getElementById('customerPhone')?.value;
    if (savedPhone) {
        document.getElementById('historyPhone').value = savedPhone;
        loadOrderHistory();
    }
}

// Close History Modal
function closeHistoryModal() {
    historyModal.classList.remove('show');
}

// Load Order History
function loadOrderHistory() {
    const phone = historyPhone.value.trim();
    
    if (!phone) {
        showToast('Please enter your phone number', 'error');
        return;
    }

    // Get orders from localStorage
    const allOrders = JSON.parse(localStorage.getItem('cafedash_orders')) || [];
    
    // Filter orders by phone number
    const customerOrders = allOrders.filter(order => 
        order.customer.phone === phone
    ).sort((a, b) => new Date(b.orderDate) - new Date(a.orderDate));

    if (customerOrders.length === 0) {
        orderHistoryList.innerHTML = `
            <div class="text-center py-8 text-[#a7927c]">
                <i class="fas fa-history text-4xl mb-3 opacity-50"></i>
                <p>No orders found for this phone number</p>
            </div>
        `;
        return;
    }

    orderHistoryList.innerHTML = customerOrders.map(order => {
        const date = new Date(order.orderDate);
        const formattedDate = date.toLocaleDateString('en-US', {
            year: 'numeric',
            month: 'short',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });

        // Status emoji mapping
        const statusEmoji = {
            'pending': '🟡',
            'preparing': '🔵',
            'ready': '🟢',
            'completed': '✅',
            'cancelled': '❌'
        };

        // Get status message with customer name
        const statusMessages = {
            'preparing': `${order.customer.name}, your order is being prepared`,
            'ready': `${order.customer.name}, your order is ready for pickup! 🎉`,
            'completed': `${order.customer.name}, your order has been completed`,
            'cancelled': `${order.customer.name}, your order has been cancelled`
        };

        return `
            <div class="history-card" id="order-${order.id}">
                <div class="flex justify-between items-start mb-3">
                    <div>
                        <span class="text-xs text-[#b48c5c] font-semibold">${order.id}</span>
                        <p class="text-sm text-[#6b5a48]">${formattedDate}</p>
                        ${statusMessages[order.status] ? 
                            `<p class="text-xs mt-1 font-medium ${
                                order.status === 'ready' ? 'text-green-600' : 
                                order.status === 'preparing' ? 'text-blue-600' : 
                                order.status === 'cancelled' ? 'text-red-600' : 'text-gray-600'
                            }">${statusMessages[order.status]}</p>` : ''
                        }
                    </div>
                    <span class="history-status status-${order.status}" id="status-${order.id}">
                        ${statusEmoji[order.status] || '⚪'} ${order.status}
                    </span>
                </div>
                
                <div class="space-y-2 mb-3">
                    ${order.items.map(item => `
                        <div class="flex justify-between text-sm">
                            <span class="text-[#6b5a48]">${item.name} x${item.quantity}</span>
                            <span class="font-semibold text-[#3e2c1b]">$${(item.price * item.quantity).toFixed(2)}</span>
                        </div>
                    `).join('')}
                </div>
                
                <div class="border-t border-[#f0e9e0] pt-3">
                    <div class="flex justify-between items-center">
                        <div>
                            <span class="text-xs text-[#6b5a48]">Total</span>
                            <p class="font-bold text-[#3e2c1b]">$${order.total.toFixed(2)}</p>
                        </div>
                        <div class="text-right">
                            <span class="text-xs text-[#6b5a48]">Payment</span>
                            <p class="text-sm font-semibold text-[#3e2c1b]">${order.paymentMethod}</p>
                        </div>
                    </div>
                </div>
                
                ${order.status === 'ready' ? `
                    <div class="mt-3 bg-green-50 border border-green-200 rounded-lg p-3 flex items-center gap-2">
                        <i class="fas fa-check-circle text-green-600"></i>
                        <span class="text-sm text-green-700 font-medium">${order.customer.name}, your order is ready for pickup!</span>
                    </div>
                ` : ''}
                
                ${order.status === 'preparing' ? `
                    <div class="mt-3 bg-blue-50 border border-blue-200 rounded-lg p-3 flex items-center gap-2">
                        <i class="fas fa-clock text-blue-600"></i>
                        <span class="text-sm text-blue-700 font-medium">${order.customer.name}, your order is being prepared</span>
                    </div>
                ` : ''}
            </div>
        `;
    }).join('');
}

// Start checking for status updates
function startStatusCheck() {
    // Check every 2 seconds for status changes
    setInterval(() => {
        const phone = document.getElementById('customerPhone')?.value;
        if (phone) {
            checkOrderStatus(phone);
        }
    }, 2000);
}

// Check order status updates
function checkOrderStatus(phone) {
    const orders = JSON.parse(localStorage.getItem('cafedash_orders')) || [];
    const customerOrders = orders.filter(order => order.customer.phone === phone);
    const lastStatuses = JSON.parse(sessionStorage.getItem('lastOrderStatuses') || '{}');
    
    let hasChanges = false;
    
    customerOrders.forEach(order => {
        const lastStatus = lastStatuses[order.id];
        const customerName = order.customer.name;
        
        if (lastStatus && lastStatus !== order.status) {
            hasChanges = true;
            
            // Status has changed
            updateOrderStatusInUI(order.id, order.status);
            
            // Special notifications for different statuses with customer name
            if (order.status === 'ready') {
                // Order is ready for pickup
                showToast(`🎉 ${customerName}, your order ${order.id} is ready for pickup!`, 'success');
                playNotificationSound('ready');
                
                // Browser notification with customer name
                if ('Notification' in window && Notification.permission === 'granted') {
                    new Notification('🎉 Order Ready!', {
                        body: `${customerName}, your order ${order.id} is ready for pickup!`,
                        icon: '/favicon.ico',
                        requireInteraction: true,
                        tag: `order-${order.id}`
                    });
                }
                
                // Highlight the order card
                highlightOrderCard(order.id);
                
            } else if (order.status === 'preparing') {
                showToast(`🔵 ${customerName}, your order ${order.id} is now being prepared`, 'info');
                playNotificationSound('preparing');
                
                // Browser notification for preparing
                if ('Notification' in window && Notification.permission === 'granted') {
                    new Notification('Order Update', {
                        body: `${customerName}, your order ${order.id} is now being prepared`,
                        icon: '/favicon.ico',
                        tag: `order-${order.id}`
                    });
                }
                
            } else if (order.status === 'completed') {
                showToast(`✅ ${customerName}, your order ${order.id} has been completed`, 'success');
                playNotificationSound('completed');
                
            } else if (order.status === 'cancelled') {
                showToast(`❌ ${customerName}, your order ${order.id} has been cancelled`, 'error');
                playNotificationSound('cancelled');
                
                // Browser notification for cancellation
                if ('Notification' in window && Notification.permission === 'granted') {
                    new Notification('Order Cancelled', {
                        body: `${customerName}, your order ${order.id} has been cancelled`,
                        icon: '/favicon.ico',
                        tag: `order-${order.id}`
                    });
                }
            }
        }
        
        // Update last status
        lastStatuses[order.id] = order.status;
    });
    
    if (hasChanges) {
        // Refresh order history display
        loadOrderHistory();
    }
    
    sessionStorage.setItem('lastOrderStatuses', JSON.stringify(lastStatuses));
}

// Highlight order card when status changes
function highlightOrderCard(orderId) {
    const orderCard = document.getElementById(`order-${orderId}`);
    if (orderCard) {
        orderCard.style.transition = 'all 0.3s ease';
        orderCard.style.backgroundColor = '#f0fdf4';
        orderCard.style.borderColor = '#22c55e';
        orderCard.style.boxShadow = '0 10px 25px -5px rgba(34, 197, 94, 0.3)';
        
        setTimeout(() => {
            orderCard.style.backgroundColor = '';
            orderCard.style.borderColor = '';
            orderCard.style.boxShadow = '';
        }, 3000);
    }
}

// Update order status in UI
function updateOrderStatusInUI(orderId, newStatus) {
    const statusElement = document.getElementById(`status-${orderId}`);
    if (statusElement) {
        const statusEmoji = {
            'pending': '🟡',
            'preparing': '🔵',
            'ready': '🟢',
            'completed': '✅',
            'cancelled': '❌'
        };
        
        // Remove old status class
        statusElement.classList.remove('status-pending', 'status-preparing', 'status-ready', 'status-completed', 'status-cancelled');
        // Add new status class
        statusElement.classList.add(`status-${newStatus}`);
        // Update text
        statusElement.innerHTML = `${statusEmoji[newStatus] || '⚪'} ${newStatus}`;
        
        // Add animation
        statusElement.style.animation = 'pulse 0.5s ease';
        setTimeout(() => {
            statusElement.style.animation = '';
        }, 500);
    }
}

// Update Current Orders Count
function updateCurrentOrdersCount() {
    const orders = JSON.parse(localStorage.getItem('cafedash_orders')) || [];
    const pendingOrders = orders.filter(o => o.status === 'pending' || o.status === 'preparing').length;
    document.getElementById('currentOrdersCount').textContent = pendingOrders;
}

// Close Customization
function closeCustomization() {
    customizationPanel.classList.remove('open');
    customizationOverlay.classList.remove('show');
}

// Show Toast Notification
function showToast(message, type = 'success') {
    toast.textContent = message;
    toast.className = `toast-notification ${type}`;
    toast.classList.add('show');
    
    setTimeout(() => {
        toast.classList.remove('show');
    }, 3000);
}

// Toggle Cart (mobile)
function toggleCart() {
    document.getElementById('cartSidebar').scrollIntoView({ behavior: 'smooth' });
}

// Request notification permission on load
if ('Notification' in window) {
    Notification.requestPermission();
}

// Listen for storage events (when order status changes)
window.addEventListener('storage', (e) => {
    if (e.key === 'cafedash_orders') {
        const phone = document.getElementById('customerPhone')?.value;
        if (phone) {
            checkOrderStatus(phone);
        }
        updateCurrentOrdersCount();
    }
});

// Expose functions to global scope
window.setOrderType = setOrderType;
window.selectTable = selectTable;
window.filterByCategory = filterByCategory;
window.openCustomization = openCustomization;
window.updateCustomizationQuantity = updateCustomizationQuantity;
window.selectOption = selectOption;
window.addToCart = addToCart;
window.removeFromCart = removeFromCart;
window.updateCartItemQuantity = updateCartItemQuantity;
window.clearCart = clearCart;
window.closeCustomization = closeCustomization;
window.openPaymentModal = openPaymentModal;
window.closePaymentModal = closePaymentModal;
window.selectPaymentMethod = selectPaymentMethod;
window.processPayment = processPayment;
window.toggleCart = toggleCart;
window.closeInvoiceModal = closeInvoiceModal;
window.printInvoice = printInvoice;
window.downloadInvoice = downloadInvoice;
window.openOrderHistory = openOrderHistory;
window.closeHistoryModal = closeHistoryModal;
window.loadOrderHistory = loadOrderHistory;
