<?php
require_once 'config/database.php';

echo "<h1>CvSU Unifit Database Setup</h1>";
echo "<style>
body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
.container { max-width: 1200px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
.step { margin: 20px 0; padding: 15px; border-left: 4px solid #254d4d; background: #f9f9f9; }
.success { border-left-color: #28a745; background: #d4edda; }
.error { border-left-color: #dc3545; background: #f8d7da; }
.warning { border-left-color: #ffc107; background: #fff3cd; }
</style>";

echo "<div class='container'>";

try {
    // Step 1: Create/Update database tables
    echo "<div class='step'>";
    echo "<h3>Step 1: Setting up database tables...</h3>";
    
    // Create products table with status column
    $pdo->exec("CREATE TABLE IF NOT EXISTS `products` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `name` varchar(255) NOT NULL,
        `price` decimal(10,2) NOT NULL,
        `image_url` varchar(255) DEFAULT NULL,
        `description` text DEFAULT NULL,
        `category` varchar(100) DEFAULT NULL,
        `status` ENUM('active', 'disabled') DEFAULT 'active',
        `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
    
    // Add status column if it doesn't exist
    try { 
        $pdo->exec("ALTER TABLE products ADD COLUMN status ENUM('active', 'disabled') DEFAULT 'active'"); 
        echo "<p>✅ Added status column to products table</p>";
    } catch (PDOException $e) {
        echo "<p>ℹ️ Status column already exists</p>";
    }
    
    // Create product_stock table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `product_stock` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `product_id` int(11) NOT NULL,
        `product_name` varchar(255) NOT NULL DEFAULT '',
        `design` varchar(50) NOT NULL DEFAULT '',
        `size` varchar(50) NOT NULL DEFAULT '',
        `color` varchar(50) NOT NULL DEFAULT '',
        `quantity` int(11) NOT NULL DEFAULT 0,
        `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
        `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
        PRIMARY KEY (`id`),
        UNIQUE KEY `product_design_size_color` (`product_id`, `design`, `size`, `color`),
        KEY `product_id` (`product_id`),
        CONSTRAINT `product_stock_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
    
    echo "<p>✅ Database tables created successfully</p>";
    echo "</div>";
    
    // Step 2: Add sample products
    echo "<div class='step'>";
    echo "<h3>Step 2: Adding sample products...</h3>";
    
    // Clear existing products
    $pdo->exec("DELETE FROM products");
    echo "<p>✅ Cleared existing products</p>";
    
    // Sample products for CvSU Unifit
    $products = [
        [
            'name' => 'CvSU College Uniform - Men',
            'price' => 850.00,
            'image_url' => 'assets/product-1.png',
            'description' => 'Official CvSU college uniform for male students. Made from high-quality fabric with comfortable fit.',
            'category' => 'mens-college'
        ],
        [
            'name' => 'CvSU College Uniform - Women',
            'price' => 850.00,
            'image_url' => 'assets/product-2.png',
            'description' => 'Official CvSU college uniform for female students. Elegant design with proper fit.',
            'category' => 'womens-college'
        ],
        [
            'name' => 'CvSU JHS Uniform - Boys',
            'price' => 750.00,
            'image_url' => 'assets/product-3.png',
            'description' => 'Junior High School uniform for male students. Durable and comfortable for daily wear.',
            'category' => 'mens-jhs'
        ],
        [
            'name' => 'CvSU JHS Uniform - Girls',
            'price' => 750.00,
            'image_url' => 'assets/product-4.png',
            'description' => 'Junior High School uniform for female students. Stylish and comfortable design.',
            'category' => 'womens-jhs'
        ],
        [
            'name' => 'CvSU PE Uniform',
            'price' => 650.00,
            'image_url' => 'assets/product-5.png',
            'description' => 'Physical Education uniform for all students. Lightweight and breathable fabric.',
            'category' => 'pe-uniform'
        ],
        [
            'name' => 'CvSU ID Lace',
            'price' => 150.00,
            'image_url' => 'assets/product-6.png',
            'description' => 'Official CvSU ID lace for student identification. High-quality material.',
            'category' => 'accessories'
        ],
        [
            'name' => 'CvSU Cap',
            'price' => 200.00,
            'image_url' => 'assets/product-1.png',
            'description' => 'CvSU branded cap. Perfect for outdoor activities and events.',
            'category' => 'accessories'
        ],
        [
            'name' => 'CvSU Bag',
            'price' => 450.00,
            'image_url' => 'assets/product-2.png',
            'description' => 'CvSU branded bag. Spacious and durable for carrying books and supplies.',
            'category' => 'accessories'
        ],
        [
            'name' => 'CvSU Hoodie',
            'price' => 550.00,
            'image_url' => 'assets/product-3.png',
            'description' => 'CvSU branded hoodie. Warm and comfortable for cold weather.',
            'category' => 'clothing'
        ],
        [
            'name' => 'CvSU T-Shirt',
            'price' => 300.00,
            'image_url' => 'assets/product-4.png',
            'description' => 'CvSU branded t-shirt. Casual and comfortable for everyday wear.',
            'category' => 'clothing'
        ],
        [
            'name' => 'CvSU Polo Shirt',
            'price' => 400.00,
            'image_url' => 'assets/product-5.png',
            'description' => 'CvSU branded polo shirt. Professional look for formal occasions.',
            'category' => 'clothing'
        ],
        [
            'name' => 'CvSU Jacket',
            'price' => 800.00,
            'image_url' => 'assets/product-6.png',
            'description' => 'CvSU branded jacket. Perfect for rainy days and cold weather.',
            'category' => 'clothing'
        ]
    ];
    
    // Insert products
    $stmt = $pdo->prepare("INSERT INTO products (name, price, image_url, description, category, status) VALUES (?, ?, ?, ?, ?, 'active')");
    
    foreach ($products as $product) {
        $stmt->execute([
            $product['name'],
            $product['price'],
            $product['image_url'],
            $product['description'],
            $product['category']
        ]);
    }
    
    echo "<p>✅ Successfully added " . count($products) . " products to the database</p>";
    echo "</div>";
    
    // Step 3: Add stock data
    echo "<div class='step'>";
    echo "<h3>Step 3: Adding stock data...</h3>";
    
    // Clear existing stock data
    $pdo->exec("DELETE FROM product_stock");
    echo "<p>✅ Cleared existing stock data</p>";
    
    // Get all products from the database
    $stmt = $pdo->query("SELECT id, name, category FROM products ORDER BY id");
    $products = $stmt->fetchAll();
    
    // Sample stock data for each product
    $sizes = ['small', 'medium', 'large', 'xl'];
    $colors = ['black', 'white', 'brown', 'gray', 'beige'];
    $designs = ['standard', 'premium', 'basic'];
    
    $stock_stmt = $pdo->prepare("INSERT INTO product_stock (product_id, product_name, design, size, color, quantity) VALUES (?, ?, ?, ?, ?, ?)");
    
    $total_stock_entries = 0;
    
    foreach ($products as $product) {
        // For each product, create stock entries for different sizes and colors
        foreach ($sizes as $size) {
            foreach ($colors as $color) {
                foreach ($designs as $design) {
                    // Generate random quantity between 5 and 50
                    $quantity = rand(5, 50);
                    
                    try {
                        $stock_stmt->execute([
                            $product['id'],
                            $product['name'],
                            $design,
                            $size,
                            $color,
                            $quantity
                        ]);
                        $total_stock_entries++;
                    } catch (PDOException $e) {
                        // Skip duplicate entries
                        continue;
                    }
                }
            }
        }
    }
    
    echo "<p>✅ Successfully added stock data for " . count($products) . " products</p>";
    echo "<p>✅ Created " . $total_stock_entries . " stock entries</p>";
    echo "</div>";
    
    // Step 4: Create triggers for stock management
    echo "<div class='step'>";
    echo "<h3>Step 4: Setting up database triggers...</h3>";
    
    // Keep product_name synchronized via triggers
    try { $pdo->exec("DROP TRIGGER IF EXISTS product_stock_bi"); } catch (PDOException $e) {}
    $pdo->exec("CREATE TRIGGER product_stock_bi BEFORE INSERT ON product_stock FOR EACH ROW SET NEW.product_name = (SELECT name FROM products WHERE id = NEW.product_id)");
    
    try { $pdo->exec("DROP TRIGGER IF EXISTS product_stock_bu"); } catch (PDOException $e) {}
    $pdo->exec("CREATE TRIGGER product_stock_bu BEFORE UPDATE ON product_stock FOR EACH ROW SET NEW.product_name = (SELECT name FROM products WHERE id = NEW.product_id)");
    
    try { $pdo->exec("DROP TRIGGER IF EXISTS products_au_stockname"); } catch (PDOException $e) {}
    $pdo->exec("CREATE TRIGGER products_au_stockname AFTER UPDATE ON products FOR EACH ROW UPDATE product_stock SET product_name = NEW.name WHERE product_id = NEW.id");
    
    echo "<p>✅ Database triggers created successfully</p>";
    echo "</div>";
    
    // Final summary
    echo "<div class='step success'>";
    echo "<h3>🎉 Setup Complete!</h3>";
    echo "<p><strong>Database setup completed successfully!</strong></p>";
    echo "<p>You can now:</p>";
    echo "<ul>";
    echo "<li><a href='products.php' style='color: #254d4d; font-weight: bold;'>View Products</a> - See all products with stock information</li>";
    echo "<li><a href='admin-dashboard.php' style='color: #254d4d; font-weight: bold;'>Admin Dashboard</a> - Manage products and stock</li>";
    echo "<li><a href='home.php' style='color: #254d4d; font-weight: bold;'>Home Page</a> - Navigate to the main site</li>";
    echo "</ul>";
    echo "</div>";
    
} catch (PDOException $e) {
    echo "<div class='step error'>";
    echo "<h3>❌ Setup Failed</h3>";
    echo "<p>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "</div>";
}

echo "</div>";
?> 