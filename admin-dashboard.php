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
            header('Location: admin-dashboard.php?success=verified&order_id=' . $orderId);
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
            header('Location: admin-dashboard.php?success=paid&order_id=' . $orderId);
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
            header('Location: admin-dashboard.php?success=refunded&order_id=' . $orderId);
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
                header('Location: admin-dashboard.php?success=pickup_set&order_id=' . $orderId);
                exit();
            } else {
                header('Location: admin-dashboard.php?error=no_date');
                exit();
            }
        }
    } catch (PDOException $e) {
        error_log('Order update failed: ' . $e->getMessage());
        header('Location: admin-dashboard.php?error=update_failed');
        exit();
    }

    header('Location: admin-dashboard.php');
    exit();
}

// Get admin information
$admin_id = $_SESSION['user_id'];
$admin_name = $_SESSION['name'];
$admin_username = $_SESSION['username'];
$admin_email = $_SESSION['email'];

// Fetch statistics
try {
    // Count total products
    $stmt = $pdo->query("SELECT COUNT(*) as total_products FROM products");
    $total_products = $stmt->fetch()['total_products'];
    
    // Count total orders
    $stmt = $pdo->query("SELECT COUNT(*) as total_orders FROM orders");
    $total_orders = $stmt->fetch()['total_orders'];
    
    // Count total students
    $stmt = $pdo->query("SELECT COUNT(*) as total_students FROM studlog_tbl");
    $total_students = $stmt->fetch()['total_students'];
    
        // Calculate total revenue (only include PAID orders, exclude refunded)
        $stmt = $pdo->query("SELECT SUM(total_amount) as total_revenue FROM orders WHERE LOWER(order_status) = 'paid'");
        $total_revenue = $stmt->fetch()['total_revenue'] ?? 0;
    // Get product stocks with low quantity (<= 5), join products for name
    $stmt = $pdo->query("SELECT ps.product_id, ps.size, ps.quantity, p.name as product_name FROM product_stock ps JOIN products p ON ps.product_id = p.id WHERE ps.quantity <= 5 ORDER BY ps.quantity ASC");
    $low_stock_products = $stmt->fetchAll();
    // Get orders list for management
    $stmt = $pdo->query("SELECT o.*, p.name as product_name, s.name as student_name 
                        FROM orders o 
                        LEFT JOIN products p ON o.product_id = p.id 
                        LEFT JOIN studlog_tbl s ON o.user_id = s.id 
                        ORDER BY o.created_at DESC");
    $orders = $stmt->fetchAll();

    // Get recent orders for cards
    $recent_orders = array_slice($orders, 0, 5);
    
} catch (PDOException $e) {
    error_log("Database error in admin-dashboard.php: " . $e->getMessage());
    $total_products = 0;
    $total_orders = 0;
    $total_students = 0;
        $total_revenue = 0;
        $low_stock_products = [];
    $orders = [];
    $recent_orders = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@4.3.0/fonts/remixicon.css" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
    <title>Admin Dashboard - CvSU Unifit</title>
    <style>
        .admin-dashboard {padding: 2rem; background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); min-height: calc(100vh - 80px);}        
        .dashboard-header { background: var(--white); padding: 2rem; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); margin-bottom: 2rem;}
        .dashboard-header h1 { color: #2d872d; margin-bottom: 0.5rem;}
        .admin-info { display: flex; align-items: center; gap: 1rem; margin-bottom: 1rem;}
        .admin-avatar { width: 50px; height: 50px; background: var(--primary-color); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: var(--white); font-size: 1.5rem; font-weight: bold;}
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;}
        .stat-card { background: var(--white); padding: 1.5rem; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); text-align: center;}
        .stat-card i { font-size: 2.5rem; color: #18891d; margin-bottom: 1rem;}
        .stat-card h3 { font-size: 2rem; color: var(--text-dark); margin-bottom: 0.5rem;}
        .stat-card p { color: var(--text-light); font-size: 0.9rem;}
        .dashboard-content { display: grid; grid-template-columns: 2fr 1fr; gap: 2rem;}
        .recent-orders { background: var(--white); padding: 1.5rem; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);}        
        .recent-orders h3 { color: var(--text-dark); margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;}
        .order-item { padding: 1rem; border-bottom: 1px solid #f0f0f0; display: flex; justify-content: space-between; align-items: center;}
        .order-item:last-child { border-bottom: none;}
        .order-info h4 { color: var(--text-dark); margin-bottom: 0.25rem;}
        .order-info p { color: var(--text-light); font-size: 0.9rem;}
        .order-status { padding: 0.25rem 0.75rem; border-radius: 15px; font-size: 0.8rem; font-weight: 500;}
        .status-pending { background: #fff3cd; color: #856404;}
        .status-verified { background: #d4edda; color: #155724;}
        .status-paid { background: #d1ecf1; color: #0c5460;}
        .status-refunded { background: #f8d7da; color: #721c24;}
        .quick-actions { background: var(--white); padding: 1.5rem; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);}        
        .quick-actions h3 { color: var(--text-dark); margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;}
        .action-btn { display: flex; align-items: center; gap: 0.75rem; padding: 1rem; background: var(--extra-light); border: none; border-radius: 8px; color: var(--text-dark); text-decoration: none; margin-bottom: 0.75rem; transition: all 0.3s ease; width: 100%;}
        .action-btn:hover { background: var(--primary-color); color: var(--white); transform: translateY(-2px);}
        .action-btn i { font-size: 1.2rem;}
        .orders-manage { background: var(--white); padding: 1.5rem; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);}        
        table.orders-table { width: 100%; border-collapse: collapse;}
        table.orders-table th, table.orders-table td { padding: 0.75rem; border-bottom: 1px solid #eee; text-align: left; font-size: 0.95rem;}
        table.orders-table th { background: var(--extra-light);}
        .orders-actions { display: flex; gap: 0.5rem; align-items: center;}
        .btn { padding: 0.4rem 0.7rem; border-radius: 6px; border: 1px solid transparent; cursor: pointer; font-size: 0.85rem;}
        .btn-verify { background: #e7f5e8; color: #1b5e20; border-color: #b6e1b8;}
        .btn-verify:hover { background: #d3efd5;}
        .btn-date { background: #e8f0fe; color: #1a73e8; border-color: #c6dafc;}
        .btn-date:hover { background: #dbe6fd;}
        .btn-refund { background: #fdecea; color: #b71c1c; border-color: #f5c6cb;}
        .btn-refund:hover { background: #fbd5d0;}
        .btn-view { background: #f8f9fa; color: #6c757d; border-color: #dee2e6;}
        .btn-view:hover { background: #e9ecef;}
        .pickup-input { padding: 0.3rem 0.4rem; border: 1px solid #ddd; border-radius: 4px;}
        
        /* Improved Alert System */
        .alert-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            max-width: 400px;
        }
        
        .alert {
            background: white;
            border-radius: 12px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.12);
            padding: 16px 20px;
            margin-bottom: 12px;
            border-left: 4px solid;
            display: flex;
            align-items: center;
            gap: 12px;
            transform: translateX(100%);
            opacity: 0;
            transition: all 0.3s cubic-bezier(0.68, -0.55, 0.265, 1.55);
            animation: slideInRight 0.5s ease forwards;
        }
        
        .alert.show {
            transform: translateX(0);
            opacity: 1;
        }
        
        .alert.hide {
            transform: translateX(100%);
            opacity: 0;
        }
        
        .alert-success {
            border-left-color: #10b981;
            background: linear-gradient(135deg, #ecfdf5 0%, #f0fdf4 100%);
        }
        
        .alert-error {
            border-left-color: #ef4444;
            background: linear-gradient(135deg, #fef2f2 0%, #fef2f2 100%);
        }
        
        .alert-warning {
            border-left-color: #f59e0b;
            background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%);
        }
        
        .alert-info {
            border-left-color: #3b82f6;
            background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
        }
        
        .alert-icon {
            font-size: 20px;
            flex-shrink: 0;
        }
        
        .alert-success .alert-icon {
            color: #10b981;
        }
        
        .alert-error .alert-icon {
            color: #ef4444;
        }
        
        .alert-warning .alert-icon {
            color: #f59e0b;
        }
        
        .alert-info .alert-icon {
            color: #3b82f6;
        }
        
        .alert-content {
            flex: 1;
        }
        
        .alert-title {
            font-weight: 600;
            font-size: 14px;
            margin-bottom: 2px;
            color: #1f2937;
        }
        
        .alert-message {
            font-size: 13px;
            color: #6b7280;
            line-height: 1.4;
        }
        
        .alert-close {
            background: none;
            border: none;
            color: #9ca3af;
            cursor: pointer;
            padding: 4px;
            border-radius: 4px;
            transition: all 0.2s ease;
            flex-shrink: 0;
        }
        
        .alert-close:hover {
            background: rgba(0, 0, 0, 0.05);
            color: #6b7280;
        }
        
        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        @keyframes slideOutRight {
            from {
                transform: translateX(0);
                opacity: 1;
            }
            to {
                transform: translateX(100%);
                opacity: 0;
            }
        }
        @media (max-width: 768px) { .dashboard-content { grid-template-columns: 1fr;} .stats-grid { grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));} }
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
            <li><a href="admin-dashboard.php" class="active">Dashboard</a></li>
            <li><a href="manage_products.php">Manage Products</a></li>
            <li><a href="manage_students.php">Manage Students</a></li>
            <li><a href="manage_orders.php#orders">Manage Orders</a></li>
            <li><a href="logout.php" class="signin-btn">Logout</a></li>
        </ul>
    </nav>

    <div class="admin-dashboard">
        <div class="dashboard-header">
            <div class="admin-info">
                <div class="admin-avatar"><?php echo strtoupper(substr($admin_name, 0, 1)); ?></div>
                <div>
                    <h1>Welcome, <?php echo htmlspecialchars($admin_name); ?>!</h1>
                    <p>Admin Dashboard - CvSU Unifit Management System</p>
                </div>
            </div>
            
            <!-- Alert Container for Dynamic Alerts -->
            <div id="alertContainer" class="alert-container"></div>
        </div>

        <div class="stats-grid" style="grid-template-columns: repeat(2, 1fr); gap: 1.5rem;">
            <div class="stat-card"><i class="ri-shopping-bag-line"></i><h3><?php echo $total_products; ?></h3><p>Total Products</p></div>
            <div class="stat-card"><i class="ri-shopping-cart-line"></i><h3><?php echo $total_orders; ?></h3><p>Total Orders</p></div>
            <div class="stat-card"><i class="ri-user-line"></i><h3><?php echo $total_students; ?></h3><p>Total Students</p></div>
            <div class="stat-card"><i class="ri-money-dollar-circle-line"></i><h3>₱<?php echo number_format($total_revenue, 2); ?></h3><p>Total Revenue</p></div>
        </div>

        <div class="dashboard-content">
            <div>
                <div class="recent-orders" style="background: var(--white); padding: 1.5rem; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); height: 400px; display: flex; flex-direction: column;">
                    <h3 style="margin-bottom: 1.2rem;"><i class="ri-time-line"></i> Recent Orders</h3>
                    <div style="flex: 1; overflow-y: auto; padding-right: 0.5rem;">
                        <?php if (empty($recent_orders)): ?>
                            <p>No recent orders found.</p>
                        <?php else: ?>
                            <?php foreach ($recent_orders as $order): ?>
                                <div class="order-item">
                                    <div class="order-info">
                                        <h4><?php echo htmlspecialchars($order['product_name'] ?? 'Unknown Product'); ?></h4>
                                        <p>Order #<?php echo $order['id']; ?> - <?php echo date('M d, Y', strtotime($order['created_at'])); ?></p>
                                        <p>Customer: <?php echo htmlspecialchars($order['student_name'] ?? $order['email']); ?></p>
                                    </div>
                                    <div class="order-status status-<?php echo strtolower($order['order_status']); ?>"><?php echo ucfirst($order['order_status']); ?></div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

            </div>

            <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                <div class="stock-reminder" style="background: var(--white); padding: 1.5rem; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 0.5rem; height: 400px; display: flex; flex-direction: column;">
                    <h3 style="color: #d51e1e; margin-bottom: 1.2rem; font-size: 1.35rem; letter-spacing: 0.5px;"><i class="ri-alert-line"></i> Stock Reminders</h3>
                    <div style="flex: 1; overflow-y: auto; padding-right: 0.5rem;">
                        <?php if (empty($low_stock_products)): ?>
                            <p style="color: #888; font-size: 1.05rem; margin: 0 0 0.5rem 0;">All products have sufficient stock.</p>
                        <?php else: ?>
                            <ul style="list-style: none; padding: 0; margin: 0;">
                            <?php foreach ($low_stock_products as $prod): ?>
                                <li style="margin-bottom: 0.75rem; padding: 0.5rem 0.5rem 0.5rem 0; color: #254d4d; font-size: 1.08rem; border-bottom: 1px solid #f0f0f0;">
                                    <strong style="color: #1a73e8; font-size: 1.1rem; letter-spacing: 0.5px;"><?php echo htmlspecialchars($prod['product_name']); ?></strong>
                                    <?php if (!empty($prod['size'])): ?>
                                        <span style="color: #555; font-size: 1rem; margin-left: 6px;">(Size: <?php echo htmlspecialchars($prod['size']); ?>)</span>
                                    <?php endif; ?>
                                    <span style="color: #e67e22; font-weight: bold; font-size: 1.08rem; margin-left: 10px;">Only <?php echo (int)$prod['quantity']; ?> left!</span>
                                </li>
                            <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="main.js"></script>
    <script>
        // Improved Alert System
        class AlertSystem {
            constructor() {
                this.container = document.getElementById('alertContainer');
                this.alerts = [];
            }

            show(type, title, message, duration = 5000) {
                const alert = this.createAlert(type, title, message);
                this.container.appendChild(alert);
                this.alerts.push(alert);

                // Trigger animation
                setTimeout(() => {
                    alert.classList.add('show');
                }, 100);

                // Auto remove after duration
                if (duration > 0) {
                    setTimeout(() => {
                        this.hide(alert);
                    }, duration);
                }

                return alert;
            }

            createAlert(type, title, message) {
                const alert = document.createElement('div');
                alert.className = `alert alert-${type}`;
                
                const iconMap = {
                    success: 'ri-check-line',
                    error: 'ri-error-warning-line',
                    warning: 'ri-alert-line',
                    info: 'ri-information-line'
                };

                alert.innerHTML = `
                    <i class="alert-icon ${iconMap[type] || iconMap.info}"></i>
                    <div class="alert-content">
                        <div class="alert-title">${title}</div>
                        <div class="alert-message">${message}</div>
                    </div>
                    <button class="alert-close" onclick="alertSystem.hide(this.parentElement)">
                        <i class="ri-close-line"></i>
                    </button>
                `;

                return alert;
            }

            hide(alert) {
                if (!alert) return;
                
                alert.classList.add('hide');
                setTimeout(() => {
                    if (alert.parentElement) {
                        alert.parentElement.removeChild(alert);
                    }
                    const index = this.alerts.indexOf(alert);
                    if (index > -1) {
                        this.alerts.splice(index, 1);
                    }
                }, 300);
            }

            hideAll() {
                this.alerts.forEach(alert => this.hide(alert));
            }
        }

        // Initialize alert system
        const alertSystem = new AlertSystem();

        // Show alerts based on URL parameters
        document.addEventListener('DOMContentLoaded', function() {
            const urlParams = new URLSearchParams(window.location.search);
            
            if (urlParams.has('success')) {
                const successType = urlParams.get('success');
                let title = 'Success!';
                let message = 'Action completed successfully!';
                
                switch(successType) {
                    case 'verified':
                        title = 'Order Verified';
                        message = 'Order has been verified successfully!';
                        break;
                    case 'pickup_set':
                        title = 'Pickup Date Set';
                        message = 'Pickup date has been set successfully!';
                        break;
                    case 'paid':
                        title = 'Payment Confirmed';
                        message = 'Order has been marked as paid!';
                        break;
                    case 'refunded':
                        title = 'Refund Processed';
                        message = 'Order has been marked as refunded!';
                        break;
                }
                
                alertSystem.show('success', title, message);
                
                // Clean URL
                const newUrl = new URL(window.location);
                newUrl.searchParams.delete('success');
                newUrl.searchParams.delete('order_id');
                window.history.replaceState({}, '', newUrl);
            }
            
            if (urlParams.has('error')) {
                const errorType = urlParams.get('error');
                let title = 'Error!';
                let message = 'An error occurred. Please try again.';
                
                switch(errorType) {
                    case 'no_date':
                        title = 'Missing Date';
                        message = 'Please select a pickup date.';
                        break;
                    case 'update_failed':
                        title = 'Update Failed';
                        message = 'Failed to update order. Please try again.';
                        break;
                }
                
                alertSystem.show('error', title, message);
                
                // Clean URL
                const newUrl = new URL(window.location);
                newUrl.searchParams.delete('error');
                window.history.replaceState({}, '', newUrl);
            }
        });

        // Enhanced confirmation for refund action
        function confirmRefund() {
            return new Promise((resolve) => {
                const confirmDialog = document.createElement('div');
                confirmDialog.style.cssText = `
                    position: fixed;
                    top: 0;
                    left: 0;
                    width: 100%;
                    height: 100%;
                    background: rgba(0, 0, 0, 0.5);
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    z-index: 10000;
                `;
                
                confirmDialog.innerHTML = `
                    <div style="
                        background: white;
                        padding: 24px;
                        border-radius: 12px;
                        max-width: 400px;
                        text-align: center;
                        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
                    ">
                        <i class="ri-refund-2-line" style="font-size: 48px; color: #dc3545; margin-bottom: 16px;"></i>
                        <h3 style="margin: 0 0 8px 0; color: #1f2937;">Confirm Refund</h3>
                        <p style="margin: 0 0 24px 0; color: #6b7280; line-height: 1.5;">
                            Are you sure you want to mark this order as refunded? 
                            This action will generate a refund receipt and update the revenue.
                        </p>
                        <div style="display: flex; gap: 12px; justify-content: center;">
                            <button id="cancelRefundBtn" 
                                    style="
                                        padding: 10px 20px;
                                        border: 1px solid #d1d5db;
                                        background: white;
                                        color: #374151;
                                        border-radius: 8px;
                                        cursor: pointer;
                                        font-weight: 500;
                                    ">
                                Cancel
                            </button>
                            <button id="confirmRefundBtn" 
                                    style="
                                        padding: 10px 20px;
                                        border: none;
                                        background: #dc3545;
                                        color: white;
                                        border-radius: 8px;
                                        cursor: pointer;
                                        font-weight: 500;
                                    ">
                                Confirm Refund
                            </button>
                        </div>
                    </div>
                `;
                
                document.body.appendChild(confirmDialog);
                
                // Add event listeners
                document.getElementById('cancelRefundBtn').addEventListener('click', function() {
                    document.body.removeChild(confirmDialog);
                    resolve(false);
                });
                
                document.getElementById('confirmRefundBtn').addEventListener('click', function() {
                    document.body.removeChild(confirmDialog);
                    resolve(true);
                });
                
                // Close on backdrop click
                confirmDialog.addEventListener('click', function(e) {
                    if (e.target === confirmDialog) {
                        document.body.removeChild(confirmDialog);
                        resolve(false);
                    }
                });
            });
        }

        // Override the refund button click
        document.addEventListener('DOMContentLoaded', function() {
            // Function to attach event listeners to refund buttons
            function attachRefundListeners() {
                const refundButtons = document.querySelectorAll('.btn-refund');
                refundButtons.forEach(button => {
                    // Remove existing listeners to prevent duplicates
                    button.removeEventListener('click', handleRefundClick);
                    button.addEventListener('click', handleRefundClick);
                });
            }

            // Handle refund button click
            async function handleRefundClick(e) {
                e.preventDefault();
                
                const confirmed = await confirmRefund();
                if (confirmed) {
                    // Submit the form
                    const form = this.closest('form');
                    if (form) {
                        form.submit();
                    }
                }
            }

            // Initial attachment
            attachRefundListeners();

            // Re-attach listeners after any dynamic content changes
            const observer = new MutationObserver(function(mutations) {
                mutations.forEach(function(mutation) {
                    if (mutation.type === 'childList') {
                        attachRefundListeners();
                    }
                });
            });

            // Start observing
            observer.observe(document.body, {
                childList: true,
                subtree: true
            });
        });
    </script>
</body>
</html> 