-- =====================================================
-- LUXEHOME E-COMMERCE DATABASE SCHEMA
-- Premium Home & Decorative Products Store
-- =====================================================

CREATE DATABASE IF NOT EXISTS luxehome CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE luxehome;

-- =====================================================
-- USERS TABLE
-- =====================================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    avatar VARCHAR(255) DEFAULT NULL,
    role ENUM('customer', 'admin', 'manager') DEFAULT 'customer',
    status ENUM('active', 'inactive', 'blocked') DEFAULT 'active',
    email_verified TINYINT(1) DEFAULT 0,
    remember_token VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL
);

-- =====================================================
-- CATEGORIES TABLE
-- =====================================================
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) UNIQUE NOT NULL,
    description TEXT,
    image VARCHAR(255),
    parent_id INT DEFAULT NULL,
    sort_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    meta_title VARCHAR(255),
    meta_description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- =====================================================
-- PRODUCTS TABLE
-- =====================================================
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(255) UNIQUE NOT NULL,
    sku VARCHAR(100) UNIQUE NOT NULL,
    description LONGTEXT,
    short_description TEXT,
    price DECIMAL(12,2) NOT NULL,
    sale_price DECIMAL(12,2) DEFAULT NULL,
    cost_price DECIMAL(12,2) DEFAULT NULL,
    quantity INT DEFAULT 0,
    weight DECIMAL(8,2) DEFAULT NULL,
    category_id INT,
    brand VARCHAR(100),
    material VARCHAR(100),
    color VARCHAR(100),
    dimensions VARCHAR(100),
    featured_image VARCHAR(255),
    gallery_images JSON,
    is_featured TINYINT(1) DEFAULT 0,
    is_new_arrival TINYINT(1) DEFAULT 0,
    is_best_seller TINYINT(1) DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    stock_status ENUM('in_stock', 'out_of_stock', 'pre_order') DEFAULT 'in_stock',
    rating DECIMAL(2,1) DEFAULT 0,
    review_count INT DEFAULT 0,
    view_count INT DEFAULT 0,
    meta_title VARCHAR(255),
    meta_description TEXT,
    meta_keywords TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- =====================================================
-- PRODUCT REVIEWS TABLE
-- =====================================================
CREATE TABLE product_reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    user_id INT NOT NULL,
    rating INT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    title VARCHAR(255),
    comment TEXT,
    is_approved TINYINT(1) DEFAULT 0,
    helpful_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- =====================================================
-- ADDRESSES TABLE
-- =====================================================
CREATE TABLE addresses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type ENUM('shipping', 'billing') DEFAULT 'shipping',
    first_name VARCHAR(100),
    last_name VARCHAR(100),
    company VARCHAR(100),
    address_line1 VARCHAR(255) NOT NULL,
    address_line2 VARCHAR(255),
    city VARCHAR(100) NOT NULL,
    state VARCHAR(100),
    postal_code VARCHAR(20) NOT NULL,
    country VARCHAR(100) DEFAULT 'USA',
    phone VARCHAR(20),
    is_default TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- =====================================================
-- ORDERS TABLE
-- =====================================================
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(50) UNIQUE NOT NULL,
    user_id INT,
    status ENUM('pending', 'processing', 'shipped', 'delivered', 'cancelled', 'refunded') DEFAULT 'pending',
    payment_status ENUM('pending', 'paid', 'failed', 'refunded') DEFAULT 'pending',
    payment_method ENUM('cod', 'bank_transfer', 'stripe', 'paypal') DEFAULT 'cod',
    subtotal DECIMAL(12,2) NOT NULL,
    discount_amount DECIMAL(12,2) DEFAULT 0,
    tax_amount DECIMAL(12,2) DEFAULT 0,
    shipping_amount DECIMAL(12,2) DEFAULT 0,
    total_amount DECIMAL(12,2) NOT NULL,
    coupon_code VARCHAR(50),
    coupon_discount DECIMAL(12,2) DEFAULT 0,
    shipping_address_id INT,
    billing_address_id INT,
    notes TEXT,
    customer_notes TEXT,
    tracking_number VARCHAR(100),
    shipped_at TIMESTAMP NULL,
    delivered_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (shipping_address_id) REFERENCES addresses(id) ON DELETE SET NULL,
    FOREIGN KEY (billing_address_id) REFERENCES addresses(id) ON DELETE SET NULL
);

