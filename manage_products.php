<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in and is admin
if (!is_logged_in() || !is_admin()) {
    header('Location: admin-login.php');
    exit();
}

$admin_id = $_SESSION['user_id'];
$admin_name = $_SESSION['name'];

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    
    try {
        if ($action === 'add_product') {
            $name = sanitize_input($_POST['name']);
            $price = (float)$_POST['price'];
            $description = sanitize_input($_POST['description']);
            $category = sanitize_input($_POST['category']);
            $status = 'active';
            
            // Handle image upload
            $image_url = '';
            if (isset($_FILES['image_upload']) && $_FILES['image_upload']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = 'assets/';
                $file_extension = strtolower(pathinfo($_FILES['image_upload']['name'], PATHINFO_EXTENSION));
                $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                
                if (in_array($file_extension, $allowed_extensions)) {
                    $filename = 'product_' . time() . '_' . uniqid() . '.' . $file_extension;
                    $upload_path = $upload_dir . $filename;
                    
                    if (move_uploaded_file($_FILES['image_upload']['tmp_name'], $upload_path)) {
                        $image_url = $upload_path;
                    }
                }
            } elseif (!empty($_POST['image_url'])) {
                $image_url = sanitize_input($_POST['image_url']);
            }
            
            $stmt = $pdo->prepare("INSERT INTO products (name, price, description, category, image_url, status) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$name, $price, $description, $category, $image_url, $status]);
            
            header('Location: manage_products.php?success=added');
            exit();
        }
        
        if ($action === 'update_product') {
            $product_id = (int)$_POST['product_id'];
            $name = sanitize_input($_POST['name']);
            $price = (float)$_POST['price'];
            $description = sanitize_input($_POST['description']);
            $category = sanitize_input($_POST['category']);
            $status = sanitize_input($_POST['status']);
            
            // Handle image upload for updates
            $image_url = sanitize_input($_POST['image_url']); // Keep existing URL by default
            if (isset($_FILES['image_upload']) && $_FILES['image_upload']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = 'assets/';
                $file_extension = strtolower(pathinfo($_FILES['image_upload']['name'], PATHINFO_EXTENSION));
                $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                
                if (in_array($file_extension, $allowed_extensions)) {
                    $filename = 'product_' . time() . '_' . uniqid() . '.' . $file_extension;
                    $upload_path = $upload_dir . $filename;
                    
                    if (move_uploaded_file($_FILES['image_upload']['tmp_name'], $upload_path)) {
                        $image_url = $upload_path;
                    }
                }
            }
            
            $stmt = $pdo->prepare("UPDATE products SET name = ?, price = ?, description = ?, category = ?, image_url = ?, status = ? WHERE id = ?");
            $stmt->execute([$name, $price, $description, $category, $image_url, $status, $product_id]);
            
            header('Location: manage_products.php?success=updated');
            exit();
        }
        
        if ($action === 'delete_product') {
            $product_id = (int)$_POST['product_id'];
            
            // Delete product stock first (foreign key constraint)
            $stmt = $pdo->prepare("DELETE FROM product_stock WHERE product_id = ?");
            $stmt->execute([$product_id]);
            
            // Delete the product
            $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
            $stmt->execute([$product_id]);
            
            header('Location: manage_products.php?success=deleted');
            exit();
        }
        
        if ($action === 'toggle_status') {
            $product_id = (int)$_POST['product_id'];
            $current_status = sanitize_input($_POST['current_status']);
            $new_status = $current_status === 'active' ? 'disabled' : 'active';
            
            $stmt = $pdo->prepare("UPDATE products SET status = ? WHERE id = ?");
            $stmt->execute([$new_status, $product_id]);
            
            header('Location: manage_products.php?success=status_updated');
            exit();
        }
        
        if ($action === 'update_stock') {
            $product_id = (int)$_POST['product_id'];
            $size = isset($_POST['size']) ? sanitize_input($_POST['size']) : '';
            $quantity = (int)$_POST['quantity'];
            // Upsert by (product_id, size)
            $stmt = $pdo->prepare("SELECT id FROM product_stock WHERE product_id = ? AND size = ?");
            $stmt->execute([$product_id, $size]);
            $existing = $stmt->fetch();
            if ($existing) {
                $stmt = $pdo->prepare("UPDATE product_stock SET quantity = ? WHERE product_id = ? AND size = ?");
                $stmt->execute([$quantity, $product_id, $size]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO product_stock (product_id, size, quantity) VALUES (?, ?, ?)");
                $stmt->execute([$product_id, $size, $quantity]);
            }

            header('Location: manage_products.php?success=stock_updated');
            exit();
        }
        
        if ($action === 'seed_stock') {
            $product_id = (int)$_POST['product_id'];
            $stmt = $pdo->prepare("SELECT name FROM products WHERE id = ?");
            $stmt->execute([$product_id]);
            $name = strtolower((string)$stmt->fetchColumn());
            $sizes = ['small','medium','large','xl'];
            foreach ($sizes as $sz) {
                $stmt = $pdo->prepare("INSERT INTO product_stock (product_id, size, quantity) VALUES (?, ?, 0) ON DUPLICATE KEY UPDATE quantity = quantity");
                $stmt->execute([$product_id, $sz]);
            }
            header('Location: manage_products.php?success=stock_seeded');
            exit();
        }

        if ($action === 'bulk_update_stock') {
            $product_id = (int)$_POST['product_id'];
            $sizes = isset($_POST['size']) ? (array)$_POST['size'] : [];
            $quantities = isset($_POST['quantity']) ? (array)$_POST['quantity'] : [];
            $count = max(count($sizes), count($quantities));
            for ($i = 0; $i < $count; $i++) {
                $s = isset($sizes[$i]) ? sanitize_input($sizes[$i]) : '';
                $q = isset($quantities[$i]) ? (int)$quantities[$i] : 0;
                if ($s === null) $s = '';
                // Upsert row
                $stmt = $pdo->prepare("SELECT id FROM product_stock WHERE product_id = ? AND size = ?");
                $stmt->execute([$product_id, $s]);
                $existing = $stmt->fetch();
                if ($existing) {
                    $stmt = $pdo->prepare("UPDATE product_stock SET quantity = ? WHERE product_id = ? AND size = ?");
                    $stmt->execute([$q, $product_id, $s]);
                } else {
                    $stmt = $pdo->prepare("INSERT INTO product_stock (product_id, size, quantity) VALUES (?, ?, ?)");
                    $stmt->execute([$product_id, $s, $q]);
                }
            }
            header('Location: manage_products.php?success=stock_bulk_updated');
            exit();
        }
        
        
    } catch (PDOException $e) {
        error_log("Product management error: " . $e->getMessage());
        header('Location: manage_products.php?error=database_error');
        exit();
    }
}

// Fetch all products
try {
    $stmt = $pdo->query("SELECT * FROM products ORDER BY created_at DESC");
    $products = $stmt->fetchAll();
} catch (PDOException $e) {
    $products = [];
    error_log("Error fetching products: " . $e->getMessage());
}

// Fetch stock data for each product
$product_stock = [];
try {
    $stmt = $pdo->query("SELECT * FROM product_stock ORDER BY product_id, size");
    $stock_data = $stmt->fetchAll();
    
    foreach ($stock_data as $stock) {
        $product_stock[$stock['product_id']][] = $stock;
    }
} catch (PDOException $e) {
    // Product stock table might not exist yet
    $product_stock = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Products - CvSU Unifit</title>
    <link rel="stylesheet" href="styles.css">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
    <style>
        /* Products Grid */
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 1.5rem;
            margin-top: 1rem;
        }

        /* Product Card Styles */
        .product-card {
            position: relative !important;
            overflow: hidden !important;
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 12px;
            padding: 1.5rem;
            transition: all 0.3s ease;
            height: auto;
            min-height: 400px;
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }

        /* Product Card Hover Overlay */
        .product-info-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(45, 135, 45, 0.95), rgba(24, 137, 29, 0.95));
            color: white;
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            opacity: 0;
            visibility: hidden;
            transform: translateY(20px);
            transition: all 0.4s ease;
            z-index: 10;
            border-radius: 12px;
        }

        .product-card:hover .product-info-overlay {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        /* Product Image Styles */
        .product-image {
            width: 100%;
            height: 200px;
            overflow: hidden;
            border-radius: 8px;
            margin-bottom: 1rem;
            background: #f0f0f0;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }

        .product-card:hover .product-image img {
            transform: scale(1.05);
        }

        /* Fallback for missing images */
        .product-image img[src=""], 
        .product-image img:not([src]), 
        .product-image img[src="#"] {
            display: none;
        }

        .product-image:has(img[src=""]):before,
        .product-image:has(img:not([src])):before,
        .product-image:has(img[src="#"]):before,
        .product-image img[src=""]:after,
        .product-image img:not([src]):after,
        .product-image img[src="#"]:after {
            content: "📷";
            font-size: 3rem;
            color: #ccc;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            height: 100%;
        }

        .overlay-header {
            text-align: center;
        }

        .overlay-header .status-badge {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            backdrop-filter: blur(10px);
        }

        .overlay-info {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.75rem;
            margin-bottom: 1rem;
        }

        .info-item {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }

        .info-label {
            font-size: 0.8rem;
            opacity: 0.8;
            font-weight: 400;
        }

        .info-value {
            font-size: 0.95rem;
            font-weight: 600;
        }

        .product-description {
            background: rgba(255, 255, 255, 0.1);
            padding: 0.75rem;
            border-radius: 8px;
            backdrop-filter: blur(10px);
            margin-top: 0.5rem;
        }

        .desc-label {
            font-size: 0.85rem;
            font-weight: 500;
            display: block;
            margin-bottom: 0.5rem;
            opacity: 0.9;
        }

        .desc-text {
            font-size: 0.8rem;
            opacity: 0.8;
            line-height: 1.4;
        }

        .stock-breakdown {
            background: rgba(255, 255, 255, 0.1);
            padding: 0.75rem;
            border-radius: 8px;
            backdrop-filter: blur(10px);
            margin-top: 0.5rem;
        }

        .stock-label {
            font-size: 0.85rem;
            font-weight: 500;
            display: block;
            margin-bottom: 0.5rem;
            opacity: 0.9;
        }

        .stock-sizes {
            font-size: 0.8rem;
            opacity: 0.8;
            line-height: 1.4;
        }

        .overlay-actions {
            display: flex;
            gap: 0.75rem;
            justify-content: center;
        }

        .overlay-btn {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.3);
            padding: 0.6rem 1.2rem;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            backdrop-filter: blur(10px);
        }

        .overlay-btn:hover {
            background: rgba(255, 255, 255, 0.3);
            border-color: rgba(255, 255, 255, 0.5);
            transform: translateY(-2px);
        }

        .overlay-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .delete-btn {
            background: rgba(220, 53, 69, 0.2);
            border-color: rgba(220, 53, 69, 0.3);
        }

        .delete-btn:hover {
            background: rgba(220, 53, 69, 0.3);
            border-color: rgba(220, 53, 69, 0.5);
        }

        .disable-btn {
            background: rgba(108, 117, 125, 0.2);
            border-color: rgba(108, 117, 125, 0.3);
        }

        .disable-btn:hover {
            background: rgba(108, 117, 125, 0.3);
            border-color: rgba(108, 117, 125, 0.5);
        }

        /* Admin Dashboard Styles */
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            margin: 0;
            padding: 0;
            background: #f8f9fa;
            color: #333;
        }

        /* Stock Modal Styles */
        .stock-modal-content {
            background: linear-gradient(145deg, #1e3a23, #2d4a35);
            border: 1px solid #3d5c42;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.4);
            max-width: 600px;
            max-height: 80vh;
            overflow-y: auto;
        }

        .stock-modal-header {
            background: linear-gradient(135deg, #28a745, #4caf50);
            color: white;
            padding: 1.5rem 2rem;
            border-radius: 16px 16px 0 0;
            border-bottom: 1px solid #3d5c42;
            position: relative;
        }

        .stock-modal-header h3 {
            margin: 0;
            font-size: 1.4rem;
            font-weight: 600;
            color: white;
        }

        .stock-modal-close {
            position: absolute;
            top: 1rem;
            right: 1.5rem;
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: none;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 1.5rem;
            transition: all 0.3s ease;
        }

        .stock-modal-close:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: scale(1.1);
        }

        .stock-section {
            padding: 1.5rem 2rem;
        }

        .stock-section-title {
            color: #e8f5e8;
            font-size: 1.1rem;
            font-weight: 600;
            margin: 0 0 1rem 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .stock-section-title::before {
            content: '📦';
            font-size: 1.2rem;
        }

        .stock-list-container {
            background: rgba(13, 27, 15, 0.5);
            border: 1px solid #3d5c42;
            border-radius: 12px;
            padding: 1rem;
            min-height: 60px;
        }

        .stock-empty {
            color: #a8c8a8;
            font-style: italic;
            text-align: center;
            padding: 1rem;
        }

        .stock-table {
            width: 100%;
            border-collapse: collapse;
        }

        .stock-table th,
        .stock-table td {
            padding: 0.75rem;
            text-align: left;
            border-bottom: 1px solid #3d5c42;
        }

        .stock-table th {
            background: rgba(40, 167, 69, 0.2);
            color: #4caf50;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.05em;
        }

        .stock-table td {
            color: #e8f5e8;
        }

        .stock-divider {
            height: 1px;
            background: linear-gradient(90deg, transparent, #3d5c42, transparent);
            margin: 0 2rem;
        }

        .stock-form {
            padding: 1.5rem 2rem;
        }

        .stock-form-group {
            margin-bottom: 1.5rem;
        }

        .stock-form-label {
            display: block;
            color: #e8f5e8;
            font-weight: 600;
            margin-bottom: 1rem;
            font-size: 1.1rem;
        }

        .bulk-rows-container {
            margin-bottom: 1rem;
        }

        .bulk-row {
            display: grid;
            grid-template-columns: 1fr 1fr auto;
            gap: 0.75rem;
            margin-bottom: 0.75rem;
            padding: 1rem;
            background: rgba(13, 27, 15, 0.5);
            border: 1px solid #3d5c42;
            border-radius: 12px;
        }

        .bulk-row select,
        .bulk-row input {
            background: linear-gradient(145deg, #0d1b0f, #1a2e1f);
            border: 1px solid #3d5c42;
            border-radius: 8px;
            padding: 0.75rem;
            color: #e8f5e8;
            font-size: 0.95rem;
        }

        .bulk-row select:focus,
        .bulk-row input:focus {
            outline: none;
            border-color: #ffc107;
            box-shadow: 0 0 0 2px rgba(255, 193, 7, 0.2);
        }

        .stock-add-btn {
            background: linear-gradient(135deg, #2d5a31, #3d6b41);
            color: #e8f5e8;
            border: 1px solid #4a7c4f;
            border-radius: 10px;
            padding: 0.75rem 1.5rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .stock-add-btn:hover {
            background: linear-gradient(135deg, #ffc107, #ffeb3b);
            color: #0d1b0f;
            border-color: #ffc107;
            transform: translateY(-2px);
        }

        .stock-form-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 1.5rem;
        }

        .stock-apply-btn {
            background: linear-gradient(135deg, #28a745, #4caf50);
            color: white;
            border: none;
            border-radius: 10px;
            padding: 1rem 2rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
        }

        .stock-apply-btn:hover {
            background: linear-gradient(135deg, #ffc107, #ffeb3b);
            color: #0d1b0f;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(255, 193, 7, 0.4);
        }

        .stock-dedupe-form {
            padding: 0 2rem 2rem 2rem;
        }

        .stock-dedupe-btn {
            background: linear-gradient(135deg, #6c757d, #495057);
            color: white;
            border: none;
            border-radius: 10px;
            padding: 0.75rem 1.5rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .stock-dedupe-btn:hover {
            background: linear-gradient(135deg, #ffc107, #ffeb3b);
            color: #0d1b0f;
            transform: translateY(-2px);
        }

        .bulk-row button {
            background: #dc3545;
            color: white;
            border: none;
            border-radius: 8px;
            padding: 0.75rem;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .bulk-row button:hover {
            background: #c82333;
            transform: scale(1.05);
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(5px);
        }

        .modal-content {
            background-color: white;
            margin: 2% auto;
            padding: 0;
            border-radius: 15px;
            width: 90%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            animation: modalSlideIn 0.3s ease-out;
        }

        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translateY(-50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .modal-header {
            background: linear-gradient(135deg, #2d872d, #18891d);
            color: white;
            padding: 1.5rem 2rem;
            border-radius: 15px 15px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h3 {
            margin: 0;
            font-size: 1.3rem;
            font-weight: 600;
        }

        .close {
            color: white;
            font-size: 2rem;
            font-weight: bold;
            cursor: pointer;
            line-height: 1;
            transition: all 0.3s ease;
        }

        .close:hover {
            color: #f0f0f0;
            transform: scale(1.1);
        }

        .modal form {
            padding: 2rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #333;
            font-size: 0.95rem;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            box-sizing: border-box;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #2d872d;
            box-shadow: 0 0 0 3px rgba(45, 135, 45, 0.1);
        }

        .form-group input[type="file"] {
            padding: 0.5rem;
            background: #f8f9fa;
            border: 2px dashed #dee2e6;
            cursor: pointer;
        }

        .form-group input[type="file"]:hover {
            border-color: #2d872d;
            background: #f0f8f0;
        }

        .form-group small {
            display: block;
            margin-top: 0.5rem;
            color: #666;
            font-size: 0.85rem;
        }

        #imagePreview {
            margin-top: 1rem;
            text-align: center;
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 8px;
            border: 1px solid #e9ecef;
        }

        #previewImg {
            max-width: 100%;
            max-height: 200px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .form-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 2rem;
            padding-top: 1.5rem;
            border-top: 1px solid #e9ecef;
        }

        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-size: 0.95rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-primary {
            background: linear-gradient(135deg, #2d872d, #18891d);
            color: white;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #18891d, #0f5f0f);
            transform: translateY(-1px);
            box-shadow: 0 4px 15px rgba(45, 135, 45, 0.3);
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background: #5a6268;
            transform: translateY(-1px);
        }

        @media (max-width: 768px) {
            .modal-content {
                width: 95%;
                margin: 5% auto;
            }
            
            .modal form {
                padding: 1.5rem;
            }
            
            .modal-header {
                padding: 1rem 1.5rem;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .btn {
                justify-content: center;
            }
        }

        .edit-btn:hover {
            background: rgba(0, 123, 255, 0.3);
            border-color: rgba(0, 123, 255, 0.5);
        }

        .stock-btn:hover {
            background: rgba(255, 193, 7, 0.3);
            border-color: rgba(255, 193, 7, 0.5);
        }

        /* Enhanced product card styles */
        .product-card {
            transition: all 0.3s ease;
            border-radius: 12px;
            overflow: hidden;
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }

        /* Status badge colors for overlay */
        .status-verified {
            background: linear-gradient(135deg, #28a745, #20c997) !important;
        }

        .status-cancelled {
            background: linear-gradient(135deg, #dc3545, #c82333) !important;
        }

        .status-disabled {
            background: linear-gradient(135deg, #6c757d, #5a6268) !important;
        }

        @media (max-width: 768px) {
            .product-info-overlay {
                padding: 1rem;
            }

            .info-grid {
                grid-template-columns: 1fr;
                gap: 0.5rem;
            }

            .overlay-actions {
                flex-direction: column;
                gap: 0.5rem;
            }

            .overlay-btn {
                padding: 0.75rem;
                justify-content: center;
            }
        }
    </style>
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
            <li><a href="admin-dashboard.php">Dashboard</a></li>
            <li><a href="manage_products.php" class="active">Manage Products</a></li>
            <li><a href="manage_students.php">Manage Students</a></li>
            <li><a href="manage_orders.php#orders">Manage Orders</a></li>
            <li><a href="logout.php" class="signin-btn">Logout</a></li>
        </ul>
    </nav>

    <div class="manage-products-container">
        <div class="container">
            <div class="page-header">
                <h1><i class="ri-shopping-bag-line"></i> Manage Products</h1>
                <button class="btn btn-primary" onclick="openAddProductModal()">
                    <i class="ri-add-line"></i> Add New Product
                </button>
            </div>

            <!-- Success/Error Messages -->
            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success">
                    <?php 
                    switch($_GET['success']) {
                        case 'added':
                            echo '<i class="ri-check-line"></i> Product added successfully!';
                            break;
                        case 'updated':
                            echo '<i class="ri-check-line"></i> Product updated successfully!';
                            break;
                        case 'status_updated':
                            echo '<i class="ri-check-line"></i> Product status updated!';
                            break;
                        case 'stock_updated':
                            echo '<i class="ri-check-line"></i> Stock updated successfully!';
                            break;
                        case 'stock_seeded':
                            echo '<i class="ri-check-line"></i> Stock grid created!';
                            break;
                        case 'stock_bulk_updated':
                            echo '<i class="ri-check-line"></i> Bulk stock updated!';
                            break;
                        case 'stock_deduped':
                            echo '<i class="ri-check-line"></i> Duplicates removed and quantities merged!';
                            break;
                        case 'deleted':
                            echo '<i class="ri-check-line"></i> Product deleted successfully!';
                            break;
                        default:
                            echo 'Action completed successfully!';
                    }
                    ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-error">
                    <i class="ri-error-warning-line"></i> An error occurred. Please try again.
                </div>
            <?php endif; ?>

            <!-- Products Grid -->
            <div class="products-grid">
                <?php if (empty($products)): ?>
                    <div class="no-products">
                        <i class="ri-shopping-bag-line"></i>
                        <h3>No products found</h3>
                        <p>Add your first product to get started!</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($products as $product): ?>
                        <?php 
                            $stockList = isset($product_stock[$product['id']]) ? $product_stock[$product['id']] : [];
                            $totalQty = 0;
                            $previewItems = [];
                            foreach ($stockList as $idx => $s) {
                                $q = isset($s['quantity']) ? (int)$s['quantity'] : 0;
                                $totalQty += $q;
                                if ($idx < 5) {
                                    $size = strtoupper(htmlspecialchars($s['size']));
                                    $previewItems[] = $size . ': ' . $q;
                                }
                            }
                        ?>
                        <div class="product-card <?php echo $product['status'] === 'disabled' ? 'disabled' : ''; ?>">
                            <!-- Hover Overlay with Product Details -->
                            <div class="product-info-overlay">
                                <div class="overlay-header" style="margin-bottom:0.75rem;">
                                    <span class="status-badge status-<?php echo $product['status'] === 'disabled' ? 'disabled' : ($totalQty > 0 ? 'verified' : 'cancelled'); ?>">
                                        <i class="ri-information-line"></i> <?php echo $product['status'] === 'disabled' ? 'Disabled' : ($totalQty > 0 ? 'In Stock' : 'Out of Stock'); ?>
                                    </span>
                                </div>
                                <div class="overlay-info">
                                    <div class="info-grid">
                                        <div class="info-item"><span class="info-label">Price:</span><span class="info-value">₱<?php echo number_format($product['price'], 2); ?></span></div>
                                        <div class="info-item"><span class="info-label">Stock:</span><span class="info-value"><?php echo (int)$totalQty; ?></span></div>
                                        <div class="info-item"><span class="info-label">Category:</span><span class="info-value"><?php echo htmlspecialchars($product['category']); ?></span></div>
                                        <div class="info-item"><span class="info-label">Status:</span><span class="info-value"><?php echo ucfirst($product['status']); ?></span></div>
                                    </div>
                                    <?php if (!empty($product['description'])): ?>
                                        <div class="product-description">
                                            <span class="desc-label">Description:</span>
                                            <div class="desc-text"><?php echo htmlspecialchars($product['description']); ?></div>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($stockList)): ?>
                                        <div class="stock-breakdown">
                                            <span class="stock-label">Stock by Size:</span>
                                            <div class="stock-sizes">
                                                <?php echo implode(', ', $previewItems); ?><?php if (count($stockList) > 5) echo '...'; ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="overlay-actions">
                                    <button class="overlay-btn edit-btn" 
                                            data-id="<?php echo $product['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($product['name'], ENT_QUOTES); ?>"
                                            data-price="<?php echo htmlspecialchars($product['price']); ?>"
                                            data-description="<?php echo htmlspecialchars($product['description'], ENT_QUOTES); ?>"
                                            data-category="<?php echo htmlspecialchars($product['category'], ENT_QUOTES); ?>"
                                            data-image_url="<?php echo htmlspecialchars($product['image_url'], ENT_QUOTES); ?>"
                                            data-status="<?php echo htmlspecialchars($product['status'], ENT_QUOTES); ?>"
                                            onclick="editProductFromButton(this)">
                                        <i class="ri-edit-line"></i> Edit
                                    </button>
                                    <button class="overlay-btn stock-btn" onclick="openStockModal(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['name']); ?>', '<?php echo htmlspecialchars($product['category'], ENT_QUOTES); ?>')">
                                        <i class="ri-stack-line"></i> Stock
                                    </button>
                                    <button class="overlay-btn delete-btn" onclick="deleteProduct(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['name'], ENT_QUOTES); ?>')">
                                        <i class="ri-delete-bin-line"></i> Delete
                                    </button>
                                </div>
                            </div>

                            <div class="product-image">
                                <?php 
                                $imageUrl = $product['image_url'];
                                // Debug: Let's see what the actual image URL is
                                error_log("Product: " . $product['name'] . " - Image URL: " . $imageUrl);
                                ?>
                                <?php if (!empty($imageUrl) && $imageUrl !== '#' && $imageUrl !== ''): ?>
                                    <img src="<?php echo htmlspecialchars($imageUrl); ?>" 
                                         alt="<?php echo htmlspecialchars($product['name']); ?>"
                                         style="width: 100%; height: 100%; object-fit: cover;"
                                         onload="console.log('Image loaded successfully: <?php echo htmlspecialchars($imageUrl); ?>');"
                                         onerror="console.log('Image failed to load: <?php echo htmlspecialchars($imageUrl); ?>'); this.style.display='none'; this.parentElement.innerHTML='<div style=\'display:flex;align-items:center;justify-content:center;width:100%;height:100%;font-size:3rem;color:#ccc;\'>📷</div>';">
                                <?php else: ?>
                                    <div style="display:flex;align-items:center;justify-content:center;width:100%;height:100%;font-size:3rem;color:#ccc;">📷</div>
                                    <?php error_log("No image URL for product: " . $product['name']); ?>
                                <?php endif; ?>
                            </div>
                            <div class="product-info">
                                <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                                <p class="product-price">₱<?php echo number_format($product['price'], 2); ?></p>
                                <p class="product-category"><?php echo htmlspecialchars($product['category']); ?></p>
                                <div class="product-status">
                                    <span class="status-badge status-<?php echo $product['status']; ?>">
                                        <?php echo ucfirst($product['status']); ?>
                                    </span>
                                </div>
                                <div class="product-stock-summary">
                                    <span class="stock-total"><i class="ri-stack-line"></i> Available: <?php echo $totalQty; ?></span>
                                    <?php if (!empty($stockList)): ?>
                                        <div class="stock-preview"><?php echo implode(', ', $previewItems); ?><?php if (count($stockList) > 5) echo '...'; ?></div>
                                    <?php else: ?>
                                        <div class="stock-preview empty">No stock rows yet</div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="product-actions">
                                <form method="POST" style="display:inline" onsubmit="return confirm('Create stock grid (sizes) with 0 quantity?');">
                                    <input type="hidden" name="action" value="seed_stock">
                                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                    <button class="btn btn-secondary" type="submit"><i class="ri-grid-line"></i> Create Stock Grid</button>
                                </form>
                                <button class="btn btn-stock" onclick="openStockModal(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['name']); ?>', '<?php echo htmlspecialchars($product['category'], ENT_QUOTES); ?>')">
                                    <i class="ri-stack-line"></i> Manage Stock
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Add/Edit Product Modal -->
    <div id="productModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalTitle">Add New Product</h3>
                <span class="close" onclick="closeProductModal()">&times;</span>
            </div>
            <form id="productForm" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" id="formAction" value="add_product">
                <input type="hidden" name="product_id" id="productId">
                
                <div class="form-group">
                    <label for="name">Product Name</label>
                    <input type="text" id="name" name="name" required>
                </div>
                
                <div class="form-group">
                    <label for="price">Price (₱)</label>
                    <input type="number" id="price" name="price" step="0.01" min="0" required>
                </div>
                
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="3"></textarea>
                </div>
                
                <div class="form-group">
                    <label for="category">Category</label>
                    <select id="category" name="category" required>
                        <option value="">Select Category</option>
                        <option value="Men">Men</option>
                        <option value="Women">Women</option>
                        <option value="Unisex">Unisex</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="image_upload">Product Image</label>
                    <input type="file" id="image_upload" name="image_upload" accept="image/*" onchange="handleImageUpload(this)">
                    <input type="hidden" id="image_url" name="image_url">
                    <div id="imagePreview" style="margin-top: 10px; display: none;">
                        <img id="previewImg" src="" alt="Preview" style="max-width: 200px; max-height: 150px; border-radius: 8px; border: 1px solid #ddd;">
                    </div>
                    <small style="color: #666; font-size: 0.85rem;">Upload an image from your computer</small>
                </div>
                
                <div class="form-group" id="statusGroup" style="display: none;">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <option value="active">Active</option>
                        <option value="disabled">Disabled</option>
                    </select>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeProductModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Product</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Stock Management Modal -->
    <div id="stockModal" class="modal">
        <div class="modal-content stock-modal-content">
            <div class="modal-header stock-modal-header">
                <h3 id="stockModalTitle">Manage Stock</h3>
                <span class="close stock-modal-close" onclick="closeStockModal()">&times;</span>
            </div>
            <form id="stockForm" method="POST" style="display:none;">
                <input type="hidden" name="action" value="update_stock">
                <input type="hidden" name="product_id" id="stockProductId">
            </form>

            <div class="current-stock stock-section">
                <h4 class="stock-section-title">Current Stock</h4>
                <div id="currentStockList" class="stock-list-container"></div>
            </div>

            <div class="stock-divider"></div>

            <form id="stockBulkForm" method="POST" class="stock-form">
                <input type="hidden" name="action" value="bulk_update_stock">
                <input type="hidden" name="product_id" id="bulkStockProductId">
                <div class="form-group stock-form-group">
                    <label class="stock-form-label">Bulk Update Rows</label>
                    <div id="bulkRows" class="bulk-rows-container"></div>
                    <button type="button" class="btn btn-secondary stock-add-btn" onclick="addBulkRow()">
                        <i class="ri-add-line"></i> Add Row
                    </button>
                </div>
                <div class="form-actions stock-form-actions">
                    <button type="submit" class="btn btn-primary stock-apply-btn">
                        <i class="ri-upload-2-line"></i> Apply Bulk Update
                    </button>
                </div>
            </form>

        </div>
    </div>

    <script>
        // Product Management Functions
        const PRODUCT_STOCK = <?php echo json_encode($product_stock); ?>;

        function renderStockTable(productId) {
            const container = document.getElementById('currentStockList');
            if (!container) return;
            const rows = PRODUCT_STOCK[productId] || [];
            if (!rows.length) { container.innerHTML = '<div class="stock-empty">No stock rows yet.</div>'; return; }
            let html = '<table class="stock-table"><thead><tr><th>Size</th><th>Qty</th></tr></thead><tbody>';
            rows.forEach(r => {
                const size = (r.size || '').toUpperCase();
                html += `<tr><td>${size || '-'}</td><td>${r.quantity}</td></tr>`;
            });
            html += '</tbody></table>';
            container.innerHTML = html;
        }

        function addBulkRow(size = '', qty = 0) {
            const rows = document.getElementById('bulkRows');
            const row = document.createElement('div');
            row.className = 'bulk-row';
            row.style.display = 'grid';
            row.style.gridTemplateColumns = '1fr 1fr auto';
            row.style.gap = '8px';
            row.style.marginBottom = '8px';
            row.innerHTML = `
                <select name="size[]">
                    <option value="">No size</option>
                    <option value="small" ${size==='small'?'selected':''}>Small</option>
                    <option value="medium" ${size==='medium'?'selected':''}>Medium</option>
                    <option value="large" ${size==='large'?'selected':''}>Large</option>
                    <option value="xl" ${size==='xl'?'selected':''}>Extra Large</option>
                </select>
                <input type="number" name="quantity[]" min="0" value="${qty}">
                <button type="button" class="btn btn-secondary" onclick="this.parentElement.remove()"><i class="ri-delete-bin-line"></i></button>
            `;
            rows.appendChild(row);
        }
        function handleImageUpload(input) {
            const preview = document.getElementById('imagePreview');
            const previewImg = document.getElementById('previewImg');
            const imageUrlField = document.getElementById('image_url');
            
            if (input.files && input.files[0]) {
                const file = input.files[0];
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    previewImg.src = e.target.result;
                    preview.style.display = 'block';
                    imageUrlField.value = ''; // Clear any existing URL
                };
                
                reader.readAsDataURL(file);
            } else {
                preview.style.display = 'none';
            }
        }

        function previewImage(url) {
            const preview = document.getElementById('imagePreview');
            const previewImg = document.getElementById('previewImg');
            
            if (url && url.trim() !== '') {
                previewImg.src = url;
                previewImg.onerror = function() {
                    preview.style.display = 'none';
                };
                previewImg.onload = function() {
                    preview.style.display = 'block';
                };
            } else {
                preview.style.display = 'none';
            }
        }

        function openAddProductModal() {
            document.getElementById('modalTitle').textContent = 'Add New Product';
            document.getElementById('formAction').value = 'add_product';
            document.getElementById('productForm').reset();
            document.getElementById('statusGroup').style.display = 'none';
            document.getElementById('imagePreview').style.display = 'none';
            document.getElementById('image_upload').value = '';
            document.getElementById('image_url').value = '';
            document.getElementById('productModal').style.display = 'block';
            document.body.style.overflow = 'hidden';
        }

        function editProductFromButton(btn) {
            const product = {
                id: btn.getAttribute('data-id'),
                name: btn.getAttribute('data-name'),
                price: btn.getAttribute('data-price'),
                description: btn.getAttribute('data-description') || '',
                category: btn.getAttribute('data-category') || '',
                image_url: btn.getAttribute('data-image_url') || '',
                status: btn.getAttribute('data-status') || 'active'
            };
            openEditProductModal(product);
        }

        function openEditProductModal(product) {
            document.getElementById('modalTitle').textContent = 'Edit Product';
            document.getElementById('formAction').value = 'update_product';
            document.getElementById('productId').value = product.id;
            document.getElementById('name').value = product.name;
            document.getElementById('price').value = product.price;
            document.getElementById('description').value = product.description || '';
            document.getElementById('category').value = product.category || '';
            document.getElementById('image_url').value = product.image_url || '';
            document.getElementById('status').value = product.status || 'active';
            document.getElementById('statusGroup').style.display = 'block';
            
            // Show image preview if URL exists
            if (product.image_url) {
                previewImage(product.image_url);
            } else {
                document.getElementById('imagePreview').style.display = 'none';
            }
            
            document.getElementById('productModal').style.display = 'block';
            document.body.style.overflow = 'hidden';
        }

        function closeProductModal() {
            document.getElementById('productModal').style.display = 'none';
            document.body.style.overflow = '';
        }

        function deleteProduct(productId, productName) {
            if (confirm('Are you sure you want to delete "' + productName + '"? This action cannot be undone and will also delete all stock data for this product.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete_product">
                    <input type="hidden" name="product_id" value="${productId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        function toggleProductStatus(productId, currentStatus) {
            if (confirm('Are you sure you want to ' + (currentStatus === 'active' ? 'disable' : 'enable') + ' this product?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="toggle_status">
                    <input type="hidden" name="product_id" value="${productId}">
                    <input type="hidden" name="current_status" value="${currentStatus}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        function openStockModal(productId, productName, category) {
            document.getElementById('stockModalTitle').textContent = 'Manage Stock - ' + productName;
            document.getElementById('stockProductId').value = productId;
            document.getElementById('bulkStockProductId').value = productId;
            document.getElementById('stockForm').reset();
            document.getElementById('stockBulkForm').reset();
            document.getElementById('bulkRows').innerHTML = '';

            // Auto-fill with existing stock data or default sizes
            const existingStock = PRODUCT_STOCK[productId] || [];
            const lower = (category || '').toLowerCase();
            const isPE = lower.includes('pe');
            const isIDLace = lower.includes('id') || lower.includes('lace');

            if (existingStock.length > 0) {
                // Auto-fill with existing stock quantities
                existingStock.forEach(stock => {
                    addBulkRow(stock.size || '', stock.quantity || 0);
                });
            } else {
                // Default rows based on category
                if (isPE || isIDLace) {
                    addBulkRow('', 0);
                    addBulkRow('', 0);
                } else {
                    ['small','medium','large','xl'].forEach(s => addBulkRow(s, 0));
                }
            }

            renderStockTable(productId);
            document.getElementById('stockModal').style.display = 'block';
            document.body.style.overflow = 'hidden';
        }

        function closeStockModal() {
            document.getElementById('stockModal').style.display = 'none';
            document.body.style.overflow = '';
        }

        // Close modals when clicking outside and handle ESC key
        window.addEventListener('click', function(event) {
            const productModal = document.getElementById('productModal');
            const stockModal = document.getElementById('stockModal');
            if (event.target === productModal) closeProductModal();
            if (event.target === stockModal) closeStockModal();
        });

        window.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                const productModal = document.getElementById('productModal');
                const stockModal = document.getElementById('stockModal');
                if (productModal.style.display === 'block') closeProductModal();
                if (stockModal.style.display === 'block') closeStockModal();
            }
        });
    </script>
</body>
</html> 