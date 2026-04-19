<?php
/**
 * LUXEHOME - FAQ Page
 */
require_once 'includes/config.php';

$pageTitle = 'Frequently Asked Questions';
$currentPage = 'faq';

// FAQ Data
$faqs = [
    [
        'question' => 'What payment methods do you accept?',
        'answer' => 'We accept multiple payment methods including Cash on Delivery (COD), Bank Transfer, Credit/Debit Cards via Stripe, and PayPal. You can choose your preferred payment method at checkout.'
    ],
    [
        'question' => 'How long does delivery take?',
        'answer' => 'Delivery times vary based on your location. Typically, orders within major cities are delivered within 3-5 business days, while orders to other locations may take 5-7 business days. You will receive a tracking number once your order is shipped.'
    ],
    [
        'question' => 'What is your return policy?',
        'answer' => 'We offer a 7-day return policy for unused items in their original packaging. If you are not satisfied with your purchase, you can request a return or exchange within 7 days of delivery. Please visit our Returns & Exchanges page for more details.'
    ],
    [
        'question' => 'Do you offer custom furniture?',
        'answer' => 'Yes! We offer custom furniture services. You can contact us with your specific requirements including dimensions, materials, colors, and design preferences. Our team will work with you to create the perfect piece for your space.'
    ],
    [
        'question' => 'Is assembly required for furniture?',
        'answer' => 'Some of our furniture items require minimal assembly. Each product page specifies whether assembly is needed. We provide detailed assembly instructions, and for large items, we offer assembly services at an additional cost.'
    ],
    [
        'question' => 'Do you deliver to all cities in Pakistan?',
        'answer' => 'Yes, we deliver nationwide across Pakistan. Delivery charges may vary based on your location and the size of your order. You can check shipping costs at checkout before placing your order.'
    ],
    [
        'question' => 'How do I track my order?',
        'answer' => 'Once your order is shipped, you will receive an email or SMS with your tracking number. You can use this number to track your order status on our website or through the courier\'s tracking system.'
    ],
    [
        'question' => 'What is your warranty policy?',
        'answer' => 'We offer a 1-year warranty on all furniture products against manufacturing defects. This covers structural issues but does not cover normal wear and tear, accidental damage, or damage caused by improper use or care.'
    ]
];

include 'includes/header.php';
?>

<!-- Breadcrumb -->
<section class="breadcrumb-section">
    <div class="container">
        <div class="breadcrumb">
            <a href="index.php">Home</a>
            <span class="breadcrumb-separator"><i class="fas fa-chevron-right"></i></span>
            <span class="breadcrumb-current">FAQ</span>
        </div>
        <h1 class="page-title">Frequently Asked Questions</h1>
    </div>
</section>

<!-- FAQ Section -->
<section class="section">
    <div class="container">
        <div class="faq-container">
            <?php foreach ($faqs as $index => $faq): ?>
            <div class="faq-item">
                <button class="faq-question" data-faq="<?php echo $index; ?>">
                    <span><?php echo $faq['question']; ?></span>
                    <i class="fas fa-chevron-down"></i>
                </button>
                <div class="faq-answer" id="faq-<?php echo $index; ?>">
                    <p><?php echo $faq['answer']; ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <div class="faq-contact">
            <h3>Still have questions?</h3>
            <p>Can't find the answer you're looking for? Please contact our customer support team.</p>
            <a href="contact.php" class="btn btn-primary">Contact Us</a>
        </div>
    </div>
</section>

<script>
document.querySelectorAll('.faq-question').forEach(button => {
    button.addEventListener('click', () => {
        const faqId = button.dataset.faq;
        const answer = document.getElementById('faq-' + faqId);
        const icon = button.querySelector('i');
        
        // Close all other answers
        document.querySelectorAll('.faq-answer').forEach(item => {
            if (item !== answer) {
                item.classList.remove('active');
            }
        });
        document.querySelectorAll('.faq-question i').forEach(i => {
            if (i !== icon) {
                i.classList.remove('fa-chevron-up');
                i.classList.add('fa-chevron-down');
            }
        });
        
        // Toggle current answer
        answer.classList.toggle('active');
        if (answer.classList.contains('active')) {
            icon.classList.remove('fa-chevron-down');
            icon.classList.add('fa-chevron-up');
        } else {
            icon.classList.remove('fa-chevron-up');
            icon.classList.add('fa-chevron-down');
        }
    });
});
</script>

<style>
.faq-container { max-width: 800px; margin: 0 auto; }
.faq-item { border-bottom: 1px solid #eee; margin-bottom: 0; }
.faq-question { width: 100%; padding: 20px 0; background: none; border: none; text-align: left; font-size: 18px; font-weight: 600; cursor: pointer; display: flex; justify-content: space-between; align-items: center; color: #333; }
.faq-question:hover { color: #d4af37; }
.faq-answer { max-height: 0; overflow: hidden; transition: max-height 0.3s ease; }
.faq-answer.active { max-height: 500px; padding-bottom: 20px; }
.faq-answer p { color: #666; line-height: 1.6; }
.faq-contact { text-align: center; margin-top: 60px; padding: 40px; background: #f9f9f9; border-radius: 10px; }
.faq-contact h3 { margin-bottom: 15px; }
.faq-contact p { margin-bottom: 20px; color: #666; }
</style>

<?php include 'includes/footer.php'; ?>
