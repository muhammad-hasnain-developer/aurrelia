-- =====================================================
-- GLAMOUR PAKISTAN DATABASE UPDATE
-- Convert LuxeHome to Cosmetics, Undergarments & Baskets Store
-- =====================================================

-- =====================================================
-- NEW TABLE: PRODUCT SIZES (For Undergarments)
-- =====================================================
CREATE TABLE IF NOT EXISTS product_sizes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    size_code VARCHAR(20) NOT NULL,
    size_name VARCHAR(50) NOT NULL,
    category_type ENUM('bra', 'panty', 'lingerie', 'general') DEFAULT 'general',
    sort_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert standard sizes for undergarments
INSERT INTO product_sizes (size_code, size_name, category_type, sort_order) VALUES
-- Bra sizes
('32B', '32B', 'bra', 1),
('32C', '32C', 'bra', 2),
('34B', '34B', 'bra', 3),
('34C', '34C', 'bra', 4),
('34D', '34D', 'bra', 5),
('36B', '36B', 'bra', 6),
('36C', '36C', 'bra', 7),
('36D', '36D', 'bra', 8),
('38B', '38B', 'bra', 9),
('38C', '38C', 'bra', 10),
('38D', '38D', 'bra', 11),
('40C', '40C', 'bra', 12),
('40D', '40D', 'bra', 13),
-- Panty sizes
('XS', 'Extra Small', 'panty', 14),
('S', 'Small', 'panty', 15),
('M', 'Medium', 'panty', 16),
('L', 'Large', 'panty', 17),
('XL', 'Extra Large', 'panty', 18),
('XXL', 'Double XL', 'panty', 19),
-- Lingerie sizes
('S-L', 'Small-Large', 'lingerie', 20),
('M-XL', 'Medium-XL', 'lingerie', 21),
('Free', 'Free Size', 'lingerie', 22);

-- =====================================================
-- NEW TABLE: PRODUCT COLORS
-- =====================================================
CREATE TABLE IF NOT EXISTS product_colors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    color_name VARCHAR(50) NOT NULL,
    color_code VARCHAR(7) NOT NULL,
    sort_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert common colors
INSERT INTO product_colors (color_name, color_code, sort_order) VALUES
('Black', '#000000', 1),
('White', '#FFFFFF', 2),
('Nude/Beige', '#E8D5CD', 3),
('Pink', '#FFB6C1', 4),
('Red', '#DC143C', 5),
('Purple', '#800080', 6),
('Blue', '#4169E1', 7),
('Skin', '#F5DEB3', 8);

-- =====================================================
-- NEW TABLE: PRODUCT VARIANTS (Size + Color combinations)
-- =====================================================
CREATE TABLE IF NOT EXISTS product_variants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    size_id INT,
    color_id INT,
    sku VARCHAR(100) NOT NULL,
    price_adjustment DECIMAL(10,2) DEFAULT 0,
    quantity INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (size_id) REFERENCES product_sizes(id) ON DELETE SET NULL,
    FOREIGN KEY (color_id) REFERENCES product_colors(id) ON DELETE SET NULL,
    UNIQUE KEY unique_variant (product_id, size_id, color_id)
);

-- =====================================================
-- UPDATE ORDER ITEMS TABLE - Add size and color
-- =====================================================
ALTER TABLE order_items 
ADD COLUMN size VARCHAR(50) AFTER product_sku,
ADD COLUMN color VARCHAR(50) AFTER size;

-- =====================================================
-- UPDATE PRODUCTS TABLE - Add has_variants flag
-- =====================================================
ALTER TABLE products 
ADD COLUMN has_variants TINYINT(1) DEFAULT 0 AFTER stock_status,
ADD COLUMN sizes_available JSON AFTER has_variants,
ADD COLUMN colors_available JSON AFTER sizes_available;

-- =====================================================
-- UPDATE ORDERS TABLE - Add Pakistani payment methods
-- =====================================================
ALTER TABLE orders 
MODIFY COLUMN payment_method ENUM('cod', 'bank_transfer', 'jazzcash', 'easypaisa', 'stripe', 'paypal') DEFAULT 'cod';

