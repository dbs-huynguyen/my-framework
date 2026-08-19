-- 1. Tạo database
CREATE DATABASE IF NOT EXISTS mini_laravel CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- 2. Chọn sử dụng database
USE mini_laravel;

-- 3. Tạo bảng (MySQL 5.7 hỗ trợ tốt kiểu TIMESTAMP mặc định này)
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    price INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- 4. Chèn dữ liệu mẫu
INSERT INTO products (name, price) VALUES 
('iPhone 15 Pro Max', 30000000),
('MacBook Air M3', 28000000),
('AirPods Pro 2', 5500000);
