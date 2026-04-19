<?php
/**
 * LUXEHOME - AJAX Search Handler
 */
require_once '../includes/config.php';

header('Content-Type: application/json');

$query = isset($_GET['q']) ? sanitize($_GET['q']) : '';

if (strlen($query) < 2) {
    echo json_encode([]);
    exit;
}

$db->query("SELECT id, name, slug, price, sale_price, featured_image 
            FROM products 
            WHERE (name LIKE :query OR description LIKE :query) 
            AND is_active = 1 
            ORDER BY name 
            LIMIT 10");
$db->bind(':query', '%' . $query . '%');
$products = $db->resultSet();

$results = [];
foreach ($products as $product) {
    $results[] = [
        'id' => $product['id'],
        'name' => $product['name'],
        'slug' => $product['slug'],
        'price' => $product['sale_price'] ?: $product['price'],
        'featured_image' => getProductImageUrl($product['featured_image'] ?: 'product-default.jpg')
    ];
}

echo json_encode($results);
