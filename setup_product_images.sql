-- ==========================================
-- PRODUCT IMAGES TABLE
-- For multiple images per product
-- ==========================================

-- Create product images table
CREATE TABLE IF NOT EXISTS product_images (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    alt_text VARCHAR(255) DEFAULT NULL,
    sort_order INT DEFAULT 0,
    is_primary TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Add index for faster queries
CREATE INDEX idx_product_images_product_id ON product_images(product_id);
CREATE INDEX idx_product_images_sort_order ON product_images(sort_order);

-- ==========================================
-- SAMPLE DATA (Optional - for testing)
-- ==========================================

-- Add sample gallery images to existing products
-- INSERT INTO product_images (product_id, image_path, alt_text, sort_order, is_primary) VALUES
-- (1, 'cosmetics/lakme-foundation-1.jpg', 'Lakme Foundation - Side View', 1, 0),
-- (1, 'cosmetics/lakme-foundation-2.jpg', 'Lakme Foundation - Usage', 2, 0);
