-- =====================================================
-- SAMPLE PRODUCTS FOR GLAMOUR PAKISTAN
-- Cosmetics, Undergarments & Baskets
-- =====================================================

-- First, let's ensure categories exist
INSERT INTO categories (id, name, slug, description, parent_id, sort_order, is_active, created_at) VALUES
(1, 'Cosmetics', 'cosmetics', 'Premium makeup and skincare products', NULL, 1, 1, NOW()),
(2, 'Undergarments', 'undergarments', 'Comfortable and elegant undergarments', NULL, 2, 1, NOW()),
(3, 'Baskets', 'baskets', 'Beautiful gift and storage baskets', NULL, 3, 1, NOW())
ON DUPLICATE KEY UPDATE name=name;

-- Subcategories for Cosmetics
INSERT INTO categories (name, slug, description, parent_id, sort_order, is_active, created_at) VALUES
('Makeup', 'makeup', 'Face makeup products', 1, 1, 1, NOW()),
('Skincare', 'skincare', 'Skin care essentials', 1, 2, 1, NOW()),
('Hair Care', 'hair-care', 'Hair products', 1, 3, 1, NOW())
ON DUPLICATE KEY UPDATE name=name;

-- Subcategories for Undergarments
INSERT INTO categories (name, slug, description, parent_id, sort_order, is_active, created_at) VALUES
('Bras', 'bras', 'Comfortable bras', 2, 1, 1, NOW()),
('Panties', 'panties', 'Elegant panties', 2, 2, 1, NOW()),
('Lingerie Sets', 'lingerie-sets', 'Beautiful lingerie sets', 2, 3, 1, NOW())
ON DUPLICATE KEY UPDATE name=name;

-- Subcategories for Baskets
INSERT INTO categories (name, slug, description, parent_id, sort_order, is_active, created_at) VALUES
('Gift Baskets', 'gift-baskets', 'Premium gift baskets', 3, 1, 1, NOW()),
('Storage Baskets', 'storage-baskets', 'Home storage solutions', 3, 2, 1, NOW()),
('Decorative Baskets', 'decorative-baskets', 'Beautiful decorative pieces', 3, 3, 1, NOW())
ON DUPLICATE KEY UPDATE name=name;

-- Get category IDs
SET @makeup_id = (SELECT id FROM categories WHERE slug = 'makeup');
SET @skincare_id = (SELECT id FROM categories WHERE slug = 'skincare');
SET @haircare_id = (SELECT id FROM categories WHERE slug = 'hair-care');
SET @bras_id = (SELECT id FROM categories WHERE slug = 'bras');
SET @panties_id = (SELECT id FROM categories WHERE slug = 'panties');
SET @lingerie_id = (SELECT id FROM categories WHERE slug = 'lingerie-sets');
SET @gift_id = (SELECT id FROM categories WHERE slug = 'gift-baskets');
SET @storage_id = (SELECT id FROM categories WHERE slug = 'storage-baskets');
SET @decor_id = (SELECT id FROM categories WHERE slug = 'decorative-baskets');

-- ==========================================
-- COSMETICS PRODUCTS
-- ==========================================

