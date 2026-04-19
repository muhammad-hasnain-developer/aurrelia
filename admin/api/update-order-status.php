<?php
/**
 * Update Order Status API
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
$status = isset($input['status']) ? sanitize($input['status']) : null;
$paymentStatus = isset($input['payment_status']) ? sanitize($input['payment_status']) : null;
$notes = isset($input['notes']) ? sanitize($input['notes']) : '';

try {
    // Update order status
    $db->query("UPDATE orders SET status = :status, payment_status = :payment_status WHERE id = :id");
    $db->bind(':status', $status);
    $db->bind(':payment_status', $paymentStatus);
    $db->bind(':id', $orderId);
    
    if ($db->execute()) {
        // Log the activity
        logActivity('order_updated', "Order #$orderId status updated to $status");
        
        echo json_encode(['success' => true, 'message' => 'Status updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update status']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
