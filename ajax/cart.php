<?php
/**
 * LUXEHOME - AJAX Cart Handler
 */
require_once '../includes/config.php';

header('Content-Type: application/json');

$action = isset($_POST['action']) ? sanitize($_POST['action']) : '';
$response = ['success' => false, 'message' => 'Invalid action'];

switch ($action) {
    case 'add':
        $productId = intval($_POST['product_id']);
        $quantity = intval($_POST['quantity']) ?: 1;
        
        // Get product
        $db->query("SELECT * FROM products WHERE id = :id AND is_active = 1");
        $db->bind(':id', $productId);
        $product = $db->single();
        
        if ($product) {
            $price = $product['sale_price'] ?: $product['price'];
            
            if (isLoggedIn()) {
                $db->query("SELECT id, quantity FROM cart WHERE user_id = :user_id AND product_id = :product_id");
                $db->bind(':user_id', $_SESSION['user_id']);
                $db->bind(':product_id', $productId);
                $existing = $db->single();
                
                if ($existing) {
                    $newQty = $existing['quantity'] + $quantity;
                    $db->query("UPDATE cart SET quantity = :quantity WHERE id = :id");
                    $db->bind(':quantity', $newQty);
                    $db->bind(':id', $existing['id']);
                    $db->execute();
                } else {
                    $db->query("INSERT INTO cart (user_id, product_id, quantity) VALUES (:user_id, :product_id, :quantity)");
                    $db->bind(':user_id', $_SESSION['user_id']);
                    $db->bind(':product_id', $productId);
                    $db->bind(':quantity', $quantity);
                    $db->execute();
                }
            } else {
                if (!isset($_SESSION['cart'])) {
                    $_SESSION['cart'] = [];
                }
                
                if (isset($_SESSION['cart'][$productId])) {
                    $_SESSION['cart'][$productId]['quantity'] += $quantity;
                } else {
                    $_SESSION['cart'][$productId] = [
                        'product_id' => $productId,
                        'quantity' => $quantity,
                        'price' => $price
                    ];
                }
            }
            
            $response = [
                'success' => true,
                'message' => 'Product added to cart',
                'cart_count' => getCartCount()
            ];
        } else {
            $response = ['success' => false, 'message' => 'Product not found'];
        }
        break;
        
    case 'remove':
        $itemId = intval($_POST['item_id']);
        
        if (isLoggedIn()) {
            $db->query("DELETE FROM cart WHERE id = :id AND user_id = :user_id");
            $db->bind(':id', $itemId);
            $db->bind(':user_id', $_SESSION['user_id']);
            $db->execute();
        } else {
            foreach ($_SESSION['cart'] as $key => $item) {
                if ($item['product_id'] == $itemId) {
                    unset($_SESSION['cart'][$key]);
                    break;
                }
            }
        }
        
        // Calculate new totals
        $subtotal = 0;
        if (isLoggedIn()) {
            $db->query("SELECT c.quantity, p.price, p.sale_price FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = :user_id");
            $db->bind(':user_id', $_SESSION['user_id']);
            $items = $db->resultSet();
        } else {
            $items = $_SESSION['cart'] ?? [];
        }
        
        foreach ($items as $item) {
            $price = $item['sale_price'] ?: $item['price'];
            $subtotal += $price * $item['quantity'];
        }
        
        $response = [
            'success' => true,
            'message' => 'Item removed',
            'cart_count' => getCartCount(),
            'subtotal' => $subtotal,
            'total' => $subtotal
        ];
        break;
        
    case 'update':
        $itemId = intval($_POST['item_id']);
        $quantity = intval($_POST['quantity']);
        
        if ($quantity > 0) {
            if (isLoggedIn()) {
                $db->query("UPDATE cart SET quantity = :quantity WHERE id = :id AND user_id = :user_id");
                $db->bind(':quantity', $quantity);
                $db->bind(':id', $itemId);
                $db->bind(':user_id', $_SESSION['user_id']);
                $db->execute();
            } else {
                foreach ($_SESSION['cart'] as $key => $item) {
                    if ($item['product_id'] == $itemId) {
                        $_SESSION['cart'][$key]['quantity'] = $quantity;
                        break;
                    }
                }
            }
            
            $response = [
                'success' => true,
                'message' => 'Quantity updated',
                'cart_count' => getCartCount()
            ];
        }
        break;
        
    case 'get_count':
        $response = [
            'success' => true,
            'cart_count' => getCartCount()
        ];
        break;
}

echo json_encode($response);
