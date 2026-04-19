<?php
/**
 * Stripe Payment Processing Page
 * Handles Stripe card payments
 */

require_once '../includes/config.php';
require_once '../includes/payment-functions.php';

if (!isLoggedIn()) {
    redirect('../login.php');
}

// Get parameters
$client_secret = isset($_GET['client_secret']) ? sanitize($_GET['client_secret']) : '';
$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;

if (empty($client_secret) || !$order_id) {
    redirect('../checkout.php');
}

// Get order details
$stmt = $pdo->prepare("
    SELECT o.*, u.email, u.first_name, u.last_name
    FROM orders o
    JOIN users u ON o.user_id = u.id
    WHERE o.id = ? AND o.user_id = ?
");
$stmt->execute([$order_id, $_SESSION['user_id']]);
$order = $stmt->fetch();

if (!$order) {
    redirect('../checkout.php');
}

// Get Stripe publishable key
$payment_method = getPaymentMethodByCode('stripe');
$publishable_key = $payment_method['config']['publishable_key'] ?? '';

if ($payment_method['test_mode']) {
    $publishable_key = $payment_method['config']['test_publishable_key'] ?? $publishable_key;
}

$pageTitle = 'Payment - Order #' . $order['order_number'];
include '../includes/header.php';
?>

<section class="section payment-section">
    <div class="container">
        <div class="payment-container">
            <div class="payment-header">
                <h1>Complete Your Payment</h1>
                <p>Order #<?php echo $order['order_number']; ?></p>
            </div>
            
            <div class="payment-box">
                <div class="payment-amount">
                    <span>Amount to Pay</span>
                    <h2><?php echo formatPrice($order['total']); ?></h2>
                </div>
                
                <form id="payment-form" class="payment-form">
                    <input type="hidden" id="client-secret" value="<?php echo htmlspecialchars($client_secret); ?>">
                    <input type="hidden" id="order-id" value="<?php echo $order_id; ?>">
                    
                    <div class="form-group">
                        <label>Card Information</label>
                        <div id="card-element" class="stripe-card-element">
                            <!-- Stripe Elements will create form elements here -->
                        </div>
                        <div id="card-errors" class="error-message" role="alert"></div>
                    </div>
                    
                    <button type="submit" id="submit-button" class="btn btn-primary btn-lg btn-block">
                        <span id="button-text">Pay Now</span>
                        <span id="spinner" style="display: none;">
                            <i class="fas fa-spinner fa-spin"></i> Processing...
                        </span>
                    </button>
                </form>
                
                <div class="payment-security">
                    <i class="fas fa-lock"></i>
                    <span>Secure payment powered by Stripe. Your card details are never stored.</span>
                </div>
            </div>
            
            <div class="payment-test-cards" style="display: <?php echo $payment_method['test_mode'] ? 'block' : 'none'; ?>">
                <h4>Test Cards (Test Mode)</h4>
                <div class="test-card">
                    <strong>Success:</strong> 4242 4242 4242 4242<br>
                    <small>Any future date, any 3-digit CVC</small>
                </div>
                <div class="test-card">
                    <strong>Decline:</strong> 4000 0000 0000 0002
                </div>
            </div>
        </div>
    </div>
</section>

<style>
.payment-section { padding: 60px 0; background: var(--color-gray-lightest); min-height: calc(100vh - 200px); }
.payment-container { max-width: 500px; margin: 0 auto; }
.payment-header { text-align: center; margin-bottom: 30px; }
.payment-header h1 { font-size: 24px; margin-bottom: 5px; }
.payment-header p { color: var(--color-gray); }

.payment-box { background: var(--color-white); border-radius: 12px; padding: 40px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); }

.payment-amount { text-align: center; margin-bottom: 30px; padding-bottom: 30px; border-bottom: 1px solid var(--color-gray-lighter); }
.payment-amount span { display: block; font-size: 14px; color: var(--color-gray); margin-bottom: 5px; }
.payment-amount h2 { font-size: 36px; color: var(--color-black); }

.stripe-card-element { 
    padding: 15px; 
    border: 1px solid var(--color-gray-lighter); 
    border-radius: 8px;
    background: var(--color-white);
}
.stripe-card-element.StripeElement--focus { 
    border-color: var(--color-gold); 
    box-shadow: 0 0 0 3px rgba(212,175,55,0.1);
}

.payment-security { 
    display: flex; 
    align-items: center; 
    gap: 10px; 
    margin-top: 20px; 
    padding: 15px; 
    background: var(--color-gray-lightest); 
    border-radius: 8px; 
    font-size: 12px; 
    color: var(--color-gray);
}
.payment-security i { color: #28a745; font-size: 16px; }

.payment-test-cards { margin-top: 30px; padding: 20px; background: #fff3cd; border-radius: 8px; }
.payment-test-cards h4 { margin-bottom: 15px; color: #856404; }
.test-card { margin-bottom: 10px; padding: 10px; background: #fff; border-radius: 4px; font-family: monospace; }

.error-message { color: #dc3545; font-size: 14px; margin-top: 8px; }

#submit-button:disabled { opacity: 0.7; cursor: not-allowed; }
</style>

<script src="https://js.stripe.com/v3/"></script>
<script>
var stripe = Stripe('<?php echo $publishable_key; ?>');
var elements = stripe.elements();

// Create card Element
var style = {
    base: {
        fontSize: '16px',
        color: '#32325d',
        '::placeholder': {
            color: '#aab7c4'
        }
    },
    invalid: {
        color: '#fa755a',
        iconColor: '#fa755a'
    }
};

var card = elements.create('card', { style: style });
card.mount('#card-element');

// Handle validation errors
card.on('change', function(event) {
    var displayError = document.getElementById('card-errors');
    if (event.error) {
        displayError.textContent = event.error.message;
    } else {
        displayError.textContent = '';
    }
});

// Handle form submission
var form = document.getElementById('payment-form');
var submitButton = document.getElementById('submit-button');

form.addEventListener('submit', function(event) {
    event.preventDefault();
    
    // Disable submit button
    submitButton.disabled = true;
    document.getElementById('button-text').style.display = 'none';
    document.getElementById('spinner').style.display = 'inline';
    
    var clientSecret = document.getElementById('client-secret').value;
    var orderId = document.getElementById('order-id').value;
    
    stripe.confirmCardPayment(clientSecret, {
        payment_method: {
            card: card,
            billing_details: {
                name: '<?php echo $order['first_name'] . ' ' . $order['last_name']; ?>',
                email: '<?php echo $order['email']; ?>'
            }
        }
    }).then(function(result) {
        if (result.error) {
            // Show error
            var errorElement = document.getElementById('card-errors');
            errorElement.textContent = result.error.message;
            
            // Re-enable button
            submitButton.disabled = false;
            document.getElementById('button-text').style.display = 'inline';
            document.getElementById('spinner').style.display = 'none';
        } else {
            // Payment successful
            if (result.paymentIntent.status === 'succeeded') {
                // Redirect to success page
                window.location.href = 'payment-success.php?payment_intent=' + result.paymentIntent.id + '&order_id=' + orderId;
            }
        }
    });
});
</script>

<?php include '../includes/footer.php'; ?>
