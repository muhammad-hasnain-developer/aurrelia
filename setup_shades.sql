-- ==========================================
-- SHADES TABLE FOR AURELIA
-- For cosmetics products (lip tints, etc.)
-- ==========================================

-- Product Shades Table
CREATE TABLE IF NOT EXISTS product_shades (
    id INT AUTO_INCREMENT PRIMARY KEY,
    shade_name VARCHAR(100) NOT NULL,
    shade_color_code VARCHAR(7) DEFAULT NULL,
    shade_image VARCHAR(255) DEFAULT NULL,
    sort_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Link shades to products (many-to-many)
CREATE TABLE IF NOT EXISTS product_shade_links (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    shade_id INT NOT NULL,
    additional_price DECIMAL(10,2) DEFAULT 0,
    stock_quantity INT DEFAULT 0,
    is_default TINYINT(1) DEFAULT 0,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (shade_id) REFERENCES product_shades(id) ON DELETE CASCADE,
    UNIQUE KEY unique_product_shade (product_id, shade_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert Default Shades (Rhode-style lip tint shades)
INSERT INTO product_shades (shade_name, shade_color_code, sort_order) VALUES
('Page Vine', '#722F37', 1),
('Peach Pit', '#FFDAB9', 2),
('Raspberry Jelly', '#8B0A1A', 3),
('Toast', '#D4A574', 4),
('Ribbon', '#C71585', 5),
('Salty Tan', '#C4A77D', 6),
('Guava Spitz', '#FF6B6B', 7),
('Espresso', '#3C1414', 8),
('Cinnamon Roll', '#D2691E', 9),
('Honey Dew', '#F0FFF0', 10),
('Berry Blast', '#8A2BE2', 11),
('Coral Reef', '#FF7F50', 12),
('Rose Petal', '#FF007F', 13),
('Nude Beach', '#F5DEB3', 14),
('Pink Punch', '#FF1493', 15),
('Mocha Kiss', '#8B4513', 16),
('Cherry Bomb', '#DE3163', 17),
('Plum Wine', '#673147', 18),
('Soft Blush', '#FFB6C1', 19),
('Golden Hour', '#FFD700', 20);

-- ==========================================
-- DONE
-- ==========================================
