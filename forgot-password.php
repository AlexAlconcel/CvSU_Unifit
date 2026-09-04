<?php
session_start();
require_once 'config/database.php';

$success_message = '';
$error_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize_input($_POST['email']);
    $studentId = sanitize_input($_POST['studentId']);
    
    try {
        // Check if user exists
        $stmt = $pdo->prepare("SELECT * FROM studlog_tbl WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user) {
            // Generate reset token
            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            // Store reset token
            $stmt = $pdo->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)");
            $stmt->execute([$email, $token, $expires]);
            
            // In a real application, you would send an email here
            // For now, we'll just show a success message
            $success_message = "Password reset instructions have been sent to your email address.";
        } else {
            $error_message = "No account found with that email address.";
        }
    } catch (PDOException $e) {
        $error_message = "An error occurred. Please try again.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link
      href="https://cdn.jsdelivr.net/npm/remixicon@4.3.0/fonts/remixicon.css"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="styles.css" />
    <title>Forgot Password - CvSU Unifit</title>
  </head>
  <body>
    <nav>
      <div class="nav__header">
        <div class="nav__logo">
          <a href="home.php" class="logo">CvSU Unifit</a>
        </div>
        <div class="nav__menu__btn" id="menu-btn">
          <i class="ri-menu-line"></i>
        </div>
      </div>
      <ul class="nav__links" id="nav-links">
        <li><a href="home.php">Home</a></li>
        <li><a href="products.php">Shop</a></li>
        <li><a href="#" class="signin-btn" onclick="openUserTypeModal()">Sign In</a></li>
      </ul>
      <div class="nav__search" id="nav-search">
        <input type="text" placeholder="Search" />
        <span><i class="ri-search-2-line"></i></span>
      </div>
    </nav>

    <div class="login-container">
      <div class="login-card">
        <div class="login-header">
          <i class="ri-lock-password-line forgot-icon"></i>
          <h2>Forgot Password</h2>
          <p>Enter your email address to reset your password</p>
        </div>
        
        <?php if ($success_message): ?>
          <div class="success-message">
            <?php echo htmlspecialchars($success_message); ?>
          </div>
        <?php endif; ?>
        
        <?php if ($error_message): ?>
          <div class="error-message">
            <?php echo htmlspecialchars($error_message); ?>
          </div>
        <?php endif; ?>
        
        <form id="forgotPasswordForm" class="login-form" method="POST">
          <div class="form-group">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" placeholder="Enter your email address" required>
          </div>
          
          <div class="form-group">
            <label for="studentId">Student ID (Optional)</label>
            <input type="text" id="studentId" name="studentId" placeholder="Enter your student ID">
          </div>
          
          <button type="submit" class="login-btn">
            <i class="ri-mail-send-line"></i>
            Send Reset Link
          </button>
        </form>
        
        <div class="login-footer">
          <div class="login-links">
            <a href="student-login.php" class="back-to-login">Back to Login</a>
            <a href="create-account.php" class="create-account-link">Create Account</a>
          </div>
          <a href="home.php" class="back-link">
            <i class="ri-arrow-left-line"></i>
            Back to Home
          </a>
        </div>
      </div>
    </div>

    <script src="main.js"></script>
  </body>
</html> 