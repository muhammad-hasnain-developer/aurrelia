<?php
/**
 * LUXEHOME - AJAX Newsletter Handler
 */
require_once '../includes/config.php';

header('Content-Type: application/json');

$action = isset($_POST['action']) ? $_POST['action'] : 'subscribe';
$email = isset($_POST['email']) ? strtolower(trim(sanitize($_POST['email']))) : '';
$name = isset($_POST['name']) ? sanitize($_POST['name']) : '';

// Validate email format
if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode([
        'success' => false,
        'message' => 'Please enter a valid email address.'
    ]);
    exit;
}

// Additional email validation - check for disposable emails
$disposableDomains = ['tempmail.com', '10minutemail.com', 'guerrillamail.com', 'mailinator.com'];
$emailDomain = substr(strrchr($email, '@'), 1);
if (in_array($emailDomain, $disposableDomains)) {
    echo json_encode([
        'success' => false,
        'message' => 'Please use a valid email address. Disposable emails are not allowed.'
    ]);
    exit;
}

// Rate limiting - prevent spam
$ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$db->query("SELECT COUNT(*) as count FROM newsletter_subscribers WHERE ip_address = :ip AND subscribed_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)");
$db->bind(':ip', $ipAddress);
$recentSubmissions = $db->single()['count'] ?? 0;

if ($recentSubmissions >= 5) {
    echo json_encode([
        'success' => false,
        'message' => 'Too many subscription attempts. Please try again later.'
    ]);
    exit;
}

if ($action === 'unsubscribe') {
    // Handle unsubscribe
    $db->query("UPDATE newsletter_subscribers SET is_active = 0, unsubscribed_at = NOW() WHERE email = :email");
    $db->bind(':email', $email);
    
    if ($db->execute() && $db->rowCount() > 0) {
        echo json_encode([
            'success' => true,
            'message' => 'You have been successfully unsubscribed from our newsletter.'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Email not found in our subscriber list.'
        ]);
    }
    exit;
}

// Handle subscribe
$db->query("SELECT id, is_active FROM newsletter_subscribers WHERE email = :email");
$db->bind(':email', $email);
$existing = $db->single();

if ($existing) {
    if ($existing['is_active'] == 0) {
        // Reactivate subscription
        $db->query("UPDATE newsletter_subscribers SET is_active = 1, name = :name, subscribed_at = NOW(), unsubscribed_at = NULL WHERE email = :email");
        $db->bind(':email', $email);
        $db->bind(':name', $name);
        $db->execute();
        
        echo json_encode([
            'success' => true,
            'message' => 'Welcome back! Your subscription has been reactivated.'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'You are already subscribed to our newsletter.'
        ]);
    }
    exit;
}

// Add new subscriber with name and IP
$db->query("INSERT INTO newsletter_subscribers (email, name, subscribed_at, ip_address) VALUES (:email, :name, NOW(), :ip)");
$db->bind(':email', $email);
$db->bind(':name', $name);
$db->bind(':ip', $ipAddress);

if ($db->execute()) {
    // Send welcome email if function exists
    if (function_exists('sendNewsletterWelcomeEmail')) {
        sendNewsletterWelcomeEmail($email, $name);
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Thank you for subscribing! Check your inbox for confirmation.',
        'subscriber_id' => $db->lastInsertId()
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred. Please try again.'
    ]);
}