-- Makeup Products
INSERT INTO products (name, slug, description, category_id, price, sale_price, featured_image, sku, stock_quantity, is_active, is_featured, is_new_arrival, created_at) VALUES
('Lakme Foundation Natural Glow', 'lakme-foundation-natural-glow', 'Lightweight foundation with natural glow finish. Perfect for Pakistani skin tones. 30ml bottle with SPF 15 protection.', @makeup_id, 899, 749, 'cosmetics/lakme-foundation.jpg', 'COS-001', 50, 1, 1, 0, NOW()),
('Maybelline Lipstick Red Velvet', 'maybelline-lipstick-red-velvet', 'Long-lasting matte lipstick in beautiful red velvet shade. Stays for up to 8 hours. Perfect for weddings and parties.', @makeup_id, 650, NULL, 'cosmetics/maybelline-lipstick.jpg', 'COS-002', 75, 1, 1, 1, NOW()),
('Garnier BB Cream Natural', 'garnier-bb-cream-natural', 'All-in-one BB cream with natural coverage. Moisturizes, protects, and evens skin tone. 50ml tube.', @makeup_id, 499, 399, 'cosmetics/garnier-bb.jpg', 'COS-003', 100, 1, 0, 0, NOW()),
('Loreal Mascara Volume Million', 'loreal-mascara-volume-million', 'Get million times more volume with this amazing mascara. Waterproof formula perfect for humid weather.', @makeup_id, 799, NULL, 'cosmetics/loreal-mascara.jpg', 'COS-004', 60, 1, 0, 1, NOW()),
('MAC Eyeshadow Palette', 'mac-eyeshadow-palette', '12 beautiful shades for everyday and party looks. Highly pigmented and blendable colors.', @makeup_id, 2499, 1999, 'cosmetics/mac-palette.jpg', 'COS-005', 30, 1, 1, 0, NOW()),
('Medora Nail Polish Pack', 'medora-nail-polish-pack', 'Pack of 6 beautiful nail polish colors. Quick-dry formula perfect for busy women.', @makeup_id, 450, NULL, 'cosmetics/medora-nail.jpg', 'COS-006', 120, 1, 0, 0, NOW());

-- Skincare Products
INSERT INTO products (name, slug, description, category_id, price, sale_price, featured_image, sku, stock_quantity, is_active, is_featured, is_new_arrival, created_at) VALUES
('Ponds Cold Cream', 'ponds-cold-cream', 'Classic moisturizing cold cream. Deep nourishment for soft, glowing skin. 100ml jar.', @skincare_id, 299, NULL, 'cosmetics/ponds-cream.jpg', 'COS-007', 200, 1, 1, 0, NOW()),
('Fair & Lovely Cream', 'fair-lovely-cream', 'Advanced multi-vitamin fairness cream. Visible results in 4 weeks. 50g pack.', @skincare_id, 199, 149, 'cosmetics/fair-lovely.jpg', 'COS-008', 150, 1, 0, 0, NOW()),
('Himalaya Face Wash Neem', 'himalaya-face-wash-neem', 'Purifying neem face wash for clear skin. Prevents pimples and removes dirt. 100ml.', @skincare_id, 250, NULL, 'cosmetics/himalaya-face.jpg', 'COS-009', 180, 1, 0, 1, NOW()),
('Garnier Light Serum', 'garnier-light-serum', 'Vitamin C serum for bright, glowing skin. Reduces dark spots and uneven tone. 30ml.', @skincare_id, 599, 499, 'cosmetics/garnier-serum.jpg', 'COS-010', 80, 1, 1, 0, NOW()),
('Nivea Soft Cream', 'nivea-soft-cream', 'Light moisturizing cream for face, hands, and body. Fast-absorbing formula. 200ml.', @skincare_id, 349, NULL, 'cosmetics/nivea-soft.jpg', 'COS-011', 250, 1, 0, 0, NOW()),
('Rivaj Sunblock SPF 60', 'rivaj-sunblock-spf60', 'High protection sunblock for Pakistani sun. Non-greasy formula perfect for daily use.', @skincare_id, 450, 399, 'cosmetics/rivaj-sunblock.jpg', 'COS-012', 90, 1, 0, 1, NOW());

-- Hair Care Products
INSERT INTO products (name, slug, description, category_id, price, sale_price, featured_image, sku, stock_quantity, is_active, is_featured, is_new_arrival, created_at) VALUES
('Dabur Amla Hair Oil', 'dabur-amla-hair-oil', 'Nourishing amla hair oil for strong, black hair. Traditional formula trusted for generations. 200ml.', @haircare_id, 299, NULL, 'cosmetics/dabur-amla.jpg', 'COS-013', 180, 1, 1, 0, NOW()),
('Head & Shoulders Shampoo', 'head-shoulders-shampoo', 'Anti-dandruff shampoo with fresh scent. Keeps hair clean and flake-free. 400ml family pack.', @haircare_id, 550, 499, 'cosmetics/head-shoulders.jpg', 'COS-014', 120, 1, 0, 0, NOW()),
('Pantene Conditioner Smooth', 'pantene-conditioner-smooth', 'Smooth and silky conditioner for frizz-free hair. 180ml bottle.', @haircare_id, 399, NULL, 'cosmetics/pantene-conditioner.jpg', 'COS-015', 100, 1, 0, 1, NOW()),
('Vatika Hair Mask', 'vatika-hair-mask', 'Deep conditioning hair mask with natural ingredients. Repairs damaged hair. 500g jar.', @haircare_id, 349, 299, 'cosmetics/vatika-mask.jpg', 'COS-016', 70, 1, 1, 0, NOW());

