<?php
/**
 * Bulk Order Actions API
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

if (!isset($input['action']) || !isset($input['order_ids']) || !is_array($input['order_ids'])) {
    echo json_encode(['success' => false, 'message' => 'Action and order IDs required']);
    exit;
}

$action = sanitize($input['action']);
$orderIds = array_map('intval', $input['order_ids']);

if (empty($orderIds)) {
    echo json_encode(['success' => false, 'message' => 'No orders selected']);
    exit;
}

try {
    $db->beginTransaction();
    $updated = 0;
    
    if ($action === 'delete') {
        // Delete in batches
        foreach ($orderIds as $orderId) {
            // Delete order items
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
            $updated++;
        }
        
        logActivity('orders_bulk_deleted', "Deleted $updated orders");
    } else {
        // Update status
        $validStatuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];
        if (!in_array($action, $validStatuses)) {
            throw new Exception('Invalid status');
        }
        
        $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
        $db->query("UPDATE orders SET status = ? WHERE id IN ($placeholders)");
        $db->bind(1, $action);
        
        $idx = 2;
        foreach ($orderIds as $id) {
            $db->bind($idx, $id);
            $idx++;
        }
        
        $db->execute();
        $updated = $db->rowCount();
        
        logActivity('orders_bulk_updated', "Updated $updated orders to status: $action");
    }
    
    $db->commit();
    
    echo json_encode([
        'success' => true, 
        'message' => "Action completed on $updated orders",
        'updated' => $updated
    ]);
    
} catch (Exception $e) {
    $db->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
