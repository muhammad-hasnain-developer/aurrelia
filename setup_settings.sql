-- ==========================================
-- SETTINGS TABLE
-- For website configuration
-- ==========================================

CREATE TABLE IF NOT EXISTS settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert default settings
INSERT INTO settings (setting_key, setting_value) VALUES
('site_name', 'Aurelia'),
('site_email', 'info@aurelia.com'),
('site_phone', '+92 300 1234567'),
('site_address', 'Pakistan'),
('currency', 'Rs'),
('tax_rate', '0'),
('shipping_flat_rate', '199'),
('instagram_url', 'https://www.instagram.com/')
ON DUPLICATE KEY UPDATE setting_key=setting_key;
