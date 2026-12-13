
<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/paystack.php';
require_once __DIR__ . '/../controllers/CartOrderController.php';

if (!is_logged_in()) {
    $_SESSION['error'] = 'Please log in to make an instalment payment.';
    redirect_to(BASE_URL . '/views/login.php');
}

$customerId = (int) $_SESSION['customer_id'];
$email = trim($_SESSION['customer_email'] ?? '');

if (
    $customerId <= 0 ||
    !filter_var($email, FILTER_VALIDATE_EMAIL)
) {
    $_SESSION['error'] = 'Your customer account details could not be verified.';
    redirect_to(BASE_URL . '/views/my_bookings.php');
}

$orderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
$amount = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT);

if (!$orderId || $amount === false || $amount === null || $amount <= 0) {
    $_SESSION['error'] = 'Enter a valid order and payment amount.';
    redirect_to(BASE_URL . '/views/my_bookings.php');
}

$orderController = new CartOrderController();

/*
 * Check existing pending payments before creating another instalment.
 */
$existingPayments = $orderController->getOrderPayments($orderId);

foreach ($existingPayments as $existingPayment) {

    if ($existingPayment['payment_status'] !== 'pending') {
        continue;
    }

    $oldReference = $existingPayment['reference'];

    // Verify the previous attempt directly with Paystack.
    $verification = paystack_verify_transaction($oldReference);

    if (
        !is_array($verification) ||
        empty($verification['status']) ||
        empty($verification['data'])
    ) {
        $_SESSION['payment_notice'] =
            'Your previous payment is still awaiting confirmation. Please try again shortly.';

        redirect_to(BASE_URL . '/views/my_bookings.php');
    }

    $oldStatus = strtolower(
        $verification['data']['status'] ?? ''
    );

    // Previous payment succeeded.
    if ($oldStatus === 'success') {

        $verifiedAmount = (int) ($verification['data']['amount'] ?? 0);

        $expectedAmount = (int) round(
            (float) $existingPayment['amount'] * 100
        );

        $verifiedCurrency = strtoupper(
            $verification['data']['currency'] ?? ''
        );

        if (
            $verifiedAmount !== $expectedAmount ||
            $verifiedCurrency !== strtoupper($existingPayment['currency'])
        ) {
            error_log(
                'Previous instalment verification mismatch: ' . $oldReference
            );

            $_SESSION['payment_notice'] =
                'Your previous payment needs verification. Please contact support.';

            redirect_to(BASE_URL . '/views/my_bookings.php');
        }

        $updated = $orderController->markPaymentPaid(
            $oldReference,
            $verification['data']['channel'] ?? null
        );

        if (!$updated) {
            $_SESSION['payment_notice'] =
                'Paystack confirmed your previous payment, but your order could not be updated. Please contact support.';

            redirect_to(BASE_URL . '/views/my_bookings.php');
        }

        $_SESSION['success'] =
            'Your previous instalment payment was successful and has now been confirmed.';

        redirect_to(BASE_URL . '/views/my_bookings.php');
    }

    // Previous payment failed or was abandoned.
    if (
        $oldStatus === 'failed' ||
        $oldStatus === 'abandoned'
    ) {
        $updated = $orderController->markPaymentFailed($oldReference);

        if (!$updated) {
            $_SESSION['payment_notice'] =
                'We could not update your previous payment. Please contact support.';

            redirect_to(BASE_URL . '/views/my_bookings.php');
        }

        // Continue below and allow a fresh instalment attempt.
        continue;
    }

    // Payment is still processing or has an unknown status.
    $_SESSION['payment_notice'] =
        'Your previous payment is still being processed. Please wait before trying again.';

    redirect_to(BASE_URL . '/views/my_bookings.php');
}

/*
 * Create a new instalment payment.
 */
try {
    $reference = 'NAA-INST-' . strtoupper(bin2hex(random_bytes(8)));
} catch (Throwable $e) {
    error_log('Instalment reference error: ' . $e->getMessage());

    $_SESSION['error'] = 'Unable to start your payment. Please try again.';
    redirect_to(BASE_URL . '/views/my_bookings.php');
}

$result = $orderController->createInstalmentPayment(
    $orderId,
    $customerId,
    $amount,
    $reference
);

if (!$result || empty($result['status'])) {
    $_SESSION['error'] = $result['message']
        ?? 'Unable to create your instalment payment.';

    redirect_to(BASE_URL . '/views/my_bookings.php');
}

$amountInPesewas = (int) round(
    (float) $result['amount'] * 100
);

$callbackUrl = BASE_URL . '/actions/cart_payment_callback.php';
$cancelUrl = BASE_URL . '/views/my_bookings.php';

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
        'Instalment Paystack initialization failed: ' .
        ($response['message'] ?? 'Unknown error')
    );

    $_SESSION['error'] =
        'We could not connect to Paystack. Please try again.';

    redirect_to(BASE_URL . '/views/my_bookings.php');
}

redirect_to($response['data']['authorization_url']);
