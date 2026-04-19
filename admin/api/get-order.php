<?php
/**
 * Get Order API - Quick View
 */
require_once '../../includes/config.php';

// Check admin
if (!isAdmin()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'Order ID required']);
    exit;
}

$orderId = (int)$_GET['id'];

try {
    $db->query("SELECT o.*, u.first_name, u.last_name, u.email 
                FROM orders o 
                LEFT JOIN users u ON o.user_id = u.id 
                WHERE o.id = :id");
    $db->bind(':id', $orderId);
    $order = $db->single();
    
    if ($order) {
        // Get order items
        $db->query("SELECT * FROM order_items WHERE order_id = :order_id");
        $db->bind(':order_id', $orderId);
        $items = $db->resultSet();
        
        echo json_encode([
            'success' => true,
            'order' => $order,
            'items' => $items
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Order not found']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
