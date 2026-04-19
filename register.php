<?php
/**
 * LUXEHOME - Register Page
 */
ob_start();
require_once 'includes/config.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect('account.php');
}

$pageTitle = 'Register';
$currentPage = 'register';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = sanitize($_POST['first_name']);
    $lastName = sanitize($_POST['last_name']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirm_password'];
    $agreeTerms = isset($_POST['agree_terms']);
    
    // Validation
    if (empty($firstName) || empty($lastName) || empty($email) || empty($password)) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } elseif (!$agreeTerms) {
        $error = 'You must agree to the terms and conditions.';
    } else {
        // Check if email exists
        $db->query("SELECT id FROM users WHERE email = :email");
        $db->bind(':email', $email);
        if ($db->single()) {
            $error = 'Email address already registered.';
        } else {
            // Create user
            $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
            
            $db->query("INSERT INTO users (first_name, last_name, email, phone, password, role, status, email_verified) 
                        VALUES (:first_name, :last_name, :email, :phone, :password, 'customer', 'active', 0)");
            $db->bind(':first_name', $firstName);
            $db->bind(':last_name', $lastName);
            $db->bind(':email', $email);
            $db->bind(':phone', $phone);
            $db->bind(':password', $hashedPassword);
            
            if ($db->execute()) {
                $userId = $db->lastInsertId();
                
                // Auto login
                $_SESSION['user_id'] = $userId;
                $_SESSION['user_email'] = $email;
                $_SESSION['user_first_name'] = $firstName;
                $_SESSION['user_last_name'] = $lastName;
                $_SESSION['user_role'] = 'customer';
                
                logActivity('user_register', 'New user registered');
                
                setFlashMessage('success', 'Welcome to LUXEHOME! Your account has been created successfully.');
                redirect('account.php');
            } else {
                $error = 'An error occurred. Please try again.';
            }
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
            <span class="breadcrumb-current">Register</span>
        </div>
        <h1 class="page-title">Create Account</h1>
    </div>
</section>

<!-- Register Section -->
<section class="section">
    <div class="container">
        <div class="auth-wrapper">
            <div class="auth-form">
                <h2>Join LUXEHOME</h2>
                <p>Create an account to enjoy exclusive benefits and faster checkout.</p>
                
                <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>First Name *</label>
                                <input type="text" name="first_name" required autofocus>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Last Name *</label>
                                <input type="text" name="last_name" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Email Address *</label>
                        <input type="email" name="email" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Phone Number</label>
                        <input type="tel" name="phone">
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Password *</label>
                                <input type="password" name="password" required minlength="6">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Confirm Password *</label>
                                <input type="password" name="confirm_password" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="agree_terms" required>
                            <span>I agree to the <a href="terms.php">Terms & Conditions</a> and <a href="privacy.php">Privacy Policy</a> *</span>
                        </label>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-block">Create Account</button>
                </form>
                
                <p class="auth-footer">
                    Already have an account? <a href="login.php">Sign in</a>
                </p>
            </div>
        </div>
    </div>
</section>

<style>
.auth-wrapper {
    max-width: 600px;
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

.checkbox-label {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    cursor: pointer;
}

.checkbox-label input {
    width: auto;
    margin-top: 3px;
}

.checkbox-label span {
    font-size: 13px;
    text-transform: none;
    letter-spacing: normal;
    font-weight: 400;
    line-height: 1.5;
}

.checkbox-label a {
    color: var(--color-gold);
    text-decoration: underline;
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
