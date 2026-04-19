<?php
/**
 * Delete Order API
 */
require_once '../../includes/config.php';

// Check admin
if (!isAdmin()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['order_id'])) {
    echo json_encode(['success' => false, 'message' => 'Order ID required']);
    exit;
}

$orderId = (int)$input['order_id'];

try {
    $db->beginTransaction();
    
    // Delete order items first
    $db->query("DELETE FROM order_items WHERE order_id = :order_id");
    $db->bind(':order_id', $orderId);
    $db->execute();
    
    // Delete transactions
    $db->query("DELETE FROM transactions WHERE order_id = :order_id");
    $db->bind(':order_id', $orderId);
    $db->execute();
    
    // Delete order
    $db->query("DELETE FROM orders WHERE id = :id");
    $db->bind(':id', $orderId);
    $db->execute();
    
    $db->commit();
    
    // Log the activity
    logActivity('order_deleted', "Order #$orderId deleted");
    
    echo json_encode(['success' => true, 'message' => 'Order deleted successfully']);
} catch (Exception $e) {
    $db->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
