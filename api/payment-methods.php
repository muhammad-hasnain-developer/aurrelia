<?php
/**
 * Merchant Payment Methods API
 * Free API for managing payment methods programmatically
 * 
 * Endpoints:
 * - GET /api/payment-methods.php - List all payment methods
 * - GET /api/payment-methods.php?id=1 - Get specific payment method
 * - POST /api/payment-methods.php - Create payment method
 * - PUT /api/payment-methods.php?id=1 - Update payment method
 * - DELETE /api/payment-methods.php?id=1 - Delete payment method
 */

require_once '../includes/config.php';

// Set headers
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Simple API key authentication (for production, use proper auth)
$apiKey = $_SERVER['HTTP_AUTHORIZATION'] ?? $_GET['api_key'] ?? '';
$validApiKey = 'luxehome_free_api_2024'; // Default free API key

if ($apiKey !== 'Bearer ' . $validApiKey && $apiKey !== $validApiKey) {
    http_response_code(401);
    echo json_encode(['error' => 'Invalid API key']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        handleGet();
        break;
    case 'POST':
        handlePost();
        break;
    case 'PUT':
        handlePut();
        break;
    case 'DELETE':
        handleDelete();
        break;
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
        break;
}

/**
 * GET - List or retrieve payment methods
 */
function handleGet() {
    global $db;
    
    try {
        // Get specific payment method
        if (isset($_GET['id'])) {
            $id = intval($_GET['id']);
            
            $db->query("
                SELECT pm.*, 
                       COUNT(DISTINCT o.id) as order_count,
                       SUM(CASE WHEN o.payment_status = 'paid' THEN o.total_amount ELSE 0 END) as total_revenue
                FROM payment_methods pm
                LEFT JOIN orders o ON o.payment_method = pm.code
                WHERE pm.id = :id
                GROUP BY pm.id
            ");
            $db->bind(':id', $id);
            $result = $db->single();
            
            if ($result) {
                // Parse config JSON
                $result['config'] = json_decode($result['config'], true);
                echo json_encode(['success' => true, 'data' => $result]);
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'Payment method not found']);
            }
            return;
        }
        
        // List all payment methods
        $activeOnly = isset($_GET['active']) && $_GET['active'] === '1';
        $type = $_GET['type'] ?? '';
        
        $where = [];
        if ($activeOnly) {
            $where[] = "is_active = 1";
        }
        if ($type) {
            $where[] = "type = :type";
        }
        
        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        
        $sql = "
            SELECT pm.*, 
                   COUNT(DISTINCT o.id) as order_count,
                   SUM(CASE WHEN o.payment_status = 'paid' THEN o.total_amount ELSE 0 END) as total_revenue
            FROM payment_methods pm
            LEFT JOIN orders o ON o.payment_method = pm.code
            $whereSql
            GROUP BY pm.id
            ORDER BY pm.display_order ASC, pm.name ASC
        ";
        
        $db->query($sql);
        if ($type) {
            $db->bind(':type', $type);
        }
        
        $results = $db->resultSet();
        
        // Parse config JSON for each
        foreach ($results as &$result) {
            $result['config'] = json_decode($result['config'], true);
        }
        
        echo json_encode([
            'success' => true, 
            'data' => $results,
            'count' => count($results)
        ]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
}

/**
 * POST - Create new payment method
 */
function handlePost() {
    global $db;
    
    try {
        $json = file_get_contents('php://input');
        $data = json_decode($json, true);
        
        if (!$data) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid JSON data']);
            return;
        }
        
        // Required fields
        $required = ['name', 'code', 'type'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                http_response_code(400);
                echo json_encode(['error' => "Missing required field: $field"]);
                return;
            }
        }
        
        // Check if code already exists
        $db->query("SELECT id FROM payment_methods WHERE code = :code");
        $db->bind(':code', $data['code']);
        if ($db->single()) {
            http_response_code(409);
            echo json_encode(['error' => 'Payment method code already exists']);
            return;
        }
        
        // Insert payment method
        $db->query("
            INSERT INTO payment_methods 
            (name, code, type, description, config, is_active, test_mode, icon, display_order, created_at)
            VALUES 
            (:name, :code, :type, :description, :config, :is_active, :test_mode, :icon, :display_order, NOW())
        ");
        
        $db->bind(':name', $data['name']);
        $db->bind(':code', $data['code']);
        $db->bind(':type', $data['type']);
        $db->bind(':description', $data['description'] ?? '');
        $db->bind(':config', json_encode($data['config'] ?? []));
        $db->bind(':is_active', $data['is_active'] ?? 1);
        $db->bind(':test_mode', $data['test_mode'] ?? 1);
        $db->bind(':icon', $data['icon'] ?? 'fa-credit-card');
        $db->bind(':display_order', $data['display_order'] ?? 10);
        
        $db->execute();
        $id = $db->lastInsertId();
        
        // Log activity
        logActivity('payment_method_created', "Created payment method: {$data['name']} via API");
        
        http_response_code(201);
        echo json_encode([
            'success' => true,
            'message' => 'Payment method created successfully',
            'id' => $id
        ]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
}

/**
 * PUT - Update payment method
 */
function handlePut() {
    global $db;
    
    try {
        if (!isset($_GET['id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'ID parameter required']);
            return;
        }
        
        $id = intval($_GET['id']);
        
        $json = file_get_contents('php://input');
        $data = json_decode($json, true);
        
        if (!$data) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid JSON data']);
            return;
        }
        
        // Check if exists
        $db->query("SELECT id FROM payment_methods WHERE id = :id");
        $db->bind(':id', $id);
        if (!$db->single()) {
            http_response_code(404);
            echo json_encode(['error' => 'Payment method not found']);
            return;
        }
        
        // Build update query
        $fields = [];
        $params = [':id' => $id];
        
        if (isset($data['name'])) {
            $fields[] = "name = :name";
            $params[':name'] = $data['name'];
        }
        if (isset($data['description'])) {
            $fields[] = "description = :description";
            $params[':description'] = $data['description'];
        }
        if (isset($data['config'])) {
            $fields[] = "config = :config";
            $params[':config'] = json_encode($data['config']);
        }
        if (isset($data['is_active'])) {
            $fields[] = "is_active = :is_active";
            $params[':is_active'] = $data['is_active'];
        }
        if (isset($data['test_mode'])) {
            $fields[] = "test_mode = :test_mode";
            $params[':test_mode'] = $data['test_mode'];
        }
        if (isset($data['icon'])) {
            $fields[] = "icon = :icon";
            $params[':icon'] = $data['icon'];
        }
        if (isset($data['display_order'])) {
            $fields[] = "display_order = :display_order";
            $params[':display_order'] = $data['display_order'];
        }
        
        if (empty($fields)) {
            http_response_code(400);
            echo json_encode(['error' => 'No fields to update']);
            return;
        }
        
        $sql = "UPDATE payment_methods SET " . implode(', ', $fields) . ", updated_at = NOW() WHERE id = :id";
        $db->query($sql);
        foreach ($params as $key => $value) {
            $db->bind($key, $value);
        }
        $db->execute();
        
        // Log activity
        logActivity('payment_method_updated', "Updated payment method ID: $id via API");
        
        echo json_encode([
            'success' => true,
            'message' => 'Payment method updated successfully'
        ]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
}

/**
 * DELETE - Remove payment method
 */
function handleDelete() {
    global $db;
    
    try {
        if (!isset($_GET['id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'ID parameter required']);
            return;
        }
        
        $id = intval($_GET['id']);
        
        // Check if exists
        $db->query("SELECT name FROM payment_methods WHERE id = :id");
        $db->bind(':id', $id);
        $method = $db->single();
        
        if (!$method) {
            http_response_code(404);
            echo json_encode(['error' => 'Payment method not found']);
            return;
        }
        
        // Check if used in orders
        $db->query("SELECT COUNT(*) as count FROM orders WHERE payment_method_id = :id");
        $db->bind(':id', $id);
        $count = $db->single()['count'];
        
        if ($count > 0) {
            http_response_code(409);
            echo json_encode(['error' => 'Cannot delete payment method with existing orders. Deactivate it instead.']);
            return;
        }
        
        $db->query("DELETE FROM payment_methods WHERE id = :id");
        $db->bind(':id', $id);
        $db->execute();
        
        // Log activity
        logActivity('payment_method_deleted', "Deleted payment method: {$method['name']} via API");
        
        echo json_encode([
            'success' => true,
            'message' => 'Payment method deleted successfully'
        ]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
}
