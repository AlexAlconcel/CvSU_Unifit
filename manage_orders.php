<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in and is admin
if (!is_logged_in() || !is_admin()) {
    header('Location: admin-login.php');
    exit();
}

// Handle order actions (verify / set pickup / mark paid)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    $orderId = isset($_POST['order_id']) ? (int)$_POST['order_id'] : 0;

    try {
        if ($action === 'verify' && $orderId) {
            // Get order details
            $orderStmt = $pdo->prepare("SELECT product_id, quantity, size FROM orders WHERE id = ? LIMIT 1");
            $orderStmt->execute([$orderId]);
            $order = $orderStmt->fetch();
            if ($order) {
                // Deduct stock
                $stockStmt = $pdo->prepare("UPDATE product_stock SET quantity = quantity - ? WHERE product_id = ? AND size = ?");
                $stockStmt->execute([$order['quantity'], $order['product_id'], $order['size']]);
            }
            $stmt = $pdo->prepare("UPDATE orders SET order_status = 'verified' WHERE id = ?");
            $stmt->execute([$orderId]);
            
            // Log the action for tracking
            error_log("Order {$orderId} verified by admin at " . date('Y-m-d H:i:s'));
            
            // Redirect with success message
            header('Location: manage_orders.php?success=verified&order_id=' . $orderId);
            exit();
        }
        if ($action === 'mark_paid' && $orderId) {
            // Get order details
            $orderStmt = $pdo->prepare("SELECT product_id, quantity, size FROM orders WHERE id = ? LIMIT 1");
            $orderStmt->execute([$orderId]);
            $order = $orderStmt->fetch();
            if ($order) {
                // Deduct stock
                $stockStmt = $pdo->prepare("UPDATE product_stock SET quantity = quantity - ? WHERE product_id = ? AND size = ?");
                $stockStmt->execute([$order['quantity'], $order['product_id'], $order['size']]);
            }
            $stmt = $pdo->prepare("UPDATE orders SET order_status = 'paid' WHERE id = ?");
            $stmt->execute([$orderId]);

            // Log the action for tracking
            error_log("Order {$orderId} marked as PAID by admin at " . date('Y-m-d H:i:s'));

            // Redirect with success message
            header('Location: manage_orders.php?success=paid&order_id=' . $orderId);
            exit();
        }
        if ($action === 'mark_refunded' && $orderId) {
            // Get order details
            $orderStmt = $pdo->prepare("SELECT product_id, quantity, size FROM orders WHERE id = ? LIMIT 1");
            $orderStmt->execute([$orderId]);
            $order = $orderStmt->fetch();
            if ($order) {
                // Add back stock
                $stockStmt = $pdo->prepare("UPDATE product_stock SET quantity = quantity + ? WHERE product_id = ? AND size = ?");
                $stockStmt->execute([$order['quantity'], $order['product_id'], $order['size']]);
            }
            $stmt = $pdo->prepare("UPDATE orders SET order_status = 'refunded' WHERE id = ?");
            $stmt->execute([$orderId]);

            // Log the action for tracking
            error_log("Order {$orderId} marked as REFUNDED by admin at " . date('Y-m-d H:i:s'));

            // Redirect with success message
            header('Location: manage_orders.php?success=refunded&order_id=' . $orderId);
            exit();
        }
        if ($action === 'mark_picked_up' && $orderId) {
            // Get order details
            $orderStmt = $pdo->prepare("SELECT product_id, quantity, size FROM orders WHERE id = ? LIMIT 1");
            $orderStmt->execute([$orderId]);
            $order = $orderStmt->fetch();
            if ($order) {
                // Deduct stock
                $stockStmt = $pdo->prepare("UPDATE product_stock SET quantity = quantity - ? WHERE product_id = ? AND size = ?");
                $stockStmt->execute([$order['quantity'], $order['product_id'], $order['size']]);
            }
            
            $stmt = $pdo->prepare("UPDATE orders SET order_status = 'picked up' WHERE id = ?");
            $stmt->execute([$orderId]);

            // Log the action for tracking
            error_log("Order {$orderId} marked as PICKED UP by admin at " . date('Y-m-d H:i:s'));

            // Redirect with success message
            header('Location: manage_orders.php?success=picked_up&order_id=' . $orderId);
            exit();
        }
        if ($action === 'set_pickup' && $orderId) {
            $pickupDate = isset($_POST['pickup_date']) ? $_POST['pickup_date'] : null;
            if ($pickupDate) {
                // Ensure column exists; fallback add if not present (safe no-op if exists)
                $pdo->exec("ALTER TABLE orders ADD COLUMN IF NOT EXISTS pickup_date DATE NULL");
                $stmt = $pdo->prepare("UPDATE orders SET pickup_date = ? WHERE id = ?");
                $stmt->execute([$pickupDate, $orderId]);
                
                // Log the action for tracking
                error_log("Pickup date set for order {$orderId}: {$pickupDate}");
                
                // Redirect with success message
                header('Location: manage_orders.php?success=pickup_set&order_id=' . $orderId);
                exit();
            } else {
                header('Location: manage_orders.php?error=no_date');
                exit();
            }
        }
    } catch (PDOException $e) {
        error_log('Order update failed: ' . $e->getMessage());
        header('Location: manage_orders.php?error=update_failed');
        exit();
    }

    header('Location: manage_orders.php');
    exit();
}

