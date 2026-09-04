<?php
require_once 'config/database.php';

echo "<h2>Adding Admin to Database</h2>";

try {
    // Check if admin already exists
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM adminlog_tbl WHERE username = ?");
    $stmt->execute(['admin']);
    $adminExists = $stmt->fetch()['count'] > 0;
    
    if ($adminExists) {
        echo "<p>⚠️ Admin user already exists in the database.</p>";
        
        // Show existing admin info
        $stmt = $pdo->prepare("SELECT * FROM adminlog_tbl WHERE username = ?");
        $stmt->execute(['admin']);
        $admin = $stmt->fetch();
        
        if ($admin) {
            echo "<h3>Existing Admin Information:</h3>";
            echo "<div style='border: 1px solid #ddd; padding: 15px; border-radius: 8px; background: #f9f9f9; margin: 20px 0;'>";
            echo "<p><strong>Username:</strong> " . htmlspecialchars($admin['username']) . "</p>";
            echo "<p><strong>Name:</strong> " . htmlspecialchars($admin['name']) . "</p>";
            echo "<p><strong>Email:</strong> " . htmlspecialchars($admin['email']) . "</p>";
            echo "<p><strong>PIN:</strong> " . htmlspecialchars($admin['pin_num']) . "</p>";
            echo "</div>";
        }
    } else {
        // Add new admin
        $username = 'admin';
        $password = password_hash('admin123', PASSWORD_DEFAULT);
        $email = 'admin@cvsu.edu.ph';
        $name = 'Administrator';
        $pin_num = 12345; // 5-digit PIN
        
        $stmt = $pdo->prepare("INSERT INTO adminlog_tbl (username, password, email, name, pin_num) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$username, $password, $email, $name, $pin_num]);
        
        echo "<p>✅ Admin user created successfully!</p>";
        echo "<h3>Admin Information:</h3>";
        echo "<div style='border: 1px solid #ddd; padding: 15px; border-radius: 8px; background: #f9f9f9; margin: 20px 0;'>";
        echo "<p><strong>Username:</strong> " . htmlspecialchars($username) . "</p>";
        echo "<p><strong>Password:</strong> admin123</p>";
        echo "<p><strong>Name:</strong> " . htmlspecialchars($name) . "</p>";
        echo "<p><strong>Email:</strong> " . htmlspecialchars($email) . "</p>";
        echo "<p><strong>PIN:</strong> " . htmlspecialchars($pin_num) . "</p>";
        echo "</div>";
    }
    
    echo "<h3>How to Use:</h3>";
    echo "<ol>";
    echo "<li>Click 'Sign In' on any page</li>";
    echo "<li>Select 'Admin' from the user type modal</li>";
    echo "<li>Enter the PIN: <strong>12345</strong></li>";
    echo "<li>You'll be redirected to the admin login page</li>";
    echo "<li>Use username: <strong>admin</strong> and password: <strong>admin123</strong></li>";
    echo "</ol>";
    
    echo "<p><a href='products.php'>Back to Products</a> | <a href='home.php'>Back to Home</a></p>";
    
} catch (PDOException $e) {
    echo "<p>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?> 