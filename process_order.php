<?php
/**
 * Process Order - Save order to database
 * This file receives order data from JavaScript and saves it to MySQL
 */

header('Content-Type: application/json');
require_once 'config.php';

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't display errors to user
ini_set('log_errors', 1);

// Start session
session_start();

// Check if request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Get JSON data from request
$json_data = file_get_contents('php://input');
$data = json_decode($json_data, true);

// Validate required fields
if (!isset($data['cart']) || !isset($data['address'])) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

// Validate cart is not empty
if (empty($data['cart'])) {
    echo json_encode(['success' => false, 'message' => 'Cart is empty']);
    exit;
}

// Validate address is not empty
if (empty(trim($data['address']))) {
    echo json_encode(['success' => false, 'message' => 'Address is required']);
    exit;
}

// Sanitize inputs
$customer_name = isset($data['name']) ? sanitize_input($data['name']) : 'Guest';
$customer_phone = isset($data['phone']) ? sanitize_input($data['phone']) : '';
$customer_email = isset($data['email']) ? sanitize_input($data['email']) : '';
$delivery_address = sanitize_input($data['address']);
$notes = isset($data['notes']) ? sanitize_input($data['notes']) : '';
$cart = $data['cart'];

// Calculate total amount
$total_amount = 0;
foreach ($cart as $item) {
    $total_amount += $item['price'] * $item['quantity'];
}

// Generate unique order number
$order_number = generate_order_number();

// Check if order number already exists (very rare, but just in case)
$check_sql = "SELECT id FROM orders WHERE order_number = ?";
$check_stmt = $conn->prepare($check_sql);
$check_stmt->bind_param("s", $order_number);
$check_stmt->execute();
if ($check_stmt->get_result()->num_rows > 0) {
    // Generate new order number
    $order_number = generate_order_number() . '-' . rand(10, 99);
}
$check_stmt->close();

// Begin transaction
$conn->begin_transaction();

try {
    // Insert order into orders table
    $sql = "INSERT INTO orders (order_number, customer_name, customer_phone, customer_email, delivery_address, total_amount, payment_method, notes, status) 
            VALUES (?, ?, ?, ?, ?, ?, 'Cash', ?, 'pending')";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssssds", 
        $order_number, 
        $customer_name, 
        $customer_phone, 
        $customer_email,
        $delivery_address, 
        $total_amount,
        $notes
    );
    
    if (!$stmt->execute()) {
        throw new Exception("Failed to insert order: " . $stmt->error);
    }
    
    // Get the inserted order ID
    $order_id = $conn->insert_id;
    $stmt->close();
    
    // Insert order items
    $item_sql = "INSERT INTO order_items (order_id, flower_name, price, quantity, subtotal) VALUES (?, ?, ?, ?, ?)";
    $item_stmt = $conn->prepare($item_sql);
    
    foreach ($cart as $item) {
        $flower_name = sanitize_input($item['name']);
        $price = floatval($item['price']);
        $quantity = intval($item['quantity']);
        $subtotal = $price * $quantity;
        
        $item_stmt->bind_param("isdid", 
            $order_id, 
            $flower_name, 
            $price, 
            $quantity, 
            $subtotal
        );
        
        if (!$item_stmt->execute()) {
            throw new Exception("Failed to insert order item: " . $item_stmt->error);
        }
    }
    
    $item_stmt->close();
    
    // Commit transaction
    $conn->commit();
    
    // Return success response
    echo json_encode([
        'success' => true,
        'message' => 'Order placed successfully!',
        'order_number' => $order_number,
        'order_id' => $order_id,
        'total_amount' => $total_amount
    ]);
    
} catch (Exception $e) {
    // Rollback transaction on error
    $conn->rollback();
    
    // Log error
    error_log("Order processing error: " . $e->getMessage());
    
    // Return error response
    echo json_encode([
        'success' => false,
        'message' => 'Failed to process order. Please try again.'
    ]);
}

// Close connection
$conn->close();
?>