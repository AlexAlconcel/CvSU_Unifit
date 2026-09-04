<?php
session_start();
require_once 'config/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
$size = isset($_POST['size']) ? sanitize_input($_POST['size']) : '';
$quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;

if (!$productId || !$size) {
    echo json_encode(['success' => false, 'message' => 'Product ID and size are required']);
    exit();
}

try {
    // Check if product is active
    $productStmt = $pdo->prepare("SELECT status FROM products WHERE id = ? LIMIT 1");
    $productStmt->execute([$productId]);
    $product = $productStmt->fetch();
    
    if (!$product) {
        echo json_encode(['success' => false, 'message' => 'Product not found']);
        exit();
    }
    
    if (strtolower($product['status']) === 'disabled') {
        echo json_encode([
            'success' => false, 
            'message' => 'This product is currently disabled',
            'available_stock' => 0
        ]);
        exit();
    }
    
    // Check stock for specific size
    $stockStmt = $pdo->prepare("SELECT quantity FROM product_stock WHERE product_id = ? AND size = ? LIMIT 1");
    $stockStmt->execute([$productId, $size]);
    $stockRow = $stockStmt->fetch();
    
    $availableStock = $stockRow ? (int)$stockRow['quantity'] : 0;
    
    if ($availableStock === 0) {
        echo json_encode([
            'success' => false,
            'message' => "Size '{$size}' is currently out of stock",
            'available_stock' => 0,
            'stock_status' => 'out_of_stock'
        ]);
    } else if ($availableStock < $quantity) {
        echo json_encode([
            'success' => false,
            'message' => "Only {$availableStock} item(s) available in size '{$size}'",
            'available_stock' => $availableStock,
            'stock_status' => 'insufficient'
        ]);
    } else {
        echo json_encode([
            'success' => true,
            'message' => 'Stock available',
            'available_stock' => $availableStock,
            'stock_status' => 'available'
        ]);
    }
    
} catch (PDOException $e) {
    error_log('Stock check error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}
?>
