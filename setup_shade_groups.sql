-- ==========================================
-- SHADE GROUPS SYSTEM
-- For multiple shade options per product
-- ==========================================

-- Shade Groups (e.g., "Lip Color", "Blush Color", "Eyeshadow")
CREATE TABLE IF NOT EXISTS shade_groups (
    id INT AUTO_INCREMENT PRIMARY KEY,
    group_name VARCHAR(100) NOT NULL,
    group_label VARCHAR(100) NOT NULL,
    sort_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Link shades to groups
CREATE TABLE IF NOT EXISTS shade_group_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    group_id INT NOT NULL,
    shade_id INT NOT NULL,
    sort_order INT DEFAULT 0,
    FOREIGN KEY (group_id) REFERENCES shade_groups(id) ON DELETE CASCADE,
    FOREIGN KEY (shade_id) REFERENCES product_shades(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Product Variant Pricing with Shades
-- Extended product_variants table to support shade combinations
CREATE TABLE IF NOT EXISTS product_variant_shades (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    shade_group_1_id INT NULL,
    shade_1_id INT NULL,
    shade_group_2_id INT NULL,
    shade_2_id INT NULL,
    size_id INT NULL,
    variant_sku VARCHAR(100) NOT NULL,
    variant_price DECIMAL(10,2) NOT NULL,
    variant_sale_price DECIMAL(10,2) NULL,
    variant_quantity INT DEFAULT 0,
    variant_image VARCHAR(255) NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (shade_1_id) REFERENCES product_shades(id) ON DELETE SET NULL,
    FOREIGN KEY (shade_2_id) REFERENCES product_shades(id) ON DELETE SET NULL,
    FOREIGN KEY (size_id) REFERENCES product_sizes(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert default shade groups
INSERT INTO shade_groups (group_name, group_label, sort_order) VALUES
('Shade 1', 'Select Lip Color', 1),
('Shade 2', 'Select Blush Color', 2),
('Shade 3', 'Select Eyeshadow', 3),
('Finish', 'Select Finish', 4);