// Get admin information
$admin_id = $_SESSION['user_id'];
$admin_name = $_SESSION['name'];
$admin_username = $_SESSION['username'];
$admin_email = $_SESSION['email'];

// Get filter parameters
$search_name = isset($_GET['search_name']) ? trim($_GET['search_name']) : '';
$order_number = isset($_GET['order_number']) ? trim($_GET['order_number']) : '';
$date_filter = isset($_GET['date_filter']) ? $_GET['date_filter'] : '';
$status_filter = isset($_GET['status_filter']) ? $_GET['status_filter'] : '';
$payment_filter = isset($_GET['payment_filter']) ? $_GET['payment_filter'] : '';

// Build query with filters
$where_conditions = [];
$params = [];

if (!empty($search_name)) {
    $where_conditions[] = "(p.name LIKE ? OR s.name LIKE ? OR o.email LIKE ?)";
    $params[] = "%{$search_name}%";
    $params[] = "%{$search_name}%";
    $params[] = "%{$search_name}%";
}

if (!empty($order_number)) {
    $where_conditions[] = "o.id = ?";
    $params[] = $order_number;
}

if (!empty($date_filter)) {
    $where_conditions[] = "DATE(o.created_at) = ?";
    $params[] = $date_filter;
}

if (!empty($status_filter)) {
    $where_conditions[] = "o.order_status = ?";
    $params[] = $status_filter;
}

if (!empty($payment_filter)) {
    $where_conditions[] = "o.payment_method = ?";
    $params[] = $payment_filter;
}

$where_clause = '';
if (!empty($where_conditions)) {
    $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
}

