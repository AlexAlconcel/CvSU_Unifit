<?php
require_once 'config/database.php';

echo "<h2>Adding Products to Database</h2>";

try {
    // Clear existing products first
    $pdo->exec("DELETE FROM products");
    echo "<p>✅ Cleared existing products</p>";
    
    // Sample products for CvSU Unifit - using existing images from assets folder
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
    $stmt = $pdo->prepare("INSERT INTO products (name, price, image_url, description, category) VALUES (?, ?, ?, ?, ?)");
    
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
    
    echo "<h3>Added Products:</h3>";
    echo "<div style='display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; margin: 20px 0;'>";
    
    foreach ($products as $product) {
        echo "<div style='border: 1px solid #ddd; padding: 15px; border-radius: 8px; background: #f9f9f9;'>";
        echo "<h4 style='margin: 0 0 10px 0; color: #254d4d;'>" . htmlspecialchars($product['name']) . "</h4>";
        echo "<p style='margin: 5px 0;'><strong>Price:</strong> ₱" . number_format($product['price'], 2) . "</p>";
        echo "<p style='margin: 5px 0;'><strong>Category:</strong> " . htmlspecialchars($product['category']) . "</p>";
        echo "<p style='margin: 5px 0;'><strong>Image:</strong> " . htmlspecialchars($product['image_url']) . "</p>";
        echo "<p style='margin: 5px 0; font-size: 0.9em; color: #666;'>" . htmlspecialchars($product['description']) . "</p>";
        echo "</div>";
    }
    
    echo "</div>";
    
    echo "<h3>Product Categories:</h3>";
    echo "<ul>";
    echo "<li><strong>mens-college:</strong> Men's College Uniforms</li>";
    echo "<li><strong>womens-college:</strong> Women's College Uniforms</li>";
    echo "<li><strong>mens-jhs:</strong> Men's Junior High School Uniforms</li>";
    echo "<li><strong>womens-jhs:</strong> Women's Junior High School Uniforms</li>";
    echo "<li><strong>pe-uniform:</strong> Physical Education Uniforms</li>";
    echo "<li><strong>accessories:</strong> ID Laces, Caps, Bags</li>";
    echo "<li><strong>clothing:</strong> Hoodies, T-Shirts, Polo Shirts, Jackets</li>";
    echo "</ul>";
    
    echo "<p><strong>Note:</strong> You can now visit the <a href='products.php'>Products page</a> to see all the products displayed with the existing images from the assets folder.</p>";
    
} catch (PDOException $e) {
    echo "<p>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?> 