CREATE DATABASE IF NOT EXISTS reco_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE reco_db;

CREATE TABLE users (
 id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(120) NOT NULL,
 email VARCHAR(160) NOT NULL UNIQUE,
 phone VARCHAR(30),
 password VARCHAR(255) NOT NULL,
 role ENUM('customer','admin','owner') NOT NULL DEFAULT 'customer',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE products (
 id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(160) NOT NULL,
 category ENUM('Kaos','Kemeja','Hoodie') NOT NULL,
 price DECIMAL(12,2) NOT NULL,
 description TEXT,
 image VARCHAR(255),
 active TINYINT(1) DEFAULT 1,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE product_variants (
 id INT AUTO_INCREMENT PRIMARY KEY,
 product_id INT NOT NULL,
 color VARCHAR(40) NOT NULL,
 size VARCHAR(10) NOT NULL,
 stock INT NOT NULL DEFAULT 0,
 UNIQUE KEY unique_variant(product_id,color,size),
 FOREIGN KEY(product_id) REFERENCES products(id)
);
CREATE TABLE orders (
 id INT AUTO_INCREMENT PRIMARY KEY,
 user_id INT NOT NULL,
 total DECIMAL(12,2) NOT NULL,
 address TEXT NOT NULL,
 status ENUM('menunggu_pembayaran','diproses','dikirim','selesai','dibatalkan') DEFAULT 'menunggu_pembayaran',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES users(id)
);
CREATE TABLE order_items (
 id INT AUTO_INCREMENT PRIMARY KEY,
 order_id INT NOT NULL,
 variant_id INT NULL,
 product_name VARCHAR(160) NOT NULL,
 color VARCHAR(40) NOT NULL,
 size VARCHAR(10) NOT NULL,
 qty INT NOT NULL,
 price DECIMAL(12,2) NOT NULL,
 FOREIGN KEY(order_id) REFERENCES orders(id),
 FOREIGN KEY(variant_id) REFERENCES product_variants(id) ON DELETE SET NULL
);
CREATE TABLE payments (
 id INT AUTO_INCREMENT PRIMARY KEY,
 order_id INT NOT NULL UNIQUE,
 method ENUM('QRIS') DEFAULT 'QRIS',
 status ENUM('menunggu_verifikasi','terverifikasi','ditolak') DEFAULT 'menunggu_verifikasi',
 reference VARCHAR(120),
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(order_id) REFERENCES orders(id)
);
CREATE TABLE stock_movements (
 id INT AUTO_INCREMENT PRIMARY KEY,
 variant_id INT NOT NULL,
 movement ENUM('masuk','keluar','penyesuaian') NOT NULL,
 qty INT NOT NULL,
 note VARCHAR(255),
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(variant_id) REFERENCES product_variants(id)
);

INSERT INTO products(name,category,price,description) VALUES
('Kaos Polos Essential','Kaos',175000,'Kaos basic dengan potongan nyaman untuk aktivitas sehari-hari.'),
('Kaos Oversize','Kaos',195000,'Kaos oversized dengan gaya kasual.'),
('Kemeja Oxford','Kemeja',225000,'Kemeja casual dengan tampilan clean.'),
('Hoodie Essential','Hoodie',285000,'Hoodie nyaman dengan desain minimalis.');

INSERT INTO product_variants(product_id,color,size,stock)
SELECT p.id,c.color,s.size,15
FROM products p
CROSS JOIN (SELECT 'Navy' color UNION ALL SELECT 'Putih' UNION ALL SELECT 'Hitam') c
CROSS JOIN (SELECT 'S' size UNION ALL SELECT 'M' UNION ALL SELECT 'L' UNION ALL SELECT 'XL') s;
