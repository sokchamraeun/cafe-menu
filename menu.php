<?php
$page_title = 'Customer Menu';
require_once 'config/database.php';

$db = (new Database())->getConnection();

// Get all menu items with categories
$query = "SELECT mi.*, c.name as category_name 
          FROM menu_items mi 
          LEFT JOIN categories c ON mi.category_id = c.id 
          WHERE mi.is_available = 1 
          ORDER BY c.sort_order, mi.name";
$stmt = $db->prepare($query);
$stmt->execute();
$menu_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get categories
$query = "SELECT * FROM categories WHERE is_active = 1 ORDER BY sort_order";
$stmt = $db->prepare($query);
$stmt->execute();
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get customer phone from session or cookie
$customer_phone = $_COOKIE['customer_phone'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CafeDash · Customer Menu & Ordering</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="css/style.css">
    <style>
        /* Additional styles specific to menu page */
        .category-tab { transition: all 0.3s ease; white-space: nowrap; }
        .category-tab.active { background: #3e2c1b; color: white; border-color: #3e2c1b; }
        
        .menu-item-card { transition: all 0.3s ease; border: 1px solid #f0e9e0; }
        .menu-item-card:hover { transform: translateY(-2px); box-shadow: 0 10px 25px -5px rgba(0,0,0,0.1); border-color: #b48c5c; }
        
        .quantity-selector { display: inline-flex; align-items: center; border: 1px solid #e0d6cc; border-radius: 30px; overflow: hidden; background: white; }
        .quantity-btn { width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; background: white; border: none; color: #3e2c1b; font-weight: bold; cursor: pointer; transition: all 0.2s; }
        .quantity-btn:hover:not(:disabled) { background: #3e2c1b; color: white; }
        .quantity-input { width: 40px; text-align: center; border: none; border-left: 1px solid #e0d6cc; border-right: 1px solid #e0d6cc; padding: 4px 0; font-weight: 600; color: #3e2c1b; }
        
        .customization-panel { position: fixed; top: 0; right: -400px; width: 380px; height: 100vh; background: white; box-shadow: -5px 0 20px rgba(0,0,0,0.1); transition: right 0.3s ease; z-index: 1000; padding: 20px; overflow-y: auto; }
        .customization-panel.open { right: 0; }
        .customization-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 999; display: none; }
        .customization-overlay.show { display: block; }
        
        .table-btn { transition: all 0.2s ease; }
        .table-btn.selected { background: #3e2c1b; color: white; border-color: #3e2c1b; }
        
        .order-type-btn { transition: all 0.2s ease; }
        .order-type-btn.active { background: #3e2c1b; color: white; }
        
        .cart-item { transition: all 0.3s ease; border-bottom: 1px solid #f0e9e0; animation: slideIn 0.3s ease; }
        
        @keyframes slideIn { from { opacity: 0; transform: translateX(20px); } to { opacity: 1; transform: translateX(0); } }
        
        .stock-badge { position: absolute; top: 10px; right: 10px; background: rgba(0,0,0,0.7); color: white; padding: 4px 8px; border-radius: 20px; font-size: 0.7rem; font-weight: 600; }
        
        .toast-notification { position: fixed; bottom: 20px; right: 20px; background: #3e2c1b; color: white; padding: 12px 24px; border-radius: 50px; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1); transform: translateY(100px); opacity: 0; transition: all 0.3s; z-index: 1001; }
        .toast-notification.show { transform: translateY(0); opacity: 1; }
        .toast-notification.success { background: #10b981; }
        .toast-notification.error { background: #ef4444; }
        .toast-notification.info { background: #3b82f6; }
        
        .payment-modal, .invoice-modal, .history-modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 2000; justify-content: center; align-items: center; }
        .payment-modal.show, .invoice-modal.show, .history-modal.show { display: flex; }
        .payment-content, .invoice-content, .history-content { background: white; border-radius: 24px; padding: 30px; max-width: 500px; width: 90%; max-height: 90vh; overflow-y: auto; animation: slideIn 0.3s ease; }
        .history-content { max-width: 600px; }
        
        .payment-method { transition: all 0.2s ease; cursor: pointer; }
        .payment-method.selected { border-color: #3e2c1b; background: #f5efe8; }
        
        .invoice-header { text-align: center; margin-bottom: 20px; padding-bottom: 20px; border-bottom: 2px dashed #e0d6cc; }
        .invoice-title { font-size: 24px; font-weight: bold; color: #3e2c1b; margin-bottom: 5px; }
        .invoice-info { background: #f5efe8; padding: 15px; border-radius: 10px; margin-bottom: 20px; }
        .invoice-items { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .invoice-items th { text-align: left; padding: 10px; background: #f0e9e0; color: #3e2c1b; font-size: 0.9rem; }
        .invoice-items td { padding: 10px; border-bottom: 1px solid #f0e9e0; }
        .invoice-total { background: #f5efe8; padding: 15px; border-radius: 10px; margin-top: 20px; }
        .invoice-footer { text-align: center; margin-top: 20px; padding-top: 20px; border-top: 2px dashed #e0d6cc; color: #6b5a48; font-size: 0.9rem; }
        
        .history-card { background: #faf8f5; border-radius: 12px; padding: 16px; margin-bottom: 16px; border: 1px solid #f0e9e0; transition: all 0.3s ease; }
        .history-card:hover { transform: translateY(-2px); box-shadow: 0 10px 25px -5px rgba(0,0,0,0.1); border-color: #b48c5c; }
        .history-status { display: inline-block; padding: 4px 12px; border-radius: 30px; font-size: 0.75rem; font-weight: 600; }
        .status-pending { background: #f59e0b; color: white; }
        .status-preparing { background: #3b82f6; color: white; }
        .status-ready { background: #8b5cf6; color: white; }
        .status-completed { background: #10b981; color: white; }
        .status-cancelled { background: #ef4444; color: white; }
    </style>
</head>
<body class="bg-[#f8f7f4]">
    <!-- Header -->
    <header class="bg-white shadow-sm sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3 cursor-pointer" onclick="window.location.href='menu.php'">
                    <i class="fas fa-utensils text-3xl text-[#b48c5c]"></i>
                    <span class="text-2xl font-bold text-[#3e2c1b]">CafeDash</span>
                </div>
                
                <!-- Order History Button -->
                <div class="flex items-center gap-4">
                    <button onclick="openOrderHistory()" class="hidden md:flex items-center gap-2 bg-[#f5efe8] px-4 py-2 rounded-full hover:bg-[#e0d6cc] transition-all">
                        <i class="fas fa-history text-[#b48c5c]"></i>
                        <span class="text-sm font-semibold text-[#3e2c1b]">My Orders</span>
                    </button>
                    
                    <!-- Current Order Indicator -->
                    <div class="hidden md:flex items-center gap-2 bg-[#f5efe8] px-4 py-2 rounded-full">
                        <i class="fas fa-clock text-[#b48c5c]"></i>
                        <span class="text-sm font-semibold text-[#3e2c1b]">Current Orders</span>
                        <span class="bg-[#3e2c1b] text-white w-6 h-6 rounded-full flex items-center justify-center text-xs" id="currentOrdersCount">0</span>
                    </div>
                    
                    <!-- Cart Button -->
                    <button onclick="toggleCart()" class="relative">
                        <i class="fas fa-shopping-cart text-2xl text-[#3e2c1b]"></i>
                        <span id="cartCount" class="absolute -top-2 -right-2 bg-[#b48c5c] text-white text-xs w-5 h-5 rounded-full flex items-center justify-center">0</span>
                    </button>
                </div>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <!-- Order Type and Table Selection -->
        <div class="bg-white rounded-xl p-4 shadow-md mb-6">
            <div class="flex flex-wrap items-center gap-6">
                <!-- Order Type -->
                <div class="flex items-center gap-3">
                    <span class="text-sm font-semibold text-[#6b5a48]">Order Type:</span>
                    <div class="flex gap-2">
                        <button class="order-type-btn px-4 py-2 rounded-lg border-2 border-[#e0d6cc] font-semibold text-sm active" data-type="dinein" onclick="setOrderType('dinein')">
                            <i class="fas fa-utensils mr-1"></i>Dine In
                        </button>
                        <button class="order-type-btn px-4 py-2 rounded-lg border-2 border-[#e0d6cc] font-semibold text-sm" data-type="takeaway" onclick="setOrderType('takeaway')">
                            <i class="fas fa-shopping-bag mr-1"></i>Take Away
                        </button>
                    </div>
                </div>
                
                <!-- Table Selection (shown only for Dine In) -->
                <div id="tableSelection" class="flex items-center gap-3">
                    <span class="text-sm font-semibold text-[#6b5a48]">Table:</span>
                    <div class="flex gap-2">
                        <?php for ($i = 1; $i <= 8; $i++): ?>
                        <button class="table-btn w-10 h-10 rounded-lg border-2 border-[#e0d6cc] font-semibold <?php echo $i === 1 ? 'selected' : ''; ?>" data-table="<?php echo $i; ?>" onclick="selectTable('<?php echo $i; ?>')">T<?php echo $i; ?></button>
                        <?php endfor; ?>
                    </div>
                </div>
                
                <!-- Order Number -->
                <div class="ml-auto flex items-center gap-2">
                    <span class="text-sm font-semibold text-[#6b5a48]">Order #:</span>
                    <span class="bg-[#f5efe8] px-3 py-1 rounded-full text-sm font-bold text-[#3e2c1b]" id="orderNumber"><?php echo rand(100000, 999999); ?></span>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Left Column - Categories and Menu Items -->
            <div class="lg:col-span-2">
                <!-- Category Tabs -->
                <div class="bg-white rounded-xl p-4 shadow-md mb-6 overflow-x-auto">
                    <div class="flex gap-2 min-w-max">
                        <button class="category-tab px-6 py-2 rounded-full border-2 border-[#e0d6cc] font-semibold text-[#6b5a48] active" data-category="all" onclick="filterByCategory('all')">
                            <i class="fas fa-utensils mr-1"></i>All
                        </button>
                        <?php foreach ($categories as $category): ?>
                        <button class="category-tab px-6 py-2 rounded-full border-2 border-[#e0d6cc] font-semibold text-[#6b5a48]" data-category="<?php echo strtolower($category['name']); ?>" onclick="filterByCategory('<?php echo strtolower($category['name']); ?>')">
                            <i class="fas fa-<?php echo $category['name'] === 'Pizza' ? 'pizza-slice' : ($category['name'] === 'Burger' ? 'hamburger' : ($category['name'] === 'Drinks' ? 'mug-hot' : 'utensils')); ?> mr-1"></i>
                            <?php echo $category['name']; ?>
                        </button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Category Title -->
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-2xl font-bold text-[#3e2c1b]" id="categoryTitle">All Items</h2>
                    <span class="text-sm text-[#b48c5c]" id="itemCount"><?php echo count($menu_items); ?> Items</span>
                </div>

                <!-- Menu Items Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4" id="menuGrid">
                    <?php foreach ($menu_items as $item): 
                        $options = json_decode($item['customization_options'], true);
                    ?>
                    <div class="menu-item-card bg-white rounded-xl p-4 shadow-sm cursor-pointer" data-category="<?php echo strtolower($item['category_name']); ?>" data-id="<?php echo $item['id']; ?>" onclick="openCustomization(<?php echo $item['id']; ?>)">
                        <div class="relative">
                            <?php if ($item['image']): ?>
                            <img src="<?php echo $item['image']; ?>" alt="<?php echo $item['name']; ?>" class="w-full h-32 object-cover rounded-lg mb-3">
                            <?php else: ?>
                            <div class="w-full h-32 bg-[#f5efe8] rounded-lg mb-3 flex items-center justify-center">
                                <i class="fas fa-utensils text-4xl text-[#b48c5c]"></i>
                            </div>
                            <?php endif; ?>
                            <span class="stock-badge"><?php echo $item['stock']; ?> Available</span>
                        </div>
                        <div class="flex justify-between items-start mb-2">
                            <div>
                                <h3 class="font-bold text-[#3e2c1b]"><?php echo $item['name']; ?></h3>
                                <p class="text-xs text-[#6b5a48]"><?php echo $item['description']; ?></p>
                            </div>
                            <span class="text-[#b48c5c] font-bold">$<?php echo number_format($item['price'], 2); ?></span>
                        </div>
                        <div class="flex justify-end">
                            <button class="bg-[#3e2c1b] text-white px-4 py-1 rounded-full text-sm hover:bg-[#5f4a33]" onclick="event.stopPropagation(); openCustomization(<?php echo $item['id']; ?>)">
                                <i class="fas fa-plus mr-1"></i>Customize
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Right Column - Cart -->
            <div class="lg:col-span-1">
                <!-- Cart Sidebar -->
                <div class="bg-white rounded-xl shadow-lg p-6 sticky top-24" id="cartSidebar">
                    <div class="flex items-center justify-between mb-6">
                        <h2 class="text-xl font-bold text-[#3e2c1b]">
                            <i class="fas fa-shopping-cart text-[#b48c5c] mr-2"></i>
                            Your Order
                        </h2>
                        <button onclick="clearCart()" class="text-sm text-red-500 hover:text-red-700">
                            <i class="fas fa-trash mr-1"></i>Clear
                        </button>
                    </div>

                    <!-- Cart Items -->
                    <div class="space-y-4 max-h-96 overflow-y-auto mb-6" id="cartItems">
                        <div class="text-center py-8 text-[#a7927c]">
                            <i class="fas fa-shopping-bag text-4xl mb-3 opacity-50"></i>
                            <p>Your cart is empty</p>
                            <p class="text-sm">Click on items to customize and add</p>
                        </div>
                    </div>

                    <!-- Price Breakdown -->
                    <div class="border-t border-[#f0e9e0] pt-4 space-y-2">
                        <div class="flex justify-between text-sm">
                            <span class="text-[#6b5a48]">Subtotal</span>
                            <span class="font-semibold text-[#3e2c1b]" id="cartSubtotal">$0.00</span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="text-[#6b5a48]">Tax (10%)</span>
                            <span class="font-semibold text-[#3e2c1b]" id="taxAmount">$0.00</span>
                        </div>
                        <div class="flex justify-between font-bold text-lg pt-2 border-t border-[#f0e9e0]">
                            <span class="text-[#3e2c1b]">Total</span>
                            <span class="text-[#3e2c1b]" id="totalAmount">$0.00</span>
                        </div>
                    </div>

                    <!-- Customer Info (Simple) -->
                    <div class="mt-4 space-y-3">
                        <input type="text" id="customerName" placeholder="Your Name" 
                               class="w-full px-4 py-2 rounded-lg border border-[#e0d6cc] focus:outline-none focus:ring-2 focus:ring-[#b48c5c]">
                        <input type="tel" id="customerPhone" placeholder="Phone Number (required for order history)" 
                               value="<?php echo htmlspecialchars($customer_phone); ?>"
                               class="w-full px-4 py-2 rounded-lg border border-[#e0d6cc] focus:outline-none focus:ring-2 focus:ring-[#b48c5c]">
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex gap-3 mt-6">
                        <button onclick="openPaymentModal()" class="flex-1 bg-[#3e2c1b] hover:bg-[#5f4a33] text-white font-bold py-3 px-4 rounded-lg transition-all flex items-center justify-center gap-2">
                            <i class="fas fa-credit-card"></i>
                            Checkout
                        </button>
                    </div>
                    
                    <!-- Mobile Order History Button -->
                    <div class="mt-4 md:hidden">
                        <button onclick="openOrderHistory()" class="w-full bg-[#f5efe8] hover:bg-[#e0d6cc] text-[#3e2c1b] font-bold py-3 px-4 rounded-lg transition-all flex items-center justify-center gap-2">
                            <i class="fas fa-history"></i>
                            View My Orders
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Customization Panel -->
    <div class="customization-overlay" id="customizationOverlay" onclick="closeCustomization()"></div>
    <div class="customization-panel" id="customizationPanel">
        <div class="flex justify-between items-center mb-6">
            <h3 class="text-2xl font-bold text-[#3e2c1b]" id="customizationTitle">Customize Item</h3>
            <button onclick="closeCustomization()" class="text-[#6b5a48] hover:text-[#3e2c1b]">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>

        <div id="customizationContent">
            <!-- Dynamic content will be loaded here -->
        </div>

        <div class="flex gap-3 mt-6">
            <button onclick="addToCart()" class="flex-1 bg-[#3e2c1b] hover:bg-[#5f4a33] text-white font-bold py-3 px-4 rounded-lg transition-all">
                Add to Cart
            </button>
            <button onclick="closeCustomization()" class="flex-1 bg-[#f5efe8] hover:bg-[#e0d6cc] text-[#3e2c1b] font-bold py-3 px-4 rounded-lg transition-all">
                Cancel
            </button>
        </div>
    </div>

    <!-- Payment Modal -->
    <div class="payment-modal" id="paymentModal">
        <div class="payment-content">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-2xl font-bold text-[#3e2c1b]">Payment</h3>
                <button onclick="closePaymentModal()" class="text-[#6b5a48] hover:text-[#3e2c1b]">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>

            <!-- Order Summary -->
            <div class="bg-[#f5efe8] rounded-lg p-4 mb-6">
                <h4 class="font-semibold text-[#3e2c1b] mb-3">Order Summary</h4>
                <div class="space-y-2" id="paymentOrderItems"></div>
                <div class="border-t border-[#e0d6cc] mt-3 pt-3">
                    <div class="flex justify-between text-sm">
                        <span class="text-[#6b5a48]">Subtotal</span>
                        <span class="font-semibold" id="paymentSubtotal">$0.00</span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-[#6b5a48]">Tax (10%)</span>
                        <span class="font-semibold" id="paymentTax">$0.00</span>
                    </div>
                    <div class="flex justify-between font-bold text-lg mt-2">
                        <span class="text-[#3e2c1b]">Total</span>
                        <span class="text-[#3e2c1b]" id="paymentTotal">$0.00</span>
                    </div>
                </div>
            </div>

            <!-- Payment Methods -->
            <h4 class="font-semibold text-[#3e2c1b] mb-3">Select Payment Method</h4>
            <div class="grid grid-cols-2 gap-3 mb-6">
                <div class="payment-method p-4 border-2 border-[#e0d6cc] rounded-lg text-center selected" data-method="cash" onclick="selectPaymentMethod('cash')">
                    <i class="fas fa-money-bill-wave text-2xl text-[#b48c5c] mb-2"></i>
                    <p class="font-semibold text-[#3e2c1b]">Cash</p>
                </div>
                <div class="payment-method p-4 border-2 border-[#e0d6cc] rounded-lg text-center" data-method="card" onclick="selectPaymentMethod('card')">
                    <i class="fas fa-credit-card text-2xl text-[#b48c5c] mb-2"></i>
                    <p class="font-semibold text-[#3e2c1b]">Card</p>
                </div>
                <div class="payment-method p-4 border-2 border-[#e0d6cc] rounded-lg text-center" data-method="paypal" onclick="selectPaymentMethod('paypal')">
                    <i class="fab fa-paypal text-2xl text-[#b48c5c] mb-2"></i>
                    <p class="font-semibold text-[#3e2c1b]">PayPal</p>
                </div>
                <div class="payment-method p-4 border-2 border-[#e0d6cc] rounded-lg text-center" data-method="gpay" onclick="selectPaymentMethod('gpay')">
                    <i class="fab fa-google-pay text-2xl text-[#b48c5c] mb-2"></i>
                    <p class="font-semibold text-[#3e2c1b]">Google Pay</p>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex gap-3">
                <button onclick="processPayment()" class="flex-1 bg-[#3e2c1b] hover:bg-[#5f4a33] text-white font-bold py-3 px-4 rounded-lg transition-all">
                    Pay Now
                </button>
                <button onclick="closePaymentModal()" class="flex-1 bg-[#f5efe8] hover:bg-[#e0d6cc] text-[#3e2c1b] font-bold py-3 px-4 rounded-lg transition-all">
                    Cancel
                </button>
            </div>
        </div>
    </div>

    <!-- Invoice Modal -->
    <div class="invoice-modal" id="invoiceModal">
        <div class="invoice-content">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-2xl font-bold text-[#3e2c1b]">🧾 Order Receipt</h3>
                <button onclick="closeInvoiceModal()" class="text-[#6b5a48] hover:text-[#3e2c1b]">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>

            <!-- Invoice Content -->
            <div id="invoiceContent" class="bg-white rounded-lg p-6 border-2 border-[#f0e9e0]">
                <!-- Will be populated by JavaScript -->
            </div>

            <!-- Action Buttons -->
            <div class="flex gap-3 mt-6">
                <button onclick="printInvoice()" class="flex-1 bg-[#3e2c1b] hover:bg-[#5f4a33] text-white font-bold py-3 px-4 rounded-lg transition-all flex items-center justify-center gap-2">
                    <i class="fas fa-print"></i>
                    Print Receipt
                </button>
                <button onclick="downloadInvoice()" class="flex-1 bg-[#b48c5c] hover:bg-[#9e7a50] text-white font-bold py-3 px-4 rounded-lg transition-all flex items-center justify-center gap-2">
                    <i class="fas fa-download"></i>
                    Download PDF
                </button>
            </div>
            <button onclick="closeInvoiceModal()" class="w-full mt-3 bg-[#f5efe8] hover:bg-[#e0d6cc] text-[#3e2c1b] font-bold py-3 px-4 rounded-lg transition-all">
                Continue Shopping
            </button>
        </div>
    </div>

    <!-- Order History Modal -->
    <div class="history-modal" id="historyModal">
        <div class="history-content">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-2xl font-bold text-[#3e2c1b]">📋 My Order History</h3>
                <button onclick="closeHistoryModal()" class="text-[#6b5a48] hover:text-[#3e2c1b]">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>

            <!-- Phone Verification -->
            <div id="phoneVerification" class="mb-6">
                <p class="text-sm text-[#6b5a48] mb-3">Enter your phone number to view your orders:</p>
                <div class="flex gap-2">
                    <input type="tel" id="historyPhone" placeholder="Phone Number" 
                           value="<?php echo htmlspecialchars($customer_phone); ?>"
                           class="flex-1 px-4 py-2 rounded-lg border border-[#e0d6cc] focus:outline-none focus:ring-2 focus:ring-[#b48c5c]">
                    <button onclick="loadOrderHistory()" class="bg-[#3e2c1b] text-white px-6 py-2 rounded-lg hover:bg-[#5f4a33] transition-all">
                        View
                    </button>
                </div>
            </div>

            <!-- Order History List -->
            <div id="orderHistoryList" class="space-y-4 max-h-96 overflow-y-auto">
                <!-- Will be populated by JavaScript -->
                <div class="text-center py-8 text-[#a7927c]">
                    <i class="fas fa-history text-4xl mb-3 opacity-50"></i>
                    <p>Enter your phone number to view order history</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Toast Notification -->
    <div id="toast" class="toast-notification"></div>

    <script>
        // Pass PHP data to JavaScript
        const menuItems = <?php echo json_encode($menu_items); ?>;
    </script>
    <script src="js/menu.js"></script>
</body>
</html>