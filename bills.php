<?php
$page_title = 'Bills';
require_once 'config/database.php';
require_once 'includes/header.php';
require_once 'includes/sidebar.php';

$db = (new Database())->getConnection();

// Get filter parameters
$status_filter = $_GET['status'] ?? 'all';
$date_filter = $_GET['date'] ?? 'all';
$search = $_GET['search'] ?? '';

// Build query
$query = "SELECT b.*, o.order_number, o.customer_name, o.customer_email 
          FROM bills b 
          LEFT JOIN orders o ON b.order_id = o.id 
          WHERE 1=1";

$params = [];

if ($status_filter !== 'all') {
    $query .= " AND b.payment_status = :status";
    $params['status'] = $status_filter;
}

if (!empty($search)) {
    $query .= " AND (b.bill_number LIKE :search OR o.customer_name LIKE :search)";
    $params['search'] = "%$search%";
}

if ($date_filter === 'today') {
    $query .= " AND DATE(b.created_at) = CURDATE()";
} elseif ($date_filter === 'week') {
    $query .= " AND YEARWEEK(b.created_at) = YEARWEEK(CURDATE())";
} elseif ($date_filter === 'month') {
    $query .= " AND MONTH(b.created_at) = MONTH(CURDATE()) AND YEAR(b.created_at) = YEAR(CURDATE())";
}

$query .= " ORDER BY b.created_at DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$bills = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get summary stats
$stats_query = "SELECT 
                    COUNT(*) as total_bills,
                    COALESCE(SUM(total), 0) as total_revenue,
                    SUM(CASE WHEN payment_status = 'pending' THEN 1 ELSE 0 END) as pending_count,
                    SUM(CASE WHEN DATE(created_at) = CURDATE() THEN 1 ELSE 0 END) as today_count
                FROM bills";
