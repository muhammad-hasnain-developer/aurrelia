-- ==========================================
-- PRODUCT VIDEOS TABLE
-- For product video gallery
-- ==========================================

CREATE TABLE IF NOT EXISTS product_videos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    video_path VARCHAR(255) NOT NULL,
    video_type ENUM('upload', 'youtube', 'vimeo') DEFAULT 'upload',
    thumbnail_path VARCHAR(255) NULL,
    title VARCHAR(255) NULL,
    sort_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
