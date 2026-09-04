<?php
require_once 'config/database.php';

try {
    // Create product_stock table if it doesn't exist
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
        UNIQUE KEY `product_design_size` (`product_id`, `design`, `size`),
        KEY `product_id` (`product_id`),
        CONSTRAINT `product_stock_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

    // Migrations for existing installs: add columns/indices and switch unique key
    try { $pdo->exec("ALTER TABLE product_stock ADD COLUMN design varchar(50) NOT NULL DEFAULT ''"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE product_stock MODIFY COLUMN size varchar(50) NOT NULL DEFAULT ''"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE product_stock MODIFY COLUMN color varchar(50) NOT NULL DEFAULT ''"); } catch (PDOException $e) {}
    try { $pdo->exec("ALTER TABLE product_stock ADD COLUMN product_name varchar(255) NOT NULL DEFAULT ''"); } catch (PDOException $e) {}
    try { $pdo->exec("DROP INDEX product_size_color ON product_stock"); } catch (PDOException $e) {}
    try { $pdo->exec("CREATE UNIQUE INDEX product_design_size ON product_stock(product_id, design, size)"); } catch (PDOException $e) {}

    // Backfill product_name for existing rows
    try { $pdo->exec("UPDATE product_stock ps JOIN products p ON p.id = ps.product_id SET ps.product_name = p.name WHERE ps.product_name = '' OR ps.product_name IS NULL"); } catch (PDOException $e) {}

    // Keep product_name synchronized via triggers
    try { $pdo->exec("DROP TRIGGER IF EXISTS product_stock_bi"); } catch (PDOException $e) {}
    try { $pdo->exec("CREATE TRIGGER product_stock_bi BEFORE INSERT ON product_stock FOR EACH ROW SET NEW.product_name = (SELECT name FROM products WHERE id = NEW.product_id)"); } catch (PDOException $e) {}

    try { $pdo->exec("DROP TRIGGER IF EXISTS product_stock_bu"); } catch (PDOException $e) {}
    try { $pdo->exec("CREATE TRIGGER product_stock_bu BEFORE UPDATE ON product_stock FOR EACH ROW SET NEW.product_name = (SELECT name FROM products WHERE id = NEW.product_id)"); } catch (PDOException $e) {}

    try { $pdo->exec("DROP TRIGGER IF EXISTS products_au_stockname"); } catch (PDOException $e) {}
    try { $pdo->exec("CREATE TRIGGER products_au_stockname AFTER UPDATE ON products FOR EACH ROW UPDATE product_stock SET product_name = NEW.name WHERE product_id = NEW.id"); } catch (PDOException $e) {}
    
    // Add status column to products table if it doesn't exist
    try { $pdo->exec("ALTER TABLE products ADD COLUMN status ENUM('active', 'disabled') DEFAULT 'active'"); } catch (PDOException $e) {}
    
    echo "<h2>Setting up Product Stock</h2>";
    echo "<p>✅ Product stock table created and migrated successfully!</p>";
    
    // Clear existing stock data
    $pdo->exec("DELETE FROM product_stock");
    echo "<p>✅ Cleared existing stock data</p>";
    
    // Get all products from the database
    $stmt = $pdo->query("SELECT id, name, category FROM products ORDER BY id");
    $products = $stmt->fetchAll();
    
    if (empty($products)) {
        echo "<p>⚠️ No products found in database. Please run <a href='add_products.php'>add_products.php</a> first.</p>";
        return;
    }
    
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
                    
                    $stock_stmt->execute([
                        $product['id'],
                        $product['name'],
                        $design,
                        $size,
                        $color,
                        $quantity
                    ]);
                    
                    $total_stock_entries++;
                }
            }
        }
    }
    
    echo "<p>✅ Successfully added stock data for " . count($products) . " products</p>";
    echo "<p>✅ Created " . $total_stock_entries . " stock entries</p>";
    
    // Display summary
    echo "<h3>Stock Summary:</h3>";
    echo "<div style='display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; margin: 20px 0;'>";
    
    foreach ($products as $product) {
        $stock_count_stmt = $pdo->prepare("SELECT SUM(quantity) as total_stock FROM product_stock WHERE product_id = ?");
        $stock_count_stmt->execute([$product['id']]);
        $stock_data = $stock_count_stmt->fetch();
        $total_stock = $stock_data['total_stock'] ?? 0;
        
        echo "<div style='border: 1px solid #ddd; padding: 15px; border-radius: 8px; background: #f9f9f9;'>";
        echo "<h4 style='margin: 0 0 10px 0; color: #254d4d;'>" . htmlspecialchars($product['name']) . "</h4>";
        echo "<p style='margin: 5px 0;'><strong>Category:</strong> " . htmlspecialchars($product['category']) . "</p>";
        echo "<p style='margin: 5px 0;'><strong>Total Stock:</strong> " . number_format($total_stock) . " units</p>";
        echo "<p style='margin: 5px 0;'><strong>Stock Entries:</strong> " . (count($sizes) * count($colors) * count($designs)) . " combinations</p>";
        echo "</div>";
    }
    
    echo "</div>";
    
    echo "<h3>Stock Configuration:</h3>";
    echo "<ul>";
    echo "<li><strong>Sizes:</strong> " . implode(', ', $sizes) . "</li>";
    echo "<li><strong>Colors:</strong> " . implode(', ', $colors) . "</li>";
    echo "<li><strong>Designs:</strong> " . implode(', ', $designs) . "</li>";
    echo "<li><strong>Stock Range:</strong> 5-50 units per combination</li>";
    echo "</ul>";
    
    echo "<p><strong>Note:</strong> You can now visit the <a href='products.php'>Products page</a> to see all products with their stock information.</p>";
    
} catch (PDOException $e) {
    echo "<p>❌ Error setting up product stock: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?> 