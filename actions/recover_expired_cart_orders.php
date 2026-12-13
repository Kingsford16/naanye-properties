
<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/paystack.php';
require_once __DIR__ . '/../controllers/CartOrderController.php';

$orderController = new CartOrderController();

// Retrieve payment attempts older than 10 seconds.
$expiredPayments = $orderController->getExpiredPendingPayments(20);

foreach ($expiredPayments as $payment) {

    $reference = $payment['reference'];

    // Verify the transaction directly with Paystack.
    $response = paystack_verify_transaction($reference);

    if (
        !is_array($response) ||
        empty($response['status']) ||
        empty($response['data'])
    ) {
        error_log(
            'Could not verify expired cart payment: ' . $reference
        );

        continue;
    }

    $transactionStatus = strtolower(
        trim($response['data']['status'] ?? '')
    );

    // Handle successful transactions.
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
                'Expired cart payment amount/currency mismatch: ' .
                $reference
            );

            continue;
        }

        $channel = $response['data']['channel'] ?? null;

        $paid = $orderController->markPaymentPaid(
            $reference,
            $channel
        );

        if ($paid) {

            $cleared = $orderController->clearPurchasedCartItemsForCustomer(
                (int) $payment['order_id'],
                (int) $payment['customer_id'],
                get_ip()
            );

            if (!$cleared) {
                error_log(
                    'Could not clear cart for recovered order: ' .
                    $payment['order_id']
                );
            }

        } else {
            error_log(
                'Could not confirm expired cart payment: ' . $reference
            );
        }

        continue;
    }

    // Handle confirmed failed transactions.
    if ($transactionStatus === 'failed') {

        if (!$orderController->markPaymentFailed($reference)) {
            error_log(
                'Could not mark expired cart payment as failed: ' .
                $reference
            );
        }

        continue;
    }

    // Handle abandoned transactions as cancelled.
    if ($transactionStatus === 'abandoned') {

        if (!$orderController->markPaymentCancelled($reference)) {
            error_log(
                'Could not mark expired cart payment as cancelled: ' .
                $reference
            );
        }

        continue;
    }

    // Pending or unknown Paystack responses remain processing.
    error_log(
        'Expired cart payment remains unresolved. Reference: ' .
        $reference .
        ', Paystack status: ' . $transactionStatus
    );
}
