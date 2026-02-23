<?php
header('Content-Type: application/json');
require_once '../config/database.php';

$db = (new Database())->getConnection();

$bill_id = $_GET['id'] ?? 0;

$query = "SELECT b.*, o.order_number, o.customer_name 
          FROM bills b 
          LEFT JOIN orders o ON b.order_id = o.id 
          WHERE b.id = :id";

$stmt = $db->prepare($query);
$stmt->execute(['id' => $bill_id]);
$bill = $stmt->fetch(PDO::FETCH_ASSOC);

if ($bill) {
    // Get order items
    $query = "SELECT * FROM order_items WHERE order_id = :order_id";
    $stmt = $db->prepare($query);
    $stmt->execute(['order_id' => $bill['order_id']]);
    $bill['items'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

echo json_encode($bill);
?>