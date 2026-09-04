-- Sample stock data insertion for CvSU Unifit products
-- This file contains SQL queries to insert stock data for all products

-- Clear existing stock data
DELETE FROM product_stock;

-- Sample stock data for each product
-- Format: product_id, product_name, design, size, color, quantity

-- CvSU College Uniform - Men (ID: 1)
INSERT INTO product_stock (product_id, product_name, design, size, color, quantity) VALUES
(1, 'CvSU College Uniform - Men', 'standard', 'small', 'black', 25),
(1, 'CvSU College Uniform - Men', 'standard', 'medium', 'black', 30),
(1, 'CvSU College Uniform - Men', 'standard', 'large', 'black', 28),
(1, 'CvSU College Uniform - Men', 'standard', 'xl', 'black', 20),
(1, 'CvSU College Uniform - Men', 'premium', 'small', 'black', 15),
(1, 'CvSU College Uniform - Men', 'premium', 'medium', 'black', 18),
(1, 'CvSU College Uniform - Men', 'premium', 'large', 'black', 22),
(1, 'CvSU College Uniform - Men', 'premium', 'xl', 'black', 12);

-- CvSU College Uniform - Women (ID: 2)
INSERT INTO product_stock (product_id, product_name, design, size, color, quantity) VALUES
(2, 'CvSU College Uniform - Women', 'standard', 'small', 'black', 30),
(2, 'CvSU College Uniform - Women', 'standard', 'medium', 'black', 35),
(2, 'CvSU College Uniform - Women', 'standard', 'large', 'black', 25),
(2, 'CvSU College Uniform - Women', 'standard', 'xl', 'black', 18),
(2, 'CvSU College Uniform - Women', 'premium', 'small', 'black', 20),
(2, 'CvSU College Uniform - Women', 'premium', 'medium', 'black', 25),
(2, 'CvSU College Uniform - Women', 'premium', 'large', 'black', 20),
(2, 'CvSU College Uniform - Women', 'premium', 'xl', 'black', 15);

-- CvSU JHS Uniform - Boys (ID: 3)
INSERT INTO product_stock (product_id, product_name, design, size, color, quantity) VALUES
(3, 'CvSU JHS Uniform - Boys', 'standard', 'small', 'black', 40),
(3, 'CvSU JHS Uniform - Boys', 'standard', 'medium', 'black', 45),
(3, 'CvSU JHS Uniform - Boys', 'standard', 'large', 'black', 35),
(3, 'CvSU JHS Uniform - Boys', 'standard', 'xl', 'black', 25),
(3, 'CvSU JHS Uniform - Boys', 'basic', 'small', 'black', 30),
(3, 'CvSU JHS Uniform - Boys', 'basic', 'medium', 'black', 35),
(3, 'CvSU JHS Uniform - Boys', 'basic', 'large', 'black', 30),
(3, 'CvSU JHS Uniform - Boys', 'basic', 'xl', 'black', 20);

-- CvSU JHS Uniform - Girls (ID: 4)
INSERT INTO product_stock (product_id, product_name, design, size, color, quantity) VALUES
(4, 'CvSU JHS Uniform - Girls', 'standard', 'small', 'black', 35),
(4, 'CvSU JHS Uniform - Girls', 'standard', 'medium', 'black', 40),
(4, 'CvSU JHS Uniform - Girls', 'standard', 'large', 'black', 30),
(4, 'CvSU JHS Uniform - Girls', 'standard', 'xl', 'black', 20),
(4, 'CvSU JHS Uniform - Girls', 'basic', 'small', 'black', 25),
(4, 'CvSU JHS Uniform - Girls', 'basic', 'medium', 'black', 30),
(4, 'CvSU JHS Uniform - Girls', 'basic', 'large', 'black', 25),
(4, 'CvSU JHS Uniform - Girls', 'basic', 'xl', 'black', 15);

-- CvSU PE Uniform (ID: 5)
INSERT INTO product_stock (product_id, product_name, design, size, color, quantity) VALUES
(5, 'CvSU PE Uniform', 'standard', 'small', 'white', 50),
(5, 'CvSU PE Uniform', 'standard', 'medium', 'white', 55),
(5, 'CvSU PE Uniform', 'standard', 'large', 'white', 45),
(5, 'CvSU PE Uniform', 'standard', 'xl', 'white', 35),
(5, 'CvSU PE Uniform', 'basic', 'small', 'white', 40),
(5, 'CvSU PE Uniform', 'basic', 'medium', 'white', 45),
(5, 'CvSU PE Uniform', 'basic', 'large', 'white', 40),
(5, 'CvSU PE Uniform', 'basic', 'xl', 'white', 30);

