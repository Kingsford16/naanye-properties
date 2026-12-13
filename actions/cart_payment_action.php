
<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/paystack.php';
require_once __DIR__ . '/../controllers/CartController.php';
require_once __DIR__ . '/../controllers/CartOrderController.php';

// Customer must be logged in
if (!is_logged_in()) {
    $_SESSION['error'] = 'Please log in before making payment.';
    redirect_to(BASE_URL . '/views/login.php');
}

// Confirm customer details are available
$customerId = (int) $_SESSION['customer_id'];
$email = trim($_SESSION['customer_email'] ?? '');

if ($customerId <= 0 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['error'] = 'Your customer account details could not be verified.';
    redirect_to(BASE_URL . '/views/cart.php');
}

// Validate the cart again before creating an order
$ip = get_ip();

$cartController = new CartController();
$validation = $cartController->validateCartForCheckout($ip);

if (
    !$validation ||
    empty($validation['status']) ||
    empty($validation['items'])
) {
    $_SESSION['error'] = $validation['message']
        ?? 'Your cart could not be validated.';

    redirect_to(BASE_URL . '/views/cart.php');
}

$totalAmount = (float) $validation['total'];

if ($totalAmount <= 0) {
    $_SESSION['error'] = 'Invalid payment amount.';
    redirect_to(BASE_URL . '/views/cart.php');
}

// Generate a unique payment reference
try {
    $reference = 'NAA-CART-' . strtoupper(bin2hex(random_bytes(8)));
} catch (Throwable $e) {
    error_log('Payment reference generation failed: ' . $e->getMessage());

    $_SESSION['error'] = 'Unable to start payment. Please try again.';
    redirect_to(BASE_URL . '/views/cart.php');
}

// Create order and temporarily reserve inventory
$orderController = new CartOrderController();

$order = $orderController->createOrderFromCart(
    $customerId,
    $ip,
    $reference
);

if (!$order || empty($order['status'])) {
    $_SESSION['error'] = $order['message']
        ?? 'Unable to create your order. Please try again.';

    redirect_to(BASE_URL . '/views/cart.php');
}

// Convert Ghana cedis to pesewas for Paystack
$amountInPesewas = (int) round($order['total'] * 100);

// Paystack callback and cancellation destinations
$callbackUrl = BASE_URL . '/actions/cart_payment_callback.php';

$cancelUrl = BASE_URL . '/views/cart.php';

// Initialize Paystack transaction
$response = paystack_initialize_transaction(
    $email,
    $amountInPesewas,
    $reference,
    $callbackUrl,
    $cancelUrl
);

// Check whether Paystack initialization succeeded
if (
    empty($response['status']) ||
    empty($response['data']['authorization_url'])
) {
    // Release reserved inventory because payment did not start
    $orderController->markPaymentFailed($reference);

    error_log(
        'Cart Paystack initialization failed: ' .
        ($response['message'] ?? 'Unknown error')
    );

    $_SESSION['error'] =
        'We could not connect to Paystack. Please try again.';

    redirect_to(BASE_URL . '/views/cart.php');
}

// Save reference for the customer's payment session
$_SESSION['cart_payment_reference'] = $reference;

// Redirect customer to Paystack
redirect_to($response['data']['authorization_url']);