$stmt = $db->prepare($stats_query);
$stmt->execute();
$stats = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<!-- Header -->
<header class="flex items-center justify-between mb-8">
    <h1 class="text-3xl font-bold text-[#3e2c1b]">Bills Management</h1>
    
    <!-- Search Bar -->
    <div class="relative w-80">
        <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-[#b48c5c]"></i>
        <input type="text" id="searchInput" placeholder="Search bills..." 
               value="<?php echo htmlspecialchars($search); ?>"
               class="w-full pl-12 pr-4 py-3 rounded-full border border-[#e0d6cc] focus:outline-none focus:ring-2 focus:ring-[#b48c5c] focus:border-transparent">
    </div>
    
    <!-- User Profile -->
    <a href="user.php" class="w-12 h-12 rounded-full bg-[#3e2c1b] flex items-center justify-center text-white font-bold text-xl hover:bg-[#5f4a33] transition-all cursor-pointer">
        <?php echo strtoupper(substr(getCurrentUserName(), 0, 1)); ?>
    </a>
</header>

<!-- Bills Summary -->
<div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-xl p-4 shadow-md">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-full bg-green-100 flex items-center justify-center">
                <i class="fas fa-dollar-sign text-green-600"></i>
            </div>
            <div>
                <p class="text-sm text-[#6b5a48]">Total Revenue</p>
                <p class="text-2xl font-bold text-[#3e2c1b]"><?php echo formatCurrency($stats['total_revenue']); ?></p>
            </div>
        </div>
    </div>
    <div class="bg-white rounded-xl p-4 shadow-md">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-full bg-blue-100 flex items-center justify-center">
                <i class="fas fa-receipt text-blue-600"></i>
            </div>
            <div>
                <p class="text-sm text-[#6b5a48]">Total Bills</p>
                <p class="text-2xl font-bold text-[#3e2c1b]"><?php echo $stats['total_bills']; ?></p>
            </div>
        </div>
    </div>
    <div class="bg-white rounded-xl p-4 shadow-md">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-full bg-yellow-100 flex items-center justify-center">
                <i class="fas fa-clock text-yellow-600"></i>
            </div>
            <div>
                <p class="text-sm text-[#6b5a48]">Pending</p>
                <p class="text-2xl font-bold text-[#3e2c1b]"><?php echo $stats['pending_count']; ?></p>
            </div>
        </div>
    </div>
    <div class="bg-white rounded-xl p-4 shadow-md">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-full bg-green-100 flex items-center justify-center">
                <i class="fas fa-check-circle text-green-600"></i>
            </div>
            <div>
                <p class="text-sm text-[#6b5a48]">Bills Today</p>
                <p class="text-2xl font-bold text-[#3e2c1b]"><?php echo $stats['today_count']; ?></p>
            </div>
        </div>
    </div>
</div>

<!-- Filter Section -->
<div class="bg-white rounded-xl p-4 shadow-md mb-6">
    <form method="GET" action="" class="flex flex-wrap gap-4 items-center">
        <select name="status" id="statusFilter" class="px-4 py-2 rounded-lg border border-[#e0d6cc] focus:outline-none focus:ring-2 focus:ring-[#b48c5c]">
            <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All Status</option>
            <option value="paid" <?php echo $status_filter === 'paid' ? 'selected' : ''; ?>>Paid</option>
            <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
        </select>
        <select name="date" id="dateFilter" class="px-4 py-2 rounded-lg border border-[#e0d6cc] focus:outline-none focus:ring-2 focus:ring-[#b48c5c]">
            <option value="today" <?php echo $date_filter === 'today' ? 'selected' : ''; ?>>Today</option>
            <option value="week" <?php echo $date_filter === 'week' ? 'selected' : ''; ?>>This Week</option>
            <option value="month" <?php echo $date_filter === 'month' ? 'selected' : ''; ?>>This Month</option>
            <option value="all" <?php echo $date_filter === 'all' ? 'selected' : ''; ?>>All Time</option>
        </select>
        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
        <button type="submit" class="bg-[#3e2c1b] text-white px-6 py-2 rounded-lg hover:bg-[#5f4a33] transition-all">
            <i class="fas fa-filter mr-2"></i>Apply Filters
        </button>
        <button type="button" class="bg-[#f5efe8] text-[#3e2c1b] px-6 py-2 rounded-lg hover:bg-[#e0d6cc] transition-all" onclick="exportBills()">
            <i class="fas fa-download mr-2"></i>Export
        </button>
    </form>
</div>

<!-- Bills Table -->
<div class="bg-white rounded-xl p-6 shadow-md">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead>
                <tr class="text-left text-[#6b5a48] border-b border-[#f0e9e0]">
                    <th class="pb-3 font-semibold">Bill ID</th>
                    <th class="pb-3 font-semibold">Customer</th>
                    <th class="pb-3 font-semibold">Amount</th>
                    <th class="pb-3 font-semibold">Status</th>
                    <th class="pb-3 font-semibold">Date</th>
                    <th class="pb-3 font-semibold">Payment</th>
                    <th class="pb-3 font-semibold">Actions</th>
                </tr>
            </thead>
            <tbody id="billsTableBody">
                <?php if (empty($bills)): ?>
                <tr>
                    <td colspan="7" class="py-8 text-center text-[#a7927c]">No bills found</td>
                </tr>
                <?php else: ?>
                    <?php foreach ($bills as $bill): ?>
                    <tr class="border-b border-[#f0e9e0]">
                        <td class="py-3 font-medium text-[#3e2c1b]">#<?php echo $bill['bill_number']; ?></td>
                        <td class="py-3">
                            <div>
                                <p class="font-medium text-[#3e2c1b]"><?php echo $bill['customer_name'] ?: 'Guest'; ?></p>
                                <p class="text-xs text-[#6b5a48]"><?php echo $bill['customer_email'] ?: 'N/A'; ?></p>
                            </div>
                        </td>
                        <td class="py-3 font-semibold text-[#3e2c1b]"><?php echo formatCurrency($bill['total']); ?></td>
                        <td class="py-3">
                            <span class="status-badge status-<?php echo $bill['payment_status']; ?>">
                                <?php echo ucfirst($bill['payment_status']); ?>
                            </span>
                        </td>
                        <td class="py-3 text-[#6b5a48]"><?php echo date('Y-m-d', strtotime($bill['created_at'])); ?></td>
                        <td class="py-3 text-[#6b5a48]"><?php echo $bill['payment_method'] ?: 'N/A'; ?></td>
                        <td class="py-3">
                            <div class="flex gap-2">
                                <button class="text-[#b48c5c] hover:text-[#3e2c1b]" onclick="viewBill(<?php echo $bill['id']; ?>)">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button class="text-[#b48c5c] hover:text-[#3e2c1b]" onclick="printBill(<?php echo $bill['id']; ?>)">
                                    <i class="fas fa-print"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- View Bill Modal -->
<div id="billModal" class="modal">
    <div class="modal-content">
        <div class="flex justify-between items-center mb-6">
            <h3 class="text-2xl font-bold text-[#3e2c1b]">Bill Details</h3>
            <button onclick="closeModal()" class="text-[#6b5a48] hover:text-[#3e2c1b]">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        <div id="billDetails" class="space-y-4">
            <!-- Bill details will be populated by JavaScript -->
        </div>
    </div>
</div>

<?php
$additional_scripts = '<script src="js/bills.js"></script>';
require_once 'includes/footer.php';
?>