-- =====================================================
-- UPDATE CART TABLE - Add size and color
-- =====================================================
ALTER TABLE cart 
ADD COLUMN size VARCHAR(50) AFTER quantity,
ADD COLUMN color VARCHAR(50) AFTER size;

-- =====================================================
-- UPDATE ADDRESSES TABLE - Default country to Pakistan
-- =====================================================
ALTER TABLE addresses 
ALTER COLUMN country SET DEFAULT 'Pakistan';

-- =====================================================
-- DELETE OLD CATEGORIES
-- =====================================================
SET FOREIGN_KEY_CHECKS = 0;
DELETE FROM categories;
SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================
-- INSERT NEW CATEGORIES FOR GLAMOUR PAKISTAN
-- =====================================================

-- Main Categories
INSERT INTO categories (name, slug, description, image, sort_order, is_active) VALUES
('Cosmetics', 'cosmetics', 'Premium makeup, skincare, and beauty products from top brands', 'category-cosmetics.jpg', 1, 1),
('Undergarments', 'undergarments', 'Comfortable and elegant bras, panties, and lingerie sets', 'category-undergarments.jpg', 2, 1),
('Baskets', 'baskets', 'Beautiful gift baskets and storage baskets for every occasion', 'category-baskets.jpg', 3, 1);

-- Get parent category IDs
SET @cosmetics_id = (SELECT id FROM categories WHERE slug = 'cosmetics');
SET @undergarments_id = (SELECT id FROM categories WHERE slug = 'undergarments');
SET @baskets_id = (SELECT id FROM categories WHERE slug = 'baskets');

-- Cosmetics Subcategories
INSERT INTO categories (name, slug, description, parent_id, image, sort_order, is_active) VALUES
('Makeup', 'makeup', 'Lipsticks, foundations, eye makeup, and more', @cosmetics_id, 'category-makeup.jpg', 1, 1),
('Skincare', 'skincare', 'Face wash, serums, creams, and beauty essentials', @cosmetics_id, 'category-skincare.jpg', 2, 1),
('Hair Care', 'hair-care', 'Shampoos, conditioners, and hair styling products', @cosmetics_id, 'category-haircare.jpg', 3, 1),
('Fragrances', 'fragrances', 'Perfumes and body sprays for men and women', @cosmetics_id, 'category-fragrances.jpg', 4, 1);

-- Undergarments Subcategories
INSERT INTO categories (name, slug, description, parent_id, image, sort_order, is_active) VALUES
('Bras', 'bras', 'Everyday bras, sports bras, and special occasion bras', @undergarments_id, 'category-bras.jpg', 1, 1),
('Panties', 'panties', 'Briefs, thongs, boyshorts, and more styles', @undergarments_id, 'category-panties.jpg', 2, 1),
('Lingerie Sets', 'lingerie-sets', 'Matching bra and panty sets', @undergarments_id, 'category-lingerie.jpg', 3, 1),
('Shapewear', 'shapewear', 'Tummy tuckers, body shapers, and compression wear', @undergarments_id, 'category-shapewear.jpg', 4, 1);

-- Baskets Subcategories
INSERT INTO categories (name, slug, description, parent_id, image, sort_order, is_active) VALUES
('Gift Baskets', 'gift-baskets', 'Ready-made gift baskets for all occasions', @baskets_id, 'category-gift-baskets.jpg', 1, 1),
('Storage Baskets', 'storage-baskets', 'Organizational baskets for home and office', @baskets_id, 'category-storage-baskets.jpg', 2, 1),
('Decorative Baskets', 'decorative-baskets', 'Beautiful woven baskets for home decor', @baskets_id, 'category-decorative-baskets.jpg', 3, 1);

