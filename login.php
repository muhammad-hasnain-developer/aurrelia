<?php
/**
 * LUXEHOME - Login Page
 */
ob_start();
require_once 'includes/config.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect('account.php');
}

$pageTitle = 'Login';
$currentPage = 'login';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email']);
    $password = $_POST['password'];
    $remember = isset($_POST['remember']);
    
    if (empty($email) || empty($password)) {
        $error = 'Please enter both email and password.';
    } else {
        $db->query("SELECT * FROM users WHERE email = :email AND status = 'active'");
        $db->bind(':email', $email);
        $user = $db->single();
        
        if ($user && password_verify($password, $user['password'])) {
            // Set session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_first_name'] = $user['first_name'];
            $_SESSION['user_last_name'] = $user['last_name'];
            $_SESSION['user_role'] = $user['role'];
            
            // Update last login
            $db->query("UPDATE users SET last_login = NOW() WHERE id = :id");
            $db->bind(':id', $user['id']);
            $db->execute();
            
            // Handle remember me
            if ($remember) {
                $token = bin2hex(random_bytes(32));
                $db->query("UPDATE users SET remember_token = :token WHERE id = :id");
                $db->bind(':token', hash('sha256', $token));
                $db->bind(':id', $user['id']);
                $db->execute();
                
                setcookie('remember_token', $token, time() + 30 * 24 * 60 * 60, '/', '', false, true);
            }
            
            // Merge session cart with database cart
            if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
                foreach ($_SESSION['cart'] as $item) {
                    $db->query("SELECT id, quantity FROM cart WHERE user_id = :user_id AND product_id = :product_id");
                    $db->bind(':user_id', $user['id']);
                    $db->bind(':product_id', $item['product_id']);
                    $existing = $db->single();
                    
                    if ($existing) {
                        $newQty = $existing['quantity'] + $item['quantity'];
                        $db->query("UPDATE cart SET quantity = :quantity WHERE id = :id");
                        $db->bind(':quantity', $newQty);
                        $db->bind(':id', $existing['id']);
                        $db->execute();
                    } else {
                        $db->query("INSERT INTO cart (user_id, product_id, quantity) VALUES (:user_id, :product_id, :quantity)");
                        $db->bind(':user_id', $user['id']);
                        $db->bind(':product_id', $item['product_id']);
                        $db->bind(':quantity', $item['quantity']);
                        $db->execute();
                    }
                }
                unset($_SESSION['cart']);
            }
            
            logActivity('user_login', 'User logged in successfully');
            
            $redirect = isset($_SESSION['redirect_after_login']) ? $_SESSION['redirect_after_login'] : ($user['role'] === 'admin' ? 'admin/index.php' : 'account.php');
            unset($_SESSION['redirect_after_login']);
            redirect($redirect);
        } else {
            $error = 'Invalid email or password.';
        }
    }
}

include 'includes/header.php';
?>

<!-- Breadcrumb -->
<section class="breadcrumb-section">
    <div class="container">
        <div class="breadcrumb">
            <a href="index.php">Home</a>
            <span class="breadcrumb-separator"><i class="fas fa-chevron-right"></i></span>
            <span class="breadcrumb-current">Login</span>
        </div>
        <h1 class="page-title">Login</h1>
    </div>
</section>

<!-- Login Section -->
<section class="section">
    <div class="container">
        <div class="auth-wrapper">
            <div class="auth-form">
                <h2>Welcome Back</h2>
                <p>Sign in to access your account, orders, and wishlist.</p>
                
                <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="form-group">
                        <label>Email Address *</label>
                        <input type="email" name="email" required autofocus>
                    </div>
                    
                    <div class="form-group">
                        <label>Password *</label>
                        <input type="password" name="password" required>
                    </div>
                    
                    <div class="form-group form-options">
                        <label class="checkbox-label">
                            <input type="checkbox" name="remember">
                            <span>Remember me</span>
                        </label>
                        <a href="forgot-password.php" class="forgot-link">Forgot password?</a>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-block">Sign In</button>
                </form>
                
                <p class="auth-footer">
                    Don't have an account? <a href="register.php">Create one</a>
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

.form-options {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.checkbox-label {
    display: flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
}

.checkbox-label input {
    width: auto;
}

.checkbox-label span {
    font-size: 13px;
    text-transform: none;
    letter-spacing: normal;
    font-weight: 400;
}

.forgot-link {
    font-size: 13px;
    color: var(--color-gold);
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
