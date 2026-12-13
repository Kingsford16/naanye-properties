
<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/paystack.php';
require_once __DIR__ . '/../controllers/CartOrderController.php';

// Get the Paystack payment reference
$reference = trim($_GET['reference'] ?? '');

if (empty($reference)) {
    $_SESSION['error'] = 'Payment reference was not received.';
    redirect_to(BASE_URL . '/views/cart.php');
    exit;
}

// Create order controller
$orderController = new CartOrderController();

// Find the payment in our database
$payment = $orderController->getPaymentByReference($reference);

if (!$payment) {
    $_SESSION['error'] = 'Payment record could not be found.';
    redirect_to(BASE_URL . '/views/cart.php');
    exit;
}

// Make sure the logged-in customer owns this order
if (
    !is_logged_in() ||
    (int) $_SESSION['customer_id'] !== (int) $payment['customer_id']
) {
    $_SESSION['error'] = 'You are not authorized to access this order.';
    redirect_to(BASE_URL . '/views/login.php');
    exit;
}

// Verify transaction directly with Paystack
$response = paystack_verify_transaction($reference);

// Check whether Paystack responded successfully
if (
    empty($response['status']) ||
    empty($response['data'])
) {
    $_SESSION['payment_notice'] =
        'We could not confirm your payment yet. Please check again shortly.';

    redirect_to(BASE_URL . '/views/cart.php');
    exit;
}

$transactionStatus = strtolower(
    $response['data']['status'] ?? ''
);

// Handle successful payment
if ($transactionStatus === 'success') {

    // Verify amount
    $verifiedAmount = (int) ($response['data']['amount'] ?? 0);

    $expectedAmount = (int) round(
        (float) $payment['amount'] * 100
    );

    // Verify currency
    $verifiedCurrency = strtoupper(
        $response['data']['currency'] ?? ''
    );

    if (
        $verifiedAmount !== $expectedAmount ||
        $verifiedCurrency !== strtoupper($payment['currency'])
    ) {
        error_log(
            'Cart payment amount/currency mismatch. Reference: ' .
            $reference
        );

        $_SESSION['payment_notice'] =
            'Your payment requires additional verification. Please contact support.';

        redirect_to(BASE_URL . '/views/cart.php');
        exit;
    }

    // Record successful payment and update inventory
    $channel = $response['data']['channel'] ?? null;

    $paid = $orderController->markPaymentPaid(
        $reference,
        $channel
    );

    if (!$paid) {
        $_SESSION['payment_notice'] =
            'Paystack received your payment, but we could not complete your order update. Please contact support.';

        redirect_to(BASE_URL . '/views/cart.php');
        exit;
    }

    // Remove purchased items from this customer's cart
    $cleared = $orderController->clearPurchasedCartItemsForCustomer(
        (int) $payment['order_id'],
        (int) $payment['customer_id'],
        get_ip()
    );

    if (!$cleared) {
        error_log(
            'Could not clear purchased cart items. Order ID: ' .
            $payment['order_id']
        );
    }

    $_SESSION['success'] =
        'Your payment was successful! Your order has been confirmed.';

    redirect_to(BASE_URL . '/views/cart.php');
    exit;
}

// Handle failed or abandoned payment
if (
    $transactionStatus === 'failed' ||
    $transactionStatus === 'abandoned'
) {

    $failed = $orderController->markPaymentFailed($reference);

    if ($failed) {
        $_SESSION['error'] =
            'Your payment was not completed. Your reserved inventory has been released.';
    } else {
        $_SESSION['payment_notice'] =
            'We could not update your order after the failed payment. Please contact support.';
    }

    redirect_to(BASE_URL . '/views/cart.php');
    exit;
}

// Handle pending or other transaction statuses
$_SESSION['payment_notice'] =
    'Your payment is still being processed. Please check again shortly.';

redirect_to(BASE_URL . '/views/cart.php');
exit;
