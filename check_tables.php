<?php
/**
 * Check if required tables exist
 */
require_once 'includes/config.php';

header('Content-Type: text/plain');

echo "=== AURELIA Database Table Check ===\n\n";

$tables = [
    'product_shades',
    'product_shade_links',
    'product_colors',
    'product_sizes',
    'product_variants'
];

foreach ($tables as $table) {
    try {
        $db->query("SHOW TABLES LIKE '$table'");
        $result = $db->single();
        if ($result) {
            echo "✓ Table '$table' EXISTS\n";

            // Count rows
            $db->query("SELECT COUNT(*) as count FROM $table");
            $count = $db->single()['count'];
            echo "  - Rows: $count\n";
        } else {
            echo "✗ Table '$table' MISSING\n";
        }
    } catch (Exception $e) {
        echo "✗ Table '$table' ERROR: " . $e->getMessage() . "\n";
    }
    echo "\n";
}

echo "\n=== Product Shade Links ===\n";
try {
    $db->query("SELECT p.name, ps.shade_name 
                FROM product_shade_links psl
                JOIN products p ON psl.product_id = p.id
                JOIN product_shades ps ON psl.shade_id = ps.id
                LIMIT 10");
    $links = $db->resultSet();
    if (!empty($links)) {
        foreach ($links as $link) {
            echo "- {$link['name']} -> {$link['shade_name']}\n";
        }
    } else {
        echo "No product-shade links found.\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

echo "\n=== To Fix Missing Tables ===\n";
echo "1. Open phpMyAdmin\n";
echo "2. Select 'luxehome' database\n";
echo "3. Import these SQL files in order:\n";
echo "   - setup_product_variants.sql\n";
echo "   - setup_shades.sql\n";
echo "4. Or run the SQL statements directly\n";
