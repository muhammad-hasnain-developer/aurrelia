<?php
/**
 * JazzCash Payment Integration
 * 
 * JazzCash Mobile Account (MA) and Over the Counter (OTC) payments
 * Documentation: https://developer.jazzcash.com.pk
 */

require_once '../includes/config.php';
require_once '../includes/payment-config.php';

class JazzCashPayment {
    private $merchantId;
    private $password;
    private $integritySalt;
    private $baseUrl;
    private $returnUrl;
    private $isSandbox;
    
    public function __construct($config = null) {
        if ($config) {
            $this->merchantId = $config['merchant_id'] ?? '';
            $this->password = $config['password'] ?? '';
            $this->integritySalt = $config['integrity_salt'] ?? '';
            $this->isSandbox = $config['sandbox'] ?? true;
        }
        
        $this->baseUrl = $this->isSandbox 
            ? 'https://sandbox.jazzcash.com.pk/ApplicationAPI/API/2.0/Purchase/DoMWalletTransaction'
            : 'https://merchant.jazzcash.com.pk/ApplicationAPI/API/2.0/Purchase/DoMWalletTransaction';
            
        $this->returnUrl = BASE_URL . '/api/jazzcash-callback.php';
    }
    
    /**
     * Create JazzCash payment request
     */
    public function createPayment($orderId, $amount, $mobileNumber, $email = '', $description = '') {
        try {
            $txnRefNo = 'T' . date('YmdHis') . rand(1000, 9999);
            $txnDateTime = date('YmdHis');
            $expiryDateTime = date('YmdHis', strtotime('+30 minutes'));
            
            // Calculate secure hash
            $secureHash = $this->calculateSecureHash([
                'pp_Amount' => $this->formatAmount($amount),
                'pp_BillReference' => $orderId,
                'pp_Description' => $description,
                'pp_Language' => 'EN',
                'pp_MerchantID' => $this->merchantId,
                'pp_MobileNumber' => $mobileNumber,
                'pp_Password' => $this->password,
                'pp_ReturnURL' => $this->returnUrl,
                'pp_TxnCurrency' => 'PKR',
                'pp_TxnDateTime' => $txnDateTime,
                'pp_TxnExpiryDateTime' => $expiryDateTime,
                'pp_TxnRefNo' => $txnRefNo,
                'pp_TxnType' => 'MWALLET',
                'pp_Version' => '2.0',
                'ppmpf_1' => $email,
                'ppmpf_2' => $orderId,
                'ppmpf_3' => '',
                'ppmpf_4' => '',
                'ppmpf_5' => ''
            ]);
            
            $postData = [
                'pp_Version' => '2.0',
                'pp_TxnType' => 'MWALLET',
                'pp_Language' => 'EN',
                'pp_MerchantID' => $this->merchantId,
                'pp_SubMerchantID' => '',
                'pp_Password' => $this->password,
                'pp_TxnRefNo' => $txnRefNo,
                'pp_MobileNumber' => $mobileNumber,
                'pp_NIC' => '',
                'pp_TxnCurrency' => 'PKR',
                'pp_TxnAmount' => $this->formatAmount($amount),
                'pp_TxnDateTime' => $txnDateTime,
                'pp_TxnExpiryDateTime' => $expiryDateTime,
                'pp_BillReference' => $orderId,
                'pp_Description' => substr($description, 0, 255),
                'pp_ReturnURL' => $this->returnUrl,
                'pp_SecureHash' => $secureHash,
                'ppmpf_1' => $email,
                'ppmpf_2' => $orderId,
                'ppmpf_3' => '',
                'ppmpf_4' => '',
                'ppmpf_5' => ''
            ];
            
            // Make API request
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $this->baseUrl);
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            if ($httpCode !== 200) {
                throw new Exception('JazzCash API error: HTTP ' . $httpCode);
            }
            
            $result = json_decode($response, true);
            
            if (!$result) {
                throw new Exception('Invalid JazzCash response');
            }
            
            // Log the transaction
            $this->logTransaction($orderId, $txnRefNo, $amount, $result);
            
            return [
                'success' => true,
                'txn_ref_no' => $txnRefNo,
                'response' => $result,
                'redirect_url' => $result['pp_RedirectURL'] ?? null
            ];
            
        } catch (Exception $e) {
            error_log('JazzCash Payment Error: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Verify payment callback
     */
    public function verifyCallback($postData) {
        try {
            if (empty($postData['pp_ResponseCode'])) {
                throw new Exception('Invalid callback data');
            }
            
            $responseCode = $postData['pp_ResponseCode'];
            $responseMessage = $postData['pp_ResponseMessage'] ?? '';
            $txnRefNo = $postData['pp_TxnRefNo'] ?? '';
            
            // Response code 000 means success
            $isSuccess = ($responseCode === '000');
            
            // Update transaction status
            $this->updateTransactionStatus($txnRefNo, $responseCode, $responseMessage);
            
            return [
                'success' => $isSuccess,
                'txn_ref_no' => $txnRefNo,
                'response_code' => $responseCode,
                'response_message' => $responseMessage,
                'amount' => $postData['pp_Amount'] ?? 0,
                'auth_code' => $postData['pp_AuthCode'] ?? ''
            ];
            
        } catch (Exception $e) {
            error_log('JazzCash Callback Error: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Calculate secure hash
     */
    private function calculateSecureHash($params) {
        ksort($params);
        
        $sortedString = $this->integritySalt;
        foreach ($params as $key => $value) {
            if (!empty($value)) {
                $sortedString .= '&' . $value;
            }
        }
        
        return hash_hmac('sha256', $sortedString, $this->integritySalt);
    }
    
    /**
     * Format amount for JazzCash (multiply by 100, no decimals)
     */
    private function formatAmount($amount) {
        return number_format($amount * 100, 0, '', '');
    }
    
    /**
     * Log transaction to database
     */
    private function logTransaction($orderId, $txnRefNo, $amount, $response) {
        try {
            global $db;
            
            $db->query("
                INSERT INTO jazzcash_transactions 
                (order_id, txn_ref_no, amount, status, response_data, created_at)
                VALUES 
                (:order_id, :txn_ref_no, :amount, 'pending', :response_data, NOW())
            ");
            
            $db->bind(':order_id', $orderId);
            $db->bind(':txn_ref_no', $txnRefNo);
            $db->bind(':amount', $amount);
            $db->bind(':response_data', json_encode($response));
            $db->execute();
            
        } catch (Exception $e) {
            error_log('JazzCash Log Error: ' . $e->getMessage());
        }
    }
    
    /**
     * Update transaction status
     */
    private function updateTransactionStatus($txnRefNo, $responseCode, $responseMessage) {
        try {
            global $db;
            
            $status = ($responseCode === '000') ? 'completed' : 'failed';
            
            $db->query("
                UPDATE jazzcash_transactions 
                SET status = :status, 
                    response_code = :response_code, 
                    response_message = :response_message,
                    updated_at = NOW()
                WHERE txn_ref_no = :txn_ref_no
            ");
            
            $db->bind(':status', $status);
            $db->bind(':response_code', $responseCode);
            $db->bind(':response_message', $responseMessage);
            $db->bind(':txn_ref_no', $txnRefNo);
            $db->execute();
            
        } catch (Exception $e) {
            error_log('JazzCash Update Error: ' . $e->getMessage());
        }
    }
}
