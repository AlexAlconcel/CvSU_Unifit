<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'student') {
    header('Location: student-login.php');
    exit();
}

$userId = $_SESSION['user_id'];

// Fetch cart items for the current user
try {
    $stmt = $pdo->prepare("
        SELECT o.*, p.name as product_name, p.price, p.image_url, p.description
        FROM orders o
        LEFT JOIN products p ON o.product_id = p.id
        WHERE o.user_id = ?
        ORDER BY o.created_at DESC
    ");
    $stmt->execute([$userId]);
    $cartItems = $stmt->fetchAll();
} catch (PDOException $e) {
    $cartItems = [];
    error_log("Error fetching cart items: " . $e->getMessage());
}

// Calculate cart summary
$totalItems = count($cartItems);
$totalAmount = array_sum(array_column($cartItems, 'total_amount'));
$pendingItems = count(array_filter($cartItems, function($item) {
    return strtolower($item['order_status']) === 'pending';
}));
$verifiedItems = count(array_filter($cartItems, function($item) {
    return strtolower($item['order_status']) === 'verified';
}));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Cart - CvSU Unifit</title>
    <link rel="stylesheet" href="styles.css">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
</head>
<body>
    <!-- Navigation -->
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
            <li><a href="home.php">Home</a></li>
            <li><a href="products.php">Shop</a></li>
            <li><a href="cart.php">My Cart</a></li>
            <?php if (is_logged_in() && is_student()): ?>
                <li class="user-profile">
                    <div class="profile-info">
                        <i class="ri-user-line profile-icon"></i>
                        <span class="user-name"><?php echo htmlspecialchars($_SESSION['name']); ?></span>
                    </div>
                    <div class="profile-dropdown">
                        <a href="logout.php" class="dropdown-item">
                            <i class="ri-logout-box-line"></i>
                            Logout
                        </a>
                    </div>
                </li>
            <?php elseif (is_logged_in()): ?>
                <li><a href="logout.php" class="signin-btn">Logout</a></li>
            <?php else: ?>
                <li><a href="#" class="signin-btn" onclick="openUserTypeModal()">Sign In</a></li>
            <?php endif; ?>
        </ul>
    </nav>

    <!-- Cart Section -->
    <section class="cart-section">
        <div class="container">
            <div class="cart-header">
                <h2 class="section-title">
                    <i class="ri-shopping-cart-line"></i>
                    My Cart
                </h2>
                <div class="cart-summary">
                    <div class="summary-item">
                        <span class="summary-label">Total Items:</span>
                        <span class="summary-value"><?php echo $totalItems; ?></span>
                    </div>
                    <div class="summary-item">
                        <span class="summary-label">Total Amount:</span>
                        <span class="summary-value">₱<?php echo number_format($totalAmount, 2); ?></span>
                    </div>
                </div>
            </div>
            
            <?php if (empty($cartItems)): ?>
                <div class="empty-cart">
                    <div class="empty-cart-icon">
                        <i class="ri-shopping-cart-line"></i>
                    </div>
                    <h3>Your cart is empty</h3>
                    <p>Start shopping to add items to your cart!</p>
                    <a href="products.php" class="btn btn-primary">
                        <i class="ri-store-line"></i>
                        Browse Products
                    </a>
                </div>
            <?php else: ?>
                <!-- Cart Stats -->
                <div class="cart-stats">
                    <div class="stat-card">
                        <div class="stat-icon pending">
                            <i class="ri-time-line"></i>
                        </div>
                        <div class="stat-content">
                            <span class="stat-number"><?php echo $pendingItems; ?></span>
                            <span class="stat-label">Pending</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon verified">
                            <i class="ri-check-line"></i>
                        </div>
                        <div class="stat-content">
                            <span class="stat-number"><?php echo $verifiedItems; ?></span>
                            <span class="stat-label">Verified</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon total">
                            <i class="ri-shopping-bag-line"></i>
                        </div>
                        <div class="stat-content">
                            <span class="stat-number"><?php echo $totalItems; ?></span>
                            <span class="stat-label">Total Orders</span>
                        </div>
                    </div>
                </div>

                <!-- Cart Items -->
                <div class="cart-items">
                    <?php foreach ($cartItems as $item): ?>
                        <div class="cart-item" data-order-id="<?php echo $item['id']; ?>" onclick="toggleCartInfo(this)">
                            <div class="cart-item-image">
                                <img src="<?php echo htmlspecialchars($item['image_url']); ?>" 
                                     alt="<?php echo htmlspecialchars($item['product_name']); ?>">
                                <div class="item-overlay">
                                    <span class="item-price">₱<?php echo number_format($item['price'], 2); ?></span>
                                </div>
                            </div>
                            <div class="cart-item-details">
                                <h3 class="cart-item-name"><?php echo htmlspecialchars($item['product_name']); ?></h3>
                                <div class="cart-item-price">₱<?php echo number_format($item['total_amount'], 2); ?></div>
                            </div>
                            
                            <!-- Information Overlay -->
                            <div class="cart-item-info-overlay">
                                <div class="overlay-header">
                                    <div class="order-status">
                                        <span class="status-badge status-<?php echo strtolower($item['order_status']); ?>">
                                            <?php 
                                            switch(strtolower($item['order_status'])) {
                                                case 'verified':
                                                    echo '<i class="ri-check-line"></i> Verified';
                                                    break;
                                                case 'pending':
                                                    echo '<i class="ri-time-line"></i> Pending';
                                                    break;
                                                case 'paid':
                                                    echo '<i class="ri-check-double-line"></i> Paid';
                                                    break;
                                                default:
                                                    echo '<i class="ri-information-line"></i> ' . ucfirst($item['order_status']);
                                            }
                                            ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <div class="overlay-info">
                                    <div class="info-grid">
                                        <div class="info-item">
                                            <span class="info-label">Quantity:</span>
                                            <span class="info-value"><?php echo $item['quantity']; ?></span>
                                        </div>
                                        <div class="info-item">
                                            <span class="info-label">Size:</span>
                                            <span class="info-value"><?php echo htmlspecialchars($item['size']); ?></span>
                                        </div>
                                        
                                        <div class="info-item">
                                            <span class="info-label">Payment:</span>
                                            <span class="info-value"><?php echo htmlspecialchars($item['payment_method']); ?></span>
                                        </div>
                                        
                                        <?php if (!empty($item['pickup_date'])): ?>
                                            <div class="info-item pickup-date">
                                                <span class="info-label">Pickup Date:</span>
                                                <span class="info-value"><?php echo date('M d, Y', strtotime($item['pickup_date'])); ?></span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div class="overlay-total">
                                    <span class="total-label">Total Amount:</span>
                                    <span class="total-value">₱<?php echo number_format($item['total_amount'], 2); ?></span>
                                </div>
                                
                                <!-- Actions -->
                                <div class="overlay-actions">
                                    <?php if (strtolower($item['payment_method']) === 'gcash' && strtolower($item['order_status']) === 'pending'): ?>
                                        <button class="btn btn-success gcash-pay-btn" onclick="event.stopPropagation(); console.log('Button clicked!'); if(typeof openGcashPayment === 'function') { openGcashPayment(<?php echo $item['id']; ?>, '<?php echo addslashes($item['product_name']); ?>', <?php echo $item['total_amount']; ?>, event); } else { alert('openGcashPayment function not found!'); }">
                                            <i class="ri-smartphone-line"></i>
                                            Pay with GCash
                                        </button>
                                    <?php endif; ?>
                                    <?php if (in_array(strtolower($item['order_status']), ['pending','verified','paid'])): ?>
                                        <button class="btn cancel-order-btn" onclick="event.stopPropagation(); cancelOrder(<?php echo $item['id']; ?>, event)">
                                            <i class="ri-close-line"></i>
                                            Cancel Order
                                        </button>
                                    <?php endif; ?>
                                    <?php if (in_array(strtolower($item['order_status']), ['verified','paid'])): ?>
                                        <a class="btn btn-primary" href="print_receipt.php?action=view&order_id=<?php echo $item['id']; ?>" target="_blank" onclick="event.stopPropagation();">
                                            <i class="ri-printer-line"></i>
                                            Receipt
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- GCash Payment Modal -->
    <div id="gcashModal" class="modal">
        <div class="modal-content gcash-modal">
            <div class="modal-header">
                <h3>GCash Payment</h3>
                <span class="close" onclick="closeGcashModal()">&times;</span>
            </div>
            <div class="modal-body">
                <div class="gcash-info">
                    <div class="payment-details">
                        <div class="detail-row">
                            <span class="label">Amount to Pay:</span>
                            <span class="value" id="gcashAmount">₱0.00</span>
                        </div>
                        <div class="detail-row">
                            <span class="label">Reference Number:</span>
                            <span class="value" id="gcashRef">REF-000000</span>
                        </div>
                        <div class="detail-row">
                            <span class="label">Product:</span>
                            <span class="value" id="gcashProduct">Product Name</span>
                        </div>
                    </div>
                    
                    <div class="gcash-form">
                        <div class="form-group">
                            <label for="gcashPhoneInput">GCash Mobile Number:</label>
                            <input type="tel" id="gcashPhoneInput" placeholder="09XXXXXXXXX" maxlength="11" class="form-control">
                            <small class="form-text">Enter your 11-digit GCash mobile number</small>
                        </div>
                        
                        <button type="button" class="btn btn-primary btn-block" onclick="proceedGcashPayment()">
                            <i class="ri-smartphone-line"></i>
                            Send OTP
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- OTP Verification Modal -->
    <div id="otpModal" class="modal">
        <div class="modal-content otp-modal">
            <div class="modal-header">
                <h3>Verify OTP</h3>
                <span class="close" onclick="closeOtpModal()">&times;</span>
            </div>
            <div class="modal-body">
                <div class="otp-info">
                    <p>We've sent a 6-digit verification code to your GCash number:</p>
                    <p class="phone-display" id="otpPhoneDisplay">09XXXXXXXXX</p>
                    
                    <div class="form-group">
                        <label for="otpInput">Enter OTP Code:</label>
                        <input type="text" id="otpInput" placeholder="000000" maxlength="6" class="form-control otp-input">
                    </div>
                    
                    <div class="otp-actions">
                        <button type="button" class="btn btn-success btn-block" onclick="verifyGcashOtp()">
                            <i class="ri-check-line"></i>
                            Verify & Pay
                        </button>
                        
                        <button type="button" class="btn btn-outline-secondary" onclick="event.stopPropagation(); resendOtp();">
                            <i class="ri-refresh-line"></i>
                            Resend OTP
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="main.js"></script>
    <script>
        // Define proceedGcashPayment function for cart page
        function proceedGcashPayment() {
            const phoneNumber = document.getElementById('gcashPhoneInput').value;
            
            // Validate phone number
            if (!phoneNumber || phoneNumber.length !== 11 || !phoneNumber.startsWith('09')) {
                alert('Please enter a valid 11-digit GCash mobile number starting with 09.');
                return;
            }
            
            // Send OTP to GCash number
            const formData = new FormData();
            formData.append('action', 'send_otp');
            formData.append('gcash_number', phoneNumber);
            
            // Show loading state
            const proceedBtn = document.querySelector('#gcashModal .btn-primary');
            const originalText = proceedBtn.textContent;
            proceedBtn.textContent = 'Sending OTP...';
            proceedBtn.disabled = true;
            
            fetch('gcash_payment.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                console.log('OTP Response:', data);
                if (data.success) {
                    // Hide GCash modal and show OTP modal
                    document.getElementById('gcashModal').style.display = 'none';
                    
                    // Format phone number for display
                    const formattedPhone = phoneNumber.replace(/(\d{4})(\d{3})(\d{4})/, '$1 $2 $3');
                    document.getElementById('otpPhoneDisplay').textContent = formattedPhone;
                    document.getElementById('otpInput').value = '';
                    
                    // Store phone number for verification
                    window.currentGcashNumber = phoneNumber;
                    
                    // Show OTP modal
                    document.getElementById('otpModal').style.display = 'flex';
                    document.getElementById('otpModal').style.zIndex = '10000';
                    
                    // Show OTP in direct alert
                    if (data.demo_otp) {
                        alert('Demo OTP Code: ' + data.demo_otp + '\n\nEnter this code in the verification field.');
                    } else {
                        alert('OTP sent to your GCash number. Check your messages.');
                    }
                } else {
                    alert('Error: ' + (data.message || 'Failed to send OTP'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Failed to send OTP. Please try again.');
            })
            .finally(() => {
                proceedBtn.textContent = originalText;
                proceedBtn.disabled = false;
            });
        }
        
        // Define GCash payment function directly on cart page
        function openGcashPayment(orderId, productName, totalAmount, event) {
            console.log('openGcashPayment called with:', { orderId, productName, totalAmount });
            
            if (event) {
                event.stopPropagation();
            }
            
            // Store order data for payment processing
            window.currentOrderData = {
                orderId: orderId,
                productName: productName,
                totalAmount: totalAmount
            };
            
            console.log('currentOrderData set to:', window.currentOrderData);
            
            // Generate reference number
            const refNumber = 'REF-' + Math.random().toString(36).substr(2, 6).toUpperCase();
            
            // Update modal content
            const gcashModal = document.getElementById('gcashModal');
            console.log('gcashModal element:', gcashModal);
            
            if (!gcashModal) {
                console.error('GCash modal not found! Available elements with modal class:', 
                    Array.from(document.querySelectorAll('.modal')).map(m => ({ id: m.id, display: m.style.display })));
                alert('GCash payment system not available. Please refresh the page.');
                return;
            }
            
            const gcashAmount = document.getElementById('gcashAmount');
            const gcashRef = document.getElementById('gcashRef');
            const gcashProduct = document.getElementById('gcashProduct');
            const gcashPhoneInput = document.getElementById('gcashPhoneInput');
            
            console.log('Modal elements found:', { gcashAmount, gcashRef, gcashProduct, gcashPhoneInput });
            
            if (gcashAmount) gcashAmount.textContent = '₱' + totalAmount.toFixed(2);
            if (gcashRef) gcashRef.textContent = refNumber;
            if (gcashProduct) gcashProduct.textContent = productName;
            if (gcashPhoneInput) gcashPhoneInput.value = '';
            
            // Show GCash modal
            gcashModal.style.display = 'flex';
            gcashModal.style.zIndex = '10000';
            document.body.style.overflow = 'hidden';
            
            console.log('GCash modal display set to:', gcashModal.style.display);
            console.log('GCash payment modal should be visible now');
        }
        
        // Define OTP verification function
        function verifyGcashOtp() {
            const otpCode = document.getElementById('otpInput').value;
            
            console.log('Verifying OTP:', otpCode);
            console.log('GCash number:', window.currentGcashNumber);
            
            // Validate OTP format
            if (!otpCode || otpCode.length !== 6 || !/^\d{6}$/.test(otpCode)) {
                alert('Please enter a valid 6-digit OTP code.');
                return;
            }
            
            // Verify OTP with backend
            const formData = new FormData();
            formData.append('action', 'verify_otp');
            formData.append('gcash_number', window.currentGcashNumber);
            formData.append('otp_code', otpCode);
            
            console.log('Sending verification request...');
            
            // Show loading state
            const verifyBtn = document.querySelector('#otpModal .btn-success');
            const originalText = verifyBtn.textContent;
            verifyBtn.textContent = 'Verifying...';
            verifyBtn.disabled = true;
            
            fetch('gcash_payment.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                console.log('OTP verification response:', data);
                if (data.success) {
                    // Close OTP modal
                    document.getElementById('otpModal').style.display = 'none';
                    document.body.style.overflow = 'auto';
                    
                    // Show payment processing
                    alert('OTP Verified! Processing your GCash payment...');
                    
                    // Process payment
                    processGcashPayment();
                } else {
                    console.error('OTP verification failed:', data.message);
                    alert('Verification Failed: ' + (data.message || 'Invalid OTP code'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Verification failed. Please try again.');
            })
            .finally(() => {
                verifyBtn.textContent = originalText;
                verifyBtn.disabled = false;
            });
        }
        
        // Define payment processing function
        function processGcashPayment() {
            if (!window.currentOrderData) {
                alert('No order data found');
                return;
            }

            const formData = new FormData();
            formData.append('action', 'process_payment');
            formData.append('order_id', window.currentOrderData.orderId);

            fetch('gcash_payment.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Payment Successful!\n\nOrder #' + data.order_id + ' has been paid successfully.\nReference: ' + data.payment_reference);
                    
                    // Redirect to cart after a short delay
                    setTimeout(() => {
                        window.location.reload();
                    }, 2000);
                } else {
                    alert('Payment Failed: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Payment error:', error);
                alert('An error occurred while processing payment');
            });
        }
        
        // Define close modal functions
        function closeGcashModal() {
            document.getElementById('gcashModal').style.display = 'none';
            document.body.style.overflow = 'auto';
        }
        
        function closeOtpModal() {
            document.getElementById('otpModal').style.display = 'none';
            document.body.style.overflow = 'auto';
        }
        
        // Define resend OTP function
        function resendOtp() {
            console.log('Resend OTP clicked');
            
            if (!window.currentGcashNumber) {
                alert('No GCash number found. Please start over.');
                return;
            }
            
            console.log('Resending OTP for number:', window.currentGcashNumber);
            
            // Send new OTP
            const formData = new FormData();
            formData.append('action', 'send_otp');
            formData.append('gcash_number', window.currentGcashNumber);
            
            // Show loading state
            const resendBtn = document.querySelector('#otpModal .btn-outline-secondary');
            if (resendBtn) {
                resendBtn.textContent = 'Sending...';
                resendBtn.disabled = true;
            }
            
            fetch('gcash_payment.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                console.log('Resend OTP response:', data);
                if (data.success) {
                    // Clear the old OTP input
                    document.getElementById('otpInput').value = '';
                    
                    if (data.demo_otp) {
                        alert('New Demo OTP Code: ' + data.demo_otp + '\n\nEnter this new code in the verification field.');
                    } else {
                        alert('A new verification code has been sent to your GCash mobile number.');
                    }
                } else {
                    alert('Error: ' + (data.message || 'Failed to resend OTP'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Failed to resend OTP. Please try again.');
            })
            .finally(() => {
                if (resendBtn) {
                    resendBtn.textContent = 'Resend OTP';
                    resendBtn.disabled = false;
                }
            });
        }
        
        // Auto-refresh cart status every 60 seconds (optional - can be disabled)
        // setInterval(function() {
        //     location.reload();
        // }, 60000);
        
        // Add smooth animations
        document.addEventListener('DOMContentLoaded', function() {
            const cartItems = document.querySelectorAll('.cart-item');
            cartItems.forEach((item, index) => {
                item.style.animationDelay = `${index * 0.1}s`;
                item.classList.add('fade-in');
            });
        });
        
        // Toggle cart item information on click (for mobile)
        function toggleCartInfo(cartItem) {
            // Only toggle on mobile devices
            if (window.innerWidth <= 768) {
                cartItem.classList.toggle('show-info');
            }
        }
        
        // Cancel order function
        function cancelOrder(orderId, event) {
            event.stopPropagation(); // Prevent card click
            
            if (confirm('Are you sure you want to cancel this order? This action cannot be undone.')) {
                const formData = new FormData();
                formData.append('action', 'cancel_order');
                formData.append('order_id', orderId);
                
                fetch('cancel_order.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Order cancelled successfully!');
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        alert('Error: ' + (data.message || 'Failed to cancel order.'));
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred while cancelling the order.');
                });
            }
        }
    </script>
</body>
</html>