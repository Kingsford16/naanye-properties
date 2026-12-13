
<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/EnquiryController.php';

// Only logged-in customers can submit enquiries
require_login();

// Accept POST requests only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to(BASE_URL . '/index.php');
}

// Get submitted information
$customerId = $_SESSION['customer_id'];
$propertyId = filter_input(INPUT_POST, 'property_id', FILTER_VALIDATE_INT);
$message = trim($_POST['message'] ?? '');

// Validate the information
if (!$propertyId || $message === '') {
    $_SESSION['enquiry_message'] = 'Please enter a valid property and message.';
    redirect_to(BASE_URL . '/views/home.php');
}

// Submit the enquiry
$enquiryController = new EnquiryController();

$result = $enquiryController->addEnquiry(
    $customerId,
    $propertyId,
    $message
);

// Set feedback message
if ($result) {
    $_SESSION['enquiry_message'] = 'Your enquiry was submitted successfully.';
} else {
    $_SESSION['enquiry_message'] = 'Unable to submit your enquiry. Please try again.';
}

// Return to the property details page
redirect_to(BASE_URL . '/views/single_property.php?id=' . $propertyId);
