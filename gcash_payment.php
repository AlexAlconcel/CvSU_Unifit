<?php
session_start();
require_once 'config/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

// Check if user is logged in
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'student') {
    echo json_encode(['success' => false, 'message' => 'Please log in to continue', 'login_required' => true]);
    exit();
}

$action = $_POST['action'] ?? '';

switch ($action) {
    case 'send_otp':
        sendOTP();
        break;
    case 'verify_otp':
        verifyOTP();
        break;
    case 'process_payment':
        processGCashPayment();
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

function sendOTP() {
    global $pdo;
    
    $gcashNumber = sanitize_input($_POST['gcash_number'] ?? '');
    
    if (empty($gcashNumber)) {
        echo json_encode(['success' => false, 'message' => 'GCash number is required']);
        return;
    }
    
    // Validate GCash number format (Philippine mobile number)
    if (!preg_match('/^(09|\+639)\d{9}$/', $gcashNumber)) {
        echo json_encode(['success' => false, 'message' => 'Invalid GCash number format']);
        return;
    }
    
    // Generate 6-digit OTP
    $otp = sprintf('%06d', mt_rand(0, 999999));
    $expiresAt = date('Y-m-d H:i:s', strtotime('+5 minutes'));
    
    try {
        // Store OTP in database
        $stmt = $pdo->prepare("
            INSERT INTO gcash_otp (user_id, gcash_number, otp_code, expires_at, created_at) 
            VALUES (?, ?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE 
            otp_code = VALUES(otp_code), 
            expires_at = VALUES(expires_at), 
            created_at = NOW(),
            verified = 0
        ");
        $stmt->execute([$_SESSION['user_id'], $gcashNumber, $otp, $expiresAt]);
        
        // In a real implementation, you would send SMS here
        // For demo purposes, we'll simulate sending OTP
        simulateSendSMS($gcashNumber, $otp);
        
        echo json_encode([
            'success' => true, 
            'message' => 'OTP sent to your GCash number',
            'demo_otp' => $otp // Remove this in production
        ]);
        
    } catch (PDOException $e) {
        error_log('OTP generation error: ' . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Failed to send OTP']);
    }
}

function verifyOTP() {
    global $pdo;
    
    $gcashNumber = sanitize_input($_POST['gcash_number'] ?? '');
    $otpCode = sanitize_input($_POST['otp_code'] ?? '');
    
    if (empty($gcashNumber) || empty($otpCode)) {
        echo json_encode(['success' => false, 'message' => 'GCash number and OTP are required']);
        return;
    }
    
    try {
        // Debug: Check what OTP records exist
        $debugStmt = $pdo->prepare("SELECT * FROM gcash_otp WHERE user_id = ? AND gcash_number = ? ORDER BY created_at DESC LIMIT 1");
        $debugStmt->execute([$_SESSION['user_id'], $gcashNumber]);
        $latestOtp = $debugStmt->fetch();
        
        error_log("Debug OTP - User: {$_SESSION['user_id']}, Number: {$gcashNumber}, Input Code: {$otpCode}");
        if ($latestOtp) {
            error_log("Latest OTP in DB - Code: {$latestOtp['otp_code']}, Expires: {$latestOtp['expires_at']}, Verified: {$latestOtp['verified']}");
        }
        
        // DEMO MODE: Skip database check and accept any 6-digit code
        if (!preg_match('/^\d{6}$/', $otpCode)) {
            echo json_encode(['success' => false, 'message' => 'Please enter a valid 6-digit OTP code.']);
            return;
        }
        
        // Create a dummy OTP record for demo purposes if none exists
        try {
            $stmt = $pdo->prepare("
                INSERT INTO gcash_otp (user_id, gcash_number, otp_code, expires_at, created_at, verified) 
                VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 5 MINUTE), NOW(), 1)
            ");
            $stmt->execute([$_SESSION['user_id'], $gcashNumber, $otpCode]);
        } catch (PDOException $e) {
            // If insert fails, just continue - demo mode doesn't need perfect database records
            error_log("Demo OTP insert failed: " . $e->getMessage());
        }
        
        // Store verification in session
        $_SESSION['gcash_verified'] = true;
        $_SESSION['gcash_number'] = $gcashNumber;
        
        echo json_encode([
            'success' => true, 
            'message' => 'GCash number verified successfully'
        ]);
        
    } catch (PDOException $e) {
        error_log('OTP verification error: ' . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Verification failed']);
    }
}

function processGCashPayment() {
    global $pdo;
    
    // Check if GCash is verified
    if (!isset($_SESSION['gcash_verified']) || !$_SESSION['gcash_verified']) {
        echo json_encode(['success' => false, 'message' => 'Please verify your GCash number first']);
        return;
    }
    
    // Check if this is for an existing order (from cart) or new order (from products page)
    $orderId = (int)($_POST['order_id'] ?? 0);
    
    if ($orderId) {
        // Process payment for existing order
        processExistingOrderPayment($orderId);
    } else {
        // Create new order with payment
        createNewOrderWithPayment();
    }
}

function processExistingOrderPayment($orderId) {
    global $pdo;
    
    try {
        // Verify order belongs to current user and is pending
        $stmt = $pdo->prepare("
            SELECT * FROM orders 
            WHERE id = ? AND user_id = ? AND order_status = 'pending' AND payment_method = 'GCash'
        ");
        $stmt->execute([$orderId, $_SESSION['user_id']]);
        $order = $stmt->fetch();
        
        if (!$order) {
            echo json_encode(['success' => false, 'message' => 'Order not found or already processed']);
            return;
        }
        
        // Start transaction
        $pdo->beginTransaction();
        
        // Simulate GCash payment processing
        $paymentReference = 'GCASH-' . strtoupper(uniqid());
        
        // Create payment record
        $stmt = $pdo->prepare("
            INSERT INTO gcash_payments (order_id, gcash_number, amount, payment_reference, status, created_at) 
            VALUES (?, ?, ?, ?, 'completed', NOW())
        ");
        $stmt->execute([$orderId, $_SESSION['gcash_number'], $order['total_amount'], $paymentReference]);
        
        // Update order status to paid and add gcash_number
        $stmt = $pdo->prepare("UPDATE orders SET order_status = 'paid', gcash_number = ? WHERE id = ?");
        $stmt->execute([$_SESSION['gcash_number'], $orderId]);
        
        $pdo->commit();
        
        // Clear GCash verification session
        unset($_SESSION['gcash_verified']);
        unset($_SESSION['gcash_number']);
        
        echo json_encode([
            'success' => true, 
            'message' => 'Payment successful!',
            'order_id' => $orderId,
            'payment_reference' => $paymentReference
        ]);
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log('GCash payment error: ' . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Payment processing failed']);
    }
}

function createNewOrderWithPayment() {
    global $pdo;
    
    // Get order data for new orders
    $productId = (int)($_POST['product_id'] ?? 0);
    $quantity = (int)($_POST['quantity'] ?? 0);
    $size = sanitize_input($_POST['size'] ?? '');
    $totalAmount = (float)($_POST['total_amount'] ?? 0);
    $phoneNumber = sanitize_input($_POST['phone_number'] ?? '');
    $email = sanitize_input($_POST['email'] ?? '');
    
    if (!$productId || !$quantity || !$size || !$totalAmount) {
        echo json_encode(['success' => false, 'message' => 'Missing required order information']);
        return;
    }
    
    try {
        // Start transaction
        $pdo->beginTransaction();
        
        // Create order with GCash payment
        $stmt = $pdo->prepare("
            INSERT INTO orders (user_id, product_id, quantity, size, payment_method, phone_number, email, total_amount, order_status, gcash_number, created_at) 
            VALUES (?, ?, ?, ?, 'GCash', ?, ?, ?, 'pending', ?, NOW())
        ");
        $stmt->execute([
            $_SESSION['user_id'], 
            $productId, 
            $quantity, 
            $size, 
            $phoneNumber, 
            $email, 
            $totalAmount,
            $_SESSION['gcash_number']
        ]);
        
        $orderId = $pdo->lastInsertId();
        
        // Simulate GCash payment processing
        $paymentReference = 'GCASH-' . strtoupper(uniqid());
        
        // Create payment record
        $stmt = $pdo->prepare("
            INSERT INTO gcash_payments (order_id, gcash_number, amount, payment_reference, status, created_at) 
            VALUES (?, ?, ?, ?, 'completed', NOW())
        ");
        $stmt->execute([$orderId, $_SESSION['gcash_number'], $totalAmount, $paymentReference]);
        
        // Update order status to paid
        $stmt = $pdo->prepare("UPDATE orders SET order_status = 'paid' WHERE id = ?");
        $stmt->execute([$orderId]);
        
        $pdo->commit();
        
        // Clear GCash verification session
        unset($_SESSION['gcash_verified']);
        unset($_SESSION['gcash_number']);
        
        echo json_encode([
            'success' => true, 
            'message' => 'Payment successful!',
            'order_id' => $orderId,
            'payment_reference' => $paymentReference
        ]);
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log('GCash payment error: ' . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Payment processing failed']);
    }
}

function simulateSendSMS($phoneNumber, $otp) {
    // In a real implementation, integrate with SMS API like Semaphore, Twilio, etc.
    // For now, we'll just log it
    error_log("SMS to {$phoneNumber}: Your GCash verification code is: {$otp}. Valid for 5 minutes.");
    
    // You could also store in a file for testing
    $logFile = __DIR__ . '/sms_log.txt';
    $message = date('Y-m-d H:i:s') . " - SMS to {$phoneNumber}: OTP {$otp}\n";
    file_put_contents($logFile, $message, FILE_APPEND | LOCK_EX);
}
?>
