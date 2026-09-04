<?php
session_start();
require_once 'config/database.php';

// Get the selected category filter
$selectedCategory = isset($_GET['category']) ? $_GET['category'] : '';

// Fetch products from database with filtering
try {
    if (!empty($selectedCategory)) {
        // Handle exact category matches from database
        $stmt = $pdo->prepare("SELECT * FROM products WHERE category = ? AND status = 'active' ORDER BY id");
        $stmt->execute([$selectedCategory]);
    } else {
        $stmt = $pdo->query("SELECT * FROM products WHERE status = 'active' ORDER BY id");
    }
    $products = $stmt->fetchAll();
    
    // Fetch stock for each product
    $product_stock = [];
    if (!empty($products)) {
        $ids = array_map(function($p){ return $p['id']; }, $products);
        $in = implode(',', array_map('intval', $ids));
        if ($in) {
            $stock_stmt = $pdo->query("SELECT product_id, SUM(quantity) as total_stock FROM product_stock WHERE product_id IN ($in) GROUP BY product_id");
            foreach ($stock_stmt->fetchAll() as $row) {
                $product_stock[$row['product_id']] = (int)$row['total_stock'];
            }
        }
    }
} catch (PDOException $e) {
    error_log('Error fetching products: ' . $e->getMessage());
    $products = [];
    $product_stock = [];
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
    <link
      rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css"
    />
    <link rel="stylesheet" href="styles.css" />
    <title>Products - CvSU Unifit</title>
    <style>
        /* Products Page Modern UI Styles */
        .products-container {
            padding: 2rem;
            background: linear-gradient(135deg, #0d1b0f 0%, #1a2e1f 100%);
            min-height: calc(100vh - 80px);
        }

        /* Product Card Styles */
        .product-card {
            position: relative;
            background: linear-gradient(145deg, #1e3a23, #2d4a35);
            border-radius: 12px;
            border: 1px solid #3d5c42;
            overflow: hidden;
            transition: all 0.3s ease;
            height: 700px;
            display: flex;
            flex-direction: column;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(255, 193, 7, 0.2), 0 5px 20px rgba(40, 167, 69, 0.3);
            border-color: #ffc107;
        }

        .product-image {
            height: 240px;
            overflow: hidden;
            position: relative;
            background: linear-gradient(135deg, #e8f5e8, #f0f8f0);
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

        .product-info {
            padding: 1.5rem;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }

        .product-info h3 {
            margin: 0 0 0.75rem 0;
            font-size: 1.2rem;
            font-weight: 600;
            color: #e8f5e8;
            line-height: 1.3;
        }

        .product-price {
            font-size: 1.4rem;
            font-weight: 700;
            background: linear-gradient(135deg, #ffc107, #ffeb3b);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin: 0 0 0.75rem 0;
        }

        .product-category {
            font-size: 0.9rem;
            color: #a8c8a8;
            margin: 0 0 0.75rem 0;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            font-weight: 500;
        }

        .product-stock-summary {
            margin-top: auto;
            padding-top: 1rem;
        }

        .stock-total {
            font-size: 0.9rem;
            color: #81c784;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }


        .btn-cart {
            width: 60px;
            height: 60px;
            padding: 0;
            background: linear-gradient(135deg, #2d5a31, #3d6b41);
            color: #e8f5e8;
            border: 1px solid #4a7c4f;
            border-radius: 50%;
            font-weight: 600;
            font-size: 1.5rem;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 15px rgba(45, 90, 49, 0.4);
            position: relative;
            overflow: hidden;
            margin: 0 auto;
        }


        .btn-cart:disabled {
            background: #4a5c4a;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        /* Hover Overlay */
        .product-hover-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 120px;
            background: linear-gradient(135deg, rgba(13, 27, 15, 0.95), rgba(26, 46, 31, 0.95));
            backdrop-filter: blur(10px);
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
            z-index: 5;
            border-radius: 12px 12px 0 0;
        }

        .product-card:hover .product-hover-overlay {
            opacity: 1;
            visibility: visible;
        }

        .hover-content {
            text-align: center;
            color: white;
            padding: 2rem;
        }

        .hover-title {
            font-size: 1.4rem;
            font-weight: 600;
            margin-bottom: 1rem;
            color: #e8f5e8;
        }

        .hover-price {
            font-size: 1.6rem;
            font-weight: 700;
            background: linear-gradient(135deg, #ffc107, #ffeb3b);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 1rem;
        }

        .hover-stock {
            font-size: 1rem;
            color: #81c784;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            background: rgba(129, 199, 132, 0.2);
            padding: 0.5rem 1rem;
            border-radius: 8px;
            border: 1px solid rgba(129, 199, 132, 0.3);
        }

        /* Products Grid */
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 2.5rem;
            padding: 2rem 0;
        }

        /* Status Badge Improvements */
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 8px;
            font-size: 0.8rem;
            font-weight: 500;
            text-transform: uppercase;
        }

        .status-active {
            background: rgba(76, 175, 80, 0.2);
            color: #4caf50;
            border: 1px solid rgba(76, 175, 80, 0.3);
        }

        .status-disabled {
            background: rgba(74, 92, 74, 0.2);
            color: #4a5c4a;
            border: 1px solid rgba(74, 92, 74, 0.3);
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            background: linear-gradient(145deg, #1e3a23, #2d4a35);
            border: 1px solid #3d5c42;
            padding: 1.5rem 2rem;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
        }

        .page-header h1 {
            background: linear-gradient(135deg, #4caf50, #81c784);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 1.8rem;
        }

        .page-header p {
            margin: 0.5rem 0 0 0;
            color: #a8c8a8;
            font-size: 0.95rem;
        }

        .products-stats .stat-badge {
            background: linear-gradient(135deg, #28a745, #4caf50);
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 500;
            box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
        }

        .category-filter-section {
            background: linear-gradient(145deg, #1e3a23, #2d4a35);
            border: 1px solid #3d5c42;
            padding: 1.5rem;
            border-radius: 12px;
            margin-bottom: 2rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
        }

        .filter-buttons {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            justify-content: center;
        }

        .filter-btn {
            padding: 0.75rem 1.5rem;
            border: 1px solid #3d5c42;
            border-radius: 8px;
            text-decoration: none;
            color: #a8c8a8;
            font-weight: 500;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background: linear-gradient(145deg, #0d1b0f, #1a2e1f);
        }

        .filter-btn:hover {
            border-color: #ffc107;
            color: #ffc107;
            box-shadow: 0 2px 10px rgba(255, 193, 7, 0.2);
        }

        .filter-btn.active {
            background: linear-gradient(135deg, #28a745, #4caf50);
            color: white;
            border-color: #28a745;
            box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
        }

        .products-content {
            background: linear-gradient(145deg, #1e3a23, #2d4a35);
            border: 1px solid #3d5c42;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
        }

        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: #a8c8a8;
        }

        .empty-icon {
            font-size: 4rem;
            color: #3d5c42;
            margin-bottom: 1rem;
        }

        .empty-state h3 {
            color: #e8f5e8;
            margin-bottom: 0.5rem;
        }

        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 1.5rem;
        }

        .product-card {
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 12px;
            padding: 1.5rem;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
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
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(45, 135, 45, 0.95), rgba(24, 137, 29, 0.95));
            color: white;
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            opacity: 0;
            transform: translateY(20px);
            transition: all 0.3s ease;
            z-index: 10;
        }

        .product-card:hover .product-info-overlay {
            opacity: 1;
            transform: translateY(0);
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

        .overlay-actions {
            display: flex;
            justify-content: center;
        }

        .overlay-btn {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.3);
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-size: 0.9rem;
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

        /* Product Info Styles */
        .product-image {
            width: 100%;
            height: 200px;
            overflow: hidden;
            border-radius: 8px;
            margin-bottom: 1rem;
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

        .product-info h3 {
            color: #333;
            margin-bottom: 0.5rem;
            font-size: 1.1rem;
        }

        .product-price {
            color: #2d872d;
            font-weight: 600;
            font-size: 1.2rem;
            margin-bottom: 0.5rem;
        }

        .product-category {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 0.75rem;
        }

        .product-status {
            margin-bottom: 0.75rem;
        }

        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .status-active {
            background: rgba(40,167,69,.12);
            color: #28a745;
            border: 1px solid rgba(40,167,69,.22);
        }

        .status-disabled {
            background: rgba(108,117,125,.12);
            color: #6c757d;
            border: 1px solid rgba(108,117,125,.22);
        }

        .status-verified {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
        }

        .status-cancelled {
            background: linear-gradient(135deg, #dc3545, #c82333);
            color: white;
        }

        .product-stock-summary {
            margin-bottom: 1rem;
        }

        .stock-total {
            color: #666;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .product-actions {
            margin-top: auto;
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
            width: 100%;
            justify-content: center;
        }

        .btn-primary {
            background: linear-gradient(135deg, #2d872d, #18891d);
            color: white;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #18891d, #0f5f0f);
            transform: translateY(-1px);
        }

        .btn-cart {
            background: linear-gradient(135deg, #007bff, #0056b3);
            color: white;
        }

        .btn-cart:hover {
            background: linear-gradient(135deg, #0056b3, #004085);
            transform: translateY(-1px);
        }

        .btn-cart:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        @media (max-width: 768px) {
            .products-container {
                padding: 1rem;
            }
            
            .page-header {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }
            
            .filter-buttons {
                justify-content: flex-start;
                overflow-x: auto;
                padding-bottom: 0.5rem;
            }
            
            .filter-btn {
                white-space: nowrap;
            }
            
            .products-grid {
                grid-template-columns: 1fr;
            }
            
            .info-grid {
                grid-template-columns: 1fr;
            }
            
            .product-card {
                padding: 1rem;
            }
        }
    </style>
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
        <?php if (is_logged_in() && is_student()): ?>
          <li><a href="cart.php">My Cart</a></li>
        <?php endif; ?>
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

    <div class="products-container">
      <div class="page-header">
        <div>
          <h1><i class="ri-shopping-bag-line"></i> Products</h1>
          <p>Browse our collection of uniforms</p>
        </div>
        <div class="products-stats">
          <div class="stat-badge">
            <i class="ri-shirt-line"></i>
            <span><?php echo count($products); ?> Products Available</span>
          </div>
        </div>
      </div>

      <div class="category-filter-section">
        <div class="filter-buttons">
          <a href="products.php" class="filter-btn <?php echo empty($selectedCategory) ? 'active' : ''; ?>">
            <i class="ri-apps-line"></i> All Products
          </a>
          <a href="?category=men" class="filter-btn <?php echo $selectedCategory === 'men' ? 'active' : ''; ?>">
            <i class="ri-user-line"></i> Men
          </a>
          <a href="?category=women" class="filter-btn <?php echo $selectedCategory === 'women' ? 'active' : ''; ?>">
            <i class="ri-user-3-line"></i> Women
          </a>
          <a href="?category=unisex" class="filter-btn <?php echo $selectedCategory === 'unisex' ? 'active' : ''; ?>">
            <i class="ri-group-line"></i> Unisex
          </a>
        </div>
      </div>
      <div class="products-content">
        <?php if (empty($products)): ?>
          <div class="empty-state">
            <div class="empty-icon">
              <i class="ri-shopping-bag-line"></i>
            </div>
            <h3>No products found</h3>
            <p><?php echo !empty($selectedCategory) ? 'No products available for the selected category.' : 'No products available at the moment.'; ?></p>
            <?php if (!empty($selectedCategory)): ?>
              <a href="products.php" class="btn btn-primary">View All Products</a>
            <?php endif; ?>
          </div>
        <?php else: ?>
          <div class="products-grid">
          <?php foreach ($products as $product): ?>
          <?php 
            $stock = isset($product_stock[$product['id']]) ? $product_stock[$product['id']] : 0; 
            $status = isset($product['status']) ? strtolower($product['status']) : 'active';
          ?>
          <div class="product-card <?php echo $status === 'disabled' ? 'disabled' : ''; ?>" data-category="<?php echo htmlspecialchars($product['category']); ?>" data-status="<?php echo htmlspecialchars($status); ?>">
            <!-- Hover Overlay with Product Details -->
            <div class="product-hover-overlay">
              <div class="hover-content">
                <h3 class="hover-title"><?php echo htmlspecialchars($product['name']); ?></h3>
                <p class="hover-price">₱<?php echo number_format($product['price'], 2); ?></p>
                <p class="hover-stock">
                  <i class="ri-stack-line"></i> 
                  Available: <?php echo $stock; ?>
                </p>
              </div>
            </div>

            <div class="product-image">
              <img src="<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" />
            </div>
            <div class="product-info">
              <h3><?php echo htmlspecialchars($product['name']); ?></h3>
              <p class="product-price">₱<?php echo number_format($product['price'], 2); ?></p>
              <p class="product-category"><?php echo htmlspecialchars($product['category']); ?></p>
              <div class="product-status">
                <span class="status-badge status-<?php echo $status; ?>">
                  <?php echo ucfirst($status); ?>
                </span>
              </div>
              <div class="product-stock-summary">
                <span class="stock-total"><i class="ri-stack-line"></i> Available: <?php echo $stock; ?></span>
              </div>
            </div>
            <div class="product-actions">
              <?php if (is_logged_in() && is_student()): ?>
                <button class="btn btn-cart" <?php echo ($status === 'disabled') ? 'disabled style="opacity:0.6;"' : ''; ?> onclick="openOrderModal('<?php echo htmlspecialchars($product['name']); ?>', <?php echo $product['price']; ?>, <?php echo (int)$product['id']; ?>, <?php echo $stock; ?>, '<?php echo $status; ?>')">
                  <i class="ri-shopping-cart-line"></i>
                </button>
              <?php else: ?>
                <button class="btn btn-cart btn-login-required" onclick="showLoginRequiredAlert()" title="Please log in to add items to cart">
                  <i class="ri-lock-line"></i>
                  <span class="login-text">Login Required</span>
                </button>
              <?php endif; ?>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
    </div>


    <footer class="footer">
      <div class="section__container footer__container">
        <div class="footer__col">
          <div class="footer__logo">
            <a href="home.php" class="logo">CvSU Unifit</a>
          </div>
          <p>
            Your trusted partner for high-quality CvSU uniforms. We provide comfortable,
            durable, and affordable uniforms for all Cavite State University students.
          </p>
          <ul class="footer__socials">
            <li>
              <a href="#"><i class="ri-facebook-fill"></i></a>
            </li>
            <li>
              <a href="#"><i class="ri-twitter-fill"></i></a>
            </li>
            <li>
              <a href="#"><i class="ri-linkedin-fill"></i></a>
            </li>
            <li>
              <a href="#"><i class="ri-pinterest-fill"></i></a>
            </li>
          </ul>
        </div>
        <div class="footer__col">
          <h4>Our Services</h4>
          <ul class="footer__links">
            <li><a href="products.php">Browse Uniforms</a></li>
            <li><a href="cart.php">My Cart</a></li>
            <li><a href="#">Size Guide</a></li>
            <li><a href="#">Custom Orders</a></li>
            <li><a href="#">Bulk Orders</a></li>
            <li><a href="#">Contact Us</a></li>
          </ul>
        </div>
        <div class="footer__col">
          <h4>Student Resources</h4>
          <ul class="footer__links">
            <li><a href="#">Uniform Guidelines</a></li>
            <li><a href="#">Payment Options</a></li>
            <li><a href="#">Order Tracking</a></li>
            <li><a href="#">Size Exchange</a></li>
            <li><a href="#">FAQs</a></li>
          </ul>
        </div>
        <div class="footer__col">
          <h4>Customer Support</h4>
          <ul class="footer__links">
            <li><a href="#">Help Center</a></li>
            <li><a href="#">Return Policy</a></li>
            <li><a href="#">Delivery Info</a></li>
            <li><a href="#">Privacy Policy</a></li>
            <li><a href="#">Terms of Service</a></li>
          </ul>
        </div>
      </div>
      <div class="footer__bar">
        Copyright © 2024 CvSU Unifit. All rights reserved. | Serving Cavite State University students with quality uniforms.
      </div>
    </footer>

    <!-- Order Modal -->
    <div id="orderModal" class="modal">
      <div class="modal-content">
        <div class="modal-header">
          <h3 id="modalProductName">Product Name</h3>
          <span class="close" onclick="closeOrderModal()">&times;</span>
        </div>
        <form id="orderForm" class="order-form" action="process_order.php" method="POST">
                      <div class="form-group">
              <label for="productName">Product:</label>
              <input type="text" id="productName" name="productName" readonly>
              <input type="hidden" id="productId" name="productId">
              <input type="hidden" id="productPrice" name="productPrice">
            </div>
                      <div class="form-group">
              <label for="productPrice">Price:</label>
              <input type="text" id="productPriceDisplay" name="productPriceDisplay" readonly>
            </div>
          <div class="form-group">
            <label for="size">Size:</label>
            <select id="size" name="size" required>
              <option value="">Select Size</option>
              <option value="small">Small</option>
              <option value="medium">Medium</option>
              <option value="large">Large</option>
              <option value="xl">Extra Large</option>
            </select>
          </div>
          
          <div class="form-group">
            <label for="quantity">Quantity:</label>
            <input type="number" id="quantity" name="quantity" min="1" value="1" required>
          </div>
          <div class="form-group">
            <label for="paymentMethod">Payment Method:</label>
            <select id="paymentMethod" name="paymentMethod" required>
              <option value="">Select Payment Method</option>
              <option value="GCash">GCash</option>
              <option value="PayPal">PayPal</option>
              <option value="Cash on Pickup">Cash on Pickup</option>
            </select>
          </div>
          <div class="form-group">
            <label for="phoneNumber">Phone Number:</label>
            <input type="tel" id="phoneNumber" name="phoneNumber" placeholder="Enter your phone number" required>
          </div>
          <div class="form-group">
            <label for="email">Email:</label>
            <input type="email" id="email" name="email" placeholder="Enter your email address" required>
          </div>
          <div class="form-actions">
            <button type="button" class="btn-secondary" onclick="closeOrderModal()">Cancel</button>
            <button type="button" class="btn-primary" onclick="addToCart()">Add to Cart</button>
          </div>
        </form>
      </div>
    </div>

    <!-- User Type Selection Modal -->
    <div id="userTypeModal" class="modal">
      <div class="modal-content user-type-modal">
        <div class="modal-header">
          <h3>Select User Type</h3>
          <span class="close" onclick="closeUserTypeModal()">&times;</span>
        </div>
        <div class="user-type-options">
          <div class="user-type-card" onclick="selectUserType('admin')">
            <i class="ri-admin-line"></i>
            <h4>Admin</h4>
            <p>Administrator access</p>
          </div>
          <div class="user-type-card" onclick="selectUserType('student')">
            <i class="ri-user-line"></i>
            <h4>Student</h4>
            <p>Student access</p>
          </div>
        </div>
      </div>
    </div>

    <!-- Admin PIN Modal -->
    <div id="adminPinModal" class="modal">
      <div class="modal-content pin-modal">
        <div class="modal-header">
          <h3>Admin PIN Verification</h3>
          <span class="close" onclick="closeAdminPinModal()">&times;</span>
        </div>
        <div class="pin-form">
          <p>Please enter the admin PIN to proceed:</p>
          <input type="password" id="adminPin" placeholder="Enter PIN" maxlength="5">
          <div class="pin-actions">
            <button type="button" class="btn-secondary" onclick="closeAdminPinModal()">Cancel</button>
            <button type="button" class="btn-primary" onclick="verifyAdminPin()">Verify</button>
          </div>
        </div>
      </div>
    </div>

    <!-- GCash Payment Modal -->
    <div id="gcashModal" class="modal">
      <div class="modal-content gcash-modal">
        <div class="modal-header">
          <h3>GCash Payment</h3>
          <span class="close" onclick="closeGcashModal()">&times;</span>
        </div>
        <div class="gcash-content">
          <div class="gcash-logo">
            <div class="gcash-brand">
              <span style="color: #0066cc; font-weight: bold; font-size: 1.5rem;">G</span>
              <span style="color: #ff6600; font-weight: bold; font-size: 1.5rem;">Cash</span>
            </div>
          </div>
          
          <div class="payment-details">
            <h4>Payment Summary</h4>
            <div class="payment-info">
              <div class="info-row">
                <span>Merchant:</span>
                <span>CvSU Unifit</span>
              </div>
              <div class="info-row">
                <span>Amount:</span>
                <span id="gcashAmount">₱0.00</span>
              </div>
              <div class="info-row">
                <span>Reference:</span>
                <span id="gcashRef">REF-000000</span>
              </div>
            </div>
          </div>

          <div class="gcash-phone">
            <label for="gcashPhoneInput">Enter your GCash mobile number:</label>
            <input type="tel" id="gcashPhoneInput" placeholder="09XX XXX XXXX" maxlength="11">
          </div>

          <div class="gcash-actions">
            <button type="button" class="btn-secondary" onclick="closeGcashModal()">Cancel</button>
            <button type="button" class="btn-primary" onclick="proceedGcashPayment()">Pay with GCash</button>
          </div>
        </div>
      </div>
    </div>

    <!-- GCash OTP Modal -->
    <div id="gcashOtpModal" class="modal">
      <div class="modal-content otp-modal">
        <div class="modal-header">
          <h3>GCash OTP Verification</h3>
        </div>
        <div class="otp-content">
          <div class="otp-message">
            <p>We've sent a 6-digit OTP to your GCash mobile number</p>
            <p class="phone-display" id="otpPhoneDisplay">09XX XXX XXXX</p>
          </div>
          
          <div class="otp-input-group">
            <label>Enter OTP:</label>
            <input type="text" id="otpInput" placeholder="000000" maxlength="6" pattern="[0-9]{6}">
            <small>For demo purposes, use: <strong>123456</strong></small>
          </div>

          <div class="otp-actions">
            <button type="button" class="btn-secondary" onclick="closeGcashOtpModal()">Cancel</button>
            <button type="button" class="btn-primary" onclick="verifyGcashOtp()">Verify & Pay</button>
          </div>
          
          <div class="otp-resend">
            <p>Didn't receive the code? <a href="#" onclick="resendOtp()">Resend OTP</a></p>
          </div>
        </div>
      </div>
    </div>

    <script src="https://unpkg.com/scrollreveal"></script>
    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
    <script src="main.js"></script>
    <script>
    // Hover effect for product cards
    document.querySelectorAll('.product__card').forEach(function(card){
      card.addEventListener('mouseenter', function(){
        var info = card.querySelector('.product-hover-info');
        if(info) info.style.display = 'block';
      });
      card.addEventListener('mouseleave', function(){
        var info = card.querySelector('.product-hover-info');
        if(info) info.style.display = 'none';
      });
    });

    // Override openOrderModal to check stock
    window.openOrderModal = function(name, price, id, stock) {
      if(stock <= 0) {
        showOutOfStockAlert(name);
        return;
      }
      document.getElementById('modalProductName').textContent = name;
      document.getElementById('productName').value = name;
      document.getElementById('productId').value = id;
      document.getElementById('productPrice').value = price;
      document.getElementById('productPriceDisplay').value = '₱' + price.toFixed(2);
      document.getElementById('orderModal').style.display = 'block';
    };

    // Nice UI alert for out of stock
    function showOutOfStockAlert(productName) {
      alertSystem.show('warning', 'Out of Stock', `Sorry, "${productName}" is out of stock. Please choose another product or check back later.`, 6000);
    }

    // GCash functions moved to main.js for proper loading order

    // All GCash functions are now in main.js

    // GCash functions are now handled in main.js addToCart function
        
        fetch('process_order.php', {
          method: 'POST',
          body: formData
        })
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            alertSystem.show('success', 'Success', data.message);
            closeOrderModal();
          } else {
            alertSystem.show('error', 'Error', data.message);
          }
        })
        .catch(error => {
          console.error('Error:', error);
          alertSystem.show('error', 'Error', 'An error occurred while adding to cart.');
        });
    </script>
  </body>
</html>

<?php

// Get the selected category filter
$selectedCategory = isset($_GET['category']) ? $_GET['category'] : '';

// Fetch products from database with filtering
try {
    if (!empty($selectedCategory)) {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE category = ? ORDER BY id");
        $stmt->execute([$selectedCategory]);
    } else {
        $stmt = $pdo->query("SELECT * FROM products ORDER BY id");
    }
    $products = $stmt->fetchAll();
    
    // Debug information (remove this after testing)
    if (empty($products)) {
        error_log("No products found in database for category: " . $selectedCategory);
    } else {
        error_log("Found " . count($products) . " products in database for category: " . $selectedCategory);
      // Fetch stock for each product
      $product_stock = [];
      if (!empty($products)) {
        $ids = array_map(function($p){ return $p['id']; }, $products);
        $in = implode(',', array_map('intval', $ids));
        if ($in) {
          $stock_stmt = $pdo->query("SELECT product_id, SUM(quantity) as total_stock FROM product_stock WHERE product_id IN ($in) GROUP BY product_id");
          foreach ($stock_stmt->fetchAll() as $row) {
            $product_stock[$row['product_id']] = (int)$row['total_stock'];
          }
        }
      }
    }
  } catch (PDOException $e) {
    error_log('Error fetching products: ' . $e->getMessage());
    $products = [];
    $product_stock = [];
  }

// ...existing code...
?>
<script>
// Check for URL parameters and show appropriate alerts
document.addEventListener('DOMContentLoaded', function() {
  const urlParams = new URLSearchParams(window.location.search);
  
  if (urlParams.get('login_required') === '1') {
    showLoginRequiredAlert();
    // Clean up URL
    const url = new URL(window.location);
    url.searchParams.delete('login_required');
    window.history.replaceState({}, document.title, url);
  }
  
  // Handle stock error alerts
  const orderStatus = urlParams.get('order');
  if (orderStatus === 'out_of_stock') {
    const size = urlParams.get('size') || 'selected';
    alertSystem.show('warning', 'Out of Stock', 
      `Sorry, size '${size}' is currently out of stock for this product. Please select a different size or check back later.`, 8000);
    // Clean up URL
    const url = new URL(window.location);
    url.searchParams.delete('order');
    url.searchParams.delete('size');
    window.history.replaceState({}, document.title, url);
  } else if (orderStatus === 'insufficient_stock') {
    const size = urlParams.get('size') || 'selected';
    const available = urlParams.get('available') || '0';
    alertSystem.show('warning', 'Insufficient Stock', 
      `Only ${available} item(s) available in size '${size}'. Please reduce your quantity or select a different size.`, 8000);
    // Clean up URL
    const url = new URL(window.location);
    url.searchParams.delete('order');
    url.searchParams.delete('size');
    url.searchParams.delete('available');
    window.history.replaceState({}, document.title, url);
  } else if (orderStatus === 'disabled') {
    alertSystem.show('error', 'Product Disabled', 
      'This product is currently disabled and cannot be ordered.', 6000);
    // Clean up URL
    const url = new URL(window.location);
    url.searchParams.delete('order');
    window.history.replaceState({}, document.title, url);
  }
});

// Add to Cart button validation
function addToCart() {
  var form = document.getElementById('orderForm');
  var requiredFields = [
    'productName', 'productId', 'productPrice', 'size', 'quantity', 'paymentMethod', 'phoneNumber', 'email'
  ];
  var missing = [];
  requiredFields.forEach(function(field) {
    var el = form.elements[field];
    if (!el || !el.value || (el.type === 'select-one' && el.value === '')) {
      missing.push(field);
      if (el) {
        el.style.border = '2px solid #e67e22';
        el.style.background = '#fff3cd';
      }
    } else {
      if (el) {
        el.style.border = '';
        el.style.background = '';
      }
    }
  });
  if (missing.length > 0) {
    alert('Please fill out all required fields before adding to cart.');
    return;
  }
  form.submit();
}
// Prevent form submission on Enter key
document.getElementById('orderForm').addEventListener('submit', function(e) {
  e.preventDefault();
  addToCart();
});

// Real-time stock validation
function checkStockAvailability() {
  const productId = document.getElementById('productId')?.value;
  const size = document.getElementById('size')?.value;
  const quantity = document.getElementById('quantity')?.value;
  
  if (!productId || !size || !quantity) {
    return;
  }
  
  const formData = new FormData();
  formData.append('product_id', productId);
  formData.append('size', size);
  formData.append('quantity', quantity);
  
  fetch('check_stock.php', {
    method: 'POST',
    body: formData
  })
  .then(response => response.json())
  .then(data => {
    const stockMessage = document.getElementById('stockMessage');
    const addToCartBtn = document.querySelector('#orderModal .btn-primary');
    const quantityField = document.getElementById('quantity');
    
    if (!stockMessage) {
      // Create stock message element if it doesn't exist
      const messageDiv = document.createElement('div');
      messageDiv.id = 'stockMessage';
      messageDiv.style.marginTop = '10px';
      messageDiv.style.padding = '8px';
      messageDiv.style.borderRadius = '4px';
      messageDiv.style.fontSize = '0.9rem';
      document.getElementById('quantity').parentNode.appendChild(messageDiv);
    }
    
    const stockMessageEl = document.getElementById('stockMessage');
    
    if (data.success) {
      stockMessageEl.innerHTML = `<i class="ri-check-line"></i> ${data.available_stock} items available`;
      stockMessageEl.style.background = '#d4edda';
      stockMessageEl.style.color = '#155724';
      stockMessageEl.style.border = '1px solid #c3e6cb';
      addToCartBtn.disabled = false;
      quantityField.style.border = '';
      quantityField.style.background = '';
    } else {
      stockMessageEl.innerHTML = `<i class="ri-error-warning-line"></i> ${data.message}`;
      stockMessageEl.style.background = '#fff3cd';
      stockMessageEl.style.color = '#856404';
      stockMessageEl.style.border = '1px solid #ffeaa7';
      
      if (data.stock_status === 'out_of_stock') {
        addToCartBtn.disabled = true;
        quantityField.style.border = '2px solid #dc3545';
        quantityField.style.background = '#f8d7da';
      } else if (data.stock_status === 'insufficient') {
        quantityField.max = data.available_stock;
        quantityField.value = data.available_stock;
        quantityField.style.border = '2px solid #ffc107';
        quantityField.style.background = '#fff3cd';
        addToCartBtn.disabled = false;
      }
    }
  })
  .catch(error => {
    console.error('Stock check error:', error);
  });
}

// Add event listeners for real-time stock checking
document.addEventListener('DOMContentLoaded', function() {
  const sizeSelect = document.getElementById('size');
  const quantityInput = document.getElementById('quantity');
  
  if (sizeSelect) {
    sizeSelect.addEventListener('change', checkStockAvailability);
  }
  
  if (quantityInput) {
    quantityInput.addEventListener('input', debounce(checkStockAvailability, 500));
  }
});

// Debounce function to limit API calls
function debounce(func, wait) {
  let timeout;
  return function executedFunction(...args) {
    const later = () => {
      clearTimeout(timeout);
      func(...args);
    };
    clearTimeout(timeout);
    timeout = setTimeout(later, wait);
  };
}
</script>
</body>
</html>