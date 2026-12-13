
<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/paystack.php';
require_once __DIR__ . '/../controllers/CartController.php';
require_once __DIR__ . '/../controllers/CartOrderController.php';

if (!is_logged_in()) {
    $_SESSION['error'] = 'Please log in before making payment.';
    redirect_to(BASE_URL . '/views/login.php');
}

$customerId = (int) $_SESSION['customer_id'];
$email = trim($_SESSION['customer_email'] ?? '');

if (
    $customerId <= 0 ||
    !filter_var($email, FILTER_VALIDATE_EMAIL)
) {
    $_SESSION['error'] = 'Your customer account details could not be verified.';
    redirect_to(BASE_URL . '/views/cart.php');
}

$paymentPlan = strtolower(
    trim($_POST['payment_plan'] ?? 'full')
);

if (!in_array($paymentPlan, ['full', 'installment'], true)) {
    $_SESSION['error'] = 'Invalid payment option.';
    redirect_to(BASE_URL . '/views/cart_checkout.php');
}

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

try {
    $reference = 'NAA-CART-' . strtoupper(bin2hex(random_bytes(8)));
} catch (Throwable $e) {
    error_log('Cart reference error: ' . $e->getMessage());

    $_SESSION['error'] = 'Unable to start payment. Please try again.';
    redirect_to(BASE_URL . '/views/cart.php');
}

$orderController = new CartOrderController();

$order = $orderController->createOrderFromCart(
    $customerId,
    $ip,
    $reference,
    $paymentPlan
);

if (!$order || empty($order['status'])) {
    $_SESSION['error'] = $order['message']
        ?? 'Unable to create your order.';

    redirect_to(BASE_URL . '/views/cart.php');
}

$amountInPesewas = (int) round(
    (float) $order['payment_amount'] * 100
);

$callbackUrl = BASE_URL . '/actions/cart_payment_callback.php';
$cancelUrl = BASE_URL . '/views/cart.php';

$response = paystack_initialize_transaction(
    $email,
    $amountInPesewas,
    $reference,
    $callbackUrl,
    $cancelUrl
);

if (
    empty($response['status']) ||
    empty($response['data']['authorization_url'])
) {
    $orderController->markPaymentFailed($reference);

    error_log(
        'Cart Paystack initialization failed: ' .
        ($response['message'] ?? 'Unknown error')
    );

    $_SESSION['error'] =
        'We could not connect to Paystack. Please try again.';

    redirect_to(BASE_URL . '/views/cart.php');
}

$_SESSION['cart_payment_reference'] = $reference;

redirect_to($response['data']['authorization_url']);
