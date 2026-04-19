<?php
/**
 * LUXEHOME - Newsletter Unsubscribe
 */
require_once 'includes/config.php';

$pageTitle = 'Unsubscribe from Newsletter';
$message = '';
$success = false;

$email = isset($_GET['email']) ? sanitize($_GET['email']) : '';
$token = isset($_GET['token']) ? sanitize($_GET['token']) : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim(sanitize($_POST['email'] ?? '')));
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Please enter a valid email address.';
    } else {
        // Check if subscriber exists and is active
        $db->query("SELECT id, is_active, name FROM newsletter_subscribers WHERE email = :email");
        $db->bind(':email', $email);
        $subscriber = $db->single();
        
        if (!$subscriber) {
            $message = 'This email is not subscribed to our newsletter.';
        } elseif ($subscriber['is_active'] == 0) {
            $message = 'This email is already unsubscribed.';
        } else {
            // Unsubscribe
            $db->query("UPDATE newsletter_subscribers SET is_active = 0, unsubscribed_at = NOW() WHERE email = :email");
            $db->bind(':email', $email);
            
            if ($db->execute()) {
                $success = true;
                $message = 'You have been successfully unsubscribed from our newsletter. We\'re sorry to see you go!';
            } else {
                $message = 'An error occurred. Please try again.';
            }
        }
    }
} elseif ($email) {
    // Direct unsubscribe via URL
    $db->query("SELECT id, is_active FROM newsletter_subscribers WHERE email = :email");
    $db->bind(':email', $email);
    $subscriber = $db->single();
    
    if ($subscriber && $subscriber['is_active'] == 1) {
        $db->query("UPDATE newsletter_subscribers SET is_active = 0, unsubscribed_at = NOW() WHERE email = :email");
        $db->bind(':email', $email);
        $db->execute();
        $success = true;
        $message = 'You have been successfully unsubscribed from our newsletter.';
    }
}

include 'includes/header.php';
?>

<section class="unsubscribe-section" style="padding: 80px 0; min-height: 60vh; display: flex; align-items: center;">
    <div class="container" style="max-width: 600px; margin: 0 auto;">
        <div style="background: #fff; padding: 40px; border-radius: 12px; box-shadow: 0 10px 40px rgba(0,0,0,0.1); text-align: center;">
            <div style="width: 80px; height: 80px; background: <?php echo $success ? '#10b981' : '#dc3545'; ?>; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 25px;">
                <i class="fas fa-<?php echo $success ? 'check' : 'envelope'; ?>" style="font-size: 32px; color: #fff;"></i>
            </div>
            
            <h1 style="font-size: 28px; margin-bottom: 15px; color: #1a1a1a;">Newsletter Unsubscribe</h1>
            
            <?php if ($message): ?>
                <div style="padding: 15px 20px; border-radius: 8px; margin-bottom: 25px; background: <?php echo $success ? '#d4edda' : '#f8d7da'; ?>; color: <?php echo $success ? '#155724' : '#721c24'; ?>;">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>
            
            <?php if (!$success): ?>
                <form method="POST" style="text-align: left;">
                    <div style="margin-bottom: 20px;">
                        <label style="display: block; font-size: 14px; font-weight: 600; margin-bottom: 8px; color: #333;">Email Address</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required 
                               style="width: 100%; padding: 15px; border: 1px solid #ddd; border-radius: 8px; font-size: 16px;">
                    </div>
                    <button type="submit" style="width: 100%; padding: 15px; background: #dc3545; color: #fff; border: none; border-radius: 8px; font-size: 16px; font-weight: 600; cursor: pointer; transition: all 0.3s;">
                        <i class="fas fa-sign-out-alt"></i> Unsubscribe
                    </button>
                </form>
            <?php else: ?>
                <p style="color: #666; margin-bottom: 25px;">Changed your mind?</p>
                <a href="<?php echo SITE_URL; ?>" class="btn btn-primary" style="display: inline-block; padding: 12px 30px; background: #C9A962; color: #fff; text-decoration: none; border-radius: 8px;">
                    <i class="fas fa-home"></i> Back to Home
                </a>
            <?php endif; ?>
            
            <p style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #eee; font-size: 13px; color: #999;">
                Having trouble? Contact us at <a href="mailto:support@luxehome.com">support@luxehome.com</a>
            </p>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
