
<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/paystack.php';
require_once __DIR__ . '/../controllers/BookingController.php';

if (!is_logged_in()) {
    redirect_to(BASE_URL . '/views/login.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to(BASE_URL . '/views/my_bookings.php');
}

$customerId = (int)$_SESSION['customer_id'];
$bookingId = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);
$amount = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT);

if (!$bookingId || !$amount || $amount <= 0) {
    $_SESSION['error'] = 'Enter a valid payment amount.';
    redirect_to(BASE_URL . '/views/my_bookings.php');
}

$controller = new BookingController();

$booking = $controller->getBookingById($bookingId);
$summary = $controller->getBookingPaymentSummary($bookingId);

if (
    !$booking ||
    (int)$booking['customer_id'] !== $customerId ||
    !$summary ||
    $booking['booking_status'] !== 'confirmed'
) {
    $_SESSION['error'] = 'This booking is not eligible for an instalment payment.';
    redirect_to(BASE_URL . '/views/my_bookings.php');
}

$balance = (float)$summary['outstanding_balance'];

if ($balance <= 0) {
    $_SESSION['error'] = 'This booking has already been fully paid.';
    redirect_to(BASE_URL . '/views/my_bookings.php');
}

if ($amount > $balance) {
    $_SESSION['error'] = 'Your payment cannot exceed the outstanding balance.';
    redirect_to(BASE_URL . '/views/my_bookings.php');
}

$reference = 'NAA-' . bin2hex(random_bytes(12));

if (!$controller->savePayment($bookingId, $reference, $amount, 'GHS')) {
    $_SESSION['error'] = 'Unable to save your payment details.';
    redirect_to(BASE_URL . '/views/my_bookings.php');
}

$amountInPesewas = (int)round($amount * 100);

$siteUrl = 'http://169.239.251.102:442/~kingsford.amissah/ecommers_class/naanye';

$callbackUrl = $siteUrl . '/actions/payment_callback_action.php';
$cancelUrl = $siteUrl . '/actions/payment_cancel_action.php?reference=' . urlencode($reference);

$response = paystack_initialize_transaction(
    $_SESSION['customer_email'],
    $amountInPesewas,
    $reference,
    $callbackUrl,
    $cancelUrl
);

if (
    !empty($response['status']) &&
    !empty($response['data']['authorization_url'])
) {
    redirect_to($response['data']['authorization_url']);
}

$controller->markPaymentFailed($reference);

$_SESSION['error'] = 'Unable to start your instalment payment. Please try again.';
redirect_to(BASE_URL . '/views/my_bookings.php');
