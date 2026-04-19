<?php
/**
 * LUXEHOME - Contact Us Page
 */
ob_start(); // Prevent output before headers
require_once 'includes/config.php';

$pageTitle = 'Contact Us';
$currentPage = 'contact';

$success = false;
$error = '';

// Check for success message from session
if (isset($_SESSION['success_message'])) {
    $success = true;
    unset($_SESSION['success_message']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $name = sanitize($_POST['name']);
    $email = sanitize($_POST['email']);
    $subject = sanitize($_POST['subject']);
    $message = sanitize($_POST['message']);
    
    if (empty($name) || empty($email) || empty($subject) || empty($message)) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $phone = sanitize($_POST['phone'] ?? '');
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        
        try {
            // Ensure contact_messages table exists
            $db->query("CREATE TABLE IF NOT EXISTS contact_messages (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(100) NOT NULL,
                email VARCHAR(255) NOT NULL,
                phone VARCHAR(20) NULL,
                subject VARCHAR(255) NOT NULL,
                message TEXT NOT NULL,
                ip_address VARCHAR(45) NULL,
                status ENUM('new', 'read', 'replied', 'closed') DEFAULT 'new',
                is_read TINYINT(1) DEFAULT 0,
                admin_reply TEXT NULL,
                replied_at DATETIME NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_email (email),
                INDEX idx_status (status),
                INDEX idx_created (created_at)
            )");
            $db->execute();
            
            // Save to database using positional parameters
            $db->query("INSERT INTO contact_messages (name, email, phone, subject, message, ip_address) 
                        VALUES (?, ?, ?, ?, ?, ?)");
            $db->bind(1, $name);
            $db->bind(2, $email);
            $db->bind(3, $phone);
            $db->bind(4, $subject);
            $db->bind(5, $message);
            $db->bind(6, $ipAddress);
            
            $result = $db->execute();
            
            if ($result) {
                // Set success message in session FIRST (before any output)
                $_SESSION['success_message'] = 'Thank you for your message! We will get back to you within 24-48 hours.';
                
                // Send email notification to admin (async - don't wait)
                $to = SITE_EMAIL;
                $emailSubject = "New Contact Message: $subject";
                $emailBody = "Name: $name\nEmail: $email\nPhone: $phone\n\nMessage:\n$message\n\n---\nSent from: " . SITE_URL . "/contact.php";
                
                // Use a non-blocking approach for email
                if (function_exists('fastcgi_finish_request')) {
                    // For PHP-FPM - send response and continue processing
                    header('Location: ' . SITE_URL . '/contact.php?sent=1');
                    session_write_close();
                    fastcgi_finish_request();
                    @mail($to, $emailSubject, $emailBody, "From: $email");
                    exit;
                } else {
                    // Standard approach - redirect immediately
                    header('Location: ' . SITE_URL . '/contact.php?sent=1');
                    exit;
                }
            } else {
                $error = 'Failed to save message. Please try again later.';
            }
        } catch (Exception $e) {
            $error = 'Database error: ' . $e->getMessage();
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
            <span class="breadcrumb-current">Contact Us</span>
        </div>
        <h1 class="page-title">Get In Touch</h1>
    </div>
</section>

<!-- Contact Section -->
<section class="section">
    <div class="container">
        <div class="row">
            <!-- Contact Info -->
            <div class="col-lg-4">
                <div class="contact-info">
                    <div class="info-item">
                        <i class="fas fa-map-marker-alt"></i>
                        <div>
                            <h4>Visit Us</h4>
                            <p>123 Luxury Avenue<br>New York, NY 10001<br>United States</p>
                        </div>
                    </div>
                    <div class="info-item">
                        <i class="fas fa-phone-alt"></i>
                        <div>
                            <h4>Call Us</h4>
                            <p>+1 (234) 567-8900<br>Mon-Fri: 9am - 6pm EST</p>
                        </div>
                    </div>
                    <div class="info-item">
                        <i class="fas fa-envelope"></i>
                        <div>
                            <h4>Email Us</h4>
                            <p>support@luxehome.com<br>hello@luxehome.com</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Contact Form -->
            <div class="col-lg-8">
                <div class="contact-form-wrapper">
                    <h2>Send Us a Message</h2>
                    <p>Have a question or feedback? We'd love to hear from you.</p>
                    
                    <?php if ($success): ?>
                    <div class="alert alert-success">
                        Thank you for your message! We'll get back to you within 24-48 hours.
                    </div>
                    <?php elseif ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" class="contact-form">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Your Name *</label>
                                    <input type="text" name="name" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Email Address *</label>
                                    <input type="email" name="email" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Phone Number</label>
                                    <input type="tel" name="phone" placeholder="Optional">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Subject *</label>
                                    <input type="text" name="subject" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Your Message *</label>
                            <textarea name="message" rows="6" required></textarea>
                        </div>
                        
                        <button type="submit" name="send_message" class="btn btn-primary">Send Message</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Map Section -->
<section class="section section-bg">
    <div class="container">
        <div class="map-wrapper">
            <iframe 
                src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3024.2219901290355!2d-74.00369368400567!3d40.71312937933021!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x89c25a316f4a7e2b%3A0x6a2e3e5c6d7e8f9a!2sNew%20York%2C%20NY%2010001!5e0!3m2!1sen!2sus!4v1700000000000!5m2!1sen!2sus" 
                width="100%" 
                height="400" 
                style="border:0;" 
                allowfullscreen="" 
                loading="lazy">
            </iframe>
        </div>
    </div>
</section>

<style>
.contact-info {
    background: var(--color-off-white);
    padding: 40px;
    height: 100%;
}

.info-item {
    display: flex;
    gap: 20px;
    margin-bottom: 35px;
}

.info-item:last-child {
    margin-bottom: 0;
}

.info-item i {
    width: 50px;
    height: 50px;
    background: var(--color-white);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    color: var(--color-gold);
    flex-shrink: 0;
}

.info-item h4 {
    font-size: 1rem;
    margin-bottom: 8px;
}

.info-item p {
    font-size: 13px;
    color: var(--color-gray);
    line-height: 1.6;
    margin: 0;
}

.contact-form-wrapper {
    background: var(--color-white);
    border: 1px solid var(--color-gray-lighter);
    padding: 40px;
}

.contact-form-wrapper h2 {
    font-size: 1.5rem;
    margin-bottom: 10px;
}

.contact-form-wrapper > p {
    color: var(--color-gray);
    margin-bottom: 30px;
}

.contact-form .form-group {
    margin-bottom: 20px;
}

.contact-form label {
    display: block;
    font-size: 13px;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 8px;
}

.map-wrapper {
    border: 1px solid var(--color-gray-lighter);
    overflow: hidden;
}

@media (max-width: 992px) {
    .contact-info {
        margin-bottom: 30px;
    }
}

@media (max-width: 576px) {
    .contact-info {
        padding: 25px;
    }
    
    .contact-form-wrapper {
        padding: 25px;
    }
}
</style>

<?php include 'includes/footer.php'; ?>