-- ==========================================
-- UNDERGARMENTS PRODUCTS
-- ==========================================

-- Bras
INSERT INTO products (name, slug, description, category_id, price, sale_price, featured_image, sku, stock_quantity, is_active, is_featured, is_new_arrival, created_at) VALUES
('Triumph Bra Cotton Comfort', 'triumph-bra-cotton', 'Comfortable cotton bra with full coverage. Soft and breathable fabric perfect for daily wear. Sizes 32-40.', @bras_id, 1299, 999, 'undergarments/triumph-bra.jpg', 'UG-001', 80, 1, 1, 0, NOW()),
('Lovable Bra Padded', 'lovable-bra-padded', 'Elegant padded bra with lace detail. Perfect for special occasions. Sizes 32-38.', @bras_id, 1599, NULL, 'undergarments/lovable-bra.jpg', 'UG-002', 60, 1, 1, 1, NOW()),
('Dorina Sports Bra', 'dorina-sports-bra', 'High-support sports bra for active women. Moisture-wicking fabric. Sizes S-XL.', @bras_id, 899, 749, 'undergarments/dorina-sports.jpg', 'UG-003', 100, 1, 0, 0, NOW()),
('Bali Bra Minimizer', 'bali-bra-minimizer', 'Smooth minimizer bra for perfect fitting under clothes. Seamless design. Sizes 34-42.', @bras_id, 1499, 1199, 'undergarments/bali-bra.jpg', 'UG-004', 50, 1, 0, 1, NOW()),
('Enamor Bra Strapless', 'enamor-bra-strapless', 'Strapless bra with silicone grip for secure fit. Perfect for sleeveless outfits.', @bras_id, 1399, NULL, 'undergarments/enamor-strapless.jpg', 'UG-005', 45, 1, 0, 0, NOW()),
('Vanity Fair Bra Wireless', 'vanity-fair-bra-wireless', 'Comfortable wireless bra with soft cups. All-day comfort guaranteed. Sizes 34-40.', @bras_id, 1199, 999, 'undergarments/vanity-wireless.jpg', 'UG-006', 70, 1, 1, 0, NOW());

-- Panties
INSERT INTO products (name, slug, description, category_id, price, sale_price, featured_image, sku, stock_quantity, is_active, is_featured, is_new_arrival, created_at) VALUES
('Jockey Panties Cotton Pack', 'jockey-panties-cotton', 'Pack of 3 pure cotton panties. Soft, breathable, and comfortable for daily wear. Sizes S-XL.', @panties_id, 899, 749, 'undergarments/jockey-panties.jpg', 'UG-007', 150, 1, 1, 0, NOW()),
('Lovable Lace Panty', 'lovable-lace-panty', 'Elegant lace panty with delicate design. Comfortable and beautiful.', @panties_id, 599, NULL, 'undergarments/lovable-lace.jpg', 'UG-008', 90, 1, 0, 1, NOW()),
('Vanity Fair Hipster', 'vanity-fair-hipster', 'Smooth hipster panties with no visible panty lines. Seamless comfort.', @panties_id, 499, 399, 'undergarments/vanity-hipster.jpg', 'UG-009', 120, 1, 0, 0, NOW()),
('Enamor Boyshorts', 'enamor-boyshorts', 'Comfortable boyshorts with full coverage. Perfect for wearing under fitted clothes.', @panties_id, 699, NULL, 'undergarments/enamor-boyshort.jpg', 'UG-010', 80, 1, 0, 1, NOW()),
('Triumph Thong', 'triumph-thong', 'Seamless thong panty for invisible look under tight outfits. Soft fabric.', @panties_id, 549, 449, 'undergarments/triumph-thong.jpg', 'UG-011', 60, 1, 1, 0, NOW()),
('Bali Brief Pack', 'bali-brief-pack', 'Pack of 3 full-coverage briefs in classic colors. Comfortable everyday wear.', @panties_id, 799, NULL, 'undergarments/bali-brief.jpg', 'UG-012', 100, 1, 0, 0, NOW());

