-- ==========================================
-- PRODUCT VARIANTS TABLES
-- For color and size variations
-- ==========================================

-- Product Colors Table
CREATE TABLE IF NOT EXISTS product_colors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    color_name VARCHAR(100) NOT NULL,
    color_code VARCHAR(7) NOT NULL DEFAULT '#000000',
    sort_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Product Sizes Table
CREATE TABLE IF NOT EXISTS product_sizes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    size_name VARCHAR(100) NOT NULL,
    size_value VARCHAR(50) NOT NULL,
    sort_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Product Variants Table
CREATE TABLE IF NOT EXISTS product_variants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    color_id INT NULL,
    size_id INT NULL,
    sku VARCHAR(100) NULL,
    price DECIMAL(10,2) NULL,
    sale_price DECIMAL(10,2) NULL,
    quantity INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (color_id) REFERENCES product_colors(id) ON DELETE SET NULL,
    FOREIGN KEY (size_id) REFERENCES product_sizes(id) ON DELETE SET NULL,
    UNIQUE KEY unique_variant (product_id, color_id, size_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert Default Colors
INSERT INTO product_colors (color_name, color_code, sort_order) VALUES
('Black', '#000000', 1),
('White', '#FFFFFF', 2),
('Red', '#DC3545', 3),
('Blue', '#007BFF', 4),
('Green', '#28A745', 5),
('Yellow', '#FFC107', 6),
('Purple', '#6F42C1', 7),
('Pink', '#E83E8C', 8),
('Gray', '#6C757D', 9),
('Brown', '#8B4513', 10),
('Maroon', '#8B1E3F', 11),
('Gold', '#C9A227', 12),
('Navy', '#000080', 13),
('Teal', '#008080', 14),
('Orange', '#FD7E14', 15);

-- Insert Default Sizes
INSERT INTO product_sizes (size_name, size_value, sort_order) VALUES
('Extra Small', 'XS', 1),
('Small', 'S', 2),
('Medium', 'M', 3),
('Large', 'L', 4),
('Extra Large', 'XL', 5),
('Double XL', '2XL', 6),
('Triple XL', '3XL', 7),
('28', '28', 8),
('30', '30', 9),
('32', '32', 10),
('34', '34', 11),
('36', '36', 12),
('38', '38', 13),
('40', '40', 14),
('Free Size', 'Free', 15);

-- ==========================================
-- DONE - Run this SQL in phpMyAdmin
-- ==========================================