// Get orders list for management
try {
    $query = "SELECT o.*, p.name as product_name, s.name as student_name 
              FROM orders o 
              LEFT JOIN products p ON o.product_id = p.id 
              LEFT JOIN studlog_tbl s ON o.user_id = s.id 
              {$where_clause}
              ORDER BY o.created_at DESC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $orders = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Database error in manage_orders.php: " . $e->getMessage());
    $orders = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Orders - CvSU Unifit</title>
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
    <style>
        .manage-orders-container {
            padding: 2rem;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: calc(100vh - 80px);
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            background: white;
            padding: 1.5rem 2rem;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .page-header h1 {
            color: #2d872d;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 1.8rem;
        }

        .page-header p {
            margin: 0.5rem 0 0 0;
            color: #666;
            font-size: 0.95rem;
        }

        .orders-stats .stat-badge {
            background: linear-gradient(135deg, #2d872d, #18891d);
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 25px;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 500;
            box-shadow: 0 2px 10px rgba(45, 135, 45, 0.3);
        }

        .orders-content {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: #666;
        }

        .empty-icon {
            font-size: 4rem;
            color: #ddd;
            margin-bottom: 1rem;
        }

        .empty-state h3 {
            color: #333;
            margin-bottom: 0.5rem;
        }

        .orders-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
            gap: 1.5rem;
        }

        .order-card {
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 12px;
            padding: 1.5rem;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .order-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 0.75rem;
            border-bottom: 1px solid #dee2e6;
        }

        .order-id {
            font-weight: 600;
            color: #2d872d;
            font-size: 1.1rem;
        }

        .status-badges {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .order-status {
            padding: 0.4rem 1rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .payment-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            padding: 0.4rem 1rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-pending {
            background: linear-gradient(135deg, #ffc107, #ffb300);
            color: white;
        }

        .status-verified {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
        }

        .status-paid {
            background: linear-gradient(135deg, #007bff, #0056b3);
            color: white;
        }

        .status-picked-up {
            background: linear-gradient(135deg, #6f42c1, #8e44ad);
            color: white;
        }

        .status-refunded {
            background: linear-gradient(135deg, #dc3545, #c82333);
            color: white;
        }

        .order-details {
            margin-bottom: 1.5rem;
        }

        .info-row {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 0.75rem;
            color: #495057;
        }

        .info-row i {
            color: #2d872d;
            width: 18px;
            font-size: 1.1rem;
        }

        .info-row.total-amount {
            background: linear-gradient(135deg, #e8f5e8, #f0f8f0);
            padding: 0.75rem;
            border-radius: 8px;
            font-weight: 600;
            color: #2d872d;
            border-left: 4px solid #2d872d;
        }

        .order-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-top: 1rem;
        }

        .action-btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.4rem;
            text-decoration: none;
        }

        .verify-btn {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
        }

        .verify-btn:hover {
            background: linear-gradient(135deg, #218838, #1e7e34);
            transform: translateY(-1px);
        }

        .paid-btn {
            background: linear-gradient(135deg, #007bff, #0056b3);
            color: white;
        }

        .paid-btn:hover {
            background: linear-gradient(135deg, #0056b3, #004085);
            transform: translateY(-1px);
        }

        .refund-btn {
            background: linear-gradient(135deg, #dc3545, #c82333);
            color: white;
        }

        .refund-btn:hover {
            background: linear-gradient(135deg, #c82333, #a71e2a);
            transform: translateY(-1px);
        }

        .pickup-btn {
            background: linear-gradient(135deg, #6f42c1, #8e44ad);
            color: white;
        }

        .pickup-btn:hover {
            background: linear-gradient(135deg, #8e44ad, #9c27b0);
            transform: translateY(-1px);
        }

        .receipt-btn {
            background: linear-gradient(135deg, #6c757d, #5a6268);
            color: white;
        }

        .receipt-btn:hover {
            background: linear-gradient(135deg, #5a6268, #495057);
            transform: translateY(-1px);
        }

        .date-btn {
            background: linear-gradient(135deg, #17a2b8, #138496);
            color: white;
        }

        .date-btn:hover {
            background: linear-gradient(135deg, #138496, #117a8b);
            transform: translateY(-1px);
        }

        .pickup-section {
            width: 100%;
            margin-top: 0.75rem;
        }

        .pickup-form {
            display: flex;
            gap: 0.5rem;
            align-items: center;
        }

        .pickup-input {
            flex: 1;
            padding: 0.5rem;
            border: 1px solid #ced4da;
            border-radius: 6px;
            font-size: 0.85rem;
        }

        .pickup-input:focus {
            outline: none;
            border-color: #2d872d;
            box-shadow: 0 0 0 2px rgba(45, 135, 45, 0.2);
        }

        .alert {
            padding: 1rem 1.5rem;
            margin-bottom: 1.5rem;
            border-radius: 10px;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .alert-success {
            background: linear-gradient(135deg, #d4edda, #c3e6cb);
            color: #155724;
            border-left: 4px solid #28a745;
        }

        .alert-error {
            background: linear-gradient(135deg, #f8d7da, #f1b0b7);
            color: #721c24;
            border-left: 4px solid #dc3545;
        }

        @media (max-width: 768px) {
            .orders-grid {
                grid-template-columns: 1fr;
            }
            
            .page-header {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }
            
            .manage-orders-container {
                padding: 1rem;
            }
            
            .order-card {
                padding: 1rem;
            }
            
            .pickup-form {
                flex-direction: column;
            }
            
            .pickup-input {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <nav>
        <div class="nav__header">
            <div class="nav__logo">
                            <a href="home.php" class="logo">
                                <img src="assets/logo1.png" alt="CvSU Unifit" class="logo-img">
                            </a>
            </div>
            <div class="nav__menu__btn" id="menu-btn">
                <i class="ri-menu-line"></i>
            </div>
        </div>
        <ul class="nav__links" id="nav-links">
            <li><a href="admin-dashboard.php">Dashboard</a></li>
            <li><a href="manage_products.php">Manage Products</a></li>
            <li><a href="manage_students.php">Manage Students</a></li>
            <li><a href="manage_orders.php#orders" class="active">Manage Orders</a></li>
            <li><a href="logout.php" class="signin-btn">Logout</a></li>
        </ul>
    </nav>

    <div class="manage-orders-container">
        <div class="page-header">
            <div>
                <h1><i class="ri-list-check-2"></i> Manage Orders</h1>
                <p>View and manage all customer orders</p>
            </div>
            <div class="orders-stats">
                <div class="stat-badge">
                    <i class="ri-shopping-cart-line"></i>
                    <span><?php echo count($orders); ?> Total Orders</span>
                </div>
            </div>
        </div>

        <!-- Filters Section -->
        <div class="filters-section" style="background: white; padding: 1.5rem; border-radius: 15px; margin-bottom: 2rem; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
            <form method="GET" class="filters-form" style="display: grid; grid-template-columns: 1.5fr 1fr 1fr 1fr 1fr auto; gap: 1rem; align-items: end;">
                <div class="filter-group">
                    <label for="search_name" style="display: block; margin-bottom: 0.5rem; font-weight: 600; color: #333;">Search Name/Email</label>
                    <input type="text" id="search_name" name="search_name" value="<?php echo htmlspecialchars($search_name); ?>" 
                           placeholder="Search by product name, customer name, or email..." 
                           style="width: 100%; padding: 0.75rem; border: 1px solid #ddd; border-radius: 8px; font-size: 0.95rem;">
                </div>
                
                <div class="filter-group">
                    <label for="order_number" style="display: block; margin-bottom: 0.5rem; font-weight: 600; color: #333;">Order Number</label>
                    <input type="number" id="order_number" name="order_number" value="<?php echo htmlspecialchars($order_number); ?>" 
                           placeholder="Enter order ID..." 
                           style="width: 100%; padding: 0.75rem; border: 1px solid #ddd; border-radius: 8px; font-size: 0.95rem;">
                </div>
                
                <div class="filter-group">
                    <label for="date_filter" style="display: block; margin-bottom: 0.5rem; font-weight: 600; color: #333;">Date Filter</label>
                    <input type="date" id="date_filter" name="date_filter" value="<?php echo htmlspecialchars($date_filter); ?>" 
                           style="width: 100%; padding: 0.75rem; border: 1px solid #ddd; border-radius: 8px; font-size: 0.95rem;">
                </div>
                
                <div class="filter-group">
                    <label for="status_filter" style="display: block; margin-bottom: 0.5rem; font-weight: 600; color: #333;">Status Filter</label>
                    <select id="status_filter" name="status_filter" 
                            style="width: 100%; padding: 0.75rem; border: 1px solid #ddd; border-radius: 8px; font-size: 0.95rem;">
                        <option value="">All Status</option>
                        <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="paid" <?php echo $status_filter === 'paid' ? 'selected' : ''; ?>>Paid</option>
                        <option value="picked up" <?php echo $status_filter === 'picked up' ? 'selected' : ''; ?>>Picked Up</option>
                        <option value="refunded" <?php echo $status_filter === 'refunded' ? 'selected' : ''; ?>>Refunded</option>
                        <option value="verified" <?php echo $status_filter === 'verified' ? 'selected' : ''; ?>>Verified</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="payment_filter" style="display: block; margin-bottom: 0.5rem; font-weight: 600; color: #333;">Payment Method</label>
                    <select id="payment_filter" name="payment_filter" 
                            style="width: 100%; padding: 0.75rem; border: 1px solid #ddd; border-radius: 8px; font-size: 0.95rem;">
                        <option value="">All Methods</option>
                        <option value="GCash" <?php echo $payment_filter === 'GCash' ? 'selected' : ''; ?>>GCash</option>
                        <option value="Cash on Pickup" <?php echo $payment_filter === 'Cash on Pickup' ? 'selected' : ''; ?>>Cash on Pickup</option>
                    </select>
                </div>
                
                <div class="filter-actions" style="display: flex; gap: 0.5rem;">
                    <button type="submit" style="background: linear-gradient(135deg, #2d872d, #18891d); color: white; border: none; padding: 0.75rem 1.5rem; border-radius: 8px; font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 0.5rem;">
                        <i class="ri-search-line"></i> Filter
                    </button>
                    <a href="manage_orders.php" style="background: #6c757d; color: white; border: none; padding: 0.75rem 1rem; border-radius: 8px; font-weight: 600; text-decoration: none; display: flex; align-items: center; gap: 0.5rem;">
                        <i class="ri-refresh-line"></i> Clear
                    </a>
                </div>
            </form>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success">
                <?php
                switch ($_GET['success']) {
                    case 'verified':
                        echo "Order verified successfully!";
                        break;
                    case 'paid':
                        echo "Order marked as paid successfully!";
                        break;
                    case 'refunded':
                        echo "Order refunded successfully!";
                        break;
                    case 'picked_up':
                        echo "Order marked as picked up successfully!";
                        break;
                    case 'pickup_set':
                        echo "Pickup date set successfully!";
                        break;
                    default:
                        echo "Action completed successfully!";
                }
                ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-error">
                <?php
                switch ($_GET['error']) {
                    case 'no_date':
                        echo "Please select a pickup date.";
                        break;
                    case 'update_failed':
                        echo "Failed to update order. Please try again.";
                        break;
                    default:
                        echo "An error occurred. Please try again.";
                }
                ?>
            </div>
        <?php endif; ?>

        <div class="orders-content">
            <?php if (empty($orders)): ?>
                <div class="empty-state">
                    <div class="empty-icon">
                        <i class="ri-shopping-bag-line"></i>
                    </div>
                    <h3>No orders found</h3>
                    <p>Orders will appear here when customers place them.</p>
                </div>
            <?php else: ?>
                <div class="orders-grid">
                    <?php foreach ($orders as $o): ?>
                    <div class="order-card">
                        <div class="order-header">
                            <div class="order-id">Order #<?php echo $o['id']; ?></div>
                            <div class="status-badges">
                                <span class="order-status status-<?php echo strtolower($o['order_status']); ?>">
                                    <?php echo ucfirst($o['order_status']); ?>
                                </span>
                                <span class="payment-badge payment-<?php echo strtolower(str_replace(' ', '-', $o['payment_method'])); ?>">
                                    <?php 
                                    switch(strtolower($o['payment_method'])) {
                                        case 'gcash':
                                            echo '<i class="ri-smartphone-line"></i> GCash';
                                            break;
                                        case 'cash on delivery':
                                        case 'cod':
                                            echo '<i class="ri-hand-coin-line"></i> COD';
                                            break;
                                        case 'bank transfer':
                                            echo '<i class="ri-bank-line"></i> Bank';
                                            break;
                                        default:
                                            echo '<i class="ri-money-dollar-circle-line"></i> ' . $o['payment_method'];
                                    }
                                    ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="order-details">
                            <div class="order-info">
                                <div class="info-row">
                                    <i class="ri-calendar-line"></i>
                                    <span><?php echo date('M d, Y H:i', strtotime($o['created_at'])); ?></span>
                                </div>
                                <div class="info-row">
                                    <i class="ri-user-line"></i>
                                    <span><?php echo htmlspecialchars($o['student_name'] ?? $o['email']); ?></span>
                                </div>
                                <div class="info-row">
                                    <i class="ri-shirt-line"></i>
                                    <span><?php echo htmlspecialchars($o['product_name'] ?? 'Unknown'); ?></span>
                                </div>
                                <div class="info-row">
                                    <i class="ri-hashtag"></i>
                                    <span>Qty: <?php echo (int)$o['quantity']; ?></span>
                                </div>
                                <div class="info-row total-amount">
                                    <i class="ri-money-dollar-circle-line"></i>
                                    <span>₱<?php echo number_format((float)$o['total_amount'], 2); ?></span>
                                </div>
                                <?php if (!empty($o['pickup_date'])): ?>
                                <div class="info-row">
                                    <i class="ri-calendar-check-line"></i>
                                    <span>Pickup: <?php echo htmlspecialchars($o['pickup_date']); ?></span>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="order-actions">
                            <?php if (strtolower($o['order_status']) === 'picked up'): ?>
                            <!-- Only show receipt button for picked up orders -->
                            <form method="GET" action="print_receipt.php" target="_blank" style="display:inline;">
                                <input type="hidden" name="order_id" value="<?php echo $o['id']; ?>" />
                                <input type="hidden" name="action" value="receipt" />
                                <button type="submit" class="action-btn receipt-btn">
                                    <i class="ri-printer-line"></i> Receipt
                                </button>
                            </form>
                            <?php else: ?>
                            <!-- Show normal buttons for non-picked up orders -->
                            <?php if (strtolower($o['order_status']) !== 'verified' && strtolower($o['order_status']) !== 'cancelled' && strtolower($o['order_status']) !== 'paid' && strtolower($o['order_status']) !== 'refunded'): ?>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="action" value="verify" />
                                <input type="hidden" name="order_id" value="<?php echo $o['id']; ?>" />
                                <button type="submit" class="action-btn verify-btn">
                                    <i class="ri-check-line"></i> Verify
                                </button>
                            </form>
                            <?php endif; ?>
                            
                            <?php if (strtolower($o['order_status']) !== 'paid' && strtolower($o['order_status']) !== 'cancelled' && strtolower($o['order_status']) !== 'refunded'): ?>
                            <form method="GET" action="print_receipt.php" target="_blank" style="display:inline;">
                                <input type="hidden" name="order_id" value="<?php echo $o['id']; ?>" />
                                <input type="hidden" name="action" value="paid" />
                                <button type="submit" class="action-btn paid-btn">
                                    <i class="ri-bank-card-line"></i> Mark Paid
                                </button>
                            </form>
                            <?php endif; ?>
                            
                            <?php if (strtolower($o['order_status']) === 'paid'): ?>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="action" value="mark_picked_up" />
                                <input type="hidden" name="order_id" value="<?php echo $o['id']; ?>" />
                                <button type="submit" class="action-btn pickup-btn">
                                    <i class="ri-check-double-line"></i> Picked Up
                                </button>
                            </form>
                            <button type="button" class="action-btn refund-btn" onclick="confirmRefund(<?php echo $o['id']; ?>, '<?php echo htmlspecialchars($o['product_name'] ?? 'Unknown', ENT_QUOTES); ?>')">
                                <i class="ri-refund-2-line"></i> Refund
                            </button>
                            <form method="GET" action="print_receipt.php" target="_blank" style="display:inline;">
                                <input type="hidden" name="order_id" value="<?php echo $o['id']; ?>" />
                                <input type="hidden" name="action" value="receipt" />
                                <button type="submit" class="action-btn receipt-btn">
                                    <i class="ri-printer-line"></i> Receipt
                                </button>
                            </form>
                            <?php endif; ?>
                            
                            <?php if (strtolower($o['order_status']) === 'refunded'): ?>
                            <form method="GET" action="print_receipt.php" target="_blank" style="display:inline;">
                                <input type="hidden" name="order_id" value="<?php echo $o['id']; ?>" />
                                <input type="hidden" name="action" value="refund" />
                                <button type="submit" class="action-btn receipt-btn">
                                    <i class="ri-printer-line"></i> Refund Receipt
                                </button>
                            </form>
                            <?php endif; ?>
                            <?php endif; ?>
                            
                            <?php if (strtolower($o['order_status']) !== 'cancelled' && strtolower($o['order_status']) !== 'picked up'): ?>
                            <div class="pickup-section">
                                <form method="POST" class="pickup-form">
                                    <input type="hidden" name="action" value="set_pickup" />
                                    <input type="hidden" name="order_id" value="<?php echo $o['id']; ?>" />
                                    <input type="date" name="pickup_date" class="pickup-input" 
                                           value="<?php echo !empty($o['pickup_date']) ? htmlspecialchars($o['pickup_date']) : ''; ?>" />
                                    <button type="submit" class="action-btn date-btn">
                                        <i class="ri-calendar-line"></i> Set Date
                                    </button>
                                </form>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="main.js"></script>
    <script>
        // Refund confirmation function
        function confirmRefund(orderId, productName) {
            const confirmation = confirm(
                `Are you sure you want to refund this order?\n\n` +
                `Order ID: #${orderId}\n` +
                `Product: ${productName}\n\n` +
                `This action will:\n` +
                `• Mark the order as refunded\n` +
                `• Restore the stock quantity\n` +
                `• Cannot be undone`
            );
            
            if (confirmation) {
                // Create and submit a form for the refund action
                const form = document.createElement('form');
                form.method = 'POST';
                form.style.display = 'none';
                
                const actionInput = document.createElement('input');
                actionInput.type = 'hidden';
                actionInput.name = 'action';
                actionInput.value = 'mark_refunded';
                
                const orderIdInput = document.createElement('input');
                orderIdInput.type = 'hidden';
                orderIdInput.name = 'order_id';
                orderIdInput.value = orderId;
                
                form.appendChild(actionInput);
                form.appendChild(orderIdInput);
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
</body>
</html>
