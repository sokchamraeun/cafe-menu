<?php
$page_title = 'Dashboard';
require_once 'config/database.php';
require_once 'includes/header.php';
require_once 'includes/sidebar.php';

$db = (new Database())->getConnection();
$stats = getDashboardStats();
$low_stock = getLowStockItems();
$recent_orders = getRecentOrders(10);
?>

<!-- Header -->
<header class="flex items-center justify-between mb-8">
    <h1 class="text-3xl font-bold text-[#3e2c1b]">Dashboard</h1>
    
    <!-- Search Bar -->
    <div class="relative w-80">
        <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-[#b48c5c]"></i>
        <input type="text" id="searchInput" placeholder="Search orders..." 
               class="w-full pl-12 pr-4 py-3 rounded-full border border-[#e0d6cc] focus:outline-none focus:ring-2 focus:ring-[#b48c5c] focus:border-transparent">
    </div>
    
    <!-- User Profile -->
    <a href="user.php" class="w-12 h-12 rounded-full bg-[#3e2c1b] flex items-center justify-center text-white font-bold text-xl hover:bg-[#5f4a33] transition-all cursor-pointer">
        <?php echo strtoupper(substr(getCurrentUserName(), 0, 1)); ?>
    </a>
</header>

<!-- Stats Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <div class="stat-card bg-white rounded-xl p-6 shadow-md hover:shadow-lg transition-all">
        <div class="flex items-center justify-between mb-4">
            <div class="w-12 h-12 rounded-full bg-green-100 flex items-center justify-center">
                <i class="fas fa-dollar-sign text-green-600 text-xl"></i>
            </div>
            <span class="text-green-600 text-sm font-semibold trend-up">+12.5%</span>
        </div>
        <h3 class="text-[#6b5a48] text-sm mb-1">Today's Revenue</h3>
        <p class="text-2xl font-bold text-[#3e2c1b]" id="todayRevenue"><?php echo formatCurrency($stats['today_revenue']); ?></p>
    </div>

    <div class="stat-card bg-white rounded-xl p-6 shadow-md hover:shadow-lg transition-all">
        <div class="flex items-center justify-between mb-4">
            <div class="w-12 h-12 rounded-full bg-blue-100 flex items-center justify-center">
                <i class="fas fa-shopping-bag text-blue-600 text-xl"></i>
            </div>
            <span class="text-blue-600 text-sm font-semibold trend-up">+8.2%</span>
        </div>
        <h3 class="text-[#6b5a48] text-sm mb-1">Today's Orders</h3>
        <p class="text-2xl font-bold text-[#3e2c1b]" id="totalOrders"><?php echo $stats['today_orders']; ?></p>
    </div>

    <div class="stat-card bg-white rounded-xl p-6 shadow-md hover:shadow-lg transition-all">
        <div class="flex items-center justify-between mb-4">
            <div class="w-12 h-12 rounded-full bg-yellow-100 flex items-center justify-center">
                <i class="fas fa-users text-yellow-600 text-xl"></i>
            </div>
            <span class="text-yellow-600 text-sm font-semibold trend-up">+5.3%</span>
        </div>
        <h3 class="text-[#6b5a48] text-sm mb-1">Total Customers</h3>
        <p class="text-2xl font-bold text-[#3e2c1b]" id="totalCustomers"><?php echo $stats['total_customers']; ?></p>
    </div>

    <div class="stat-card bg-white rounded-xl p-6 shadow-md hover:shadow-lg transition-all">
        <div class="flex items-center justify-between mb-4">
            <div class="w-12 h-12 rounded-full bg-purple-100 flex items-center justify-center">
                <i class="fas fa-chart-line text-purple-600 text-xl"></i>
            </div>
            <span class="text-purple-600 text-sm font-semibold trend-up">+2.1%</span>
        </div>
        <h3 class="text-[#6b5a48] text-sm mb-1">Pending Orders</h3>
        <p class="text-2xl font-bold text-[#3e2c1b]" id="pendingOrders"><?php echo $stats['pending_orders']; ?></p>
    </div>
</div>

<!-- Low Stock Alert -->
<?php if (count($low_stock) > 0): ?>
<div class="bg-orange-50 border-l-4 border-orange-500 rounded-lg p-4 mb-8">
    <div class="flex items-center">
        <div class="flex-shrink-0">
            <i class="fas fa-exclamation-triangle text-orange-500 text-xl"></i>
        </div>
        <div class="ml-3">
            <p class="text-sm text-orange-700">
                <span class="font-bold">Low Stock Alert:</span>
                <?php echo count($low_stock); ?> items are running low on stock.
                <a href="inventory.php" class="font-semibold underline hover:text-orange-800">View Inventory</a>
            </p>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Live Customer Orders Section (Today's Orders Only) -->
<div class="bg-white rounded-xl p-6 shadow-md mb-8">
    <div class="flex items-center justify-between mb-6">
        <div class="flex items-center gap-3">
            <h2 class="text-xl font-bold text-[#3e2c1b]">🛍️ Live Customer Orders</h2>
            <span class="bg-red-500 text-white px-3 py-1 rounded-full text-xs font-semibold animate-pulse" id="newOrdersBadge" style="display: none;">NEW</span>
        </div>
        <div class="flex gap-3">
            <select id="orderStatusFilter" class="px-4 py-2 rounded-lg border border-[#e0d6cc] focus:outline-none focus:ring-2 focus:ring-[#b48c5c]">
                <option value="all">All Orders</option>
                <option value="pending">🟡 Pending</option>
                <option value="preparing">🔵 Preparing</option>
                <option value="ready">🟢 Ready</option>
                <option value="completed">✅ Completed</option>
                <option value="cancelled">❌ Cancelled</option>
            </select>
            <button onclick="viewOrderHistory()" class="bg-[#f5efe8] text-[#3e2c1b] px-4 py-2 rounded-lg hover:bg-[#e0d6cc] transition-all flex items-center gap-2">
                <i class="fas fa-history"></i>
                View History
            </button>
            <button onclick="refreshOrders()" class="bg-[#f5efe8] text-[#3e2c1b] px-4 py-2 rounded-lg hover:bg-[#e0d6cc] transition-all flex items-center gap-2">
                <i class="fas fa-sync-alt"></i>
                Refresh
            </button>
            <a href="menu.php" target="_blank" class="bg-[#3e2c1b] text-white px-4 py-2 rounded-lg hover:bg-[#5f4a33] transition-all flex items-center gap-2">
                <i class="fas fa-external-link-alt"></i>
                Open Customer Menu
            </a>
        </div>
    </div>

    <!-- Orders Grid (Today's Orders Only) -->
    <div id="customerOrders" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <!-- Orders will be populated by JavaScript -->
        <div class="col-span-full text-center py-12 text-[#a7927c]">
            <i class="fas fa-calendar-day text-5xl mb-4 opacity-30"></i>
            <p class="text-lg">No orders for today</p>
            <p class="text-sm mt-2">New orders will appear here</p>
        </div>
    </div>
</div>

<!-- Recent Orders Table (For quick reference) -->
<div class="bg-white rounded-xl p-6 shadow-md">
    <div class="flex items-center justify-between mb-6">
        <h2 class="text-xl font-bold text-[#3e2c1b]">Recent Orders</h2>
        <a href="#" onclick="viewOrderHistory()" class="text-[#b48c5c] hover:text-[#3e2c1b] transition-all text-sm font-semibold">View All History</a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead>
                <tr class="text-left text-[#6b5a48] border-b border-[#f0e9e0]">
                    <th class="pb-3 font-semibold">Order ID</th>
                    <th class="pb-3 font-semibold">Customer</th>
                    <th class="pb-3 font-semibold">Items</th>
                    <th class="pb-3 font-semibold">Total</th>
                    <th class="pb-3 font-semibold">Status</th>
                    <th class="pb-3 font-semibold">Date</th>
                    <th class="pb-3 font-semibold">Actions</th>
                </tr>
            </thead>
            <tbody id="recentOrdersTable">
                <!-- This will be populated by JavaScript from localStorage -->
                <tr>
                    <td colspan="7" class="py-8 text-center text-[#a7927c]">
                        <i class="fas fa-spinner fa-spin mr-2"></i>
                        Loading orders...
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Order History Modal -->
<div id="historyModal" class="modal">
    <div class="modal-content max-w-4xl">
        <div class="flex justify-between items-center mb-6">
            <h3 class="text-2xl font-bold text-[#3e2c1b]">📋 Order History</h3>
            <button onclick="closeModal()" class="text-[#6b5a48] hover:text-[#3e2c1b]">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        
        <!-- History Filters -->
        <div class="flex gap-3 mb-6">
            <select id="historyDateFilter" class="px-4 py-2 rounded-lg border border-[#e0d6cc] focus:outline-none focus:ring-2 focus:ring-[#b48c5c]">
                <option value="all">All Time</option>
                <option value="today">Today</option>
                <option value="yesterday">Yesterday</option>
                <option value="week">This Week</option>
                <option value="month">This Month</option>
            </select>
            <select id="historyStatusFilter" class="px-4 py-2 rounded-lg border border-[#e0d6cc] focus:outline-none focus:ring-2 focus:ring-[#b48c5c]">
                <option value="all">All Status</option>
                <option value="pending">🟡 Pending</option>
                <option value="preparing">🔵 Preparing</option>
                <option value="ready">🟢 Ready</option>
                <option value="completed">✅ Completed</option>
                <option value="cancelled">❌ Cancelled</option>
            </select>
            <input type="text" id="historySearch" placeholder="Search by order ID or customer..." 
                   class="flex-1 px-4 py-2 rounded-lg border border-[#e0d6cc] focus:outline-none focus:ring-2 focus:ring-[#b48c5c]">
        </div>
        
        <!-- History Orders Grid -->
        <div id="historyOrdersGrid" class="grid grid-cols-1 md:grid-cols-2 gap-4 max-h-96 overflow-y-auto p-2">
            <!-- History orders will be populated here -->
            <div class="col-span-full text-center py-12 text-[#a7927c]">
                <i class="fas fa-history text-5xl mb-4 opacity-30"></i>
                <p class="text-lg">Select filters to view order history</p>
            </div>
        </div>
    </div>
</div>

<!-- Order Details Modal -->
<div id="orderModal" class="modal">
    <div class="modal-content max-w-2xl">
        <div class="flex justify-between items-center mb-6">
            <h3 class="text-2xl font-bold text-[#3e2c1b]">Order Details</h3>
            <button onclick="closeModal()" class="text-[#6b5a48] hover:text-[#3e2c1b]">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        <div id="orderDetails" class="space-y-4">
            <!-- Order details will be populated here -->
        </div>
    </div>
</div>

<?php
$additional_scripts = '<script src="js/dashboard.js"></script>';
require_once 'includes/footer.php';
?>