# CvSU Unifit - University Uniform Shop

A comprehensive e-commerce platform for CvSU (Cavite State University) uniforms and merchandise.

## 🚀 Quick Setup

### Prerequisites
- XAMPP (Apache + MySQL + PHP)
- PHP 7.4 or higher
- MySQL 5.7 or higher

### Installation Steps

1. **Clone/Download the project**
   ```bash
   # Place the project in your XAMPP htdocs folder
   C:\xampp\htdocs\CvSU_Unifit\
   ```

2. **Start XAMPP Services**
   - Start Apache and MySQL from XAMPP Control Panel

3. **Create Database**
   - Open phpMyAdmin: http://localhost/phpmyadmin
   - Create a new database named: `cvsu_unifit_db`
   - Import the database structure: `database/cvsu_unifit_db.sql`

4. **Run Setup Script**
   ```bash
   # Navigate to project directory
   cd C:\xampp\htdocs\CvSU_Unifit
   
   # Run the setup script
   C:\xampp\php\php.exe setup_database.php
   ```

5. **Access the Application**
   - Main site: http://localhost/CvSU_Unifit/
   - Products page: http://localhost/CvSU_Unifit/products.php
   - Admin dashboard: http://localhost/CvSU_Unifit/admin-dashboard.php

## 📁 Project Structure

```
CvSU_Unifit/
├── assets/                 # Product images and media
├── config/
│   └── database.php       # Database configuration
├── database/
│   ├── cvsu_unifit_db.sql # Database schema
│   └── insert_stock_data.sql # Sample stock data
├── setup_database.php     # Complete setup script
├── add_products.php       # Add sample products
├── setup_product_stock.php # Setup stock data
├── test_products.php      # Test products display
├── products.php           # Main products page
├── home.php              # Homepage
├── admin-dashboard.php   # Admin panel
└── README.md             # This file
```

## 🛍️ Features

### For Students
- Browse products by category (Men's/Women's College, JHS, PE Uniforms, etc.)
- View product details with stock information
- Add items to cart
- Place orders with size, color, and quantity selection
- Multiple payment methods (GCash, PayPal, Cash on Pickup)

### For Administrators
- Product management (add, edit, disable products)
- Stock management with size/color/design combinations
- Order management and status tracking
- Student account management
- Sales reports and analytics

## 🗄️ Database Schema

### Products Table
- `id` - Primary key
- `name` - Product name
- `price` - Product price
- `image_url` - Product image path
- `description` - Product description
- `category` - Product category
- `status` - Active/Disabled status
- `created_at` - Creation timestamp

### Product Stock Table
- `id` - Primary key
- `product_id` - Foreign key to products
- `product_name` - Product name (auto-synced)
- `design` - Design variant (standard, premium, basic)
- `size` - Size (small, medium, large, xl)
- `color` - Color (black, white, brown, gray, beige)
- `quantity` - Available quantity
- `created_at` - Creation timestamp
- `updated_at` - Last update timestamp

### Orders Table
- `id` - Primary key
- `user_id` - Student ID
- `product_id` - Product ID
- `quantity` - Order quantity
- `size` - Selected size
- `color` - Selected color
- `payment_method` - Payment method
- `phone_number` - Contact number
- `email` - Email address
- `total_amount` - Order total
- `order_status` - Order status
- `created_at` - Order timestamp

## 🔧 Troubleshooting

### Products Not Showing
1. **Check Database Connection**
   ```bash
   # Test database connection
   C:\xampp\php\php.exe test_products.php
   ```

2. **Verify Products Exist**
   - Run setup script: `setup_database.php`
   - Check product count in test page

3. **Check Product Status**
   - Ensure products have `status = 'active'`
   - Check category filtering

### Stock Issues
1. **Verify Stock Data**
   ```sql
   SELECT COUNT(*) FROM product_stock;
   SELECT product_id, SUM(quantity) FROM product_stock GROUP BY product_id;
   ```

2. **Recreate Stock Data**
   ```bash
   C:\xampp\php\php.exe setup_product_stock.php
   ```

### Database Errors
1. **Check MySQL Service**
   - Ensure MySQL is running in XAMPP
   - Verify database exists: `cvsu_unifit_db`

2. **Import Database Schema**
   - Import `database/cvsu_unifit_db.sql` in phpMyAdmin

3. **Check Permissions**
   - Ensure database user has proper permissions

## 📊 Sample Data

The setup script includes 12 sample products:
- **College Uniforms**: Men's & Women's (₱850)
- **JHS Uniforms**: Boys & Girls (₱750)
- **PE Uniforms**: All students (₱650)
- **Accessories**: ID Lace (₱150), Cap (₱200), Bag (₱450)
- **Clothing**: Hoodie (₱550), T-Shirt (₱300), Polo (₱400), Jacket (₱800)

Each product has stock data for:
- **Sizes**: Small, Medium, Large, XL
- **Colors**: Black, White, Brown, Gray, Beige
- **Designs**: Standard, Premium, Basic
- **Quantities**: 5-50 units per combination

## 🎨 Customization

### Adding New Products
1. Edit `add_products.php` to add new products
2. Run the script to add to database
3. Add stock data via `setup_product_stock.php`

### Modifying Categories
1. Update category filters in `products.php`
2. Add new categories to the dropdown menu
3. Update product data with new categories

### Styling Changes
- Main styles: `styles.css`
- Product grid layout in `products.php`
- Admin panel styles in respective files

## 🔐 Security Notes

- Database credentials are in `config/database.php`
- Admin PIN verification for admin access
- Session-based authentication
- Input sanitization implemented

## 📞 Support

For issues or questions:
1. Check the troubleshooting section above
2. Run test scripts to verify functionality
3. Check error logs in XAMPP
4. Verify database connectivity

## 🚀 Deployment

For production deployment:
1. Update database credentials
2. Set proper file permissions
3. Configure web server (Apache/Nginx)
4. Enable HTTPS
5. Set up proper backup procedures

---

**CvSU Unifit** - Making university uniforms accessible and convenient for all students! 🎓
