<?php
session_start();
require_once 'config/database.php';

$success_message = '';
$error_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name = sanitize_input($_POST['name']);
    $studentId = sanitize_input($_POST['studentId']);
    $email = sanitize_input($_POST['email']);
    $phoneNumber = sanitize_input($_POST['phoneNumber']);
  $course = sanitize_input($_POST['course']);
    $yearLevel = sanitize_input($_POST['yearLevel']);
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirmPassword'];
    
    try {
        // Check if student number already exists
        $stmt = $pdo->prepare("SELECT id FROM studlog_tbl WHERE student_number = ?");
        $stmt->execute([$studentId]);
        if ($stmt->fetch()) {
            $error_message = "Student ID already exists.";
        } else {
            // Check if email already exists
            $stmt = $pdo->prepare("SELECT id FROM studlog_tbl WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error_message = "Email address already exists.";
            } else {
                // Validate password
                if ($password !== $confirmPassword) {
                    $error_message = "Passwords do not match.";
                } else {
                    // Hash password
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                    
                    // Insert new student
                    $stmt = $pdo->prepare("INSERT INTO studlog_tbl (name, password, email, course, student_number, level, contact_number) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$name, $hashedPassword, $email, $course, $studentId, $yearLevel, $phoneNumber]);
                    
                    $success_message = "Account created successfully! You can now login with your student ID and password.";
                }
            }
        }
    } catch (PDOException $e) {
        $error_message = "Registration failed. Please try again.";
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
    <title>Create Account - CvSU Unifit</title>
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
      <div class="login-card create-account-card">
        <div class="login-header">
          <i class="ri-user-add-line create-icon"></i>
          <h2>Create Account</h2>
          <p>Join CvSU Unifit as a student</p>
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
        
        <form id="createAccountForm" class="login-form" method="POST">
          <div class="form-group">
            <label for="Name">Name</label>
            <input type="text" id="name" name="name" placeholder="Enter your name" required>
          </div>
          <div class="form-group">
            <label for="studentId">Student ID</label>
            <input type="text" id="studentId" name="studentId" placeholder="Enter your student ID" required>
          </div>
          <div class="form-group">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" placeholder="Enter your email address" required>
          </div>
          <div class="form-group">
            <label for="phoneNumber">Phone Number</label>
            <input type="tel" id="phoneNumber" name="phoneNumber" placeholder="Enter your phone number" required>
          </div>
          <div class="form-group">
            <label for="course">Course/Program</label>
            <select id="course" name="course" required>
              <option value="">Select your course</option>
              <option value="BSIT">BS Information Technology</option>
              <option value="BSCS">BS Computer Science</option>
              <option value="BSIS">BS Information Systems</option>
              <option value="BSA">BS Accountancy</option>
              <option value="BSBA">BS Business Administration</option>
              <option value="BSE">BS Education</option>
            </select>
          </div>
          <div class="form-group">
            <label for="yearLevel">Year Level</label>
            <select id="yearLevel" name="yearLevel" required>
              <option value="">Select year level</option>
              <optgroup label="College">
                <option value="1st Year">1st Year</option>
                <option value="2nd Year">2nd Year</option>
                <option value="3rd Year">3rd Year</option>
                <option value="4th Year">4th Year</option>
              </optgroup>
            </select>
          </div>
          <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" placeholder="Create a password" required>
          </div>
          <div class="form-group">
            <label for="confirmPassword">Confirm Password</label>
            <input type="password" id="confirmPassword" name="confirmPassword" placeholder="Confirm your password" required>
          </div>
          <div class="form-group">
            <label class="checkbox-label">
              <input type="checkbox" id="agreeTerms" name="agreeTerms" required>
              <span class="checkmark"></span>
              I agree to the <a href="#" class="terms-link">Terms and Conditions</a>
            </label>
          </div>
          <button type="submit" class="login-btn">
            <i class="ri-user-add-line"></i>
            Create Account
          </button>
        </form>
        
        <div class="login-footer">
          <div class="login-links">
            <a href="student-login.php" class="back-to-login">Already have an account? Login</a>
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