-- =====================================================
-- UPDATE SITE SETTINGS
-- =====================================================
UPDATE settings SET setting_value = 'Glamour Pakistan' WHERE setting_key = 'site_name';
UPDATE settings SET setting_value = 'Cosmetics, Undergarments & Baskets' WHERE setting_key = 'site_tagline';
UPDATE settings SET setting_value = 'support@glamourpakistan.pk' WHERE setting_key = 'site_email';
UPDATE settings SET setting_value = '+92 300 1234567' WHERE setting_key = 'site_phone';
UPDATE settings SET setting_value = '123 Fashion Avenue, Lahore, Pakistan' WHERE setting_key = 'site_address';
UPDATE settings SET setting_value = 'PKR' WHERE setting_key = 'currency';
UPDATE settings SET setting_value = 'Rs.' WHERE setting_key = 'currency_symbol';
UPDATE settings SET setting_value = '18' WHERE setting_key = 'tax_rate';
UPDATE settings SET setting_value = '3000' WHERE setting_key = 'shipping_free_threshold';
UPDATE settings SET setting_value = '199' WHERE setting_key = 'shipping_flat_rate';
UPDATE settings SET setting_value = 'Glamour Pakistan - Premium Cosmetics, Undergarments & Baskets' WHERE setting_key = 'meta_title';
UPDATE settings SET setting_value = 'Shop premium cosmetics, elegant undergarments, and beautiful baskets at Glamour Pakistan. Best quality products for Pakistani women.' WHERE setting_key = 'meta_description';

-- =====================================================
-- UPDATE BANNERS FOR NEW STORE
-- =====================================================
TRUNCATE TABLE banners;

INSERT INTO banners (title, subtitle, description, image, button_text, link, position, sort_order, is_active) VALUES
('Discover Your Beauty', 'Premium Cosmetics', 'Shop the finest makeup and skincare products from top international and local brands.', 'banner-cosmetics.jpg', 'Shop Cosmetics', 'shop.php?category=cosmetics', 'home_main', 1, 1),
('Elegance & Comfort', 'Undergarments Collection', 'Feel confident with our premium collection of bras, panties, and lingerie sets.', 'banner-undergarments.jpg', 'Shop Now', 'shop.php?category=undergarments', 'home_main', 2, 1),
('Beautiful Baskets', 'Gift & Storage', 'Find the perfect gift baskets and stylish storage solutions for your home.', 'banner-baskets.jpg', 'Explore', 'shop.php?category=baskets', 'home_main', 3, 1),
('New Arrivals', 'Latest Products', 'Check out our newest collection of beauty and fashion essentials.', 'banner-new.jpg', 'View All', 'shop.php?collection=new', 'home_secondary', 1, 1);

-- =====================================================
-- UPDATE TESTIMONIALS FOR NEW STORE
-- =====================================================
TRUNCATE TABLE testimonials;

INSERT INTO testimonials (name, email, avatar, rating, title, comment, is_approved, is_featured) VALUES
('Ayesha Khan', 'ayesha.k@email.com', 'avatar-1.jpg', 5, 'Amazing Quality!', 'The lipstick I ordered is exactly as shown. Long-lasting and beautiful shade. Will definitely order again!', 1, 1),
('Fatima Ali', 'fatima.a@email.com', 'avatar-2.jpg', 5, 'Perfect Fit', 'Finally found a bra that fits perfectly! The size guide was very helpful. Fast delivery too.', 1, 1),
('Sana Malik', 'sana.m@email.com', 5, 'Great Gift Basket', 'Ordered a gift basket for my friend\'s birthday. She loved it! Beautifully packaged and great value.', 1, 1),
('Maria Ahmed', 'maria.a@email.com', 'avatar-4.jpg', 4, 'Good Products', 'Happy with my skincare purchase. The face wash is gentle and effective. Customer service was very helpful.', 1, 1),
('Zara Hussain', 'zara.h@email.com', 'avatar-5.jpg', 5, 'Love This Store', 'Best online shopping experience! Quality products, reasonable prices, and quick delivery in Lahore.', 1, 0);