-- CvSU ID Lace (ID: 6)
INSERT INTO product_stock (product_id, product_name, design, size, color, quantity) VALUES
(6, 'CvSU ID Lace', 'standard', 'one-size', 'black', 100),
(6, 'CvSU ID Lace', 'standard', 'one-size', 'brown', 80),
(6, 'CvSU ID Lace', 'premium', 'one-size', 'black', 60),
(6, 'CvSU ID Lace', 'premium', 'one-size', 'brown', 50);

-- CvSU Cap (ID: 7)
INSERT INTO product_stock (product_id, product_name, design, size, color, quantity) VALUES
(7, 'CvSU Cap', 'standard', 'one-size', 'black', 75),
(7, 'CvSU Cap', 'standard', 'one-size', 'white', 65),
(7, 'CvSU Cap', 'premium', 'one-size', 'black', 45),
(7, 'CvSU Cap', 'premium', 'one-size', 'white', 40);

-- CvSU Bag (ID: 8)
INSERT INTO product_stock (product_id, product_name, design, size, color, quantity) VALUES
(8, 'CvSU Bag', 'standard', 'medium', 'black', 40),
(8, 'CvSU Bag', 'standard', 'large', 'black', 35),
(8, 'CvSU Bag', 'premium', 'medium', 'black', 25),
(8, 'CvSU Bag', 'premium', 'large', 'black', 20),
(8, 'CvSU Bag', 'standard', 'medium', 'brown', 30),
(8, 'CvSU Bag', 'standard', 'large', 'brown', 25);

-- CvSU Hoodie (ID: 9)
INSERT INTO product_stock (product_id, product_name, design, size, color, quantity) VALUES
(9, 'CvSU Hoodie', 'standard', 'small', 'black', 30),
(9, 'CvSU Hoodie', 'standard', 'medium', 'black', 35),
(9, 'CvSU Hoodie', 'standard', 'large', 'black', 30),
(9, 'CvSU Hoodie', 'standard', 'xl', 'black', 20),
(9, 'CvSU Hoodie', 'premium', 'small', 'black', 20),
(9, 'CvSU Hoodie', 'premium', 'medium', 'black', 25),
(9, 'CvSU Hoodie', 'premium', 'large', 'black', 20),
(9, 'CvSU Hoodie', 'premium', 'xl', 'black', 15);

-- CvSU T-Shirt (ID: 10)
INSERT INTO product_stock (product_id, product_name, design, size, color, quantity) VALUES
(10, 'CvSU T-Shirt', 'standard', 'small', 'white', 60),
(10, 'CvSU T-Shirt', 'standard', 'medium', 'white', 65),
(10, 'CvSU T-Shirt', 'standard', 'large', 'white', 55),
(10, 'CvSU T-Shirt', 'standard', 'xl', 'white', 40),
(10, 'CvSU T-Shirt', 'basic', 'small', 'white', 50),
(10, 'CvSU T-Shirt', 'basic', 'medium', 'white', 55),
(10, 'CvSU T-Shirt', 'basic', 'large', 'white', 45),
(10, 'CvSU T-Shirt', 'basic', 'xl', 'white', 35);

-- CvSU Polo Shirt (ID: 11)
INSERT INTO product_stock (product_id, product_name, design, size, color, quantity) VALUES
(11, 'CvSU Polo Shirt', 'standard', 'small', 'white', 35),
(11, 'CvSU Polo Shirt', 'standard', 'medium', 'white', 40),
(11, 'CvSU Polo Shirt', 'standard', 'large', 'white', 35),
(11, 'CvSU Polo Shirt', 'standard', 'xl', 'white', 25),
(11, 'CvSU Polo Shirt', 'premium', 'small', 'white', 25),
(11, 'CvSU Polo Shirt', 'premium', 'medium', 'white', 30),
(11, 'CvSU Polo Shirt', 'premium', 'large', 'white', 25),
(11, 'CvSU Polo Shirt', 'premium', 'xl', 'white', 20);

-- CvSU Jacket (ID: 12)
INSERT INTO product_stock (product_id, product_name, design, size, color, quantity) VALUES
(12, 'CvSU Jacket', 'standard', 'small', 'black', 25),
(12, 'CvSU Jacket', 'standard', 'medium', 'black', 30),
(12, 'CvSU Jacket', 'standard', 'large', 'black', 25),
(12, 'CvSU Jacket', 'standard', 'xl', 'black', 20),
(12, 'CvSU Jacket', 'premium', 'small', 'black', 15),
(12, 'CvSU Jacket', 'premium', 'medium', 'black', 20),
(12, 'CvSU Jacket', 'premium', 'large', 'black', 15),
(12, 'CvSU Jacket', 'premium', 'xl', 'black', 10);

-- Verify the data was inserted correctly
SELECT 
    p.name as product_name,
    p.category,
    COUNT(ps.id) as stock_entries,
    SUM(ps.quantity) as total_stock
FROM products p
LEFT JOIN product_stock ps ON p.id = ps.product_id
GROUP BY p.id, p.name, p.category
ORDER BY p.id;
