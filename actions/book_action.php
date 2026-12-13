
<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/paystack.php';
require_once __DIR__ . '/../controllers/PropertyController.php';
require_once __DIR__ . '/../controllers/BookingController.php';

// Ensure the customer is logged in
if (!is_logged_in()) {
    $_SESSION['error'] = 'Please log in to book a property.';
    redirect_to(BASE_URL . '/views/login.php');
}

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to(BASE_URL . '/index.php');
}

$customerId = $_SESSION['customer_id'];
$customerEmail = $_SESSION['customer_email'];

$propertyController = new PropertyController();
$bookingController = new BookingController();

$propertyId = filter_input(INPUT_POST, 'property_id', FILTER_VALIDATE_INT);
$bookingId = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);

if (!$propertyId) {
    $_SESSION['error'] = 'Invalid property selected.';
    redirect_to(BASE_URL . '/index.php');
}

// Retrieve property details from the database
$property = $propertyController->getPropertyById($propertyId);

if (!$property) {
    $_SESSION['error'] = 'Property not found.';
    redirect_to(BASE_URL . '/index.php');
}

// Check whether this is a new booking or a payment retry
if ($bookingId) {

    $booking = $bookingController->getBookingById($bookingId);

    if (
        !$booking ||
        (int)$booking['customer_id'] !== (int)$customerId ||
        (int)$booking['property_id'] !== (int)$propertyId ||
        $booking['booking_status'] !== 'pending'
    ) {
        $_SESSION['error'] = 'This booking cannot be used.';
        redirect_to(BASE_URL . '/views/single_property.php?id=' . $propertyId);
    }

    $amountDue = (float)$booking['amount_due'];

} else {

    // Use the deposit amount stored in the database
    $amountDue = (float)$property['deposit_amount'];

    if ($amountDue <= 0) {
        $_SESSION['error'] = 'A valid deposit amount is not available.';
        redirect_to(BASE_URL . '/views/single_property.php?id=' . $propertyId);
    }

    if (!$bookingController->isPropertyAvailable($propertyId)) {
        $_SESSION['error'] = 'This property is no longer available.';
        redirect_to(BASE_URL . '/views/single_property.php?id=' . $propertyId);
    }

    // Create a pending booking
    $bookingId = $bookingController->createBooking(
        $customerId,
        $propertyId,
        $amountDue
    );

    if (!$bookingId) {
        $_SESSION['error'] = 'Unable to create your booking.';
        redirect_to(BASE_URL . '/views/single_property.php?id=' . $propertyId);
    }
}

// Generate a unique payment reference
$reference = 'NAA-' . bin2hex(random_bytes(12));

// Save the payment attempt
$paymentSaved = $bookingController->savePayment(
    $bookingId,
    $reference,
    $amountDue,
    'GHS'
);

if (!$paymentSaved) {
    $_SESSION['error'] = 'Unable to save payment details.';
    redirect_to(BASE_URL . '/views/single_property.php?id=' . $propertyId);
}

// Convert Ghana cedis to pesewas
$amountInPesewas = (int) round($amountDue * 100);

// Live website URL
$siteUrl = 'http://169.239.251.102:442/~kingsford.amissah/ecommers_class/naanye';

// Paystack callback URL
$callbackUrl = $siteUrl . '/actions/payment_callback_action.php';

// Paystack cancellation URL
$cancelUrl = $siteUrl . '/actions/payment_cancel_action.php?reference=' . urlencode($reference);

// Initialise payment with Paystack
$response = paystack_initialize_transaction(
    $customerEmail,
    $amountInPesewas,
    $reference,
    $callbackUrl,
    $cancelUrl
);

// Redirect customer to Paystack
if (
    !empty($response['status']) &&
    !empty($response['data']['authorization_url'])
) {
    redirect_to($response['data']['authorization_url']);
}

// Mark the payment attempt as failed
$bookingController->markPaymentFailed($reference);

$_SESSION['error'] = 'Unable to start payment. Please try again.';
redirect_to(BASE_URL . '/views/single_property.php?id=' . $propertyId);

