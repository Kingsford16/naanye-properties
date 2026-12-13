
<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/paystack.php';
require_once __DIR__ . '/../controllers/CartOrderController.php';

// Paystack may return either reference or trxref.
$reference = trim(
    $_GET['reference'] ?? $_GET['trxref'] ?? ''
);

if ($reference === '') {
    $_SESSION['error'] = 'Payment reference was not received.';
    redirect_to(BASE_URL . '/views/my_bookings.php');
}

$orderController = new CartOrderController();

// Find the payment using its unique reference.
$payment = $orderController->getPaymentByReference($reference);

if (!$payment) {
    error_log(
        'Cart callback: Payment not found. Reference: ' . $reference
    );

    $_SESSION['error'] = 'Payment record could not be found.';
    redirect_to(BASE_URL . '/views/my_bookings.php');
}

// Verify directly with Paystack.
$response = paystack_verify_transaction($reference);

if (
    !is_array($response) ||
    empty($response['status']) ||
    empty($response['data'])
) {
    error_log(
        'Cart callback verification error for ' . $reference .
        ': ' . ($response['message'] ?? 'Invalid Paystack response')
    );

    $_SESSION['payment_notice'] =
        'Payment verification is temporarily unavailable. Please check again shortly.';

    redirect_to(BASE_URL . '/views/my_bookings.php');
}

$transactionStatus = strtolower(
    trim($response['data']['status'] ?? '')
);

// Handle successful payment.
if ($transactionStatus === 'success') {

    $verifiedAmount = (int) ($response['data']['amount'] ?? 0);

    $expectedAmount = (int) round(
        (float) $payment['amount'] * 100
    );

    $verifiedCurrency = strtoupper(
        trim($response['data']['currency'] ?? '')
    );

    $expectedCurrency = strtoupper(
        trim($payment['currency'])
    );

    if (
        $verifiedAmount !== $expectedAmount ||
        $verifiedCurrency !== $expectedCurrency
    ) {
        error_log(
            'Cart callback mismatch. Reference: ' . $reference .
            ', Expected amount: ' . $expectedAmount .
            ', Verified amount: ' . $verifiedAmount .
            ', Expected currency: ' . $expectedCurrency .
            ', Verified currency: ' . $verifiedCurrency
        );

        $_SESSION['payment_notice'] =
            'Your payment needs verification. Please contact support.';

        redirect_to(BASE_URL . '/views/my_bookings.php');
    }

    // Update the database only after Paystack confirms payment.
    $channel = $response['data']['channel'] ?? null;

    $paid = $orderController->markPaymentPaid(
        $reference,
        $channel
    );

    if (!$paid) {
        error_log(
            'Cart callback: Database payment update failed. Reference: ' .
            $reference
        );

        $_SESSION['payment_notice'] =
            'Paystack confirmed your payment, but your order needs an update. Please contact support.';

        redirect_to(BASE_URL . '/views/my_bookings.php');
    }

    // Clear purchased cart items.
    $cleared = $orderController->clearPurchasedCartItemsForCustomer(
        (int) $payment['order_id'],
        (int) $payment['customer_id'],
        get_ip()
    );

    if (!$cleared) {
        error_log(
            'Cart callback: Could not clear cart for order ' .
            $payment['order_id']
        );
    }

    $_SESSION['success'] =
        'Payment successful! Your order balance has been updated.';

    if (!is_logged_in()) {
        redirect_to(BASE_URL . '/views/login.php');
    }

    redirect_to(BASE_URL . '/views/my_bookings.php');
}

// Handle confirmed failed transactions.
if ($transactionStatus === 'failed') {

    $updated = $orderController->markPaymentFailed($reference);

    if ($updated) {
        $_SESSION['error'] =
            'Payment failed. You can try again.';
    } else {
        $_SESSION['payment_notice'] =
            'We could not update this payment. Please contact support.';
    }

    redirect_to(BASE_URL . '/views/my_bookings.php');
}

// Handle abandoned transactions separately.
if ($transactionStatus === 'abandoned') {

    $updated = $orderController->markPaymentCancelled($reference);

    if ($updated) {
        $_SESSION['error'] =
            'Payment was cancelled. You can try again.';
    } else {
        $_SESSION['payment_notice'] =
            'We could not update this payment. Please contact support.';
    }

    redirect_to(BASE_URL . '/views/my_bookings.php');
}

// Unknown or unresolved Paystack status.
// Do not change payment or order status.
error_log(
    'Cart callback: Unresolved Paystack status for ' .
    $reference . ': ' . $transactionStatus
);

$_SESSION['payment_notice'] =
    'Your payment is still being verified. Please check again shortly.';

redirect_to(BASE_URL . '/views/my_bookings.php');
