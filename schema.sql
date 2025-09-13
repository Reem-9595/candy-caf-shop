CREATE DATABASE IF NOT EXISTS candy_cafe CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE candy_cafe;

-- Categories
CREATE TABLE categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80),
  slug VARCHAR(80) UNIQUE
);

-- Products
CREATE TABLE products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  category_id INT,
  name VARCHAR(120),
  description TEXT,
  price DECIMAL(10,2),
  is_active TINYINT DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Product Images
CREATE TABLE product_images (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT,
  url VARCHAR(255),
  is_primary TINYINT DEFAULT 0
);

-- Customers
CREATE TABLE customers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(160) UNIQUE,
  phone VARCHAR(40),
  full_name VARCHAR(160),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Orders
CREATE TABLE orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  customer_id INT,
  subtotal DECIMAL(10,2),
  delivery_fee DECIMAL(10,2) DEFAULT 0,
  discount DECIMAL(10,2) DEFAULT 0,
  total DECIMAL(10,2),
  payment_method VARCHAR(40),
  status VARCHAR(40) DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Order Items
CREATE TABLE order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT,
  product_id INT,
  qty INT,
  price DECIMAL(10,2)
);

-- Payments
CREATE TABLE payments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT,
  provider VARCHAR(60),
  provider_ref VARCHAR(120),
  status VARCHAR(40),
  amount DECIMAL(10,2),
  currency VARCHAR(10),
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Users (for login/register)
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120),
  email VARCHAR(160) UNIQUE,
  password VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Messages (for contact form)
CREATE TABLE messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120),
  email VARCHAR(160),
  message TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert demo products
INSERT INTO products(name,description,price,is_active) VALUES
 ('Gummy Bears','Fruity bears.',12.50,1),
 ('Cola Bottles','Cola gummies.',10.00,1),
 ('Chocolate Truffles','Rich ganache.',18.00,1);

INSERT INTO product_images(product_id,url,is_primary) VALUES
 (1,'img/products/placeholder.svg',1),
 (2,'img/products/placeholder.svg',1),
 (3,'img/products/placeholder.svg',1);