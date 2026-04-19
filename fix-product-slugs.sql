-- Fix empty product slugs
-- Run this SQL in phpMyAdmin to generate slugs for products that don't have them

UPDATE products 
SET slug = LOWER(REPLACE(REPLACE(REPLACE(name, ' ', '-'), '&', 'and'), '''', ''))
WHERE slug IS NULL OR slug = '';

-- Handle duplicates by appending ID
UPDATE products p1
JOIN (
    SELECT id, name,
           LOWER(REPLACE(REPLACE(REPLACE(name, ' ', '-'), '&', 'and'), '''', '')) as base_slug
    FROM products
) p2 ON p1.id = p2.id
SET p1.slug = CONCAT(p2.base_slug, '-', p1.id)
WHERE p1.slug IN (
    SELECT slug FROM (
        SELECT slug, COUNT(*) as cnt 
        FROM products 
        GROUP BY slug 
        HAVING cnt > 1
    ) as duplicates
);

-- Verify all products have slugs
SELECT id, name, slug FROM products WHERE slug IS NULL OR slug = '';
