
<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/paystack.php';
require_once __DIR__ . '/../controllers/PropertyController.php';
require_once __DIR__ . '/../controllers/BookingController.php';

if (!is_logged_in()) {
    $_SESSION['error'] = 'Please log in to book a property.';
    redirect_to(BASE_URL . '/views/login.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to(BASE_URL . '/index.php');
}

$customerId = (int)$_SESSION['customer_id'];
$customerEmail = $_SESSION['customer_email'];

$propertyId = filter_input(INPUT_POST, 'property_id', FILTER_VALIDATE_INT);
$bookingId = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);

if (!$propertyId) {
    $_SESSION['error'] = 'Invalid property selected.';
    redirect_to(BASE_URL . '/index.php');
}

$propertyController = new PropertyController();
$bookingController = new BookingController();

$property = $propertyController->getPropertyById($propertyId);

if (!$property) {
    $_SESSION['error'] = 'Property not found.';
    redirect_to(BASE_URL . '/index.php');
}

if ($bookingId) {
    $booking = $bookingController->getBookingById($bookingId);

    if (
        !$booking ||
        (int)$booking['customer_id'] !== $customerId ||
        (int)$booking['property_id'] !== (int)$propertyId ||
        $booking['booking_status'] !== 'pending'
    ) {
        $_SESSION['error'] = 'This booking cannot be used.';
        redirect_to(BASE_URL . '/views/single_property.php?id=' . $propertyId);
    }

    $amountToPay = (float)$booking['deposit_amount'];

} else {
    $totalPrice = (float)$property['property_price'];
    $amountToPay = (float)$property['deposit_amount'];

    if ($totalPrice <= 0 || $amountToPay <= 0 || $amountToPay > $totalPrice) {
        $_SESSION['error'] = 'The property price or deposit is invalid.';
        redirect_to(BASE_URL . '/views/single_property.php?id=' . $propertyId);
    }

    $bookingId = $bookingController->createBooking(
        $customerId,
        $propertyId,
        $totalPrice,
        $amountToPay
    );

    if (!$bookingId) {
        $_SESSION['error'] = 'Unable to create your booking.';
        redirect_to(BASE_URL . '/views/single_property.php?id=' . $propertyId);
    }
}

$reference = 'NAA-' . bin2hex(random_bytes(12));

if (!$bookingController->savePayment($bookingId, $reference, $amountToPay, 'GHS')) {
    $_SESSION['error'] = 'Unable to save payment details.';
    redirect_to(BASE_URL . '/views/single_property.php?id=' . $propertyId);
}

$amountInPesewas = (int)round($amountToPay * 100);

$siteUrl = 'http://169.239.251.102:442/~kingsford.amissah/ecommers_class/naanye';

$callbackUrl = $siteUrl . '/actions/payment_callback_action.php';
$cancelUrl = $siteUrl . '/actions/payment_cancel_action.php?reference=' . urlencode($reference);

$response = paystack_initialize_transaction(
    $customerEmail,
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

$bookingController->markPaymentFailed($reference);

$_SESSION['error'] = 'Unable to start payment. Please try again.';
redirect_to(BASE_URL . '/views/single_property.php?id=' . $propertyId);
