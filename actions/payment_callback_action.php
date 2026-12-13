
<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/paystack.php';
require_once __DIR__ . '/../controllers/BookingController.php';

$reference = trim($_GET['reference'] ?? '');

if (empty($reference)) {
    redirect_to(BASE_URL . '/views/payment_failed.php');
}

$bookingController = new BookingController();

// Retrieve the payment saved in our database
$payment = $bookingController->getPaymentByReference($reference);

if (!$payment) {
    redirect_to(BASE_URL . '/views/payment_failed.php');
}

// Verify the transaction directly with Paystack
$response = paystack_verify_transaction($reference);

// If Paystack cannot verify the transaction, do not release the property
if (
    empty($response['status']) ||
    empty($response['data'])
) {
    $_SESSION['payment_notice'] =
        'We could not confirm your payment yet. Please check again shortly.';

    redirect_to(BASE_URL . '/views/payment_pending.php');
}

$transactionStatus = strtolower(
    $response['data']['status'] ?? ''
);

// Handle successful payment
if ($transactionStatus === 'success') {

    // Confirm the amount and currency
    $verifiedAmount = (int)($response['data']['amount'] ?? 0);
    $expectedAmount = (int)round((float)$payment['amount'] * 100);
    $verifiedCurrency = $response['data']['currency'] ?? '';

    if (
        $verifiedAmount !== $expectedAmount ||
        $verifiedCurrency !== $payment['currency']
    ) {
        $bookingController->markPaymentFailed($reference);
        redirect_to(BASE_URL . '/views/payment_failed.php');
    }

    // Confirm the payment in our database
    $channel = $response['data']['channel'] ?? null;

    if ($bookingController->markPaymentPaid($reference, $channel)) {
        redirect_to(BASE_URL . '/views/payment_success.php');
    }

    redirect_to(BASE_URL . '/views/payment_failed.php');
}

// Handle payments Paystack has definitively marked as unsuccessful
if (
    $transactionStatus === 'failed' ||
    $transactionStatus === 'abandoned'
) {
    $bookingController->markPaymentFailed($reference);

    redirect_to(BASE_URL . '/views/payment_failed.php');
}

// Do not cancel a booking while payment is still processing
$_SESSION['payment_notice'] =
    'Your payment is still being processed. Your property is temporarily on hold. Please check again shortly.';

redirect_to(BASE_URL . '/views/payment_pending.php');
