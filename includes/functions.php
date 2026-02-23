<?php
// Helper functions

// Redirect to a page
function redirect($url) {
    header("Location: " . $url);
    exit();
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Check if user has specific role
function hasRole($role) {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === $role;
}

// Get current user ID
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

// Get current user name
function getCurrentUserName() {
    return $_SESSION['user_name'] ?? 'Guest';
}

// Sanitize input
function sanitize($input) {
    return htmlspecialchars(strip_tags(trim($input)));
}

// Generate CSRF token
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Verify CSRF token
function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Format currency
function formatCurrency($amount) {
    return '$' . number_format($amount, 2);
}

// Format date
function formatDate($date, $format = 'Y-m-d H:i:s') {
    return date($format, strtotime($date));
}

// Get settings value
function getSetting($key, $default = '') {
    global $db;
    
    $query = "SELECT setting_value FROM settings WHERE setting_key = :key";
    $stmt = $db->prepare($query);
    $stmt->execute(['key' => $key]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return $result ? $result['setting_value'] : $default;
}

// Log activity
function logActivity($action, $description = '') {
    global $db;
    
    $user_id = getCurrentUserId();
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    $query = "INSERT INTO activity_logs (user_id, action, description, ip_address, user_agent) 
              VALUES (:user_id, :action, :description, :ip_address, :user_agent)";
    
    $stmt = $db->prepare($query);
    $stmt->execute([
        'user_id' => $user_id,
        'action' => $action,
        'description' => $description,
        'ip_address' => $ip,
        'user_agent' => $user_agent
    ]);
}

// Update inventory after order
function updateInventory($order_id) {
    global $db;
    
    $query = "SELECT oi.menu_item_id, oi.quantity 
              FROM order_items oi 
              WHERE oi.order_id = :order_id";
    
    $stmt = $db->prepare($query);
    $stmt->execute(['order_id' => $order_id]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($items as $item) {
        $update = "UPDATE menu_items 
                   SET stock = stock - :quantity 
                   WHERE id = :item_id AND stock >= :quantity";
        
        $stmt2 = $db->prepare($update);
        $stmt2->execute([
            'quantity' => $item['quantity'],
            'item_id' => $item['menu_item_id']
        ]);
        
        // Log inventory transaction
        $log = "INSERT INTO inventory_transactions (menu_item_id, quantity_change, transaction_type, notes) 
                VALUES (:item_id, :quantity, 'sale', :notes)";
        
        $stmt3 = $db->prepare($log);
        $stmt3->execute([
            'item_id' => $item['menu_item_id'],
            'quantity' => -$item['quantity'],
            'notes' => "Order #$order_id"
        ]);
    }
}

// Generate order number
function generateOrderNumber() {
    return 'ORD-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
}

// Generate bill number
function generateBillNumber() {
    return 'BILL-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
}

// Get dashboard stats
function getDashboardStats() {
    global $db;
    
    $today = date('Y-m-d');
    
    // Today's revenue
    $query = "SELECT COALESCE(SUM(total), 0) as total 
              FROM orders 
              WHERE DATE(created_at) = :today 
              AND order_status != 'cancelled'";
    
    $stmt = $db->prepare($query);
    $stmt->execute(['today' => $today]);
    $todayRevenue = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Total orders today
    $query = "SELECT COUNT(*) as count 
              FROM orders 
              WHERE DATE(created_at) = :today";
    
    $stmt = $db->prepare($query);
    $stmt->execute(['today' => $today]);
    $todayOrders = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Pending orders
    $query = "SELECT COUNT(*) as count 
              FROM orders 
              WHERE order_status IN ('pending', 'preparing')";
    
    $stmt = $db->prepare($query);
    $stmt->execute();
    $pendingOrders = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Total customers
    $query = "SELECT COUNT(DISTINCT customer_id) as count 
              FROM orders";
    
    $stmt = $db->prepare($query);
    $stmt->execute();
    $totalCustomers = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    return [
        'today_revenue' => $todayRevenue,
        'today_orders' => $todayOrders,
        'pending_orders' => $pendingOrders,
        'total_customers' => $totalCustomers
    ];
}

// Get low stock items
function getLowStockItems() {
    global $db;
    
    $query = "SELECT * FROM menu_items 
              WHERE stock <= min_stock 
              ORDER BY stock ASC 
              LIMIT 10";
    
    $stmt = $db->prepare($query);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get recent orders
function getRecentOrders($limit = 10) {
    global $db;
    
    $query = "SELECT o.*, COUNT(oi.id) as item_count 
              FROM orders o 
              LEFT JOIN order_items oi ON o.id = oi.order_id 
              GROUP BY o.id 
              ORDER BY o.created_at DESC 
              LIMIT :limit";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>