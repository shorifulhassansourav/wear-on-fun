<?php
include 'config/db.php';

// Create tables if they don't exist
$pdo->exec("CREATE TABLE IF NOT EXISTS accounts (
    phone VARCHAR(20) PRIMARY KEY,
    name VARCHAR(255),
    address TEXT
)");

$pdo->exec("CREATE TABLE IF NOT EXISTS dtf_orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(255),
    phone VARCHAR(20),
    address TEXT,
    designs_count INT,
    status ENUM('pending', 'confirmed', 'delivered', 'cancelled') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$pdo->exec("CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    phone VARCHAR(20),
    product_name VARCHAR(255),
    price DECIMAL(10,2),
    quantity INT,
    color VARCHAR(50),
    size VARCHAR(50),
    range_val VARCHAR(50),
    total DECIMAL(10,2),
    status ENUM('pending', 'confirmed', 'delivered', 'cancelled') DEFAULT 'pending',
    order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$pdo->exec("CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255),
    price DECIMAL(10,2),
    image VARCHAR(255),
    description TEXT,
    quantity_ranges TEXT,
    colors TEXT,
    sizes TEXT
)");

$pdo->exec("CREATE TABLE IF NOT EXISTS subscribers (
    email VARCHAR(255) PRIMARY KEY
)");

$pdo->exec("CREATE TABLE IF NOT EXISTS testimonials (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255),
    image VARCHAR(255),
    rating DECIMAL(2,1),
    message TEXT
)");

$pdo->exec("CREATE TABLE IF NOT EXISTS wholesale_orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(255),
    phone VARCHAR(20),
    address TEXT,
    total_amount DECIMAL(10,2),
    order_details TEXT,
    status ENUM('pending', 'confirmed', 'delivered', 'cancelled') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

echo "Database setup complete!";
?>