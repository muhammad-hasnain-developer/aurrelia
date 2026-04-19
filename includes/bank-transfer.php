<?php
/**
 * Bank Transfer Payment Handler
 * Manages real bank transfer payments with manual verification
 */

require_once '../includes/config.php';

/**
 * Bank Transfer Configuration
 * Add your real bank account details here
 */
function getBankTransferConfig() {
    return [
        'enabled' => true,
        'accounts' => [
            [
                'bank_name' => 'Habib Bank Limited (HBL)',
                'account_title' => 'Your Company Name',
                'account_number' => '1234-5678901-23',
                'iban' => 'PK12HABL0000001234567890123',
                'branch' => 'Main Branch, Karachi',
                'swift_code' => 'HABBPKKA'
            ],
            [
                'bank_name' => 'United Bank Limited (UBL)',
                'account_title' => 'Your Company Name',
                'account_number' => '9876-5432109-87',
                'iban' => 'PK34UNIL0000009876543210987',
                'branch' => 'DHA Branch, Lahore',
                'swift_code' => 'UNILPKKA'
            ],
            [
                'bank_name' => 'Meezan Bank',
                'account_title' => 'Your Company Name',
                'account_number' => '5555-4444333-21',
                'iban' => 'PK78MEZN0000005555444433321',
                'branch' => 'Islamabad Branch',
                'swift_code' => 'MEZNPKKA'
            ]
        ],
        'instructions' => 'Please transfer the exact amount to one of the accounts above. Use your Order Number as the reference. Your order will be processed after payment confirmation (usually 1-2 business days).',
        'confirmation_required' => true,
        'auto_approve' => false
    ];
}

/**
 * Save bank transfer request
 */
function saveBankTransferRequest($orderId, $userId, $amount, $bankDetails = [], $slipData = null) {
    try {
        global $db;
        
        $db->query("
            INSERT INTO bank_transfers 
            (order_id, user_id, amount, bank_name, account_title, account_number, 
             iban, reference_number, slip_path, status, created_at)
            VALUES 
            (:order_id, :user_id, :amount, :bank_name, :account_title, :account_number,
             :iban, :reference_number, :slip_path, 'pending', NOW())
        ");
        
        $db->bind(':order_id', $orderId);
        $db->bind(':user_id', $userId);
        $db->bind(':amount', $amount);
        $db->bind(':bank_name', $bankDetails['bank_name'] ?? '');
        $db->bind(':account_title', $bankDetails['account_title'] ?? '');
        $db->bind(':account_number', $bankDetails['account_number'] ?? '');
        $db->bind(':iban', $bankDetails['iban'] ?? '');
        $db->bind(':reference_number', $bankDetails['reference'] ?? '');
        $db->bind(':slip_path', $slipData);
        
        return $db->execute();
        
    } catch (Exception $e) {
        error_log('Bank Transfer Save Error: ' . $e->getMessage());
        return false;
    }
}

/**
 * Upload bank transfer receipt/slip
 */
function uploadBankSlip($file) {
    try {
        // Validate file
        $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'application/pdf'];
        $maxSize = 5 * 1024 * 1024; // 5MB
        
        if (!in_array($file['type'], $allowedTypes)) {
            throw new Exception('Invalid file type. Only JPG, PNG, and PDF allowed.');
        }
        
        if ($file['size'] > $maxSize) {
            throw new Exception('File too large. Maximum 5MB allowed.');
        }
        
        // Create upload directory
        $uploadDir = __DIR__ . '/../uploads/bank_slips/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        // Generate unique filename
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = 'bank_slip_' . uniqid() . '_' . time() . '.' . $extension;
        $filepath = $uploadDir . $filename;
        
        // Move uploaded file
        if (!move_uploaded_file($file['tmp_name'], $filepath)) {
            throw new Exception('Failed to upload file.');
        }
        
        return 'uploads/bank_slips/' . $filename;
        
    } catch (Exception $e) {
        error_log('Bank Slip Upload Error: ' . $e->getMessage());
        return false;
    }
}

/**
 * Verify bank transfer (Admin function)
 */
function verifyBankTransfer($transferId, $status, $adminNotes = '') {
    try {
        global $db;
        
        $db->query("
            UPDATE bank_transfers 
            SET status = :status,
                admin_notes = :notes,
                verified_at = NOW(),
                verified_by = :admin_id
            WHERE id = :transfer_id
        ");
        
        $db->bind(':status', $status);
        $db->bind(':notes', $adminNotes);
        $db->bind(':admin_id', $_SESSION['user_id'] ?? 0);
        $db->bind(':transfer_id', $transferId);
        
        if ($db->execute()) {
            // Update order status if approved
            if ($status === 'approved') {
                $db->query("
                    UPDATE orders o
                    JOIN bank_transfers bt ON bt.order_id = o.order_number
                    SET o.payment_status = 'paid',
                        o.status = 'processing',
                        o.updated_at = NOW()
                    WHERE bt.id = :transfer_id
                ");
                $db->bind(':transfer_id', $transferId);
                $db->execute();
            }
            
            return true;
        }
        
        return false;
        
    } catch (Exception $e) {
        error_log('Bank Transfer Verify Error: ' . $e->getMessage());
        return false;
    }
}

/**
 * Get bank transfer details
 */
function getBankTransfer($transferId) {
    try {
        global $db;
        
        $db->query("
            SELECT bt.*, o.order_number, o.total_amount, o.status as order_status,
                   u.first_name, u.last_name, u.email
            FROM bank_transfers bt
            JOIN orders o ON bt.order_id = o.order_number
            JOIN users u ON bt.user_id = u.id
            WHERE bt.id = :transfer_id
        ");
        
        $db->bind(':transfer_id', $transferId);
        return $db->single();
        
    } catch (Exception $e) {
        error_log('Get Bank Transfer Error: ' . $e->getMessage());
        return false;
    }
}

/**
 * Get pending bank transfers (Admin function)
 */
function getPendingBankTransfers($limit = 50) {
    try {
        global $db;
        
        $db->query("
            SELECT bt.*, o.order_number, o.total_amount,
                   u.first_name, u.last_name, u.email
            FROM bank_transfers bt
            JOIN orders o ON bt.order_id = o.order_number
            JOIN users u ON bt.user_id = u.id
            WHERE bt.status = 'pending'
            ORDER BY bt.created_at DESC
            LIMIT :limit
        ");
        
        $db->bind(':limit', $limit);
        return $db->resultSet();
        
    } catch (Exception $e) {
        error_log('Get Pending Transfers Error: ' . $e->getMessage());
        return [];
    }
}
