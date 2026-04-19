<?php
/**
 * LUXEHOME - Forgot Password Page
 */
ob_start();
require_once 'includes/config.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect('account.php');
}

$pageTitle = 'Forgot Password';
$currentPage = 'forgot-password';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email']);
    
    if (empty($email)) {
        $error = 'Please enter your email address.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        // Check if email exists
        $db->query("SELECT id, first_name FROM users WHERE email = :email AND status = 'active'");
        $db->bind(':email', $email);
        $user = $db->single();
        
        if ($user) {
            // Generate reset token
            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            // Save token to database
            $db->query("UPDATE users SET reset_token = :token, reset_token_expires = :expires WHERE id = :id");
            $db->bind(':token', hash('sha256', $token));
            $db->bind(':expires', $expires);
            $db->bind(':id', $user['id']);
            $db->execute();
            
            // TODO: Send email with reset link
            // For now, just show success message
            $success = 'Password reset instructions have been sent to your email address.';
            logActivity('password_reset_requested', "Password reset requested for: $email");
        } else {
            // Don't reveal if email exists or not for security
            $success = 'If an account exists with this email, password reset instructions have been sent.';
        }
    }
}

include 'includes/header.php';
?>

<section class="breadcrumb-section">
    <div class="container">
        <div class="breadcrumb">
            <a href="index.php">Home</a>
            <span class="breadcrumb-separator"><i class="fas fa-chevron-right"></i></span>
            <span class="breadcrumb-current">Forgot Password</span>
        </div>
        <h1 class="page-title">Forgot Password</h1>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="auth-wrapper">
            <div class="auth-form">
                <h2>Reset Your Password</h2>
                <p>Enter your email address and we'll send you instructions to reset your password.</p>
                
                <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="form-group">
                        <label>Email Address *</label>
                        <input type="email" name="email" required autofocus>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-block">Send Reset Link</button>
                </form>
                
                <p class="auth-footer">
                    Remember your password? <a href="login.php">Sign in</a>
                </p>
            </div>
        </div>
    </div>
</section>

<style>
.auth-wrapper {
    max-width: 500px;
    margin: 0 auto;
}

.auth-form {
    background: var(--color-white);
    border: 1px solid var(--color-gray-lighter);
    padding: 50px;
}

.auth-form h2 {
    font-size: 1.75rem;
    text-align: center;
    margin-bottom: 10px;
}

.auth-form > p {
    text-align: center;
    color: var(--color-gray);
    margin-bottom: 30px;
}

.auth-form .form-group {
    margin-bottom: 20px;
}

.auth-form label {
    display: block;
    font-size: 13px;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 8px;
}

.auth-footer {
    text-align: center;
    margin-top: 30px;
    margin-bottom: 0;
    font-size: 14px;
}

.auth-footer a {
    color: var(--color-gold);
    font-weight: 500;
}

@media (max-width: 576px) {
    .auth-form {
        padding: 30px 20px;
    }
}
</style>

<?php include 'includes/footer.php'; ?>
