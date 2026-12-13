
<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/paystack.php';
require_once __DIR__ . '/../controllers/CartOrderController.php';

$orderController = new CartOrderController();

// Find orders that have passed their 30-second expiry time
$expiredPayments = $orderController->getExpiredPendingPayments(20);

foreach ($expiredPayments as $payment) {

    $reference = $payment['reference'];

    // Ask Paystack for the actual transaction status
    $response = paystack_verify_transaction($reference);

    // Do not change inventory if Paystack cannot be reached
    if (
        empty($response['status']) ||
        empty($response['data'])
    ) {
        error_log(
            'Could not verify expired cart payment: ' . $reference
        );

        continue;
    }

    $transactionStatus = strtolower(
        $response['data']['status'] ?? ''
    );

    // Paystack confirms successful payment
    if ($transactionStatus === 'success') {

        $verifiedAmount = (int) ($response['data']['amount'] ?? 0);

        $expectedAmount = (int) round(
            (float) $payment['amount'] * 100
        );

        $verifiedCurrency = strtoupper(
            $response['data']['currency'] ?? ''
        );

        if (
            $verifiedAmount !== $expectedAmount ||
            $verifiedCurrency !== strtoupper($payment['currency'])
        ) {
            error_log(
                'Expired cart payment amount/currency mismatch: ' .
                $reference
            );

            continue;
        }

        $channel = $response['data']['channel'] ?? null;

        if ($orderController->markPaymentPaid($reference, $channel)) {

            $orderController->clearPurchasedCartItemsForCustomer(
                (int) $payment['order_id'],
                (int) $payment['customer_id'],
                get_ip()
            );

        } else {

            error_log(
                'Could not confirm expired cart payment: ' . $reference
            );
        }

        continue;
    }

    // Release inventory only when Paystack confirms failure
    if (
        $transactionStatus === 'failed' ||
        $transactionStatus === 'abandoned'
    ) {

        if (!$orderController->markPaymentFailed($reference)) {
            error_log(
                'Could not release expired cart order: ' . $reference
            );
        }

        continue;
    }

    // If Paystack still reports pending, leave the reservation untouched.
}
