
<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/EnquiryController.php';

// Only administrators can reply to enquiries
require_admin();

// Accept POST requests only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to(BASE_URL . '/index.php');
}

// Get submitted information
$enquiryId = filter_input(INPUT_POST, 'enquiry_id', FILTER_VALIDATE_INT);
$reply = trim($_POST['admin_reply'] ?? '');

// Validate information
if (!$enquiryId || $reply === '') {
    $_SESSION['enquiry_message'] = 'Please provide a valid enquiry and reply.';
    redirect_to(BASE_URL . '/views/admin/enquiries.php');
}

// Submit the reply
$enquiryController = new EnquiryController();

$result = $enquiryController->replyToEnquiry(
    $enquiryId,
    $reply
);

// Set feedback message
if ($result) {
    $_SESSION['enquiry_message'] = 'Your reply was submitted successfully.';
} else {
    $_SESSION['enquiry_message'] = 'Unable to submit your reply.';
}

// Return to the enquiries page
redirect_to(BASE_URL . '/views/admin/enquiries.php');
