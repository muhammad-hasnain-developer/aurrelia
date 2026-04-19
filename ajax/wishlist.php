<?php
/**
 * LUXEHOME - AJAX Wishlist Handler
 */
require_once '../includes/config.php';

header('Content-Type: application/json');

// Check if logged in
if (!isLoggedIn()) {
    echo json_encode([
        'success' => false,
        'message' => 'Please login to add items to your wishlist',
        'login_required' => true
    ]);
    exit;
}

$action = isset($_POST['action']) ? sanitize($_POST['action']) : '';
$productId = intval($_POST['product_id']);
$userId = $_SESSION['user_id'];

$response = ['success' => false, 'message' => 'Invalid action'];

switch ($action) {
    case 'toggle':
        // Check if already in wishlist
        $db->query("SELECT id FROM wishlist WHERE user_id = :user_id AND product_id = :product_id");
        $db->bind(':user_id', $userId);
        $db->bind(':product_id', $productId);
        $existing = $db->single();
        
        if ($existing) {
            // Remove from wishlist
            $db->query("DELETE FROM wishlist WHERE id = :id");
            $db->bind(':id', $existing['id']);
            $db->execute();
            
            $response = [
                'success' => true,
                'action' => 'removed',
                'message' => 'Removed from wishlist',
                'wishlist_count' => getWishlistCount()
            ];
        } else {
            // Add to wishlist
            $db->query("INSERT INTO wishlist (user_id, product_id) VALUES (:user_id, :product_id)");
            $db->bind(':user_id', $userId);
            $db->bind(':product_id', $productId);
            $db->execute();
            
            $response = [
                'success' => true,
                'action' => 'added',
                'message' => 'Added to wishlist',
                'wishlist_count' => getWishlistCount()
            ];
        }
        break;
        
    case 'add':
        $db->query("SELECT id FROM wishlist WHERE user_id = :user_id AND product_id = :product_id");
        $db->bind(':user_id', $userId);
        $db->bind(':product_id', $productId);
        
        if (!$db->single()) {
            $db->query("INSERT INTO wishlist (user_id, product_id) VALUES (:user_id, :product_id)");
            $db->bind(':user_id', $userId);
            $db->bind(':product_id', $productId);
            $db->execute();
        }
        
        $response = [
            'success' => true,
            'message' => 'Added to wishlist',
            'wishlist_count' => getWishlistCount()
        ];
        break;
        
    case 'remove':
        $db->query("DELETE FROM wishlist WHERE user_id = :user_id AND product_id = :product_id");
        $db->bind(':user_id', $userId);
        $db->bind(':product_id', $productId);
        $db->execute();
        
        $response = [
            'success' => true,
            'message' => 'Removed from wishlist',
            'wishlist_count' => getWishlistCount()
        ];
        break;
        
    case 'get_count':
        $response = [
            'success' => true,
            'wishlist_count' => getWishlistCount()
        ];
        break;
}

echo json_encode($response);
