<?php
require_once 'config/database.php';

echo "<h1>Product Test Page</h1>";
echo "<style>
body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
.container { max-width: 1200px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
.product-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; margin: 20px 0; }
.product-card { border: 1px solid #ddd; padding: 15px; border-radius: 8px; background: #f9f9f9; }
.stock-info { background: #e8f5e8; padding: 10px; border-radius: 5px; margin-top: 10px; }
</style>";

echo "<div class='container'>";

try {
    // Test 1: Check if products exist
    echo "<h2>Test 1: Product Count</h2>";
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM products WHERE status = 'active'");
    $product_count = $stmt->fetch()['count'];
    echo "<p><strong>Active Products:</strong> $product_count</p>";
    
    // Test 2: Check if stock data exists
    echo "<h2>Test 2: Stock Data Count</h2>";
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM product_stock");
    $stock_count = $stmt->fetch()['count'];
    echo "<p><strong>Stock Entries:</strong> $stock_count</p>";
    
    // Test 3: Display all products with their stock
    echo "<h2>Test 3: All Products with Stock Information</h2>";
    
    $stmt = $pdo->query("
        SELECT 
            p.id,
            p.name,
            p.price,
            p.category,
            p.status,
            p.image_url,
            COALESCE(SUM(ps.quantity), 0) as total_stock,
            COUNT(ps.id) as stock_entries
        FROM products p
        LEFT JOIN product_stock ps ON p.id = ps.product_id
        WHERE p.status = 'active'
        GROUP BY p.id, p.name, p.price, p.category, p.status, p.image_url
        ORDER BY p.id
    ");
    
    $products = $stmt->fetchAll();
    
    if (empty($products)) {
        echo "<p style='color: red;'>❌ No products found!</p>";
    } else {
        echo "<div class='product-grid'>";
        foreach ($products as $product) {
            echo "<div class='product-card'>";
            echo "<h3>" . htmlspecialchars($product['name']) . "</h3>";
            echo "<p><strong>Price:</strong> ₱" . number_format($product['price'], 2) . "</p>";
            echo "<p><strong>Category:</strong> " . htmlspecialchars($product['category']) . "</p>";
            echo "<p><strong>Status:</strong> " . htmlspecialchars($product['status']) . "</p>";
            echo "<p><strong>Image:</strong> " . htmlspecialchars($product['image_url']) . "</p>";
            echo "<div class='stock-info'>";
            echo "<p><strong>Total Stock:</strong> " . number_format($product['total_stock']) . " units</p>";
            echo "<p><strong>Stock Entries:</strong> " . $product['stock_entries'] . " combinations</p>";
            echo "</div>";
            echo "</div>";
        }
        echo "</div>";
    }
    
    // Test 4: Test category filtering
    echo "<h2>Test 4: Category Filtering</h2>";
    $categories = ['mens-college', 'womens-college', 'mens-jhs', 'womens-jhs', 'pe-uniform', 'accessories', 'clothing'];
    
    foreach ($categories as $category) {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM products WHERE category = ? AND status = 'active'");
        $stmt->execute([$category]);
        $count = $stmt->fetch()['count'];
        echo "<p><strong>$category:</strong> $count products</p>";
    }
    
    // Test 5: Check stock details for first product
    echo "<h2>Test 5: Stock Details for First Product</h2>";
    $stmt = $pdo->query("
        SELECT 
            ps.design,
            ps.size,
            ps.color,
            ps.quantity
        FROM product_stock ps
        JOIN products p ON p.id = ps.product_id
        WHERE p.id = 1
        ORDER BY ps.design, ps.size, ps.color
        LIMIT 10
    ");
    
    $stock_details = $stmt->fetchAll();
    
    if (!empty($stock_details)) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>Design</th><th>Size</th><th>Color</th><th>Quantity</th></tr>";
        foreach ($stock_details as $stock) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($stock['design']) . "</td>";
            echo "<td>" . htmlspecialchars($stock['size']) . "</td>";
            echo "<td>" . htmlspecialchars($stock['color']) . "</td>";
            echo "<td>" . $stock['quantity'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    echo "<h2>✅ Test Summary</h2>";
    echo "<p><strong>Database Status:</strong> ✅ Working</p>";
    echo "<p><strong>Products:</strong> ✅ $product_count active products</p>";
    echo "<p><strong>Stock Data:</strong> ✅ $stock_count stock entries</p>";
    echo "<p><strong>Ready for:</strong> <a href='products.php' style='color: #254d4d; font-weight: bold;'>View Products Page</a></p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "</div>";
?> 