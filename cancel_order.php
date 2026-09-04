<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in and is a student
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'student') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    
    if ($action === 'cancel_order') {
        $orderId = isset($_POST['order_id']) ? (int)$_POST['order_id'] : 0;
        $userId = $_SESSION['user_id'];
        
        if (!$orderId) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Invalid order ID']);
            exit();
        }
        
        try {
            // Check if the order belongs to the current user and is cancellable (pending, verified, or paid)
            $stmt = $pdo->prepare("SELECT id, order_status FROM orders WHERE id = ? AND user_id = ? AND LOWER(order_status) IN ('pending','verified','paid')");
            $stmt->execute([$orderId, $userId]);
            $order = $stmt->fetch();
            
            if (!$order) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Order not found or cannot be cancelled']);
                exit();
            }
            
            // Update order status to cancelled
            $stmt = $pdo->prepare("UPDATE orders SET order_status = 'cancelled' WHERE id = ?");
            $stmt->execute([$orderId]);
            
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => 'Order cancelled successfully']);
            exit();
            
        } catch (PDOException $e) {
            error_log("Error cancelling order: " . $e->getMessage());
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Database error occurred']);
            exit();
        }
    } else {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        exit();
    }
} else {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}
?> 