<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in as a student
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'student') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = isset($_POST['action']) ? $_POST['action'] : '';
        if ($action === 'add_to_cart') {
            // Return JSON response for AJAX requests
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false, 
                'message' => 'Please log in to your student account to add items to cart.',
                'login_required' => true
            ]);
            exit();
        } else {
            // Redirect for regular form submissions
            header('Location: products.php?login_required=1');
            exit();
        }
    } else {
        header('Location: student-login.php');
        exit();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    
    if ($action === 'add_to_cart') {
        // Handle add to cart request
        $productName = sanitize_input($_POST['productName']);
        $productPrice = sanitize_input($_POST['productPrice']);
        $size = sanitize_input($_POST['size']);
        // color removed
        $quantity = (int)$_POST['quantity'];
        $paymentMethod = sanitize_input($_POST['paymentMethod']);
        $phoneNumber = sanitize_input($_POST['phoneNumber']);
        $email = sanitize_input($_POST['email']);
        
        // Calculate total amount (supports ₱ or $ prefixes)
        $normalizedPrice = preg_replace('/[^0-9.]/', '', $productPrice);
        $price = (float)$normalizedPrice;
        $totalAmount = $price * $quantity;
        
        try {
            // Prefer productId from form to avoid ambiguous name matches
            $productId = isset($_POST['productId']) ? (int)$_POST['productId'] : null;
            if (!$productId && $productName) {
                $stmt = $pdo->prepare("SELECT id FROM products WHERE name = ? LIMIT 1");
                $stmt->execute([$productName]);
                $product = $stmt->fetch();
                $productId = $product ? (int)$product['id'] : null;
            }
            // Block ordering of disabled products
            if ($productId) {
                $chk = $pdo->prepare("SELECT status FROM products WHERE id = ? LIMIT 1");
                $chk->execute([$productId]);
                $status = strtolower((string)$chk->fetchColumn());
                if ($status === 'disabled') {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'message' => 'This product is currently disabled and cannot be ordered.']);
                    exit();
                }
            }
            
            // Check stock availability for the specific size
            if ($productId && $size) {
                $stockStmt = $pdo->prepare("SELECT quantity FROM product_stock WHERE product_id = ? AND size = ? LIMIT 1");
                $stockStmt->execute([$productId, $size]);
                $stockRow = $stockStmt->fetch();
                $availableStock = $stockRow ? (int)$stockRow['quantity'] : 0;
                
                if ($availableStock < $quantity) {
                    header('Content-Type: application/json');
                    if ($availableStock === 0) {
                        echo json_encode([
                            'success' => false, 
                            'message' => "Sorry, size '{$size}' is currently out of stock for this product. Please select a different size or check back later.",
                            'stock_error' => true
                        ]);
                    } else {
                        echo json_encode([
                            'success' => false, 
                            'message' => "Only {$availableStock} item(s) available in size '{$size}'. Please reduce your quantity or select a different size.",
                            'stock_error' => true,
                            'available_stock' => $availableStock
                        ]);
                    }
                    exit();
                }
            }
            $userId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
            
            // Insert order with pending status
            $stmt = $pdo->prepare("INSERT INTO orders (user_id, product_id, quantity, size, payment_method, phone_number, email, total_amount, order_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
            $stmt->execute([$userId, $productId, $quantity, $size, $paymentMethod, $phoneNumber, $email, $totalAmount]);
            
            // Return JSON response for AJAX
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => 'Product added to cart successfully']);
            exit();
        } catch (PDOException $e) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Failed to add product to cart']);
            exit();
        }
    } else {
        // Handle regular order placement (existing logic)
        $productName = sanitize_input($_POST['productName']);
        $productPrice = sanitize_input($_POST['productPrice']);
        $size = sanitize_input($_POST['size']);
        // color removed
        $quantity = (int)$_POST['quantity'];
        $paymentMethod = sanitize_input($_POST['paymentMethod']);
        $phoneNumber = sanitize_input($_POST['phoneNumber']);
        $email = sanitize_input($_POST['email']);
        
        // Calculate total amount (supports ₱ or $ prefixes)
        $normalizedPrice = preg_replace('/[^0-9.]/', '', $productPrice);
        $price = (float)$normalizedPrice;
        $totalAmount = $price * $quantity;
        
        try {
            // Prefer productId from form to avoid ambiguous name matches
            $productId = isset($_POST['productId']) ? (int)$_POST['productId'] : null;
            if (!$productId && $productName) {
                $stmt = $pdo->prepare("SELECT id FROM products WHERE name = ? LIMIT 1");
                $stmt->execute([$productName]);
                $product = $stmt->fetch();
                $productId = $product ? (int)$product['id'] : null;
            }
            // Block ordering of disabled products (non-AJAX submit)
            if ($productId) {
                $chk = $pdo->prepare("SELECT status FROM products WHERE id = ? LIMIT 1");
                $chk->execute([$productId]);
                $status = strtolower((string)$chk->fetchColumn());
                if ($status === 'disabled') {
                    header('Location: products.php?order=disabled');
                    exit();
                }
            }
            
            // Check stock availability for the specific size (non-AJAX)
            if ($productId && $size) {
                $stockStmt = $pdo->prepare("SELECT quantity FROM product_stock WHERE product_id = ? AND size = ? LIMIT 1");
                $stockStmt->execute([$productId, $size]);
                $stockRow = $stockStmt->fetch();
                $availableStock = $stockRow ? (int)$stockRow['quantity'] : 0;
                
                if ($availableStock < $quantity) {
                    if ($availableStock === 0) {
                        header('Location: products.php?order=out_of_stock&size=' . urlencode($size));
                    } else {
                        header('Location: products.php?order=insufficient_stock&size=' . urlencode($size) . '&available=' . $availableStock);
                    }
                    exit();
                }
            }
            $userId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
            
            // Insert order
            $stmt = $pdo->prepare("INSERT INTO orders (user_id, product_id, quantity, size, payment_method, phone_number, email, total_amount) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$userId, $productId, $quantity, $size, $paymentMethod, $phoneNumber, $email, $totalAmount]);
            
            // Redirect with success message
            header('Location: products.php?order=success');
            exit();
        } catch (PDOException $e) {
            // Redirect with error message
            header('Location: products.php?order=error');
            exit();
        }
    }
} else {
    // Redirect if accessed directly
    header('Location: products.php');
    exit();
}
?> 