-- =====================================================
-- UPDATE COUPONS FOR PKR
-- =====================================================
TRUNCATE TABLE coupons;

INSERT INTO coupons (code, type, value, min_purchase, max_discount, usage_limit, start_date, end_date, is_active, description) VALUES
('WELCOME15', 'percentage', 15.00, 1000.00, 500.00, 1000, '2024-01-01', '2025-12-31', 1, '15% off your first order over Rs. 1000'),
('SAVE500', 'fixed', 500.00, 3000.00, NULL, 500, '2024-01-01', '2025-12-31', 1, 'Rs. 500 off orders over Rs. 3000'),
('FREESHIP', 'percentage', 100.00, 2000.00, 199.00, NULL, '2024-01-01', '2025-12-31', 1, 'Free shipping on orders over Rs. 2000'),
('BEAUTY20', 'percentage', 20.00, 2500.00, 1000.00, 300, '2024-01-01', '2025-12-31', 1, '20% off on Cosmetics orders over Rs. 2500');

-- =====================================================
-- SAMPLE PRODUCTS FOR NEW CATEGORIES
-- =====================================================

-- Get category IDs
SET @makeup_id = (SELECT id FROM categories WHERE slug = 'makeup');
SET @skincare_id = (SELECT id FROM categories WHERE slug = 'skincare');
SET @bras_id = (SELECT id FROM categories WHERE slug = 'bras');
SET @panties_id = (SELECT id FROM categories WHERE slug = 'panties');
SET @gift_baskets_id = (SELECT id FROM categories WHERE slug = 'gift-baskets');

-- Clear old products
TRUNCATE TABLE products;

-- Cosmetics Products
INSERT INTO products (name, slug, sku, description, short_description, price, sale_price, quantity, category_id, brand, color, is_featured, is_new_arrival, is_best_seller, stock_status, rating, review_count) VALUES
('Maybelline SuperStay Matte Ink', 'maybelline-superstay-matte-ink', 'GP-MK-001', 'Long-lasting liquid lipstick with intense color payoff. Stays put for up to 16 hours without drying out your lips.', 'Long-lasting 16-hour liquid lipstick', 1899.00, 1599.00, 50, @makeup_id, 'Maybelline', 'Red/Pink/Nude', 1, 1, 1, 'in_stock', 4.7, 42),

('Loreal Paris True Match Foundation', 'loreal-true-match-foundation', 'GP-MK-002', 'Foundation that perfectly matches your skin tone and texture. Available in multiple shades for Pakistani skin tones.', 'Perfect match foundation', 2499.00, NULL, 40, @makeup_id, 'L\'Oreal Paris', 'Various', 1, 0, 1, 'in_stock', 4.5, 38),

('Medora Matte Lipstick', 'medora-matte-lipstick', 'GP-MK-003', 'Pakistan\'s favorite affordable lipstick. Rich, creamy formula with beautiful matte finish.', 'Pakistani favorite matte lipstick', 299.00, 249.00, 100, @makeup_id, 'Medora', 'Red/Pink/Coral', 0, 0, 1, 'in_stock', 4.3, 89),

('Garnier Light Complete Face Wash', 'garnier-light-complete', 'GP-SK-001', 'Brightening face wash with lemon essence. Removes dirt, oil, and impurities while brightening skin.', 'Brightening lemon face wash', 699.00, 599.00, 75, @skincare_id, 'Garnier', 'White', 0, 1, 0, 'in_stock', 4.4, 56),

('Ponds White Beauty Cream', 'ponds-white-beauty', 'GP-SK-002', 'Daily whitening cream with SPF. Helps lighten dark spots and even out skin tone.', 'Whitening cream with SPF', 499.00, NULL, 80, @skincare_id, 'Ponds', 'White', 0, 0, 1, 'in_stock', 4.2, 67),

('The Ordinary Niacinamide Serum', 'ordinary-niacinamide', 'GP-SK-003', 'High-strength vitamin and mineral serum. Reduces blemishes and congestion.', ' blemish-fighting serum', 2899.00, 2499.00, 30, @skincare_id, 'The Ordinary', 'Clear', 1, 1, 0, 'in_stock', 4.8, 24);

