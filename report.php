<?php
$page_title = 'Reports';
require_once 'config/database.php';
require_once 'includes/header.php';
require_once 'includes/sidebar.php';

$db = (new Database())->getConnection();

// Get date range from request
$date_range = $_GET['range'] ?? 'month';
$end_date = date('Y-m-d');
$start_date = match($date_range) {
    'today' => date('Y-m-d'),
    'week' => date('Y-m-d', strtotime('-7 days')),
    'month' => date('Y-m-d', strtotime('-30 days')),
    'year' => date('Y-m-d', strtotime('-365 days')),
    default => date('Y-m-d', strtotime('-30 days'))
};

// Get summary stats
$query = "SELECT 
            COUNT(*) as total_orders,
            COALESCE(SUM(total), 0) as total_revenue,
            COALESCE(AVG(total), 0) as avg_order_value,
            COUNT(DISTINCT customer_id) as unique_customers
          FROM orders 
          WHERE DATE(created_at) BETWEEN :start_date AND :end_date";
$stmt = $db->prepare($query);
$stmt->execute(['start_date' => $start_date, 'end_date' => $end_date]);
$summary = $stmt->fetch(PDO::FETCH_ASSOC);

// Get orders by category
$query = "SELECT 
            c.name as category,
            COUNT(*) as order_count,
            COALESCE(SUM(oi.subtotal), 0) as revenue
          FROM order_items oi
          JOIN menu_items mi ON oi.menu_item_id = mi.id
          JOIN categories c ON mi.category_id = c.id
          JOIN orders o ON oi.order_id = o.id
          WHERE DATE(o.created_at) BETWEEN :start_date AND :end_date
          GROUP BY c.id, c.name
          ORDER BY revenue DESC";
$stmt = $db->prepare($query);
$stmt->execute(['start_date' => $start_date, 'end_date' => $end_date]);
$category_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get top products
$query = "SELECT 
            mi.name,
            c.name as category,
            SUM(oi.quantity) as units_sold,
            SUM(oi.subtotal) as revenue
          FROM order_items oi
          JOIN menu_items mi ON oi.menu_item_id = mi.id
          JOIN categories c ON mi.category_id = c.id
          JOIN orders o ON oi.order_id = o.id
          WHERE DATE(o.created_at) BETWEEN :start_date AND :end_date
          GROUP BY mi.id, mi.name, c.name
          ORDER BY revenue DESC
          LIMIT 10";
$stmt = $db->prepare($query);
$stmt->execute(['start_date' => $start_date, 'end_date' => $end_date]);
$top_products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!-- Header -->
<header class="flex items-center justify-between mb-8">
    <h1 class="text-3xl font-bold text-[#3e2c1b]">Reports & Analytics</h1>
    
    <!-- Date Range Picker -->
    <div class="flex gap-4">
        <form method="GET" action="" class="flex gap-4">
            <select name="range" class="px-4 py-2 rounded-lg border border-[#e0d6cc] focus:outline-none focus:ring-2 focus:ring-[#b48c5c]">
                <option value="today" <?php echo $date_range === 'today' ? 'selected' : ''; ?>>Today</option>
                <option value="week" <?php echo $date_range === 'week' ? 'selected' : ''; ?>>This Week</option>
                <option value="month" <?php echo $date_range === 'month' ? 'selected' : ''; ?>>This Month</option>
                <option value="year" <?php echo $date_range === 'year' ? 'selected' : ''; ?>>This Year</option>
            </select>
            <button type="submit" class="bg-[#3e2c1b] text-white px-6 py-2 rounded-lg hover:bg-[#5f4a33] transition-all">
                Apply
            </button>
        </form>
        <button class="bg-[#3e2c1b] text-white px-6 py-2 rounded-lg hover:bg-[#5f4a33] transition-all" onclick="exportReport()">
            <i class="fas fa-download mr-2"></i>Export
        </button>
    </div>
</header>

