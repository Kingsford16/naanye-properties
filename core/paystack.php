
<?php

require_once __DIR__ . '/paystack_cred.php';

// Initialise a Paystack payment
function paystack_initialize_transaction(
    $email,
    $amount,
    $reference,
    $callback_url,
    $cancel_url
) {

    $url = 'https://api.paystack.co/transaction/initialize';

    $data = [
        'email' => $email,
        'amount' => $amount,
        'reference' => $reference,
        'currency' => 'GHS',
        'callback_url' => $callback_url,
        'channels' => ['card', 'mobile_money'],

        // Redirect the customer here when checkout is cancelled
        'metadata' => [
            'cancel_action' => $cancel_url
        ]
    ];

    $ch = curl_init($url);

    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . PAYSTACK_SECRET_KEY,
        'Content-Type: application/json'
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);

    $response = curl_exec($ch);
    $error = curl_error($ch);

    curl_close($ch);

    if ($response === false) {
        return [
            'status' => false,
            'message' => $error
        ];
    }

    return json_decode($response, true);
}


// Verify a Paystack payment
function paystack_verify_transaction($reference) {

    $url = 'https://api.paystack.co/transaction/verify/' . urlencode($reference);

    $ch = curl_init($url);

    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . PAYSTACK_SECRET_KEY
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);

    $response = curl_exec($ch);
    $error = curl_error($ch);

    curl_close($ch);

    if ($response === false) {
        return [
            'status' => false,
            'message' => $error
        ];
    }

    return json_decode($response, true);
}