-- Undergarments Products (will have variants)
INSERT INTO products (name, slug, sku, description, short_description, price, sale_price, quantity, category_id, brand, color, has_variants, sizes_available, colors_available, is_featured, is_new_arrival, stock_status, rating, review_count) VALUES
('Triumph Elegant Lace Bra', 'triumph-lace-bra', 'GP-BR-001', 'Beautiful lace bra with underwire support. Comfortable for all-day wear with elegant design.', 'Elegant lace bra with support', 2499.00, 1999.00, 0, @bras_id, 'Triumph', 'Black/White/Nude', 1, '["32B","32C","34B","34C","34D","36B","36C","36D","38B","38C","38D"]', '["Black","White","Nude/Beige","Pink"]', 1, 0, 'in_stock', 4.6, 34),

('Vanity Fair Cotton Bra', 'vanity-fair-cotton', 'GP-BR-002', 'Soft cotton everyday bra. Wireless design for maximum comfort. Perfect for daily wear.', 'Comfortable cotton everyday bra', 1299.00, NULL, 0, @bras_id, 'Vanity Fair', 'White/Skin/Black', 1, '["32B","34B","34C","36B","36C","38B","38C","40C"]', '["White","Skin","Black"]', 0, 1, 'in_stock', 4.4, 28),

('Victoria Secret Lace Panty', 'vs-lace-panty', 'GP-PT-001', 'Delicate lace panty with cotton lining. Comfortable and sexy design.', 'Lace panty with cotton lining', 1499.00, 1199.00, 0, @panties_id, 'Victoria\'s Secret', 'Black/Red/Pink', 1, '["S","M","L","XL"]', '["Black","Red","Pink","Purple"]', 1, 0, 'in_stock', 4.5, 41),

('Hanes Cotton Briefs Pack', 'hanes-cotton-briefs', 'GP-PT-002', 'Pack of 3 comfortable cotton briefs. High-quality fabric that lasts long.', 'Pack of 3 cotton briefs', 999.00, 799.00, 0, @panties_id, 'Hanes', 'White/Skin', 1, '["S","M","L","XL","XXL"]', '["White","Skin","Black"]', 0, 0, 'in_stock', 4.3, 52);

-- Baskets Products
SET @storage_baskets_id = (SELECT id FROM categories WHERE slug = 'storage-baskets');

INSERT INTO products (name, slug, sku, description, short_description, price, sale_price, quantity, category_id, brand, color, is_featured, is_new_arrival, stock_status, rating, review_count) VALUES
('Wicker Storage Basket Set', 'wicker-storage-set', 'GP-BS-001', 'Set of 3 woven wicker baskets for organizing your home. Perfect for clothes, toys, or accessories.', 'Set of 3 wicker storage baskets', 1999.00, 1599.00, 30, @storage_baskets_id, 'HomeStyle', 'Natural', 1, 1, 'in_stock', 4.6, 23),

('Gift Basket - Beauty Essentials', 'gift-basket-beauty', 'GP-GB-001', 'Beautifully arranged gift basket with cosmetics and skincare essentials. Perfect for birthdays and special occasions.', 'Beauty essentials gift basket', 3499.00, 2999.00, 20, @gift_baskets_id, 'Glamour Baskets', 'Pink/White', 1, 0, 'in_stock', 4.8, 19),

('Bamboo Laundry Basket', 'bamboo-laundry', 'GP-BS-002', 'Eco-friendly bamboo laundry basket with lid. Stylish and functional addition to your bathroom.', 'Eco-friendly bamboo laundry basket', 1599.00, NULL, 25, @storage_baskets_id, 'EcoHome', 'Natural', 0, 1, 'in_stock', 4.4, 15);

-- =====================================================
-- DONE - DATABASE READY FOR GLAMOUR PAKISTAN
-- =====================================================
