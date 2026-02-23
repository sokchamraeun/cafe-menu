<?php
header('Content-Type: application/json');
require_once '../config/database.php';

$db = (new Database())->getConnection();

$input = json_decode(file_get_contents('php://input'), true);

try {
    $db->beginTransaction();
    
    // Insert order
    $query = "INSERT INTO orders (order_number, customer_name, customer_phone, order_type, table_number, 
              subtotal, tax, total, payment_method, order_status) 
              VALUES (:order_number, :customer_name, :customer_phone, :order_type, :table_number, 
              :subtotal, :tax, :total, :payment_method, 'pending')";
    
    $stmt = $db->prepare($query);
    $stmt->execute([
        'order_number' => $input['id'],
        'customer_name' => $input['customer']['name'],
        'customer_phone' => $input['customer']['phone'],
        'order_type' => $input['orderType'],
        'table_number' => $input['table'],
        'subtotal' => $input['subtotal'],
        'tax' => $input['tax'],
        'total' => $input['total'],
        'payment_method' => $input['paymentMethod']
    ]);
    
    $order_id = $db->lastInsertId();
    
    // Insert order items
    $query = "INSERT INTO order_items (order_id, menu_item_id, item_name, quantity, price, subtotal, special_instructions) 
              VALUES (:order_id, :menu_item_id, :item_name, :quantity, :price, :subtotal, :instructions)";
    
    $stmt = $db->prepare($query);
    
    foreach ($input['items'] as $item) {
        $stmt->execute([
            'order_id' => $order_id,
            'menu_item_id' => $item['id'],
            'item_name' => $item['name'],
            'quantity' => $item['quantity'],
            'price' => $item['price'],
            'subtotal' => $item['price'] * $item['quantity'],
            'instructions' => $item['instructions'] ?? null
        ]);
    }
    
    // Create bill
    $bill_number = 'BILL-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
    $query = "INSERT INTO bills (bill_number, order_id, subtotal, tax, total, payment_method) 
              VALUES (:bill_number, :order_id, :subtotal, :tax, :total, :payment_method)";
    
    $stmt = $db->prepare($query);
    $stmt->execute([
        'bill_number' => $bill_number,
        'order_id' => $order_id,
        'subtotal' => $input['subtotal'],
        'tax' => $input['tax'],
        'total' => $input['total'],
        'payment_method' => $input['paymentMethod']
    ]);
    
    // Update inventory
    updateInventory($order_id);
    
    $db->commit();
    
    echo json_encode(['success' => true, 'order_id' => $order_id, 'bill_number' => $bill_number]);
    
} catch (Exception $e) {
    $db->rollBack();
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>