-- Lingerie Sets
INSERT INTO products (name, slug, description, category_id, price, sale_price, featured_image, sku, stock_quantity, is_active, is_featured, is_new_arrival, created_at) VALUES
('Enamor Bridal Set', 'enamor-bridal-set', 'Beautiful bridal lingerie set with lace details. Perfect for wedding night. Includes bra and panty.', @lingerie_id, 2499, 1999, 'undergarments/enamor-bridal.jpg', 'UG-013', 40, 1, 1, 1, NOW()),
('Triumph Satin Set', 'triumph-satin-set', 'Luxurious satin lingerie set. Soft and smooth against skin. Elegant design.', @lingerie_id, 1899, 1599, 'undergarments/triumph-satin.jpg', 'UG-014', 50, 1, 0, 0, NOW()),
('Lovable Babydoll', 'lovable-babydoll', 'Romantic babydoll nightie with matching panty. Perfect for special nights.', @lingerie_id, 1599, NULL, 'undergarments/lovable-babydoll.jpg', 'UG-015', 35, 1, 0, 1, NOW()),
('Vanity Fair Robe Set', 'vanity-fair-robe', 'Elegant satin robe with lace trim. Perfect for bridal trousseau.', @lingerie_id, 1299, 1099, 'undergarments/vanity-robe.jpg', 'UG-016', 45, 1, 0, 0, NOW()),
('Dorina Camisole Set', 'dorina-camisole-set', 'Comfortable cotton camisole with matching shorts. Perfect for sleeping.', @lingerie_id, 999, 849, 'undergarments/dorina-cami.jpg', 'UG-017', 70, 1, 1, 0, NOW());

-- ==========================================
-- BASKETS PRODUCTS
-- ==========================================

-- Gift Baskets
INSERT INTO products (name, slug, description, category_id, price, sale_price, featured_image, sku, stock_quantity, is_active, is_featured, is_new_arrival, created_at) VALUES
('Wedding Gift Basket Premium', 'wedding-gift-basket', 'Luxurious wedding gift basket with cosmetics, chocolates, and decorative items. Perfect for new couples.', @gift_id, 2999, 2499, 'baskets/wedding-gift.jpg', 'BST-001', 25, 1, 1, 0, NOW()),
('Eid Gift Basket Special', 'eid-gift-basket', 'Beautiful Eid gift basket with sweets, dry fruits, and decorative items. Perfect for Eid celebrations.', @gift_id, 1999, 1699, 'baskets/eid-gift.jpg', 'BST-002', 40, 1, 1, 1, NOW()),
('Bridal Makeup Basket', 'bridal-makeup-basket', 'Complete bridal makeup basket with all essential cosmetics. Perfect gift for brides.', @gift_id, 4999, 3999, 'baskets/bridal-makeup.jpg', 'BST-003', 20, 1, 1, 1, NOW()),
('Baby Shower Basket', 'baby-shower-basket', 'Adorable baby shower gift basket with baby products and gifts for mom.', @gift_id, 2499, NULL, 'baskets/baby-shower.jpg', 'BST-004', 30, 1, 0, 0, NOW()),
('Fruit Basket Premium', 'fruit-basket-premium', 'Fresh seasonal fruits basket with beautiful arrangement. Perfect for visiting guests.', @gift_id, 1499, 1299, 'baskets/fruit-basket.jpg', 'BST-005', 35, 1, 0, 1, NOW()),
('Chocolate Basket Deluxe', 'chocolate-basket', 'Premium chocolate basket with assorted imported and local chocolates.', @gift_id, 1799, 1499, 'baskets/chocolate-basket.jpg', 'BST-006', 50, 1, 0, 0, NOW());