<!-- Summary Cards -->
<div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-8">
    <div class="bg-white rounded-xl p-6 shadow-md">
        <p class="text-sm text-[#6b5a48] mb-2">Total Revenue</p>
        <p class="text-3xl font-bold text-[#3e2c1b]"><?php echo formatCurrency($summary['total_revenue']); ?></p>
        <p class="text-sm text-green-600 mt-2">For selected period</p>
    </div>
    <div class="bg-white rounded-xl p-6 shadow-md">
        <p class="text-sm text-[#6b5a48] mb-2">Total Orders</p>
        <p class="text-3xl font-bold text-[#3e2c1b]"><?php echo $summary['total_orders']; ?></p>
        <p class="text-sm text-green-600 mt-2">For selected period</p>
    </div>
    <div class="bg-white rounded-xl p-6 shadow-md">
        <p class="text-sm text-[#6b5a48] mb-2">Average Order Value</p>
        <p class="text-3xl font-bold text-[#3e2c1b]"><?php echo formatCurrency($summary['avg_order_value']); ?></p>
        <p class="text-sm text-green-600 mt-2">For selected period</p>
    </div>
    <div class="bg-white rounded-xl p-6 shadow-md">
        <p class="text-sm text-[#6b5a48] mb-2">Unique Customers</p>
        <p class="text-3xl font-bold text-[#3e2c1b]"><?php echo $summary['unique_customers']; ?></p>
        <p class="text-sm text-green-600 mt-2">For selected period</p>
    </div>
</div>

<!-- Charts Grid -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
    <!-- Revenue Chart -->
    <div class="bg-white rounded-xl p-6 shadow-md">
        <h2 class="text-xl font-bold text-[#3e2c1b] mb-6">Revenue Overview</h2>
        <div class="h-80 flex items-end justify-between gap-2" id="revenueChart">
            <!-- Will be populated by JavaScript -->
        </div>
    </div>

    <!-- Orders by Category -->
    <div class="bg-white rounded-xl p-6 shadow-md">
        <h2 class="text-xl font-bold text-[#3e2c1b] mb-6">Orders by Category</h2>
        <div class="space-y-4">
            <?php 
            $total_revenue = array_sum(array_column($category_stats, 'revenue'));
            foreach ($category_stats as $stat): 
                $percentage = $total_revenue > 0 ? round(($stat['revenue'] / $total_revenue) * 100, 1) : 0;
            ?>
            <div>
                <div class="flex justify-between mb-1">
                    <span class="text-[#6b5a48]"><?php echo $stat['category']; ?></span>
                    <span class="font-semibold text-[#3e2c1b]"><?php echo $percentage; ?>%</span>
                </div>
                <div class="w-full bg-[#f0e9e0] rounded-full h-2">
                    <div class="bg-[#b48c5c] h-2 rounded-full" style="width: <?php echo $percentage; ?>%"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Top Products Table -->
<div class="bg-white rounded-xl p-6 shadow-md">
    <h2 class="text-xl font-bold text-[#3e2c1b] mb-6">Top Selling Products</h2>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead>
                <tr class="text-left text-[#6b5a48] border-b border-[#f0e9e0]">
                    <th class="pb-3 font-semibold">Product</th>
                    <th class="pb-3 font-semibold">Category</th>
                    <th class="pb-3 font-semibold">Units Sold</th>
                    <th class="pb-3 font-semibold">Revenue</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($top_products as $product): ?>
                <tr class="border-b border-[#f0e9e0]">
                    <td class="py-3 font-medium text-[#3e2c1b]"><?php echo $product['name']; ?></td>
                    <td class="py-3 text-[#6b5a48]"><?php echo $product['category']; ?></td>
                    <td class="py-3 font-semibold"><?php echo $product['units_sold']; ?></td>
                    <td class="py-3 font-semibold"><?php echo formatCurrency($product['revenue']); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$additional_scripts = '<script src="js/report.js"></script>';
require_once 'includes/footer.php';
?>