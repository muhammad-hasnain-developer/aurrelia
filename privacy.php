<?php
/**
 * LUXEHOME - Privacy Policy Page
 */
require_once 'includes/config.php';

$pageTitle = 'Privacy Policy';
$currentPage = 'privacy';

include 'includes/header.php';
?>

<!-- Breadcrumb -->
<section class="breadcrumb-section">
    <div class="container">
        <div class="breadcrumb">
            <a href="index.php">Home</a>
            <span class="breadcrumb-separator"><i class="fas fa-chevron-right"></i></span>
            <span class="breadcrumb-current">Privacy Policy</span>
        </div>
        <h1 class="page-title">Privacy Policy</h1>
    </div>
</section>

<!-- Privacy Section -->
<section class="section">
    <div class="container">
        <div class="legal-content">
            <p class="last-updated"><strong>Last Updated:</strong> <?php echo date('F j, Y'); ?></p>
            
            <div class="privacy-intro">
                <p>At LUXEHOME, we are committed to protecting your privacy. This Privacy Policy explains how we collect, use, disclose, and safeguard your information when you visit our website or make a purchase.</p>
            </div>
            
            <div class="legal-section">
                <h2>1. Information We Collect</h2>
                <h3>Personal Information</h3>
                <p>We may collect personal information that you voluntarily provide, including:</p>
                <ul>
                    <li>Name, email address, phone number</li>
                    <li>Shipping and billing addresses</li>
                    <li>Payment information (processed securely through our payment partners)</li>
                    <li>Account login credentials</li>
                    <li>Order history and preferences</li>
                </ul>
                
                <h3>Automatically Collected Information</h3>
                <p>When you visit our website, we automatically collect:</p>
                <ul>
                    <li>IP address and browser information</li>
                    <li>Device information and operating system</li>
                    <li>Pages visited and time spent on site</li>
                    <li>Referring website addresses</li>
                    <li>Cookies and similar tracking technologies</li>
                </ul>
            </div>
            
            <div class="legal-section">
                <h2>2. How We Use Your Information</h2>
                <p>We use the information we collect to:</p>
                <ul>
                    <li>Process and fulfill your orders</li>
                    <li>Communicate with you about orders and inquiries</li>
                    <li>Send promotional emails and marketing materials (with your consent)</li>
                    <li>Improve our website and customer experience</li>
                    <li>Prevent fraud and ensure security</li>
                    <li>Comply with legal obligations</li>
                </ul>
            </div>
            
            <div class="legal-section">
                <h2>3. How We Protect Your Information</h2>
                <p>We implement appropriate security measures to protect your personal information:</p>
                <ul>
                    <li>SSL encryption for all data transmission</li>
                    <li>Secure payment processing through PCI-compliant partners</li>
                    <li>Regular security assessments and updates</li>
                    <li>Restricted access to personal information (employees only)</li>
                    <li>No storage of complete credit card details on our servers</li>
                </ul>
            </div>
            
            <div class="legal-section">
                <h2>4. Information Sharing</h2>
                <p>We do not sell your personal information. We may share information with:</p>
                <ul>
                    <li><strong>Service Providers:</strong> Shipping companies, payment processors, and IT support</li>
                    <li><strong>Legal Requirements:</strong> When required by law or to protect our rights</li>
                    <li><strong>Business Transfers:</strong> In case of merger, acquisition, or sale of assets</li>
                </ul>
            </div>
            
            <div class="legal-section">
                <h2>5. Cookies and Tracking</h2>
                <p>We use cookies and similar technologies to:</p>
                <ul>
                    <li>Remember your preferences and shopping cart</li>
                    <li>Understand how you use our website</li>
                    <li>Personalize content and recommendations</li>
                    <li>Analyze website performance</li>
                </ul>
                <p>You can modify your browser settings to disable cookies, but this may affect website functionality.</p>
            </div>
            
            <div class="legal-section">
                <h2>6. Your Rights</h2>
                <p>You have the right to:</p>
                <ul>
                    <li>Access your personal information</li>
                    <li>Correct inaccurate information</li>
                    <li>Request deletion of your data</li>
                    <li>Opt-out of marketing communications</li>
                    <li>Withdraw consent for data processing</li>
                    <li>Request data portability</li>
                </ul>
                <p>To exercise these rights, please contact us using the information below.</p>
            </div>
            
            <div class="legal-section">
                <h2>7. Data Retention</h2>
                <p>We retain your personal information only as long as necessary for:</p>
                <ul>
                    <li>Providing our services and fulfilling orders</li>
                    <li>Legal compliance and tax requirements</li>
                    <li>Resolving disputes and enforcing agreements</li>
                    <li>Marketing purposes (if you have consented)</li>
                </ul>
            </div>
            
            <div class="legal-section">
                <h2>8. Children's Privacy</h2>
                <p>Our website is not intended for children under 13 years of age. We do not knowingly collect personal information from children. If you believe we have collected information from a child, please contact us immediately.</p>
            </div>
            
            <div class="legal-section">
                <h2>9. Third-Party Links</h2>
                <p>Our website may contain links to third-party websites. We are not responsible for the privacy practices of these external sites. Please review their privacy policies before providing any information.</p>
            </div>
            
            <div class="legal-section">
                <h2>10. Changes to This Policy</h2>
                <p>We may update this Privacy Policy periodically. Changes will be posted on this page with an updated revision date. We encourage you to review this policy regularly.</p>
            </div>
            
            <div class="legal-section">
                <h2>11. Contact Us</h2>
                <p>If you have questions or concerns about this Privacy Policy or our data practices, please contact us:</p>
                <div class="contact-card">
                    <ul class="contact-info">
                        <li><i class="fas fa-envelope"></i> Email: privacy@luxehome.pk</li>
                        <li><i class="fas fa-phone"></i> Phone: +92 300 1234567</li>
                        <li><i class="fas fa-map-marker-alt"></i> Address: Main Street, Karachi, Pakistan</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
.legal-content { max-width: 900px; margin: 0 auto; }
.last-updated { color: #666; font-style: italic; margin-bottom: 30px; }
.privacy-intro { background: #f9f9f9; padding: 25px; border-radius: 10px; margin-bottom: 30px; }
.privacy-intro p { margin: 0; color: #555; line-height: 1.7; }
.legal-section { margin-bottom: 40px; }
.legal-section h2 { color: #1a1a1a; font-size: 24px; margin-bottom: 15px; }
.legal-section h3 { color: #333; font-size: 18px; margin: 20px 0 10px; }
.legal-section p { color: #555; line-height: 1.7; margin-bottom: 15px; }
.legal-section ul { margin: 15px 0; padding-left: 25px; }
.legal-section li { color: #555; line-height: 1.7; margin-bottom: 8px; }
.contact-card { background: #f9f9f9; padding: 20px; border-radius: 8px; margin-top: 15px; }
.contact-info { list-style: none; padding: 0; margin: 0; }
.contact-info li { padding: 8px 0; }
.contact-info i { width: 25px; color: #d4af37; }
</style>

<?php include 'includes/footer.php'; ?>