-- =====================================================
-- ORDER ITEMS TABLE
-- =====================================================
CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    product_name VARCHAR(255) NOT NULL,
    product_sku VARCHAR(100) NOT NULL,
    product_image VARCHAR(255),
    price DECIMAL(12,2) NOT NULL,
    quantity INT NOT NULL,
    total DECIMAL(12,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- =====================================================
-- COUPONS TABLE
-- =====================================================
CREATE TABLE coupons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) UNIQUE NOT NULL,
    type ENUM('percentage', 'fixed') NOT NULL,
    value DECIMAL(12,2) NOT NULL,
    min_purchase DECIMAL(12,2) DEFAULT 0,
    max_discount DECIMAL(12,2) DEFAULT NULL,
    usage_limit INT DEFAULT NULL,
    usage_count INT DEFAULT 0,
    start_date DATE,
    end_date DATE,
    is_active TINYINT(1) DEFAULT 1,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- =====================================================
-- COUPON PRODUCTS TABLE (For product-specific coupons)
-- =====================================================
CREATE TABLE coupon_products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    coupon_id INT NOT NULL,
    product_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (coupon_id) REFERENCES coupons(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_coupon_product (coupon_id, product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- WISHLIST TABLE
-- =====================================================
CREATE TABLE wishlist (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_wishlist (user_id, product_id)
);

-- =====================================================
-- CART TABLE (For logged-in users)
-- =====================================================
CREATE TABLE cart (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_cart (user_id, product_id)
);

-- =====================================================
-- BANNERS/SLIDERS TABLE
-- =====================================================
CREATE TABLE banners (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255),
    subtitle VARCHAR(255),
    description TEXT,
    image VARCHAR(255) NOT NULL,
    mobile_image VARCHAR(255),
    link VARCHAR(255),
    button_text VARCHAR(100),
    position ENUM('home_main', 'home_secondary', 'category', 'promo') DEFAULT 'home_main',
    sort_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    start_date DATE,
    end_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- =====================================================
-- TESTIMONIALS TABLE
-- =====================================================
CREATE TABLE testimonials (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(255),
    avatar VARCHAR(255),
    rating INT DEFAULT 5,
    title VARCHAR(255),
    comment TEXT NOT NULL,
    is_approved TINYINT(1) DEFAULT 0,
    is_featured TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =====================================================
-- NEWSLETTER SUBSCRIBERS TABLE
-- =====================================================
CREATE TABLE newsletter_subscribers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) UNIQUE NOT NULL,
    name VARCHAR(100),
    is_active TINYINT(1) DEFAULT 1,
    subscribed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    unsubscribed_at TIMESTAMP NULL
);

-- =====================================================
-- SITE SETTINGS TABLE
-- =====================================================
CREATE TABLE settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- =====================================================
-- INSTAGRAM FOLLOWERS TRACKING TABLE
-- =====================================================
CREATE TABLE instagram_followers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    email VARCHAR(255) DEFAULT NULL,
    ip_address VARCHAR(45) NOT NULL,
    user_agent TEXT,
    referrer VARCHAR(500),
    clicked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_converted TINYINT(1) DEFAULT 0,
    notes TEXT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- =====================================================
-- ACTIVITY LOG TABLE
-- =====================================================
CREATE TABLE activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    description TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- =====================================================
-- RECENTLY VIEWED PRODUCTS TABLE
-- =====================================================
CREATE TABLE recently_viewed (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    session_id VARCHAR(255),
    product_id INT NOT NULL,
    viewed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- =====================================================
-- INSERT DEFAULT ADMIN USER
-- Password: admin123 (hashed with bcrypt)
-- =====================================================
INSERT INTO users (first_name, last_name, email, password, phone, role, status, email_verified) VALUES
('Admin', 'User', 'admin@luxehome.com', '$2y$10$Hlx3J8qFOdGCaMKW8f/37uRWPs4VLLmqX588dMaymYSIg.BLo02ou', '+1 234 567 8900', 'admin', 'active', 1);

-- =====================================================
-- INSERT DEFAULT SETTINGS
-- =====================================================
INSERT INTO settings (setting_key, setting_value) VALUES
('site_name', 'LUXEHOME'),
('site_tagline', 'Premium Home & Decorative Products'),
('site_email', 'support@luxehome.com'),
('site_phone', '+1 234 567 8900'),
('site_address', '123 Luxury Avenue, New York, NY 10001'),
('currency', 'USD'),
('currency_symbol', '$'),
('tax_rate', '8.5'),
('shipping_free_threshold', '500'),
('shipping_flat_rate', '25'),
('meta_title', 'LUXEHOME - Premium Home & Decorative Products'),
('meta_description', 'Discover luxury home decor, furniture, and accessories at LUXEHOME. Shop our curated collection of premium products for your elegant lifestyle.'),
('facebook_url', 'https://facebook.com/luxehome'),
('instagram_url', 'https://instagram.com/luxehome'),
('twitter_url', 'https://twitter.com/luxehome'),
('pinterest_url', 'https://pinterest.com/luxehome');

-- =====================================================
-- INSERT SAMPLE CATEGORIES
-- =====================================================
INSERT INTO categories (name, slug, description, image, sort_order) VALUES
('Furniture', 'furniture', 'Luxurious furniture pieces for every room in your home', 'category-furniture.jpg', 1),
('Lighting', 'lighting', 'Elegant lighting solutions to illuminate your space', 'category-lighting.jpg', 2),
('Decor', 'decor', 'Beautiful decorative items to enhance your home aesthetics', 'category-decor.jpg', 3),
('Textiles', 'textiles', 'Premium textiles including rugs, curtains, and cushions', 'category-textiles.jpg', 4),
('Kitchen & Dining', 'kitchen-dining', 'Stylish kitchen and dining essentials', 'category-kitchen.jpg', 5),
('Bathroom', 'bathroom', 'Luxury bathroom accessories and fixtures', 'category-bathroom.jpg', 6);

-- Insert subcategories
INSERT INTO categories (name, slug, description, parent_id, sort_order) VALUES
('Sofas & Sectionals', 'sofas-sectionals', 'Comfortable and stylish seating options', 1, 1),
('Tables', 'tables', 'Coffee tables, dining tables, and side tables', 1, 2),
('Chairs', 'chairs', 'Accent chairs, dining chairs, and loungers', 1, 3),
('Storage', 'storage', 'Cabinets, shelves, and organizational solutions', 1, 4),
('Pendant Lights', 'pendant-lights', 'Hanging pendant lights for any room', 2, 1),
('Table Lamps', 'table-lamps', 'Stylish table lamps for ambient lighting', 2, 2),
('Floor Lamps', 'floor-lamps', 'Elegant floor lamps to brighten corners', 2, 3),
('Wall Art', 'wall-art', 'Paintings, prints, and decorative wall pieces', 3, 1),
('Vases & Bowls', 'vases-bowls', 'Decorative vases, bowls, and centerpieces', 3, 2),
('Mirrors', 'mirrors', 'Stylish mirrors to enhance your space', 3, 3),
('Rugs', 'rugs', 'Premium area rugs in various styles and sizes', 4, 1),
('Curtains', 'curtains', 'Elegant curtains and drapes', 4, 2),
('Cushions', 'cushions', 'Decorative cushions and throw pillows', 4, 3);

-- =====================================================
-- INSERT SAMPLE PRODUCTS
-- =====================================================
INSERT INTO products (name, slug, sku, description, short_description, price, sale_price, quantity, category_id, brand, material, color, dimensions, is_featured, is_new_arrival, is_best_seller, stock_status, rating, review_count) VALUES
('Velvet Chesterfield Sofa', 'velvet-chesterfield-sofa', 'LH-SF-001', 'A stunning velvet Chesterfield sofa that brings timeless elegance to your living room. Features deep button tufting, rolled arms, and plush velvet upholstery in a rich emerald green.', 'Luxurious velvet Chesterfield sofa with classic tufted design', 2499.00, 1999.00, 15, 7, 'LuxeLiving', 'Velvet, Hardwood', 'Emerald Green', '84"W x 38"D x 30"H', 1, 0, 1, 'in_stock', 4.8, 24),

('Marble Top Coffee Table', 'marble-top-coffee-table', 'LH-TB-002', 'Elegant coffee table featuring genuine white Carrara marble top with gold-finished stainless steel base. The perfect centerpiece for your living room.', 'Carrara marble coffee table with gold stainless steel base', 1299.00, NULL, 20, 8, 'StoneCraft', 'Marble, Stainless Steel', 'White/Gold', '48"W x 24"D x 16"H', 1, 1, 0, 'in_stock', 4.9, 18),

('Crystal Chandelier', 'crystal-chandelier', 'LH-LG-003', 'Breathtaking crystal chandelier with 8 lights. Features hand-cut crystals that create a dazzling display of light and sparkle. Perfect for dining rooms or entryways.', 'Stunning 8-light crystal chandelier with hand-cut crystals', 1899.00, 1599.00, 8, 11, 'CrystalLux', 'Crystal, Metal', 'Clear/Chrome', '28"Dia x 32"H', 1, 0, 1, 'in_stock', 4.7, 32),

('Abstract Canvas Art', 'abstract-canvas-art', 'LH-AR-004', 'Large-scale abstract canvas art featuring bold brushstrokes in gold, black, and cream. Hand-painted by skilled artisans, each piece is unique.', 'Hand-painted abstract canvas art in gold, black, and cream', 599.00, 449.00, 25, 14, 'ArtisanWorks', 'Canvas, Acrylic Paint', 'Multi', '60"W x 40"H', 1, 1, 0, 'in_stock', 4.6, 15),

('Persian Style Area Rug', 'persian-style-area-rug', 'LH-RG-005', 'Hand-tufted Persian style area rug with intricate patterns in burgundy, navy, and gold. Made from premium wool for lasting beauty and comfort.', 'Hand-tufted Persian style wool rug with intricate patterns', 899.00, 699.00, 30, 17, 'RugMaster', 'Wool', 'Burgundy/Navy/Gold', '8\' x 10\'', 1, 0, 1, 'in_stock', 4.8, 42),

('Brass Table Lamp', 'brass-table-lamp', 'LH-LG-006', 'Mid-century modern brass table lamp with white linen shade. Features a sculptural base design that adds artistic flair to any room.', 'Mid-century modern brass lamp with linen shade', 349.00, NULL, 40, 12, 'LightCraft', 'Brass, Linen', 'Brass/White', '16"W x 16"D x 28"H', 0, 1, 0, 'in_stock', 4.5, 28),

('Ceramic Vase Set', 'ceramic-vase-set', 'LH-DC-007', 'Set of 3 handcrafted ceramic vases in matte white finish. Each vase features unique organic shapes perfect for displaying dried flowers or as standalone decor.', 'Set of 3 handcrafted matte white ceramic vases', 189.00, 149.00, 50, 15, 'ClayWorks', 'Ceramic', 'Matte White', 'Various Sizes', 0, 1, 0, 'in_stock', 4.4, 19),

('Linen Throw Pillows', 'linen-throw-pillows', 'LH-TX-008', 'Set of 2 premium linen throw pillows in natural beige. Features hidden zipper closure and plush down-alternative fill for ultimate comfort.', 'Set of 2 premium linen throw pillows in natural beige', 129.00, NULL, 100, 19, 'SoftHome', 'Linen, Polyester Fill', 'Natural Beige', '20" x 20"', 0, 0, 1, 'in_stock', 4.7, 56),

('Gold Round Mirror', 'gold-round-mirror', 'LH-MR-009', 'Large round wall mirror with elegant gold metal frame. The perfect statement piece for entryways, living rooms, or bedrooms.', 'Large round mirror with elegant gold metal frame', 459.00, 379.00, 22, 16, 'ReflectLux', 'Glass, Metal', 'Gold', '36"Dia', 1, 0, 0, 'in_stock', 4.8, 31),

('Dining Chair Set', 'dining-chair-set', 'LH-CH-010', 'Set of 4 upholstered dining chairs featuring velvet seats and gold-finished metal legs. Combines comfort with contemporary elegance.', 'Set of 4 velvet dining chairs with gold metal legs', 799.00, 699.00, 12, 9, 'DineLux', 'Velvet, Metal', 'Navy Blue', '20"W x 22"D x 33"H', 1, 1, 1, 'in_stock', 4.6, 22),

('Floor Lamp Arc', 'floor-lamp-arc', 'LH-LG-011', 'Modern arc floor lamp with marble base and white fabric shade. The sweeping arc design provides overhead lighting without ceiling installation.', 'Modern arc floor lamp with marble base', 599.00, 499.00, 18, 13, 'LightCraft', 'Metal, Marble, Fabric', 'Black/White', '45"W x 82"H', 0, 1, 0, 'in_stock', 4.5, 14),

('Decorative Bowl', 'decorative-bowl', 'LH-DC-012', 'Handcrafted decorative bowl in hammered gold finish. Perfect as a centerpiece or for holding decorative objects.', 'Handcrafted hammered gold decorative bowl', 249.00, NULL, 35, 15, 'MetalCraft', 'Aluminum', 'Gold', '14"Dia x 6"H', 0, 0, 0, 'in_stock', 4.3, 8);

-- =====================================================
-- INSERT SAMPLE BANNERS
-- =====================================================
INSERT INTO banners (title, subtitle, description, image, button_text, link, position, sort_order, is_active) VALUES
('Elevate Your Living Space', 'New Collection 2024', 'Discover our curated collection of luxury home decor and furniture designed to transform your house into a sanctuary of style.', 'banner-1.jpg', 'Shop Now', 'shop.php', 'home_main', 1, 1),
('Timeless Elegance', 'Limited Edition', 'Exclusive pieces crafted with precision and passion for those who appreciate the finer things in life.', 'banner-2.jpg', 'Explore', 'shop.php?collection=limited', 'home_main', 2, 1),
('Lighting Collection', 'Illuminate Your Home', 'From statement chandeliers to ambient table lamps, find the perfect lighting for every room.', 'banner-3.jpg', 'View Collection', 'category.php?slug=lighting', 'home_secondary', 1, 1);

-- =====================================================
-- INSERT SAMPLE TESTIMONIALS
-- =====================================================
INSERT INTO testimonials (name, email, avatar, rating, title, comment, is_approved, is_featured) VALUES
('Sarah Mitchell', 'sarah.m@email.com', 'avatar-1.jpg', 5, 'Exceptional Quality', 'The velvet sofa I purchased exceeded all my expectations. The quality is outstanding and it has transformed my living room. Delivery was prompt and the customer service was excellent.', 1, 1),
('James Anderson', 'james.a@email.com', 'avatar-2.jpg', 5, 'Luxury at Its Best', 'LUXEHOME has become my go-to for home decor. Every piece I have ordered has been of exceptional quality. The attention to detail is remarkable.', 1, 1),
('Emily Chen', 'emily.c@email.com', 'avatar-3.jpg', 4, 'Beautiful Products', 'I recently redecorated my entire home with pieces from LUXEHOME. The selection is curated and the quality is consistent. Highly recommend!', 1, 1),
('Michael Roberts', 'michael.r@email.com', 'avatar-4.jpg', 5, 'Outstanding Service', 'From browsing to delivery, the experience was seamless. The crystal chandelier I ordered is absolutely stunning and exactly as described.', 1, 0);

-- =====================================================
-- INSERT SAMPLE COUPONS
-- =====================================================
INSERT INTO coupons (code, type, value, min_purchase, max_discount, usage_limit, start_date, end_date, is_active, description) VALUES
('WELCOME20', 'percentage', 20.00, 100.00, 100.00, 1000, '2024-01-01', '2024-12-31', 1, '20% off your first order over $100'),
('LUXE50', 'fixed', 50.00, 300.00, NULL, 500, '2024-01-01', '2024-12-31', 1, '$50 off orders over $300'),
('FREESHIP', 'percentage', 100.00, 200.00, 25.00, NULL, '2024-01-01', '2024-12-31', 1, 'Free shipping on orders over $200');

-- =====================================================
-- CONTACT MESSAGES TABLE
-- =====================================================
CREATE TABLE IF NOT EXISTS contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    subject VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    status ENUM('new', 'read', 'replied', 'archived') DEFAULT 'new',
    reply_message TEXT,
    replied_at TIMESTAMP NULL,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_status (status),
    INDEX idx_created_at (created_at)
);

-- =====================================================
-- PRODUCT SPECIFICATIONS TABLE
-- =====================================================
CREATE TABLE product_specifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    display_name VARCHAR(100) NOT NULL,
    type ENUM('text', 'number', 'select', 'boolean') DEFAULT 'text',
    category_id INT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_category (category_id),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- PRODUCT SPECIFICATION VALUES TABLE
-- =====================================================
CREATE TABLE product_specification_values (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    specification_id INT NOT NULL,
    value VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (specification_id) REFERENCES product_specifications(id) ON DELETE CASCADE,
    UNIQUE KEY unique_product_spec (product_id, specification_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
