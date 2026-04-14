-- Database Creation
CREATE DATABASE IF NOT EXISTS tico_db;
USE tico_db;

-- Users Table
-- Updated to include full_name and phone_number
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL, -- Storing Full Name or separate username
    full_name VARCHAR(100) NOT NULL,
    phone_number VARCHAR(20),
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Categories Table
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(50) NOT NULL UNIQUE, -- e.g., 'egg', 'slaughter'
    description TEXT
);

-- Products Table
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    price DECIMAL(10, 2),
    image_url VARCHAR(255),
    FOREIGN KEY (category_id) REFERENCES categories(id)
);

-- Orders Table (Placeholder for future)
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    total_amount DECIMAL(10, 2),
    order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Insert Default Categories
INSERT INTO categories (name, slug, description) VALUES
('Egg Production Equipment', 'egg', 'Equipment for egg collection, grading, and packing.'),
('Slaughtering Equipment', 'slaughter', 'Machinery for poultry slaughtering lines.'),
('Poultry Feeding Equipment', 'feeding', 'Automatic and manual feeding systems.');

-- Insert Sample Products (Matching your HTML)
INSERT INTO products (category_id, name, description, image_url) VALUES
(1, 'Automatic Egg Collector', 'Automated system for efficient and continuous egg collection.', 'images/products/egg-collector.jpg'),
(1, 'Egg Conveyor Belt', 'Conveyor belt designed for safe, low-breakage egg transport.', 'images/products/egg-conveyor.jpg'),
(1, 'Egg Grading Machine', 'Precision grader for automated egg size and weight sorting.', 'images/products/egg-grader.jpg'),
(2, 'Automatic Slaughter Line', 'Integrated line for controlled, high-throughput slaughtering.', 'images/products/slaughter-line.jpg'),
(2, 'Stunning Machine', 'Electrically controlled unit for humane bird stunning.', 'images/products/stunning-machine.jpg'),
(3, 'Automatic Feeder System', 'Automated feeding line for uniform feed distribution.', 'images/products/automatic-feeder.jpg'),
(3, 'Feed Hopper', 'Centralized feed hopper for controlled bulk storage.', 'images/products/feed-hopper.jpg');
