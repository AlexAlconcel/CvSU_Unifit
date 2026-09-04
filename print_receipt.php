<?php
session_start();
require_once 'config/database.php';

// Allow admins and students (students can only view their own receipts)
if (!is_logged_in() || (!is_admin() && !is_student())) {
    header('Location: index.php');
    exit();
}

$orderId = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
$action = isset($_GET['action']) ? strtolower($_GET['action']) : '';

// Supported actions: paid/refund (admin only), view (students or admin), and receipt (admin only)
if (!$orderId || !in_array($action, ['paid', 'refund', 'view', 'receipt'])) {
    echo 'Invalid request.';
    exit();
}

try {
    // Fetch order details with joins
    $stmt = $pdo->prepare("SELECT o.*, p.name AS product_name, p.price AS unit_price, s.name AS student_name, s.student_number AS student_number
                           FROM orders o
                           LEFT JOIN products p ON o.product_id = p.id
                           LEFT JOIN studlog_tbl s ON o.user_id = s.id
                           WHERE o.id = ? LIMIT 1");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch();
    if (!$order) {
        echo 'Order not found.';
        exit();
    }

    // Authorization: students can only access their own orders
    if (is_student() && (int)$order['user_id'] !== (int)$_SESSION['user_id']) {
        echo 'Unauthorized access.';
        exit();
    }

    // For refund receipts, we don't update the status here since it's already updated in admin dashboard
    // This is just for viewing/printing the receipt
    if (is_admin() && $action === 'paid' && strtolower($order['order_status']) !== 'paid') {
        $updateStmt = $pdo->prepare("UPDATE orders SET order_status = 'paid' WHERE id = ?");
        $updateStmt->execute([$orderId]);
        $order['order_status'] = 'paid';
    }
} catch (PDOException $e) {
    echo 'Database error.';
    exit();
}

$isRefund = $action === 'refund';
$title = $action === 'view' ? 'Order Receipt' : ($isRefund ? 'Refund Receipt' : ($action === 'receipt' ? 'Order Receipt' : 'Payment Receipt'));
$amountSign = $isRefund ? '-' : '';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($title); ?> - Order #<?php echo $orderId; ?></title>
    <style>
        :root {
            --primary: #1a73e8;
            --text: #2b2b2b;
            --muted: #6b7280;
            --border: #e5e7eb;
            --dot: #e6e6e6;
            --success-bg: #e6f6ec;
            --success-fg: #0b7d4a;
            --info-bg: #e6f4f9;
            --info-fg: #0c5460;
            --danger-bg: #fdecef;
            --danger-fg: #9b2424;
        }
        * { box-sizing: border-box; }
        body { font-family: system-ui, -apple-system, Segoe UI, Roboto, Helvetica, Arial, sans-serif; margin: 16px; color: var(--text); }
        .receipt { max-width: 460px; margin: 0 auto; border: 1px solid var(--border); border-radius: 10px; padding: 14px; }
        .brand-wrap { text-align: center; }
        .brand { font-size: 20px; font-weight: 700; margin: 2px 0; }
        .subtle { font-size: 12px; color: var(--muted); }
        .title { text-align: center; font-size: 16px; letter-spacing: 1px; margin: 14px 0 10px; font-weight: 700; }
        .rule { height: 1px; background: var(--border); margin: 8px 0 6px; }
        .kv { margin-top: 6px; }
        .row { display: grid; grid-template-columns: 1fr auto; gap: 12px; align-items: center; padding: 6px 0; position: relative; }
        .row:after { content: ""; position: absolute; left: 0; right: 0; bottom: 0; border-bottom: 1px dotted var(--dot); }
        .key { font-size: 12px; color: var(--muted); text-transform: none; }
        .val { font-size: 13px; font-weight: 700; color: var(--text); text-align: right; }
        .pill { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; }
        .pill-paid { background: var(--info-bg); color: var(--info-fg); }
        .pill-picked-up { background: #f3e8ff; color: #6b46c1; }
        .pill-refunded { background: var(--danger-bg); color: var(--danger-fg); }
        .refund-notice { 
            background: linear-gradient(135deg, #fef2f2 0%, #fdecef 100%);
            border: 1px solid #fecaca;
            border-radius: 8px;
            padding: 12px;
            margin: 12px 0;
            text-align: center;
            color: #991b1b;
            font-weight: 600;
            font-size: 14px;
        }
        .totals { margin-top: 10px; text-align: right; }
        .grand { font-size: 14px; font-weight: 800; }
        .footer { text-align: center; margin-top: 14px; font-size: 11px; color: var(--muted); }
        .actions { margin-top: 14px; display: flex; gap: 8px; justify-content: center; }
        .btn { padding: 7px 12px; border: 1px solid var(--border); border-radius: 8px; cursor: pointer; background: #fff; font-size: 12px; }
        .btn-primary { background: var(--primary); color: #fff; border-color: var(--primary); }
        @media print { .actions { display: none; } .receipt { border: 0; padding: 0; } }
    </style>
    <script>
        window.addEventListener('load', function() {
            // Auto-open print dialog
            window.print();
        });
        function closeWindow() { window.close(); }
    </script>
    </head>
<body>
    <div class="receipt">
        <div class="brand-wrap">
            <div class="brand">CvSU Unifit Store</div>
            <div class="subtle">Cavite | Philippines</div>
            <div class="subtle">Phone: —</div>
        </div>

        <div class="title"><?php echo strtoupper(htmlspecialchars($title)); ?></div>
        <?php if ($isRefund): ?>
        <div class="refund-notice">
            <i class="ri-refund-2-line"></i> REFUND PROCESSED
        </div>
        <?php endif; ?>
        <div class="rule"></div>

        <div class="kv">
            <div class="row"><div class="key">Order Number</div><div class="val">#<?php echo $orderId; ?></div></div>
            <div class="row"><div class="key">Order Date</div><div class="val"><?php echo date('Y-m-d H:i', strtotime($order['created_at'])); ?></div></div>
            <div class="row"><div class="key">Status</div><div class="val">
                <?php 
                $status = strtolower($order['order_status']);
                $statusClass = '';
                $statusIcon = '';
                
                switch($status) {
                    case 'paid':
                        $statusClass = 'pill-paid';
                        $statusIcon = '✓';
                        break;
                    case 'picked up':
                        $statusClass = 'pill-picked-up';
                        $statusIcon = '✓✓';
                        break;
                    case 'refunded':
                        $statusClass = 'pill-refunded';
                        $statusIcon = '↩';
                        break;
                    default:
                        $statusClass = '';
                        $statusIcon = '';
                }
                
                if ($statusClass) {
                    echo '<span class="pill ' . $statusClass . '">' . $statusIcon . ' ' . ucfirst($order['order_status']) . '</span>';
                } else {
                    echo ucfirst($order['order_status']);
                }
                ?>
            </div></div>
        </div>

        <div class="rule" style="margin-top:12px;"></div>

        <div class="kv">
            <div class="row"><div class="key">Name</div><div class="val"><?php echo htmlspecialchars($order['student_name'] ?? 'N/A'); ?></div></div>
            <div class="row"><div class="key">Student Number</div><div class="val"><?php echo htmlspecialchars($order['student_number'] ?? ''); ?></div></div>
        </div>

        <div class="rule" style="margin-top:12px;"></div>

        <div class="kv">
            <div class="row"><div class="key">Product</div><div class="val"><?php echo htmlspecialchars($order['product_name'] ?? 'Unknown'); ?></div></div>
            <div class="row"><div class="key">Size</div><div class="val"><?php echo htmlspecialchars($order['size']); ?></div></div>
            
            <div class="row"><div class="key">Quantity</div><div class="val"><?php echo (int)$order['quantity']; ?></div></div>
            <div class="row"><div class="key">Unit Price</div><div class="val">₱<?php echo number_format((float)($order['unit_price'] ?? 0), 2); ?></div></div>
            <div class="row"><div class="key">Grand Total</div><div class="val">₱<?php echo $amountSign . number_format((float)$order['total_amount'], 2); ?></div></div>
            <div class="row"><div class="key">Payment Method</div><div class="val"><?php echo htmlspecialchars($order['payment_method']); ?></div></div>
            <div class="row"><div class="key">Pickup Date</div><div class="val"><?php echo !empty($order['pickup_date']) ? htmlspecialchars($order['pickup_date']) : '—'; ?></div></div>
        </div>

        <div class="footer">
            <?php if ($isRefund): ?>
                This refund has been processed. Please keep this receipt as proof of refund.
            <?php else: ?>
                Thank you for shopping with us. Please keep this receipt for your records.
            <?php endif; ?>
        </div>

        <div class="actions">
            <button class="btn btn-primary" onclick="window.print()">Print</button>
            <button class="btn" onclick="closeWindow()">Close</button>
        </div>
    </div>
</body>
</html>


