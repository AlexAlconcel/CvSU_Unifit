<?php
session_start();
require_once 'config/database.php';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $studentId = sanitize_input($_POST['studentId']);
    $password = $_POST['password'];
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM studlog_tbl WHERE student_number = ?");
        $stmt->execute([$studentId]);
        $user = $stmt->fetch();
        
        if ($user && isset($user['status']) && strtolower($user['status']) === 'disabled') {
            $error = "Your account is disabled. Please contact the administrator.";
        } elseif ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_type'] = 'student';
            $_SESSION['student_number'] = $user['student_number'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['course'] = $user['course'];
            $_SESSION['level'] = $user['level'];
            
            header('Location: home.php');
            exit();
        } else {
            $error = "Invalid student ID or password.";
        }
    } catch (PDOException $e) {
        $error = "Login failed. Please try again.";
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
    <title>Student Login - CvSU Unifit</title>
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
          <i class="ri-user-line student-icon"></i>
          <h2>Student Login</h2>
          <p>Enter your student credentials to access your account</p>
        </div>
        
        <?php if (isset($error)): ?>
          <div class="error-message">
            <?php echo htmlspecialchars($error); ?>
          </div>
        <?php endif; ?>
        
        <form id="studentLoginForm" class="login-form" method="POST">
          <div class="form-group">
            <label for="studentId">Student ID</label>
            <input type="text" id="studentId" name="studentId" placeholder="Enter your student ID" required>
          </div>
          
          <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" placeholder="Enter password" required>
          </div>
          
          <div class="form-group">
            <label class="checkbox-label">
              <input type="checkbox" id="rememberStudent" name="rememberStudent">
              <span class="checkmark"></span>
              Remember me
            </label>
          </div>
          
          <button type="submit" class="login-btn">
            <i class="ri-login-box-line"></i>
            Login
          </button>
        </form>
        
        <div class="login-footer">
          <div class="login-links">
            <a href="forgot-password.php" class="forgot-link">Forgot Password?</a>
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