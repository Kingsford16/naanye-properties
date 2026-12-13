
<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/paystack.php';
require_once __DIR__ . '/../controllers/BookingController.php';

$reference = trim($_GET['reference'] ?? '');

if (empty($reference)) {
    redirect_to(BASE_URL . '/index.php');
}

$bookingController = new BookingController();

// Retrieve the payment from our database
$payment = $bookingController->getPaymentByReference($reference);

if (!$payment) {
    redirect_to(BASE_URL . '/index.php');
}

// Verify the transaction with Paystack
$response = paystack_verify_transaction($reference);

if (
    empty($response['status']) ||
    empty($response['data'])
) {
    $_SESSION['payment_notice'] =
        'We could not confirm the payment status. Please check again shortly.';

    redirect_to(BASE_URL . '/views/payment_pending.php');
}

$status = strtolower($response['data']['status'] ?? '');

// If payment actually succeeded, confirm it instead of cancelling
if ($status === 'success') {

    $verifiedAmount = (int)($response['data']['amount'] ?? 0);
    $expectedAmount = (int)round((float)$payment['amount'] * 100);
    $verifiedCurrency = $response['data']['currency'] ?? '';

    if (
        $verifiedAmount !== $expectedAmount ||
        $verifiedCurrency !== $payment['currency']
    ) {
        $_SESSION['payment_notice'] =
            'Your payment requires verification. Please contact support.';

        redirect_to(BASE_URL . '/views/payment_pending.php');
    }

    $channel = $response['data']['channel'] ?? null;

    if ($bookingController->markPaymentPaid($reference, $channel)) {
        redirect_to(BASE_URL . '/views/payment_success.php');
    }

    redirect_to(BASE_URL . '/views/payment_failed.php');
}

// Cancel only when Paystack confirms the payment was unsuccessful
if (
    $status === 'failed' ||
    $status === 'abandoned'
) {
    $bookingController->markPaymentFailed($reference);

    redirect_to(BASE_URL . '/views/payment_failed.php');
}

// Keep the property on hold if payment is still processing
$_SESSION['payment_notice'] =
    'Your payment is still being processed. The property remains temporarily on hold.';

redirect_to(BASE_URL . '/views/payment_pending.php');
