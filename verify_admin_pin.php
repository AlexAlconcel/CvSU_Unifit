<?php
session_start();
require_once 'config/database.php';

// Set content type to JSON
header('Content-Type: application/json');

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

// Get the PIN from the request
$pin = isset($_POST['pin']) ? sanitize_input($_POST['pin']) : '';

if (empty($pin)) {
    echo json_encode(['success' => false, 'message' => 'PIN is required']);
    exit();
}

try {
    // Check if the PIN exists in the adminlog_tbl
    $stmt = $pdo->prepare("SELECT id, name, username, email FROM adminlog_tbl WHERE pin_num = ?");
    $stmt->execute([$pin]);
    $admin = $stmt->fetch();
    
    if ($admin) {
        // PIN is correct
        echo json_encode([
            'success' => true, 
            'message' => 'PIN verified successfully',
            'admin' => [
                'id' => $admin['id'],
                'name' => $admin['name'],
                'username' => $admin['username'],
                'email' => $admin['email']
            ]
        ]);
    } else {
        // PIN is incorrect
        echo json_encode(['success' => false, 'message' => 'Incorrect PIN. Please try again.']);
    }
    
} catch (PDOException $e) {
    error_log("Database error in verify_admin_pin.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}
?> 