-- Storage Baskets
INSERT INTO products (name, slug, description, category_id, price, sale_price, featured_image, sku, stock_quantity, is_active, is_featured, is_new_arrival, created_at) VALUES
('Wicker Storage Basket Set', 'wicker-storage-set', 'Set of 3 wicker storage baskets in different sizes. Perfect for organizing clothes, toys, or accessories.', @storage_id, 1299, 1099, 'baskets/wicker-storage.jpg', 'BST-007', 60, 1, 1, 0, NOW()),
('Bamboo Laundry Basket', 'bamboo-laundry-basket', 'Large bamboo laundry basket with lid. Natural and eco-friendly. 60L capacity.', @storage_id, 899, NULL, 'baskets/bamboo-laundry.jpg', 'BST-008', 45, 1, 0, 1, NOW()),
('Fabric Storage Bins', 'fabric-storage-bins', 'Set of 4 fabric storage bins for shelves. Collapsible design with handles.', @storage_id, 799, 649, 'baskets/fabric-bins.jpg', 'BST-009', 80, 1, 0, 0, NOW()),
('Underbed Storage Basket', 'underbed-storage', 'Flat underbed storage basket with zipper lid. Perfect for saving space.', @storage_id, 699, NULL, 'baskets/underbed-storage.jpg', 'BST-010', 55, 1, 0, 1, NOW()),
('Toy Organizer Basket', 'toy-organizer-basket', 'Large colorful toy storage basket with handles. Kids will love it!', @storage_id, 599, 499, 'baskets/toy-basket.jpg', 'BST-011', 70, 1, 1, 0, NOW()),
('Closet Organizer Set', 'closet-organizer-set', 'Set of 6 closet organizer baskets for drawers. Keep everything tidy.', @storage_id, 999, 849, 'baskets/closet-organizer.jpg', 'BST-012', 40, 1, 0, 0, NOW());

-- Decorative Baskets
INSERT INTO products (name, slug, description, category_id, price, sale_price, featured_image, sku, stock_quantity, is_active, is_featured, is_new_arrival, created_at) VALUES
('Handwoven Wall Basket', 'handwoven-wall-basket', 'Beautiful handwoven wall hanging basket. Adds natural charm to any room.', @decor_id, 799, NULL, 'baskets/wall-basket.jpg', 'BST-013', 35, 1, 1, 1, NOW()),
('Rattan Planter Basket', 'rattan-planter-basket', 'Stylish rattan basket for indoor plants. 12-inch diameter.', @decor_id, 599, 499, 'baskets/rattan-planter.jpg', 'BST-014', 50, 1, 0, 0, NOW()),
('Seagrass Decorative Tray', 'seagrass-decorative-tray', 'Elegant seagrass tray for coffee table decor. 16-inch round tray.', @decor_id, 899, NULL, 'baskets/seagrass-tray.jpg', 'BST-015', 40, 1, 0, 1, NOW()),
('Macrame Hanging Basket', 'macrame-hanging-basket', 'Bohemian macrame hanging basket for plants or decoration.', @decor_id, 699, 599, 'baskets/macrame-hanging.jpg', 'BST-016', 45, 1, 0, 0, NOW()),
('Jute Rope Basket', 'jute-rope-basket', 'Handmade jute rope basket for home decor. Natural and rustic look.', @decor_id, 549, NULL, 'baskets/jute-rope.jpg', 'BST-017', 60, 1, 0, 1, NOW()),
('Wicker Bread Basket', 'wicker-bread-basket', 'Traditional wicker bread basket with cloth liner. Perfect for serving.', @decor_id, 449, 399, 'baskets/wicker-bread.jpg', 'BST-018', 75, 1, 1, 0, NOW());

-- ==========================================
-- IMAGE PLACEHOLDERS NOTE
-- ==========================================
-- Product images should be placed in:
-- assets/images/products/cosmetics/
-- assets/images/products/undergarments/
-- assets/images/products/baskets/
-- 
-- Use the following placeholder images or add your own:
-- - For cosmetics: Product photos from brand websites
-- - For undergarments: Catalog images (decent/covered)
-- - For baskets: High-quality photos of baskets
-- 
-- If images are missing, the product will show a placeholder with product name
